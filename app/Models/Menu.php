<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Model untuk tabel menu.
class Menu extends Model
{
    protected $table = 'menu';

    protected $fillable = [
        'nama',
        'kategori', // 'utama' atau 'tambahan' (topping)
        'harga_jual',
        'dijual', // true = tampil di halaman Kasir; false = sudah berhenti dijual
    ];

    protected $casts = [
        'harga_jual' => 'decimal:2',
        'dijual' => 'boolean',
    ];

    // Scope: hanya menu yang masih dijual (untuk halaman Kasir). Cara pakai: Menu::dijual()->get()
    // Riwayat transaksi, laporan, dan laba rugi TIDAK memakai scope ini, supaya menu lama tetap tampil.
    public function scopeDijual(Builder $query): void
    {
        $query->where('dijual', true);
    }

    // Scope: hanya menu utama. Cara pakai: Menu::utama()->get()
    public function scopeUtama(Builder $query): void
    {
        $query->where('kategori', 'utama');
    }

    // Scope: hanya menu tambahan (topping). Cara pakai: Menu::tambahan()->get()
    public function scopeTambahan(Builder $query): void
    {
        $query->where('kategori', 'tambahan');
    }

    // Satu menu memakai banyak bahan baku (resep).
    // withPivot('jumlah') supaya jumlah pemakaian per porsi ikut terbaca,
    // contoh: $menu->bahanBaku->first()->pivot->jumlah
    public function bahanBaku(): BelongsToMany
    {
        return $this->belongsToMany(BahanBaku::class, 'menu_bahan_baku')
            ->using(MenuBahanBaku::class)
            ->withPivot('jumlah')
            ->withTimestamps();
    }

    // Satu menu muncul di banyak baris detail transaksi.
    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class);
    }

    /**
     * Berapa porsi yang bisa dibuat dari stok SATU bahan resep.
     * Contoh: stok ayam 4 potong, pemakaian 1 potong per porsi -> 4 porsi.
     *
     * $bahan harus berasal dari relasi bahanBaku, supaya pivot->jumlah (pemakaian per porsi) ada.
     *
     * Stok dan pemakaian per porsi disimpan dengan 3 angka di belakang koma, jadi keduanya
     * dikali 1000 dulu supaya menjadi bilangan bulat. Pembagian bilangan bulat (intdiv)
     * otomatis membulatkan ke bawah dan terhindar dari kesalahan pecahan komputer
     * (contoh: 0,3 / 0,1 di komputer menghasilkan 2,9999..., yang akan terbaca 2 porsi).
     */
    public static function porsiDariBahan(BahanBaku $bahan): int
    {
        $stok = (int) round((float) $bahan->stok * 1000);
        $pemakaianPerPorsi = (int) round((float) $bahan->pivot->jumlah * 1000);

        // max(0, ...) supaya tidak pernah bernilai minus.
        return max(0, intdiv($stok, $pemakaianPerPorsi));
    }

    /**
     * Perkiraan porsi maksimal menu ini dari stok bahan baku saat ini.
     * Bahan yang paling cepat habis menentukan, jadi diambil nilai terkecil.
     * Contoh: ayam cukup 4 porsi, beras cukup 30 porsi -> menu cukup 4 porsi.
     *
     * Hasil null jika menu belum punya komposisi (tidak ada bahan yang membatasi).
     * Hanya perkiraan untuk tampilan kasir: satu bahan bisa dipakai banyak menu,
     * jadi pemeriksaan akhir tetap dilakukan TransaksiService saat transaksi disimpan.
     */
    public function hitungPorsiMaksimal(): ?int
    {
        if ($this->bahanBaku->isEmpty()) {
            return null;
        }

        return $this->bahanBaku->map(fn ($bahan) => self::porsiDariBahan($bahan))->min();
    }

    /**
     * Bahan pembatas: bahan yang paling cepat habis, yaitu bahan yang menentukan porsi maksimal.
     * Dipakai kartu menu di halaman Kasir ("Bebek tersisa 3 potong"). Jika dua bahan sama-sama
     * terkecil, diambil yang pertama di resep (sama dengan perhitungan di browser).
     * Hasil null jika menu belum punya komposisi.
     */
    public function bahanPembatas(): ?BahanBaku
    {
        return $this->bahanBaku->sortBy(fn ($bahan) => self::porsiDariBahan($bahan))->first();
    }

    /**
     * Menghitung HPP satu porsi menu ini dari harga rata-rata bahan bakunya.
     *
     * Rumus:
     *   HPP per porsi = jumlah (jumlah pemakaian tiap bahan x harga rata-rata bahan itu)
     *
     * Contoh Ayam Goreng: 1 potong ayam x 8.639,61 + 0,15 kg beras x 13.159,27 + ...
     *
     * $hargaRataRata (tidak wajib): daftar harga terbaru [bahan_baku_id => harga].
     * Dipakai saat transaksi penjualan, yaitu harga yang dibaca sambil dikunci (lockForUpdate),
     * supaya pasti harga paling baru. Jika tidak diisi, dipakai harga dari relasi bahanBaku.
     */
    public function hitungHppPerPorsi(?array $hargaRataRata = null): float
    {
        $hpp = 0;

        foreach ($this->bahanBaku as $bahan) {
            // Pakai harga terbaru jika diberikan, jika tidak pakai harga dari relasi.
            $harga = $hargaRataRata[$bahan->id] ?? $bahan->harga_rata_rata;

            // Jumlah pemakaian per porsi x harga rata-rata per satuan.
            $hpp += $bahan->pivot->jumlah * $harga;
        }

        return round($hpp, 2);
    }

    /**
     * Persentase untung terhadap harga jual, dibulatkan ke bilangan bulat.
     * Rumus: untung per porsi / harga jual x 100. Contoh: 2.820,74 / 15.000 x 100 = 18,8 -> 19.
     * Formulir menu menghitung hal yang sama di browser dengan pembulatan yang sama
     * (bilangan negatif dibulatkan menjauhi nol, seperti round() di PHP).
     */
    public static function hitungPersenUntung(float $untungPerPorsi, float $hargaJual): ?int
    {
        if ($hargaJual <= 0) {
            return null;
        }

        return (int) round($untungPerPorsi / $hargaJual * 100);
    }
}
