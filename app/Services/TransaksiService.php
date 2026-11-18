<?php

namespace App\Services;

use App\Models\BahanBaku;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\TutupBuku;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;

// Mengurus penyimpanan transaksi penjualan: cek stok, hitung HPP, cek pembayaran, simpan, kurangi stok.
class TransaksiService
{
    /**
     * Menyimpan satu transaksi penjualan beserta detailnya.
     *
     * $daftarItem contoh: [['menu_id' => 1, 'jumlah' => 2], ['menu_id' => 7, 'jumlah' => 1]]
     *
     * $metodePembayaran: 'tunai' atau 'qris'. $uangDiterima: uang dari pembeli (hanya tunai).
     *
     * Jika stok ada yang kurang, atau uang tunai kurang dari total, dilempar ValidationException:
     * tidak ada yang tersimpan, dan pengguna dikembalikan ke halaman kasir dengan pesannya.
     */
    public function simpan(string $tanggal, array $daftarItem, int $userId, string $metodePembayaran, ?float $uangDiterima): Transaksi
    {
        // Semua langkah di dalam DB::transaction berhasil semua atau batal semua.
        return DB::transaction(function () use ($tanggal, $daftarItem, $userId, $metodePembayaran, $uangDiterima) {
            // 0. Tanggal yang sudah tutup buku tidak boleh mendapat transaksi baru, supaya angka yang sudah
            //    dibekukan di tutup_buku tetap sama dengan transaksi yang tercatat. Diperiksa di sini (bukan hanya
            //    di TransaksiRequest), jadi berlaku untuk semua jalur penyimpanan transaksi.
            if (TutupBuku::whereDate('tanggal', $tanggal)->exists()) {
                throw ValidationException::withMessages(['tanggal' => 'Hari ini sudah tutup buku. Transaksi tidak bisa ditambahkan.']);
            }

            // 1. Ambil menu yang dipesan beserta komposisinya.
            $idMenu = array_column($daftarItem, 'menu_id');
            $daftarMenu = Menu::with('bahanBaku')->findMany($idMenu)->keyBy('id');

            // 2. Hitung pemakaian tiap bahan untuk SETIAP item (nanti disimpan ke pemakaian_bahan),
            //    lalu total kebutuhan tiap bahan untuk seluruh item = jumlah pemakaian itu.
            //    Contoh: 3 Ayam Goreng + 2 Soto Ayam -> Ayam Potong = 3 x 1 + 2 x 0,5 = 4 potong.
            //    Dibulatkan 3 angka di belakang koma, sama seperti kolom stok,
            //    supaya 0,1 x 3 tidak terbaca 0,30000000000000004.
            $pemakaianPerItem = []; // [urutan item => [bahan_baku_id => jumlah]]
            $kebutuhan = [];        // [bahan_baku_id => jumlah yang dibutuhkan]
            foreach ($daftarItem as $urutan => $item) {
                foreach ($daftarMenu[$item['menu_id']]->bahanBaku as $bahan) {
                    $pakai = round($bahan->pivot->jumlah * $item['jumlah'], 3);
                    $pemakaianPerItem[$urutan][$bahan->id] = $pakai;
                    $kebutuhan[$bahan->id] = round(($kebutuhan[$bahan->id] ?? 0) + $pakai, 3);
                }
            }

            // 3. Baca bahan baku sambil dikunci (lockForUpdate).
            //    Transaksi lain yang memakai bahan yang sama harus menunggu sampai transaksi ini selesai,
            //    jadi stok dan harga rata-rata yang dibaca di sini pasti yang terbaru.
            $daftarBahan = BahanBaku::whereIn('id', array_keys($kebutuhan))->lockForUpdate()->get()->keyBy('id');

            // 4. Periksa kecukupan stok seluruh bahan. Kumpulkan semua yang kurang, baru ditolak.
            $pesanKurang = [];
            foreach ($kebutuhan as $idBahan => $jumlahDibutuhkan) {
                $bahan = $daftarBahan[$idBahan];

                if ($jumlahDibutuhkan > $bahan->stok) {
                    $pesanKurang[] = "{$bahan->nama}: dibutuhkan " . $this->angka($jumlahDibutuhkan) . " {$bahan->satuan}, "
                        . 'sisa stok ' . $this->angka($bahan->stok) . " {$bahan->satuan}.";
                }
            }

            if ($pesanKurang) {
                // Melempar exception di dalam DB::transaction = semua dibatalkan.
                throw ValidationException::withMessages(['stok' => $pesanKurang]);
            }

            // 5. Hitung HPP dan laba kotor tiap item dengan harga rata-rata terbaru.
            $hargaRataRata = $daftarBahan->pluck('harga_rata_rata', 'id')->all();
            $daftarDetail = [];
            $total = 0;

            foreach ($daftarItem as $item) {
                $menu = $daftarMenu[$item['menu_id']];
                $hppPerPorsi = $menu->hitungHppPerPorsi($hargaRataRata);

                $daftarDetail[] = [
                    'menu_id' => $menu->id,
                    'jumlah' => $item['jumlah'],
                    'harga_jual' => $menu->harga_jual,
                    'hpp' => $hppPerPorsi,
                    // Laba kotor baris ini = (harga jual - HPP) x jumlah porsi.
                    'laba_kotor' => round(($menu->harga_jual - $hppPerPorsi) * $item['jumlah'], 2),
                ];

                $total += $menu->harga_jual * $item['jumlah'];
            }

            // 6. Periksa pembayaran. Total di atas dihitung di server dari harga di basis data,
            //    bukan dari angka yang dikirim browser, jadi tidak bisa diakali.
            //    QRIS hanya dicatat: uang diterima disimpan null (nominal diketik sendiri oleh pembeli).
            if ($metodePembayaran === 'qris') {
                $uangDiterima = null;
            } elseif (round($uangDiterima, 2) < round($total, 2)) {
                throw ValidationException::withMessages(['uang_diterima' => 'Uang yang diterima kurang dari total.']);
            }

            // 7. Simpan transaksi dan detailnya.
            $transaksi = Transaksi::create([
                'tanggal' => $tanggal,
                'total' => $total,
                'metode_pembayaran' => $metodePembayaran,
                'uang_diterima' => $uangDiterima,
                'user_id' => $userId,
            ]);
            $detailTersimpan = $transaksi->detailTransaksi()->createMany($daftarDetail);

            // 8. Catat pemakaian bahan per baris detail (pemakaian_bahan), dengan jumlah yang sama persis
            //    dengan yang dipotong dari stok di langkah 9. Disimpan sekarang (bukan dihitung ulang dari resep
            //    nanti), jadi perubahan resep di kemudian hari tidak mengubah riwayat pemakaian dan MAPE.
            //    createMany() mengembalikan detail dengan urutan yang sama seperti $daftarItem.
            foreach ($detailTersimpan->values() as $urutan => $detail) {
                foreach ($pemakaianPerItem[$urutan] ?? [] as $idBahan => $jumlah) {
                    $detail->pemakaianBahan()->create(['bahan_baku_id' => $idBahan, 'jumlah' => $jumlah]);
                }
            }

            // 9. Kurangi stok tiap bahan baku sebesar total pemakaiannya. Harga rata-rata TIDAK diubah.
            foreach ($kebutuhan as $idBahan => $jumlahDibutuhkan) {
                $bahan = $daftarBahan[$idBahan];
                $bahan->update(['stok' => round($bahan->stok - $jumlahDibutuhkan, 3)]);
            }

            return $transaksi;
        });
    }

    // Format angka gaya Indonesia untuk pesan, contoh 2.5 -> "2,5".
    private function angka($nilai): string
    {
        return Number::format($nilai, maxPrecision: 3, locale: 'id');
    }
}
