<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// Model untuk tabel biaya_operasional. Satu baris = satu kali bayar (tanggal bayar sebenarnya).
// Empat jenis biaya:
// - gas         : pembelian Gas LPG, boleh berkali-kali, dengan jumlah tabung.
// - bumbu       : bumbu dan pelengkap (rempah, kaldu, gula, saos), boleh berkali-kali, juga dengan nama yang sama.
// - bulanan     : sewa, listrik, air, gaji. Satu nama hanya dicatat sekali dalam sebulan.
// - tak_terduga : keperluan yang tidak rutin (sapu, perbaikan kompor), boleh berkali-kali.
// Tidak punya relasi karena tabel ini tidak merujuk dan tidak dirujuk tabel lain.
class BiayaOperasional extends Model
{
    protected $table = 'biaya_operasional';

    // Daftar jenis biaya: nilai di basis data => tulisan di layar. Urutannya = urutan tampil di formulir,
    // daftar biaya, dan rincian Laporan Laba Rugi. Semua bagian itu memakai daftar ini.
    public const JENIS = [
        'gas' => 'Gas',
        'bumbu' => 'Bumbu dan pelengkap',
        'bulanan' => 'Bulanan',
        'tak_terduga' => 'Tak terduga',
    ];

    // Nama biaya jenis gas selalu ini (diisi otomatis, tidak diketik pengguna).
    public const NAMA_GAS = 'Gas LPG';

    // Batas jumlah tabung gas dalam sekali beli.
    public const TABUNG_MIN = 1;
    public const TABUNG_MAKS = 20;

    protected $fillable = [
        'nama',
        'jenis',
        'jumlah',
        'jumlah_tabung',
        'tanggal',
    ];

    protected $casts = [
        'jumlah' => 'decimal:2',
        'jumlah_tabung' => 'integer',
        'tanggal' => 'date',
    ];

    // Biaya yang tanggalnya di dalam bulan tertentu (tanggal 1 sampai akhir bulan).
    // Contoh: BiayaOperasional::dalamBulan(Carbon::parse('2026-11-15'))->get()
    // whereDate: yang dibandingkan hanya bagian tanggalnya (di SQLite untuk feature test, tanggal tersimpan beserta jamnya).
    public function scopeDalamBulan(Builder $query, Carbon $bulan): Builder
    {
        return $query
            ->whereDate('tanggal', '>=', $bulan->copy()->startOfMonth()->toDateString())
            ->whereDate('tanggal', '<=', $bulan->copy()->endOfMonth()->toDateString());
    }

    // Teks jumlah tabung untuk sekumpulan pembelian gas (dipakai halaman Tambah, daftar, dan Laba Rugi):
    // - semua pembelian tanpa jumlah tabung : "belum dicatat"
    // - sebagian tanpa jumlah tabung        : "4 tabung + 1 pembelian belum dicatat"
    // - semua tercatat                       : "4 tabung"
    // Pembelian lama tanpa jumlah tabung tidak dihitung sebagai 0, supaya totalnya tidak menyesatkan.
    public static function teksTabung(Collection $pembelianGas): string
    {
        $tanpaTabung = $pembelianGas->filter(fn ($biaya) => ! $biaya->jumlah_tabung)->count();
        $totalTabung = $pembelianGas->sum('jumlah_tabung');

        if ($tanpaTabung === $pembelianGas->count()) {
            return 'belum dicatat';
        }
        if ($tanpaTabung > 0) {
            return "{$totalTabung} tabung + {$tanpaTabung} pembelian belum dicatat";
        }

        return "{$totalTabung} tabung";
    }

    // Nama bulan dan tahun dalam bahasa Indonesia untuk tampilan, contoh: 2026-11-01 -> "November 2026".
    public static function namaBulan(Carbon $periode): string
    {
        return $periode->locale('id')->translatedFormat('F Y');
    }
}
