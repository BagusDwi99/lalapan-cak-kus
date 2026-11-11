<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Menambah kolom kategori ke tabel menu.
//   utama    = menu yang dijual sendiri, misalnya Bakso Sapi, Soto Ayam
//   tambahan = topping berbayar, misalnya telur atau babat
// Topping tetap disimpan sebagai menu biasa supaya komposisi bahan bakunya (menu_bahan_baku),
// HPP, pengurangan stok, dan data prediksi terhitung otomatis seperti menu lain.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu', function (Blueprint $table) {
            // Menu yang sudah ada otomatis menjadi 'utama'.
            $table->enum('kategori', ['utama', 'tambahan'])->default('utama')->after('nama');
        });
    }

    public function down(): void
    {
        Schema::table('menu', function (Blueprint $table) {
            $table->dropColumn('kategori');
        });
    }
};
