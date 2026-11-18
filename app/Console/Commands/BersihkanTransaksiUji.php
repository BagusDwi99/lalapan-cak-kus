<?php

namespace App\Console\Commands;

use App\Models\BahanBaku;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

// Command sekali jalan: menghapus transaksi uji manual setelah 05/11/2026.
//
// Data uji 30 hari (seeder) berakhir 05/11/2026. Transaksi sesudahnya dicatat manual saat menguji
// halaman Kasir di browser, jadi pemakaiannya (beberapa porsi per hari) merusak deret prediksi dan MAPE.
//
// Yang dilakukan, semuanya dalam SATU transaksi basis data:
// 1. Stok setiap bahan dikembalikan sebesar pemakaiannya (dari tabel pemakaian_bahan).
// 2. pemakaian_bahan, detail_transaksi, dan transaksi tersebut dihapus.
// 3. Tutup buku 15/11/2026 (rekap hari uji) dihapus.
//
// Cara menjalankan: php artisan data:bersihkan-transaksi-uji
class BersihkanTransaksiUji extends Command
{
    protected $signature = 'data:bersihkan-transaksi-uji {--force : Jalankan tanpa pertanyaan konfirmasi}';

    protected $description = 'Hapus transaksi uji manual setelah 05/11/2026 dan kembalikan stoknya (sekali jalan)';

    // Transaksi setelah tanggal ini adalah transaksi uji manual.
    private const BATAS_DATA_UJI = '2026-11-05';

    // Id transaksi yang sudah diperiksa satu per satu sebelum dihapus.
    // Pengaman: jika daftar di basis data berbeda (misalnya ada transaksi baru), command berhenti.
    private const ID_TRANSAKSI_UJI = [617, 618, 620, 624, 625, 636, 637];

    // Tanggal tutup buku yang berisi rekap hari uji.
    private const TANGGAL_TUTUP_BUKU_UJI = '2026-11-15';

    public function handle(): int
    {
        $idTransaksi = DB::table('transaksi')
            ->whereDate('tanggal', '>', self::BATAS_DATA_UJI)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        if ($idTransaksi === []) {
            $this->info('Tidak ada transaksi setelah 05/11/2026. Tidak ada yang dihapus.');

            return self::SUCCESS;
        }

        if ($idTransaksi !== self::ID_TRANSAKSI_UJI) {
            $this->error('Daftar transaksi setelah 05/11/2026 berbeda dari yang sudah diperiksa: ' . implode(', ', $idTransaksi));
            $this->error('Tidak ada yang dihapus. Periksa transaksi baru itu dulu.');

            return self::FAILURE;
        }

        // Jumlah stok yang dikembalikan per bahan = total pemakaian_bahan dari transaksi uji.
        $pengembalian = DB::table('pemakaian_bahan')
            ->join('detail_transaksi', 'detail_transaksi.id', '=', 'pemakaian_bahan.detail_transaksi_id')
            ->whereIn('detail_transaksi.transaksi_id', $idTransaksi)
            ->groupBy('pemakaian_bahan.bahan_baku_id')
            ->selectRaw('pemakaian_bahan.bahan_baku_id, SUM(pemakaian_bahan.jumlah) AS jumlah')
            ->pluck('jumlah', 'bahan_baku_id');

        $this->line('Transaksi yang akan dihapus: ' . implode(', ', $idTransaksi));
        $this->table(
            ['Bahan baku', 'Stok dikembalikan'],
            BahanBaku::whereIn('id', $pengembalian->keys())->orderBy('nama')->get()
                ->map(fn ($bahan) => [$bahan->nama, $pengembalian[$bahan->id] . ' ' . $bahan->satuan])
        );

        if (! $this->option('force') && ! $this->confirm('Lanjutkan menghapus?')) {
            $this->info('Dibatalkan. Tidak ada yang dihapus.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($idTransaksi, $pengembalian) {
            // 1. Kembalikan stok. Bahan dibaca sambil dikunci supaya tidak bentrok dengan transaksi lain.
            $daftarBahan = BahanBaku::whereIn('id', $pengembalian->keys())->lockForUpdate()->get();
            foreach ($daftarBahan as $bahan) {
                // Pembulatan 3 desimal hanya saat menyimpan (sesuai kolom stok decimal 10,3).
                $bahan->update(['stok' => round((float) $bahan->stok + (float) $pengembalian[$bahan->id], 3)]);
            }

            // 2. Hapus pemakaian, detail, lalu transaksinya (urutan anak dulu, baru induk).
            $idDetail = DB::table('detail_transaksi')->whereIn('transaksi_id', $idTransaksi)->pluck('id');
            DB::table('pemakaian_bahan')->whereIn('detail_transaksi_id', $idDetail)->delete();
            DB::table('detail_transaksi')->whereIn('id', $idDetail)->delete();
            $jumlahTransaksi = DB::table('transaksi')->whereIn('id', $idTransaksi)->delete();

            if ($jumlahTransaksi !== count($idTransaksi)) {
                throw new RuntimeException('Jumlah transaksi yang terhapus tidak sesuai. Semua perubahan dibatalkan.');
            }

            // 3. Hapus tutup buku hari uji.
            DB::table('tutup_buku')->whereDate('tanggal', self::TANGGAL_TUTUP_BUKU_UJI)->delete();
        });

        $this->info('Selesai: ' . count($idTransaksi) . ' transaksi uji dihapus, stok dikembalikan, tutup buku 15/11/2026 dihapus.');

        return self::SUCCESS;
    }
}
