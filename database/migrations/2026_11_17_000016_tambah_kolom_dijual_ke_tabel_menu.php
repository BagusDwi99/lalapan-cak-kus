<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Menambah status jual pada tabel menu.
// Menu yang pernah terjual tidak boleh dihapus (riwayat harus utuh), jadi untuk berhenti menjual
// menu, statusnya diubah menjadi tidak dijual. Menu tidak dijual tidak tampil di halaman Kasir.
// Bawaan true: semua menu yang sudah ada tetap dijual seperti sebelumnya.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu', function (Blueprint $table) {
            $table->boolean('dijual')->default(true)->after('harga_jual');
        });
    }

    public function down(): void
    {
        Schema::table('menu', function (Blueprint $table) {
            $table->dropColumn('dijual');
        });
    }
};
