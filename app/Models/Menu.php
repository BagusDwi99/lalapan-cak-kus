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

    // ===================== Versi resep dan perbandingan resep =====================
    // Dipakai fitur "Ubah juga di menu lain?" di halaman Ubah Menu. Aturan di sini adalah ACUAN UTAMA:
    // JavaScript di formulir hanya menirunya untuk menampilkan panel, dan MenuController::update()
    // memakai fungsi-fungsi ini untuk memutuskan apa yang benar-benar disimpan.
    // Resep ditulis sebagai peta [bahan_baku_id => jumlah per porsi].

    /**
     * Jumlah per porsi sebagai teks 3 desimal dengan titik, dihitung dari NILAI angkanya,
     * bukan dari teks yang dikembalikan basis data. Contoh: 0.015, "0.015", "0.0150" -> "0.015".
     * Dengan begitu hasilnya sama di MySQL (mengembalikan "0.015") dan SQLite (bisa "0.015" atau 0.015),
     * dan 0,020 dianggap sama dengan 0,02.
     */
    public static function teksJumlah(float|int|string $jumlah): string
    {
        return number_format((float) $jumlah, 3, '.', '');
    }

    /**
     * Versi resep: sha1 dari baris resep yang diurutkan berdasarkan bahan_baku_id,
     * masing-masing ditulis "id:jumlah" (jumlah 3 desimal) lalu digabung dengan "|".
     * Contoh: [7 => 0.04, 1 => 0.2] -> sha1("1:0.200|7:0.040"). Resep kosong tetap punya versi (sha1 dari "").
     * Versi berubah jika ada bahan yang ditambah, dihapus, atau jumlahnya diubah, jadi bisa dipakai untuk
     * mengetahui apakah resep sudah diubah dari halaman lain sejak sebuah halaman dibuka.
     */
    public static function hitungVersiResep(array $resep): string
    {
        ksort($resep);

        $bagian = [];
        foreach ($resep as $idBahan => $jumlah) {
            $bagian[] = $idBahan . ':' . self::teksJumlah($jumlah);
        }

        return sha1(implode('|', $bagian));
    }

    // Versi resep menu ini (dari relasi bahanBaku).
    public function versiResep(): string
    {
        return self::hitungVersiResep($this->petaResep());
    }

    // Resep menu ini sebagai peta [bahan_baku_id => jumlah per porsi].
    public function petaResep(): array
    {
        return $this->bahanBaku->mapWithKeys(fn ($bahan) => [$bahan->id => (float) $bahan->pivot->jumlah])->all();
    }

    /**
     * Membandingkan resep lama (di basis data) dengan resep baru (dari formulir). Jumlah dibandingkan
     * sebagai angka 3 desimal. Hasilnya tiga jenis perubahan, semua jumlah dalam teks 3 desimal:
     * - 'diubah'   => [id => ['lama' => '0.015', 'baru' => '0.020']]  bahan ada di keduanya, jumlahnya beda;
     * - 'dihapus'  => [id => '0.040']                                bahan ada di resep lama saja;
     * - 'ditambah' => [id => '0.013']                                bahan ada di resep baru saja.
     */
    public static function perubahanResep(array $lama, array $baru): array
    {
        $lama = array_map([self::class, 'teksJumlah'], $lama);
        $baru = array_map([self::class, 'teksJumlah'], $baru);
        $hasil = ['diubah' => [], 'dihapus' => [], 'ditambah' => []];

        foreach ($lama as $idBahan => $jumlahLama) {
            if (! array_key_exists($idBahan, $baru)) {
                $hasil['dihapus'][$idBahan] = $jumlahLama;
            } elseif ($baru[$idBahan] !== $jumlahLama) {
                $hasil['diubah'][$idBahan] = ['lama' => $jumlahLama, 'baru' => $baru[$idBahan]];
            }
        }
        foreach ($baru as $idBahan => $jumlahBaru) {
            if (! array_key_exists($idBahan, $lama)) {
                $hasil['ditambah'][$idBahan] = $jumlahBaru;
            }
        }

        return $hasil;
    }

    // true jika hasil perubahanResep() berisi minimal satu perubahan.
    public static function adaPerubahan(array $perubahan): bool
    {
        return $perubahan['diubah'] !== [] || $perubahan['dihapus'] !== [] || $perubahan['ditambah'] !== [];
    }

    /**
     * Perubahan mana yang cocok untuk SATU menu lain, dan resep menu itu sesudah perubahan diterapkan.
     *
     * $resepAsli  : resep menu yang sedang diubah, sebelum diubah (dari basis data)
     * $perubahan  : hasil perubahanResep($resepAsli, resep dari formulir)
     * $resepLain  : resep menu lain itu (dari basis data)
     *
     * Aturan (sama persis dengan panel di halaman Ubah Menu):
     * - DIUBAH dan DIHAPUS bahan X: cocok jika menu lain memakai X dengan jumlah yang SAMA dengan jumlah lama.
     * - DITAMBAH bahan Y: cocok jika menu lain punya minimal satu baris (bahan dan jumlah) yang sama persis
     *   dengan baris resep asli yang TIDAK ikut berubah. Jika menu lain sudah memakai Y dengan jumlah sama,
     *   perubahan ini tidak berlaku; dengan jumlah lain, tetap berlaku dan jumlahnya diganti ('diganti').
     * Hanya perubahan yang cocok yang diterapkan; baris lain di menu itu tidak disentuh.
     *
     * Hasil: ['cocok' => daftar perubahan yang berlaku, 'resep' => resep menu lain sesudahnya].
     * Setiap perubahan: ['jenis' => 'diubah'|'dihapus'|'ditambah'|'diganti', 'bahan' => id, 'lama' => ..., 'baru' => ...].
     * 'cocok' kosong berarti menu itu tidak ditawarkan. 'resep' kosong berarti menu itu akan kehilangan semua bahannya.
     */
    public static function terapkanKeMenuLain(array $resepAsli, array $perubahan, array $resepLain): array
    {
        $asli = array_map([self::class, 'teksJumlah'], $resepAsli);
        $lain = array_map([self::class, 'teksJumlah'], $resepLain);
        $hasil = $lain;
        $cocok = [];

        foreach ($perubahan['diubah'] as $idBahan => $ubah) {
            if (($lain[$idBahan] ?? null) === $ubah['lama']) {
                $hasil[$idBahan] = $ubah['baru'];
                $cocok[] = ['jenis' => 'diubah', 'bahan' => $idBahan, 'lama' => $ubah['lama'], 'baru' => $ubah['baru']];
            }
        }

        foreach ($perubahan['dihapus'] as $idBahan => $jumlahLama) {
            if (($lain[$idBahan] ?? null) === $jumlahLama) {
                unset($hasil[$idBahan]);
                $cocok[] = ['jenis' => 'dihapus', 'bahan' => $idBahan, 'lama' => $jumlahLama, 'baru' => null];
            }
        }

        if ($perubahan['ditambah'] !== []) {
            // Baris resep asli yang tidak ikut berubah (tidak diubah dan tidak dihapus).
            $tetap = array_diff_key($asli, $perubahan['diubah'], $perubahan['dihapus']);
            $punyaBarisSama = false;
            foreach ($tetap as $idBahan => $jumlah) {
                if (($lain[$idBahan] ?? null) === $jumlah) {
                    $punyaBarisSama = true;
                    break;
                }
            }

            if ($punyaBarisSama) {
                foreach ($perubahan['ditambah'] as $idBahan => $jumlahBaru) {
                    if (! array_key_exists($idBahan, $lain)) {
                        $hasil[$idBahan] = $jumlahBaru;
                        $cocok[] = ['jenis' => 'ditambah', 'bahan' => $idBahan, 'lama' => null, 'baru' => $jumlahBaru];
                    } elseif ($lain[$idBahan] !== $jumlahBaru) {
                        $hasil[$idBahan] = $jumlahBaru;
                        $cocok[] = ['jenis' => 'diganti', 'bahan' => $idBahan, 'lama' => $lain[$idBahan], 'baru' => $jumlahBaru];
                    }
                }
            }
        }

        return ['cocok' => $cocok, 'resep' => $hasil];
    }
}
