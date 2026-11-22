<?php

namespace Database\Seeders;

use App\Models\BiayaOperasional;
use Illuminate\Database\Seeder;

// Mengisi biaya operasional untuk bulan lalu dan bulan berjalan.
//
// Bulan dihitung dari tanggal seeder dijalankan, sama seperti data transaksi
// (30 hari terakhir). Jika dijalankan November 2026: bulan lalu = Oktober 2026,
// bulan berjalan = November 2026. Dengan begitu biaya selalu jatuh di bulan
// yang sama dengan data penjualannya, dan laporan laba rugi bisa didemokan.
//
// Angka di bawah adalah angka yang sudah ada sejak awal (tidak ada angka baru).
// Tanggal bayar diisi tanggal 1 bulan itu, sama dengan periode pada data lama.
// Gas tercatat sebagai satu pembelian per bulan tanpa jumlah tabung, karena rincian
// pembelian dan jumlah tabungnya belum ada datanya.
//
// TODO: Biaya Sampah, Banjar, dan Gaji Karyawan 2 belum dimasukkan. Tambahkan setelah
//       ada angka asli dari pemilik warung (jangan dikarang).
class BiayaOperasionalSeeder extends Seeder
{
    public function run(): void
    {
        // subMonthNoOverflow: mundur satu bulan tanpa "meloncat" (31 Maret -> 28/29 Februari, bukan 3 Maret).
        $bulanLalu = now()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $bulanIni = now()->startOfMonth()->toDateString();

        // Format: nama => [jenis, jumlah]. Sewa dan gaji tetap; listrik, gas, dan air sedikit berbeda tiap bulan.
        $daftarBiaya = [
            $bulanLalu => [
                'Sewa Tempat'     => ['bulanan', 2000000],
                'Listrik'         => ['bulanan', 430000],
                'Gas LPG'         => ['gas', 580000],
                'Air'             => ['bulanan', 140000],
                'Gaji Karyawan 1' => ['bulanan', 2500000],
            ],
            $bulanIni => [
                'Sewa Tempat'     => ['bulanan', 2000000],
                'Listrik'         => ['bulanan', 450000],
                'Gas LPG'         => ['gas', 600000],
                'Air'             => ['bulanan', 150000],
                'Gaji Karyawan 1' => ['bulanan', 2500000],
            ],
        ];

        foreach ($daftarBiaya as $tanggal => $biayaBulanIni) {
            foreach ($biayaBulanIni as $nama => [$jenis, $jumlah]) {
                BiayaOperasional::create([
                    'nama' => $nama,
                    'jenis' => $jenis,
                    'jumlah' => $jumlah,
                    'jumlah_tabung' => null, // hanya untuk gas; jumlah tabung belum ada datanya
                    'tanggal' => $tanggal,
                ]);
            }
        }
    }
}
