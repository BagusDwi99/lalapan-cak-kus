<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Model untuk tabel pemakaian_bahan: jumlah bahan baku yang benar-benar dipotong dari stok
// untuk satu baris detail_transaksi, disimpan saat transaksi terjadi.
// Menjadi sumber data pemakaian harian untuk peramalan (BahanBaku::getPemakaianHarian),
// sehingga perubahan resep di kemudian hari tidak mengubah riwayat.
class PemakaianBahan extends Model
{
    protected $table = 'pemakaian_bahan';

    protected $fillable = [
        'detail_transaksi_id',
        'bahan_baku_id',
        'jumlah',
    ];

    protected $casts = [
        'jumlah' => 'decimal:3',
    ];

    // Pemakaian ini milik satu baris detail transaksi.
    public function detailTransaksi(): BelongsTo
    {
        return $this->belongsTo(DetailTransaksi::class);
    }

    // Pemakaian ini untuk satu bahan baku.
    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class);
    }
}
