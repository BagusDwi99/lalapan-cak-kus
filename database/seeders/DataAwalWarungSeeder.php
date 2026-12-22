<?php

namespace Database\Seeders;

use App\Models\BahanBaku;
use App\Models\Menu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

// Mengisi data awal warung ASLI (basis data lalapan_real): bahan baku, menu, dan resep per porsi.
//
// Seeder ini TIDAK termasuk DatabaseSeeder. Jalankan sendiri:
//     php artisan db:seed --class=DataAwalWarungSeeder
//
// Aturannya:
// - Bahan baku dicari berdasarkan nama. Jika sudah ada, hanya satuan dan stok minimum yang diperbarui.
//   Jika belum ada, dibuat dengan stok 0 dan harga rata-rata 0. Stok dan harga rata-rata tidak pernah
//   diisi di sini: keduanya baru terisi lewat Barang Masuk (moving average cost).
// - Satuan bahan yang sudah punya riwayat barang masuk tidak boleh diganti, karena angka stok dan harga
//   rata-ratanya dihitung dengan satuan lama. Jika terjadi, semua perubahan dibatalkan.
// - Menu dicari berdasarkan nama. Jika sudah ada, harga jual dan kategori diperbarui. Jika belum ada, dibuat
//   (status dijual memakai bawaan tabel: dijual).
// - Resep memakai sync(), jadi resep setiap menu menjadi persis sama dengan daftar di bawah.
// - Tidak ada bahan atau menu yang dihapus. Di akhir ditampilkan bahan dan menu di basis data yang tidak
//   ada di daftar ini, supaya bisa diputuskan sendiri.
// - Semua perubahan dalam SATU transaksi basis data: berhasil semua, atau batal semua.
// - Aman dijalankan berulang: menjalankan lagi tidak menambah baris.
class DataAwalWarungSeeder extends Seeder
{
    // Bahan baku: 'Nama' => [satuan, stok minimum].
    private const BAHAN = [
        'Ayam' => ['kg', 4],
        'Lele' => ['kg', 2],
        'Ikan Laut' => ['kg', 1],
        'Bebek' => ['ekor', 1],
        'Ayam Soto' => ['ekor', 1],
        'Beras' => ['kg', 10],
        'Minyak Goreng' => ['liter', 2],
        'Adonan Bakso' => ['gram', 2500],
        'Telur' => ['butir', 15],
        'Bihun' => ['bungkus', 2],
        'Timun' => ['kg', 1],
        'Kol' => ['kg', 2],
        'Kemangi' => ['kg', 0.5],
        'Kacang Panjang' => ['kg', 1],
        'Sawi Hijau' => ['kg', 0.5],
        'Margarin' => ['kg', 0.3],
        // Bahan sambal (lalapan, soto, dan bakso), kuah, dan bawang goreng.
        'Cabai Rawit Merah' => ['gram', 650],
        'Cabai Merah Besar' => ['gram', 300],
        'Tomat' => ['gram', 750],
        'Bawang Merah' => ['gram', 1000],
        'Bawang Putih' => ['gram', 800],
        'Terasi' => ['gram', 45],
        // Pelengkap soto dan bakso.
        'Seledri' => ['ikat', 3],
        'Kerupuk Udang' => ['gram', 200],
        // Saus nasi goreng.
        'Saus Tiram' => ['gram', 130],
        'Saus Raja Rasa' => ['ml', 150],
        'Angciu' => ['ml', 150],
        'Saus Cabai' => ['gram', 200],
    ];

    // Menu: 'Nama' => [kategori, harga jual, resep ['Nama Bahan' => jumlah per porsi]].
    // Kategori memakai nilai kolom menu.kategori: 'utama' atau 'tambahan'.
    // Takaran sudah dibulatkan ke bawah dengan sengaja oleh pemilik warung; jangan dibulatkan ulang.
    // Takaran sambal di keempat menu lalapan dihitung dari hasil jadi 300 porsi per kali masak.
    // Takaran bawang di soto dan bakso adalah jumlah dari sambal, kuah, dan bawang goreng. Dihitung dari porsi
    // hasil jadi: sambal soto-bakso 110 porsi, kuah 55 porsi, bawang merah goreng 55 porsi, bawang putih goreng
    // 46 porsi, seledri 17 porsi per ikat, kerupuk 125 porsi per kg.
    // Kuah soto memakai bawang merah 200 g dan bawang putih 200 g per 55 porsi.
    // Saus nasi goreng (saus tiram, saus raja rasa, angciu, saus cabai) memakai takaran per porsi dari pemilik warung.
    // Takaran ini masih perkiraan dan dikoreksi setelah sistem berjalan.
    private const MENU = [
        'Lalapan Ayam' => ['utama', 15000, [
            'Ayam' => 0.2, 'Minyak Goreng' => 0.043, 'Timun' => 0.028, 'Kol' => 0.025, 'Kemangi' => 0.015, 'Kacang Panjang' => 0.025,
            'Cabai Rawit Merah' => 5, 'Cabai Merah Besar' => 3.333, 'Tomat' => 8.333,
            'Bawang Merah' => 3.333, 'Bawang Putih' => 1.666, 'Terasi' => 0.5,
        ]],
        'Lalapan Lele' => ['utama', 11000, [
            'Lele' => 0.166, 'Minyak Goreng' => 0.043, 'Timun' => 0.028, 'Kol' => 0.025, 'Kemangi' => 0.015, 'Kacang Panjang' => 0.025,
            'Cabai Rawit Merah' => 5, 'Cabai Merah Besar' => 3.333, 'Tomat' => 8.333,
            'Bawang Merah' => 3.333, 'Bawang Putih' => 1.666, 'Terasi' => 0.5,
        ]],
        'Lalapan Ikan Laut' => ['utama', 20000, [
            'Ikan Laut' => 0.25, 'Minyak Goreng' => 0.043, 'Timun' => 0.028, 'Kol' => 0.025, 'Kemangi' => 0.015, 'Kacang Panjang' => 0.025,
            'Cabai Rawit Merah' => 5, 'Cabai Merah Besar' => 3.333, 'Tomat' => 8.333,
            'Bawang Merah' => 3.333, 'Bawang Putih' => 1.666, 'Terasi' => 0.5,
        ]],
        'Lalapan Bebek' => ['utama', 30000, [
            'Bebek' => 0.25, 'Minyak Goreng' => 0.043, 'Timun' => 0.028, 'Kol' => 0.025, 'Kemangi' => 0.015, 'Kacang Panjang' => 0.025,
            'Cabai Rawit Merah' => 5, 'Cabai Merah Besar' => 3.333, 'Tomat' => 8.333,
            'Bawang Merah' => 3.333, 'Bawang Putih' => 1.666, 'Terasi' => 0.5,
        ]],
        'Nasi Goreng' => ['utama', 13000, [
            'Beras' => 0.1, 'Telur' => 1, 'Kol' => 0.04, 'Sawi Hijau' => 0.035, 'Minyak Goreng' => 0.015, 'Margarin' => 0.01,
            'Bawang Merah' => 10, 'Bawang Putih' => 5,
            'Saus Tiram' => 8, 'Saus Raja Rasa' => 5, 'Angciu' => 5, 'Saus Cabai' => 15,
        ]],
        'Soto Ayam' => ['utama', 13000, [
            'Ayam Soto' => 0.076, 'Bihun' => 0.083, 'Kol' => 0.033,
            'Cabai Rawit Merah' => 3.363, 'Bawang Putih' => 15.323, 'Bawang Merah' => 3.636,
            'Seledri' => 0.058, 'Kerupuk Udang' => 8,
        ]],
        'Bakso Sapi' => ['utama', 13000, [
            'Adonan Bakso' => 47.619, 'Bihun' => 0.083, 'Kol' => 0.033,
            'Cabai Rawit Merah' => 3.363, 'Bawang Putih' => 5.363, 'Bawang Merah' => 18.181,
            'Seledri' => 0.058,
        ]],
        'Nasi Putih' => ['tambahan', 5000, [
            'Beras' => 0.125,
        ]],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            // 1. Bahan baku. Hasilnya peta nama -> id untuk menyusun resep.
            $idBahan = [];
            foreach (self::BAHAN as $nama => [$satuan, $stokMinimum]) {
                $bahan = $this->cariSatu(BahanBaku::class, $nama, 'Bahan baku');

                if ($bahan) {
                    // Satuan tidak boleh diganti jika bahan sudah punya riwayat barang masuk.
                    if ($bahan->satuan !== $satuan && $bahan->barangMasuk()->exists()) {
                        throw new RuntimeException("Bahan baku {$nama} sudah punya riwayat barang masuk dengan satuan "
                            . "{$bahan->satuan}, sedangkan daftar memakai {$satuan}. Tidak ada yang diubah.");
                    }
                    // Hanya satuan dan stok minimum. Stok dan harga rata-rata tidak disentuh.
                    $bahan->update(['satuan' => $satuan, 'stok_minimum' => $stokMinimum]);
                } else {
                    $bahan = BahanBaku::create([
                        'nama' => $nama,
                        'satuan' => $satuan,
                        'stok_minimum' => $stokMinimum,
                        'stok' => 0,
                        'harga_rata_rata' => 0,
                    ]);
                }

                $idBahan[$nama] = $bahan->id;
            }

            // 2. Menu dan resepnya.
            foreach (self::MENU as $nama => [$kategori, $hargaJual, $resep]) {
                $menu = $this->cariSatu(Menu::class, $nama, 'Menu');

                if ($menu) {
                    $menu->update(['kategori' => $kategori, 'harga_jual' => $hargaJual]);
                } else {
                    $menu = Menu::create(['nama' => $nama, 'kategori' => $kategori, 'harga_jual' => $hargaJual]);
                }

                // sync(): resep menu ini menjadi persis daftar di atas. Bahan yang tidak ada di daftar
                // dilepas dari resep menu ini (bahannya sendiri tidak dihapus).
                $isiResep = [];
                foreach ($resep as $namaBahan => $jumlah) {
                    $isiResep[$idBahan[$namaBahan]] = ['jumlah' => $jumlah];
                }
                $menu->bahanBaku()->sync($isiResep);
            }
        });

        $this->tampilkanDiLuarDaftar();
    }

    // Mencari satu baris berdasarkan nama. Jika ada lebih dari satu baris dengan nama yang sama,
    // seeder berhenti supaya tidak mengubah baris yang salah.
    private function cariSatu(string $model, string $nama, string $jenis): ?object
    {
        $hasil = $model::where('nama', $nama)->get();

        if ($hasil->count() > 1) {
            throw new RuntimeException("{$jenis} bernama {$nama} ada {$hasil->count()} baris. Rapikan dulu, tidak ada yang diubah.");
        }

        return $hasil->first();
    }

    // Menampilkan bahan dan menu di basis data yang tidak ada di daftar seeder, beserta pemakaiannya.
    // Tidak ada yang dihapus: keputusan ada di pemilik.
    private function tampilkanDiLuarDaftar(): void
    {
        if (! $this->command) {
            return;
        }

        $bahanLain = BahanBaku::whereNotIn('nama', array_keys(self::BAHAN))->orderBy('nama')->get();
        $menuLain = Menu::whereNotIn('nama', array_keys(self::MENU))->orderBy('nama')->get();

        if ($bahanLain->isEmpty() && $menuLain->isEmpty()) {
            $this->command->info('Semua bahan baku dan menu di basis data ada di daftar seeder.');

            return;
        }

        $yaTidak = fn (bool $nilai) => $nilai ? 'ya' : 'tidak';

        if ($bahanLain->isNotEmpty()) {
            $this->command->warn('Bahan baku di basis data yang tidak ada di daftar (tidak dihapus):');
            $this->command->table(
                ['id', 'Nama', 'Satuan', 'Dipakai di resep', 'Ada barang masuk', 'Pernah terpakai di transaksi'],
                $bahanLain->map(fn ($bahan) => [
                    $bahan->id, $bahan->nama, $bahan->satuan,
                    $yaTidak($bahan->menu()->exists()),
                    $yaTidak($bahan->barangMasuk()->exists()),
                    $yaTidak($bahan->pemakaianBahan()->exists()),
                ])->all()
            );
        }

        if ($menuLain->isNotEmpty()) {
            $this->command->warn('Menu di basis data yang tidak ada di daftar (tidak dihapus):');
            $this->command->table(
                ['id', 'Nama', 'Kategori', 'Dijual', 'Punya resep', 'Pernah terjual'],
                $menuLain->map(fn ($menu) => [
                    $menu->id, $menu->nama, $menu->kategori,
                    $yaTidak((bool) $menu->dijual),
                    $yaTidak($menu->bahanBaku()->exists()),
                    $yaTidak($menu->detailTransaksi()->exists()),
                ])->all()
            );
        }
    }
}
