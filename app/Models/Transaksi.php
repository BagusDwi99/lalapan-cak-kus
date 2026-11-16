<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Model untuk tabel transaksi (satu nota penjualan).
class Transaksi extends Model
{
    protected $table = 'transaksi';

    protected $fillable = [
        'tanggal',
        'total',
        'metode_pembayaran', // 'tunai' atau 'qris' (QRIS hanya dicatat, tidak terhubung ke layanan pembayaran)
        'uang_diterima',     // hanya untuk tunai; QRIS bernilai null
        'user_id',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'total' => 'decimal:2',
        'uang_diterima' => 'decimal:2',
    ];

    // Transaksi ini dicatat oleh satu user (kasir).
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Satu transaksi berisi banyak baris detail.
    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class);
    }

    /**
     * Kembalian untuk pembayaran tunai: uang diterima - total.
     * Tidak disimpan di basis data karena selalu bisa dihitung dari dua kolom ini.
     *
     * Hasil null jika dibayar QRIS, atau transaksi lama yang uang diterimanya tidak dicatat.
     */
    public function hitungKembalian(): ?float
    {
        if ($this->metode_pembayaran !== 'tunai' || $this->uang_diterima === null) {
            return null;
        }

        return round((float) $this->uang_diterima - (float) $this->total, 2);
    }
}
