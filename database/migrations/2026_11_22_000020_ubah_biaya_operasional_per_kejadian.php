<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Biaya operasional dicatat per kejadian bayar, bukan lagi satu baris per nama per bulan.
// - jenis: bulanan (sewa, listrik, air, gaji), gas (dibeli berkali-kali), tak_terduga (sapu, perbaikan kompor).
// - jumlah_tabung: banyaknya tabung, hanya untuk jenis gas.
// - periode (selalu tanggal 1) diganti nama menjadi tanggal (tanggal bayar sebenarnya).
// Indeks unik (nama, periode) dari migration 000019 dilepas, karena gas dan biaya tak terduga
// boleh dicatat berkali-kali, bahkan di hari yang sama. Tidak ada indeks unik pengganti:
// aturan "biaya bulanan: satu nama sekali dalam sebulan" dijaga di BiayaOperasionalRequest.
return new class extends Migration
{
    public function up(): void
    {
        // 1. Lepas indeks unik lama DULU, selagi kolomnya masih bernama periode.
        Schema::table('biaya_operasional', function (Blueprint $table) {
            $table->dropUnique(['nama', 'periode']);
        });

        // 2. Kolom baru.
        Schema::table('biaya_operasional', function (Blueprint $table) {
            $table->enum('jenis', ['bulanan', 'gas', 'tak_terduga'])->default('bulanan')->after('nama');
            $table->unsignedTinyInteger('jumlah_tabung')->nullable()->after('jumlah');
        });

        // 3. Baru sesudah itu periode diganti nama menjadi tanggal.
        Schema::table('biaya_operasional', function (Blueprint $table) {
            $table->renameColumn('periode', 'tanggal');
        });

        // 4. Data lama: nama berawalan "Gas" menjadi jenis gas. Jumlah tabungnya tidak diketahui,
        //    jadi dibiarkan kosong (tidak dikarang). Baris lain tetap bulanan (nilai bawaan).
        DB::table('biaya_operasional')->where('nama', 'like', 'Gas%')->update(['jenis' => 'gas']);
    }

    // Mengembalikan seperti semula: kolom jenis dan jumlah_tabung dihapus, tanggal kembali menjadi
    // periode (tanggal 1 bulan itu), dan indeks unik (nama, periode) dipasang lagi.
    // Jika sudah ada nama yang tercatat lebih dari sekali dalam satu bulan (misalnya gas dua kali),
    // aturan lama tidak bisa dipenuhi: down() berhenti dengan pesan, tidak ada yang diubah.
    public function down(): void
    {
        $ganda = DB::table('biaya_operasional')->get(['nama', 'tanggal'])
            ->groupBy(fn ($baris) => mb_strtolower($baris->nama) . '|' . substr($baris->tanggal, 0, 7))
            ->filter(fn ($kelompok) => $kelompok->count() > 1)
            ->count();
        if ($ganda > 0) {
            throw new RuntimeException("Ada {$ganda} nama biaya yang tercatat lebih dari sekali dalam satu bulan. Gabungkan dulu sebelum rollback.");
        }

        // Periode lama selalu tanggal 1 bulan itu.
        foreach (DB::table('biaya_operasional')->get(['id', 'tanggal']) as $baris) {
            DB::table('biaya_operasional')->where('id', $baris->id)->update(['tanggal' => substr($baris->tanggal, 0, 7) . '-01']);
        }

        Schema::table('biaya_operasional', function (Blueprint $table) {
            $table->renameColumn('tanggal', 'periode');
        });

        Schema::table('biaya_operasional', function (Blueprint $table) {
            $table->dropColumn(['jenis', 'jumlah_tabung']);
        });

        Schema::table('biaya_operasional', function (Blueprint $table) {
            $table->unique(['nama', 'periode']);
        });
    }
};
