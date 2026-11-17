<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Model untuk tabel barang_masuk (pembelian bahan baku).
class BarangMasuk extends Model
{
    protected $table = 'barang_masuk';

    // Batas peringatan harga di formulir barang masuk: harga per satuan dianggap "jauh berbeda" jika
    // lebih dari 1,5 kali atau kurang dari separuh harga beli terakhir. Hanya peringatan, tidak memblokir.
    public const BATAS_HARGA_ATAS = 1.5;
    public const BATAS_HARGA_BAWAH = 0.5;

    protected $fillable = [
        'bahan_baku_id',
        'tanggal',
        'jumlah',
        'harga_beli',       // harga per satuan = total_harga / jumlah (untuk tampilan)
        'total_harga',      // harga total dari nota, apa adanya
        'harga_rata_rata_setelah',
    ];

    // 'date' membuat tanggal terbaca sebagai objek tanggal (Carbon),
    // jadi bisa diformat, misalnya $barangMasuk->tanggal->format('d-m-Y').
    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'decimal:3',
        'harga_beli' => 'decimal:2',
        'total_harga' => 'decimal:2',
        // Harga rata-rata bahan baku tepat setelah barang masuk ini dicatat.
        'harga_rata_rata_setelah' => 'decimal:2',
    ];

    // Harga per satuan dari nota: total harga / jumlah, dibulatkan 2 angka di belakang koma.
    // Contoh: minyak 3 liter Rp100.000 -> 33.333,33 per liter.
    public static function hitungHargaPerSatuan(float $totalHarga, float $jumlah): float
    {
        return round($totalHarga / $jumlah, 2);
    }

    // true jika harga per satuan jauh berbeda dari harga beli terakhir (lihat batas di atas).
    // Bahan yang belum pernah dibeli (harga terakhir kosong) tidak diberi peringatan.
    public static function hargaJauhBerbeda(float $hargaPerSatuan, ?float $hargaTerakhir): bool
    {
        if (! $hargaTerakhir) {
            return false;
        }

        return $hargaPerSatuan > $hargaTerakhir * self::BATAS_HARGA_ATAS
            || $hargaPerSatuan < $hargaTerakhir * self::BATAS_HARGA_BAWAH;
    }

    // Catatan barang masuk ini milik satu bahan baku.
    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class);
    }
}
