<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

// Mengisi 7 menu beserta harga jualnya.
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $daftarMenu = [
            // Menu utama: dijual sendiri.
            ['nama' => 'Ayam Goreng',      'kategori' => 'utama', 'harga_jual' => 15000],
            ['nama' => 'Lele Goreng',      'kategori' => 'utama', 'harga_jual' => 11000],
            ['nama' => 'Bebek Goreng',     'kategori' => 'utama', 'harga_jual' => 30000],
            ['nama' => 'Ikan Laut Goreng', 'kategori' => 'utama', 'harga_jual' => 20000],
            ['nama' => 'Soto Ayam',        'kategori' => 'utama', 'harga_jual' => 12000],
            ['nama' => 'Bakso Sapi',       'kategori' => 'utama', 'harga_jual' => 12000],
            ['nama' => 'Nasi Goreng',      'kategori' => 'utama', 'harga_jual' => 13000],

            // Menu tambahan (topping berbayar untuk bakso dan soto), dijual sebagai baris menu
            // tersendiri. Komposisinya ada di MenuBahanBakuSeeder.
            ['nama' => 'Bakso Telur',       'kategori' => 'tambahan', 'harga_jual' => 4000],
            ['nama' => 'Bakso Sapi Tulang', 'kategori' => 'tambahan', 'harga_jual' => 5000],
            ['nama' => 'Telur',             'kategori' => 'tambahan', 'harga_jual' => 4000],
        ];

        foreach ($daftarMenu as $menu) {
            Menu::create($menu);
        }
    }
}
