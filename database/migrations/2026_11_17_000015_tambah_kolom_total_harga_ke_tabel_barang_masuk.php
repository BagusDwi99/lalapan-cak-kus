<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Menambah kolom total_harga ke barang_masuk.
// Nota pasar berisi HARGA TOTAL per bahan (contoh: ikan 10 ekor Rp189.000), bukan harga per satuan.
// total_harga menyimpan angka dari nota apa adanya; harga_beli (per satuan) tetap disimpan,
// dihitung dari total_harga / jumlah, untuk tampilan dan kecocokan dengan data lama.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang_masuk', function (Blueprint $table) {
            $table->decimal('total_harga', 14, 2)->nullable()->after('harga_beli');
        });

        // Data lama dicatat per satuan, jadi total harganya = jumlah x harga beli.
        DB::table('barang_masuk')->update(['total_harga' => DB::raw('ROUND(jumlah * harga_beli, 2)')]);
    }

    public function down(): void
    {
        Schema::table('barang_masuk', function (Blueprint $table) {
            $table->dropColumn('total_harga');
        });
    }
};
