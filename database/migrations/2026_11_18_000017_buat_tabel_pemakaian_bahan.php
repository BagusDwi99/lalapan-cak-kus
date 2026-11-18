<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Tabel ke-11: pemakaian_bahan.
// Mencatat berapa banyak tiap bahan baku yang BENAR-BENAR dipotong dari stok untuk satu baris
// detail_transaksi, disimpan saat transaksi terjadi (prinsipnya sama dengan kolom hpp).
// Akibatnya, mengubah resep menu di kemudian hari tidak mengubah riwayat pemakaian,
// sehingga data peramalan (SMA, WMA, MAPE) tetap sama.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemakaian_bahan', function (Blueprint $table) {
            $table->id();
            // Ikut terhapus jika baris detailnya terhapus (pemakaian adalah bagian dari detail itu).
            $table->foreignId('detail_transaksi_id')->constrained('detail_transaksi')->cascadeOnDelete();
            // Bahan yang punya riwayat pemakaian tidak boleh dihapus.
            $table->foreignId('bahan_baku_id')->constrained('bahan_baku')->restrictOnDelete();
            // Presisi sama dengan kolom stok di bahan_baku: decimal(10,3).
            $table->decimal('jumlah', 10, 3);
            $table->timestamps();

            // Index untuk pencarian per bahan (peramalan) dan per detail.
            $table->index('bahan_baku_id');
            $table->index('detail_transaksi_id');
        });

        // Isi data lama: setiap detail_transaksi yang sudah ada mendapat baris pemakaian
        // = jumlah porsi x resep yang berlaku SAAT MIGRATION INI DIJALANKAN (resep lama tidak tersimpan).
        // Waktu pencatatan disamakan dengan waktu detail transaksinya.
        DB::table('pemakaian_bahan')->insertUsing(
            ['detail_transaksi_id', 'bahan_baku_id', 'jumlah', 'created_at', 'updated_at'],
            DB::table('detail_transaksi')
                ->join('menu_bahan_baku', 'menu_bahan_baku.menu_id', '=', 'detail_transaksi.menu_id')
                ->select([
                    'detail_transaksi.id',
                    'menu_bahan_baku.bahan_baku_id',
                    DB::raw('detail_transaksi.jumlah * menu_bahan_baku.jumlah'),
                    'detail_transaksi.created_at',
                    'detail_transaksi.created_at',
                ])
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('pemakaian_bahan');
    }
};
