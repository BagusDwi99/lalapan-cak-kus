<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

// Model untuk tabel biaya_operasional (biaya bulanan seperti listrik dan gas).
// Tidak punya relasi karena tabel ini tidak merujuk dan tidak dirujuk tabel lain.
class BiayaOperasional extends Model
{
    protected $table = 'biaya_operasional';

    protected $fillable = [
        'nama',
        'jumlah',
        'periode',
    ];

    protected $casts = [
        'jumlah' => 'decimal:2',
        'periode' => 'date',
    ];

    // Nama bulan dan tahun dalam bahasa Indonesia untuk tampilan, contoh: 2026-11-01 -> "November 2026".
    public static function namaBulan(Carbon $periode): string
    {
        return $periode->locale('id')->translatedFormat('F Y');
    }
}
