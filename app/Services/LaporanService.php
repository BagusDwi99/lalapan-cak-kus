<?php

namespace App\Services;

use App\Models\BahanBaku;
use App\Models\BiayaOperasional;
use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Menyusun laporan: penjualan per menu, laba rugi bulanan, dan persediaan per bahan baku.
class LaporanService
{
    /**
     * Laporan penjualan per menu dalam rentang tanggal.
     * Hasil:
     *   'baris'          => semua menu, diurutkan dari penjualan terbesar (dipakai juga oleh dasbor)
     *   'kelompok'       => ['utama' => [...], 'tambahan' => [...]], masing-masing berisi
     *                       'baris' (urut dari penjualan terbesar) dan 'subtotal'
     *   'totalPenjualan' => jumlah kolom total di tabel transaksi (= totalTunai + totalQris)
     *   'totalTunai', 'totalQris', 'total' (porsi, penjualan, hpp, laba seluruh menu)
     */
    public function penjualan(string $tanggalAwal, string $tanggalAkhir): array
    {
        // Satu query: jumlahkan detail transaksi per menu dalam rentang tanggal.
        //   penjualan = harga jual x porsi, HPP = HPP per porsi x porsi.
        $terjual = DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id', '=', 'detail_transaksi.transaksi_id')
            ->whereBetween('transaksi.tanggal', [$tanggalAwal, $tanggalAkhir])
            ->groupBy('detail_transaksi.menu_id')
            ->selectRaw('detail_transaksi.menu_id,
                SUM(detail_transaksi.jumlah) AS porsi,
                SUM(detail_transaksi.harga_jual * detail_transaksi.jumlah) AS penjualan,
                SUM(detail_transaksi.hpp * detail_transaksi.jumlah) AS hpp,
                SUM(detail_transaksi.laba_kotor) AS laba')
            ->get()
            ->keyBy('menu_id');

        // Semua menu ikut tampil; menu yang tidak terjual bernilai 0.
        $baris = [];
        foreach (Menu::orderBy('nama')->get() as $menu) {
            $data = $terjual[$menu->id] ?? null;

            $baris[] = [
                'nama' => $menu->nama,
                'kategori' => $menu->kategori,
                'porsi' => (int) ($data->porsi ?? 0),
                'penjualan' => (float) ($data->penjualan ?? 0),
                'hpp' => (float) ($data->hpp ?? 0),
                'laba' => (float) ($data->laba ?? 0),
            ];
        }

        // Urutkan dari penjualan terbesar.
        usort($baris, fn ($a, $b) => $b['penjualan'] <=> $a['penjualan']);

        // Total per cara bayar dalam rentang yang sama (dari kolom total di tabel transaksi).
        // Hasilnya: tunai + QRIS = total penjualan. Contoh: ['tunai' => 900000, 'qris' => 150000].
        $perMetode = DB::table('transaksi')
            ->whereBetween('tanggal', [$tanggalAwal, $tanggalAkhir])
            ->groupBy('metode_pembayaran')
            ->selectRaw('metode_pembayaran, SUM(total) AS jumlah')
            ->pluck('jumlah', 'metode_pembayaran');

        // Kelompokkan: menu utama dulu, lalu menu tambahan, masing-masing dengan subtotal.
        // Urutan dari penjualan terbesar tetap terjaga karena $baris sudah diurutkan.
        $kelompok = [];
        foreach (['utama', 'tambahan'] as $kategori) {
            $barisKelompok = array_values(array_filter($baris, fn ($b) => $b['kategori'] === $kategori));
            $kelompok[$kategori] = [
                'baris' => $barisKelompok,
                'subtotal' => $this->jumlahkan($barisKelompok),
            ];
        }

        $totalTunai = (float) ($perMetode['tunai'] ?? 0);
        $totalQris = (float) ($perMetode['qris'] ?? 0);

        return [
            'baris' => $baris,
            'kelompok' => $kelompok,
            'totalPenjualan' => $totalTunai + $totalQris,
            'totalTunai' => $totalTunai,
            'totalQris' => $totalQris,
            'total' => $this->jumlahkan($baris),
        ];
    }

    // Menjumlahkan porsi, penjualan, HPP, dan laba dari sekumpulan baris laporan penjualan.
    private function jumlahkan(array $baris): array
    {
        return [
            'porsi' => array_sum(array_column($baris, 'porsi')),
            'penjualan' => array_sum(array_column($baris, 'penjualan')),
            'hpp' => array_sum(array_column($baris, 'hpp')),
            'laba' => array_sum(array_column($baris, 'laba')),
        ];
    }

    /**
     * Laba rugi satu bulan. Dipakai halaman Laba Rugi dan dasbor.
     *
     *   Laba kotor  = total penjualan - total HPP
     *   Laba bersih = laba kotor - total biaya operasional
     *
     * $bulan: tanggal mana saja di bulan itu, contoh 2026-11-01.
     */
    public function labaRugi(Carbon $bulan): array
    {
        // Tanggal awal dan akhir bulan, contoh: 2026-11-01 sampai 2026-11-30.
        $awalBulan = $bulan->copy()->startOfMonth();
        $rentang = [$awalBulan->toDateString(), $awalBulan->copy()->endOfMonth()->toDateString()];

        // 1. Total penjualan: jumlah kolom total dari semua transaksi bulan ini.
        $penjualanPenuh = (float) Transaksi::whereBetween('tanggal', $rentang)->sum('total');

        // 2. Total HPP: kolom hpp di detail_transaksi adalah HPP per porsi,
        //    jadi dikalikan jumlah porsi dulu baru dijumlahkan. Presisi penuh (bisa berpecahan sen).
        $hppPenuh = (float) DetailTransaksi::whereHas('transaksi', fn ($query) => $query->whereBetween('tanggal', $rentang))
            ->sum(DB::raw('hpp * jumlah'));

        // 3. Biaya operasional bulan ini (periode disimpan sebagai tanggal 1).
        //    whereDate: yang dibandingkan hanya bagian tanggalnya (di SQLite untuk feature test, tanggal tersimpan beserta jamnya).
        $daftarBiaya = BiayaOperasional::whereDate('periode', $awalBulan->toDateString())->orderBy('nama')->get();

        // 4. Pembulatan ke rupiah dilakukan SEKALI di akhir, pada angka total yang ditampilkan,
        //    lalu baris-baris laporan dihitung dari angka bulat itu. Dengan begitu angka yang tampil
        //    bisa dikurangkan langsung tanpa selisih Rp1:
        //      Total penjualan bulat - Total HPP = Laba kotor bulat
        //      Laba kotor bulat - Biaya bulat     = Laba bersih
        //    Laba kotor dibulatkan dari nilai penuhnya; HPP yang ditampilkan menyesuaikan
        //    (penjualan bulat - laba kotor bulat), selisihnya paling banyak setengah rupiah.
        $totalPenjualan = round($penjualanPenuh);
        $labaKotor = round($penjualanPenuh - $hppPenuh);
        $totalHpp = $totalPenjualan - $labaKotor;
        $totalBiaya = round((float) $daftarBiaya->sum('jumlah'));

        // 5. Laba bersih (negatif berarti rugi).
        $labaBersih = $labaKotor - $totalBiaya;

        // Tanggal transaksi terakhir di bulan ini (null jika belum ada transaksi).
        // Dipakai untuk keterangan bulan berjalan dan untuk mengetahui apakah bulan itu kosong.
        $tanggalTransaksiTerakhir = Transaksi::whereBetween('tanggal', $rentang)->max('tanggal');
        $transaksiTerakhir = $tanggalTransaksiTerakhir ? Carbon::parse($tanggalTransaksiTerakhir) : null;

        return compact('totalPenjualan', 'totalHpp', 'labaKotor', 'daftarBiaya', 'totalBiaya', 'labaBersih', 'transaksiTerakhir');
    }

    /**
     * Laporan persediaan per bahan baku dalam rentang tanggal.
     *
     * Stok awal periode dihitung MUNDUR dari stok saat ini:
     *   stok awal = stok sekarang - barang masuk sejak tanggal awal + pemakaian sejak tanggal awal
     * Lalu:
     *   stok akhir      = stok awal + masuk dalam periode - terpakai dalam periode
     *   nilai persediaan = stok akhir x harga rata-rata saat ini
     *
     * "Sejak tanggal awal" termasuk tanggal awal itu sendiri, jadi stok awal adalah
     * stok pada pagi hari tanggal awal, sebelum ada aktivitas hari itu.
     */
    public function persediaan(string $tanggalAwal, string $tanggalAkhir): array
    {
        // Barang masuk per bahan: total sejak tanggal awal dan total di dalam periode.
        $masuk = DB::table('barang_masuk')
            ->where('tanggal', '>=', $tanggalAwal)
            ->groupBy('bahan_baku_id')
            ->selectRaw('bahan_baku_id,
                SUM(jumlah) AS sejak_awal,
                SUM(CASE WHEN tanggal <= ? THEN jumlah ELSE 0 END) AS dalam_periode', [$tanggalAkhir])
            ->get()
            ->keyBy('bahan_baku_id');

        // Pemakaian per bahan dari pemakaian_bahan: jumlah yang benar-benar dipotong dari stok,
        // dicatat saat transaksi terjadi (transaksi -> detail_transaksi -> pemakaian_bahan).
        // Resep yang berlaku sekarang (menu_bahan_baku) TIDAK dipakai, jadi mengubah resep
        // tidak mengubah angka pemakaian dan stok awal di laporan untuk tanggal yang sudah lewat.
        // DATE(...) / whereDate: yang dibandingkan hanya bagian tanggalnya. Di MySQL kolom tanggal memang
        // bertipe DATE (hasilnya sama), tetapi di SQLite (feature test) tanggal tersimpan beserta jamnya.
        $pakai = DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.transaksi_id', '=', 'transaksi.id')
            ->join('pemakaian_bahan', 'pemakaian_bahan.detail_transaksi_id', '=', 'detail_transaksi.id')
            ->whereDate('transaksi.tanggal', '>=', $tanggalAwal)
            ->groupBy('pemakaian_bahan.bahan_baku_id')
            ->selectRaw('pemakaian_bahan.bahan_baku_id,
                SUM(pemakaian_bahan.jumlah) AS sejak_awal,
                SUM(CASE WHEN DATE(transaksi.tanggal) <= ? THEN pemakaian_bahan.jumlah ELSE 0 END) AS dalam_periode', [$tanggalAkhir])
            ->get()
            ->keyBy('bahan_baku_id');

        $baris = [];
        foreach (BahanBaku::orderBy('nama')->get() as $bahan) {
            $masukSejakAwal = (float) ($masuk[$bahan->id]->sejak_awal ?? 0);
            $masukPeriode = (float) ($masuk[$bahan->id]->dalam_periode ?? 0);
            $pakaiSejakAwal = (float) ($pakai[$bahan->id]->sejak_awal ?? 0);
            $pakaiPeriode = (float) ($pakai[$bahan->id]->dalam_periode ?? 0);

            // Hitung mundur: batalkan semua yang terjadi sejak tanggal awal.
            // Barang masuk dikurangkan kembali, pemakaian ditambahkan kembali.
            $stokAwal = (float) $bahan->stok - $masukSejakAwal + $pakaiSejakAwal;

            // Lalu maju lagi, tetapi hanya sampai tanggal akhir periode.
            $stokAkhir = $stokAwal + $masukPeriode - $pakaiPeriode;

            $hargaRataRata = (float) $bahan->harga_rata_rata;

            $baris[] = [
                'nama' => $bahan->nama,
                'satuan' => $bahan->satuan,
                'stokAwal' => $stokAwal,
                'masuk' => $masukPeriode,
                'terpakai' => $pakaiPeriode,
                'stokAkhir' => $stokAkhir,
                'stokMinimum' => (float) $bahan->stok_minimum,
                'hargaRataRata' => $hargaRataRata,
                'nilai' => $stokAkhir * $hargaRataRata,
                // Penanda: stok akhir periode kurang dari atau sama dengan stok minimum.
                'menipis' => $stokAkhir <= (float) $bahan->stok_minimum,
            ];
        }

        return [
            'baris' => $baris,
            'totalNilai' => array_sum(array_column($baris, 'nilai')),
        ];
    }
}
