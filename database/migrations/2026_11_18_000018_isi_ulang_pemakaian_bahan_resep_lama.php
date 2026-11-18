<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Perbaikan data: isi ulang pemakaian_bahan untuk transaksi lama dengan resep yang BERLAKU SAAT ITU.
//
// Masalahnya: migration 000017 mengisi pemakaian transaksi lama dari resep per 18/11/2026,
// padahal stok saat transaksi itu terjadi dipotong dengan resep lama (lauk dan soto masih memakai
// Beras 0,15 kg). Akibatnya pemakaian Beras terlalu kecil dan stok awal Beras di Laporan Persediaan
// menjadi negatif.
//
// Rekonstruksi resep (dari riwayat git MenuBahanBakuSeeder dan binlog MySQL):
// - Resep awal = MenuBahanBakuSeeder versi commit 2d79fa2 (dipakai saat seeding 06/11/2026 23:52).
// - Resep ini tidak pernah berubah sampai 17/11/2026 21:57:01 (perubahan pertama: uji takaran Beras
//   Nasi Goreng). Semua detail_transaksi yang dicatat sebelum waktu itu memakai resep awal.
// - Perubahan sesudahnya (17/11 dan 18/11) tidak perlu direkonstruksi: tidak ada transaksi tersisa
//   yang dicatat antara 17/11 21:57:01 dan dibuatnya tabel pemakaian_bahan (18/11 12:00:50),
//   dan transaksi sesudah tabel dibuat sudah tercatat benar oleh TransaksiService.
//
// Yang diubah HANYA tabel pemakaian_bahan. Stok, detail_transaksi, dan resep saat ini tidak disentuh.
return new class extends Migration
{
    // Batas berlakunya resep awal: waktu perubahan resep pertama lewat aplikasi.
    private const BATAS_RESEP_AWAL = '2026-11-17 21:57:01';

    // Waktu tabel pemakaian_bahan dibuat. Detail sesudah ini sudah punya pemakaian yang benar.
    private const TABEL_DIBUAT = '2026-11-18 12:00:50';

    // Resep awal: 'Nama Menu' => ['Nama Bahan Baku' => jumlah per porsi] (MenuBahanBakuSeeder, commit 2d79fa2).
    private const RESEP_AWAL = [
        'Ayam Goreng' => ['Ayam Potong' => 1, 'Beras' => 0.15, 'Minyak Goreng' => 0.05, 'Sayuran' => 0.05],
        'Lele Goreng' => ['Lele' => 1, 'Beras' => 0.15, 'Minyak Goreng' => 0.05, 'Sayuran' => 0.05],
        'Bebek Goreng' => ['Bebek' => 1, 'Beras' => 0.15, 'Minyak Goreng' => 0.06, 'Sayuran' => 0.05],
        'Ikan Laut Goreng' => ['Ikan Laut' => 1, 'Beras' => 0.15, 'Minyak Goreng' => 0.06, 'Sayuran' => 0.05],
        'Soto Ayam' => ['Ayam Potong' => 0.5, 'Beras' => 0.15, 'Sayuran' => 0.05],
        'Bakso Sapi' => ['Daging Sapi' => 0.1, 'Sayuran' => 0.03],
        'Nasi Goreng' => ['Beras' => 0.2, 'Minyak Goreng' => 0.03, 'Sayuran' => 0.03],
    ];

    public function up(): void
    {
        DB::transaction(function () {
            // Pengaman: detail di antara perubahan resep pertama dan dibuatnya tabel memakai resep
            // yang tidak direkonstruksi di sini. Jika ada, hentikan supaya tidak diisi dengan resep yang salah.
            $diLuarRekonstruksi = DB::table('detail_transaksi')
                ->where('created_at', '>=', self::BATAS_RESEP_AWAL)
                ->where('created_at', '<', self::TABEL_DIBUAT)
                ->count();
            if ($diLuarRekonstruksi > 0) {
                throw new RuntimeException("Ada {$diLuarRekonstruksi} detail transaksi antara " . self::BATAS_RESEP_AWAL
                    . ' dan ' . self::TABEL_DIBUAT . ' yang resepnya belum direkonstruksi.');
            }

            // Detail transaksi lama (memakai resep awal) beserta nama menunya.
            $daftarDetail = DB::table('detail_transaksi')
                ->join('menu', 'menu.id', '=', 'detail_transaksi.menu_id')
                ->where('detail_transaksi.created_at', '<', self::BATAS_RESEP_AWAL)
                ->select('detail_transaksi.id', 'detail_transaksi.jumlah', 'detail_transaksi.created_at', 'menu.nama')
                ->orderBy('detail_transaksi.id')
                ->get();

            // Basis data kosong (misalnya feature test): tidak ada yang perlu diperbaiki.
            if ($daftarDetail->isEmpty()) {
                return;
            }

            // Id bahan baku berdasarkan nama, contoh: ['Beras' => 6, ...]
            $idBahan = DB::table('bahan_baku')->pluck('id', 'nama');

            // Susun baris pemakaian baru: satu baris per (detail x bahan) di resep awal.
            // jumlah = porsi x takaran, dibulatkan 3 desimal (sama dengan TransaksiService).
            $barisBaru = [];
            foreach ($daftarDetail as $detail) {
                if (! isset(self::RESEP_AWAL[$detail->nama])) {
                    throw new RuntimeException("Menu {$detail->nama} (detail {$detail->id}) tidak ada di resep awal.");
                }

                foreach (self::RESEP_AWAL[$detail->nama] as $namaBahan => $takaran) {
                    $barisBaru[] = [
                        'detail_transaksi_id' => $detail->id,
                        'bahan_baku_id' => $idBahan[$namaBahan],
                        'jumlah' => round($detail->jumlah * $takaran, 3),
                        // Waktu pencatatan disamakan dengan waktu detail transaksinya.
                        'created_at' => $detail->created_at,
                        'updated_at' => $detail->created_at,
                    ];
                }
            }

            // Ganti pemakaian lama dari detail-detail itu dengan hasil rekonstruksi.
            foreach ($daftarDetail->pluck('id')->chunk(500) as $potongan) {
                DB::table('pemakaian_bahan')->whereIn('detail_transaksi_id', $potongan->all())->delete();
            }
            foreach (array_chunk($barisBaru, 500) as $potongan) {
                DB::table('pemakaian_bahan')->insert($potongan);
            }
        });
    }

    public function down(): void
    {
        // Tidak dibalik: isi sebelumnya (resep per 18/11) memang salah untuk transaksi lama.
    }
};
