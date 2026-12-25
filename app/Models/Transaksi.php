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
     * Ringkasan pesanan untuk daftar riwayat, contoh "Ayam Goreng ×2, Bakso Sapi ×1".
     * Jika lebih dari $batas menu, hanya $batas pertama yang ditulis lalu "+N menu lain".
     * Relasi detailTransaksi.menu sebaiknya sudah dimuat (with) supaya tidak query berulang.
     */
    public function ringkasanPesanan(int $batas = 3): string
    {
        $daftar = $this->detailTransaksi->map(fn ($detail) => $detail->menu->nama . ' ×' . $detail->jumlah);
        $teks = $daftar->take($batas)->implode(', ');
        $sisa = $daftar->count() - $batas;

        return $sisa > 0 ? $teks . ' +' . $sisa . ' menu lain' : $teks;
    }

    /**
     * Jam pencatatan untuk tampilan (jam asli dari created_at, WITA).
     * Jika tanggal kalender created_at berbeda dari tanggal transaksi (hari usaha), tanggal kalendernya
     * ikut ditulis, supaya jelas transaksi itu dicatat lewat tengah malam.
     * Contoh transaksi tanggal 10: dicatat 23.45 tanggal 10 -> "23:45"; dicatat 00.30 tanggal 11 -> "11/12 00:30".
     * $formatJam: 'H:i' untuk daftar, 'H:i:s' untuk halaman rincian. $pakaiPukul: "pukul 23:45" untuk kalimat.
     * Formatnya ada di teksWaktuCatat() (app/helpers.php), sama dengan jam tutup buku.
     */
    public function teksWaktu(string $formatJam = 'H:i', bool $pakaiPukul = false): string
    {
        return teksWaktuCatat($this->created_at, $this->tanggal, $formatJam, $pakaiPukul);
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
