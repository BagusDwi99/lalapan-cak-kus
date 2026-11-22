<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Perapian struktur dua tabel:
// 1. barang_masuk: total_harga dan harga_rata_rata_setelah menjadi NOT NULL (wajib terisi).
//    Dulu dibuat nullable karena ditambahkan belakangan ke tabel yang sudah berisi data.
//    Sekarang semua baris sudah terisi, dan pencatatan barang masuk selalu mengisi keduanya.
// 2. biaya_operasional: indeks unik (nama, periode), supaya satu nama biaya hanya satu baris per bulan
//    juga dijaga oleh basis data, bukan hanya oleh controller. Indeks ini mengikuti collation tabel
//    (utf8mb4_unicode_ci), jadi "Listrik" dan "listrik" di bulan yang sama dianggap nama yang sama,
//    sama dengan pemeriksaan di BiayaOperasionalController.
return new class extends Migration
{
    public function up(): void
    {
        // Pemeriksaan ulang sebelum mengubah apa pun. Jika datanya belum memenuhi syarat,
        // migration berhenti dengan pesan yang jelas dan tidak ada yang berubah.
        $barisKosong = DB::table('barang_masuk')
            ->whereNull('total_harga')
            ->orWhereNull('harga_rata_rata_setelah')
            ->count();
        if ($barisKosong > 0) {
            throw new RuntimeException("Ada {$barisKosong} baris barang_masuk dengan total_harga atau harga_rata_rata_setelah kosong. Lengkapi dulu sebelum menjalankan migration ini.");
        }

        $namaGanda = DB::table('biaya_operasional')
            ->select('nama', 'periode')
            ->groupBy('nama', 'periode')
            ->havingRaw('COUNT(*) > 1')
            ->count();
        if ($namaGanda > 0) {
            throw new RuntimeException("Ada {$namaGanda} pasangan nama dan periode ganda di biaya_operasional. Gabungkan dulu sebelum menjalankan migration ini.");
        }

        // Tipe dan ukuran kolom tetap sama, hanya tidak boleh kosong lagi.
        Schema::table('barang_masuk', function (Blueprint $table) {
            $table->decimal('total_harga', 14, 2)->nullable(false)->change();
            $table->decimal('harga_rata_rata_setelah', 12, 2)->nullable(false)->change();
        });

        Schema::table('biaya_operasional', function (Blueprint $table) {
            $table->unique(['nama', 'periode']);
        });
    }

    // Mengembalikan seperti semula: indeks unik dihapus, kedua kolom boleh kosong lagi.
    public function down(): void
    {
        Schema::table('biaya_operasional', function (Blueprint $table) {
            $table->dropUnique(['nama', 'periode']);
        });

        Schema::table('barang_masuk', function (Blueprint $table) {
            $table->decimal('total_harga', 14, 2)->nullable()->change();
            $table->decimal('harga_rata_rata_setelah', 12, 2)->nullable()->change();
        });
    }
};
