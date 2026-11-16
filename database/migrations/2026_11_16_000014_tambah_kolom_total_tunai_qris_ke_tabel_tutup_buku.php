<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Menambah rincian penjualan per cara bayar ke tabel tutup_buku.
//   total_tunai + total_qris = total_penjualan
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tutup_buku', function (Blueprint $table) {
            $table->decimal('total_tunai', 14, 2)->default(0)->after('total_penjualan');
            $table->decimal('total_qris', 14, 2)->default(0)->after('total_tunai');
        });

        // Tutup buku yang sudah ada dibuat sebelum ada QRIS, jadi seluruh transaksinya tunai.
        // Total tunainya diisi sama dengan total penjualan supaya tetap cocok.
        DB::table('tutup_buku')->update(['total_tunai' => DB::raw('total_penjualan')]);
    }

    public function down(): void
    {
        Schema::table('tutup_buku', function (Blueprint $table) {
            $table->dropColumn(['total_tunai', 'total_qris']);
        });
    }
};
