<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Menambah cara pembayaran ke tabel transaksi.
//   metode_pembayaran = 'tunai' atau 'qris'. Transaksi lama otomatis bernilai 'tunai'.
//   uang_diterima     = uang yang diserahkan pembeli (hanya untuk tunai; QRIS bernilai null).
//
// Kembalian TIDAK disimpan karena selalu bisa dihitung dari uang_diterima - total.
// Menyimpan nilai yang bisa dihitung berisiko tidak cocok jika salah satunya berubah.
//
// QRIS di warung ini statis (akrilik di meja). Sistem hanya MENCATAT cara bayar,
// tidak terhubung ke layanan pembayaran apa pun.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->enum('metode_pembayaran', ['tunai', 'qris'])->default('tunai')->after('total');
            $table->decimal('uang_diterima', 12, 2)->nullable()->after('metode_pembayaran');
        });
    }

    public function down(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropColumn(['metode_pembayaran', 'uang_diterima']);
        });
    }
};
