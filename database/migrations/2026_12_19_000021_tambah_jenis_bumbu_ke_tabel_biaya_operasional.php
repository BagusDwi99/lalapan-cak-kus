<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Jenis biaya baru: bumbu (bumbu dan pelengkap yang dibeli hampir setiap hari, misalnya rempah, kaldu, saos).
// Hanya daftar nilai kolom jenis yang bertambah. Sifat lain tetap: wajib terisi, nilai bawaan "bulanan".
// change() berjalan di MySQL (enum) dan di SQLite untuk feature test (varchar dengan pemeriksaan nilai).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biaya_operasional', function (Blueprint $table) {
            $table->enum('jenis', ['bulanan', 'gas', 'tak_terduga', 'bumbu'])->default('bulanan')->change();
        });
    }

    // Mengembalikan daftar nilai lama. Jika masih ada biaya berjenis bumbu, nilainya tidak punya tempat
    // di daftar lama: down() berhenti dengan pesan, tidak ada yang diubah.
    public function down(): void
    {
        $bumbu = DB::table('biaya_operasional')->where('jenis', 'bumbu')->count();
        if ($bumbu > 0) {
            throw new RuntimeException("Ada {$bumbu} biaya berjenis bumbu. Hapus atau catat ulang dengan jenis lain dulu sebelum rollback.");
        }

        Schema::table('biaya_operasional', function (Blueprint $table) {
            $table->enum('jenis', ['bulanan', 'gas', 'tak_terduga'])->default('bulanan')->change();
        });
    }
};
