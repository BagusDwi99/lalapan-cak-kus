<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Model untuk tabel tutup_buku (rekap penjualan dan laba per hari).
// Tidak punya relasi karena tabel ini tidak merujuk dan tidak dirujuk tabel lain.
class TutupBuku extends Model
{
    protected $table = 'tutup_buku';

    protected $fillable = [
        'tanggal',
        'total_penjualan',
        'total_tunai', // total_tunai + total_qris = total_penjualan
        'total_qris',
        'total_laba',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'total_penjualan' => 'decimal:2',
        'total_tunai' => 'decimal:2',
        'total_qris' => 'decimal:2',
        'total_laba' => 'decimal:2',
    ];

    /**
     * Jam tutup buku untuk tampilan (jam asli dari created_at), aturannya sama dengan jam transaksi:
     * tutup buku tanggal 10 yang ditekan pukul 01.00 tanggal 11 ditulis "11/12 01:00",
     * yang ditekan pukul 23.00 tanggal 10 ditulis "23:00" (dengan $pakaiPukul: "pukul 23:00").
     * Formatnya ada di teksWaktuCatat() (app/helpers.php).
     */
    public function teksWaktu(bool $pakaiPukul = false): string
    {
        return teksWaktuCatat($this->created_at, $this->tanggal, 'H:i', $pakaiPukul);
    }
}
