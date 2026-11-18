<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Model untuk tabel bahan_baku.
class BahanBaku extends Model
{
    // Nama tabel ditulis manual karena Laravel akan menebak "bahan_bakus" (bahasa Inggris).
    protected $table = 'bahan_baku';

    // Pilihan satuan di formulir bahan baku. Data lama yang memakai satuan lain tetap boleh dipakai.
    public const DAFTAR_SATUAN = ['kg', 'gram', 'liter', 'ml', 'potong', 'ekor', 'butir', 'buah', 'bungkus', 'ikat'];

    // Kolom yang boleh diisi lewat create() atau update().
    protected $fillable = [
        'nama',
        'satuan',
        'stok',
        'stok_minimum',
        'harga_rata_rata',
    ];

    // Mengubah tipe data saat dibaca dari basis data.
    // decimal:3 artinya angka dengan 3 digit di belakang koma.
    protected $casts = [
        'stok' => 'decimal:3',
        'stok_minimum' => 'decimal:3',
        'harga_rata_rata' => 'decimal:2',
    ];

    // Scope: hanya bahan baku yang stoknya kurang dari atau sama dengan stok minimum.
    // Cara pakai: BahanBaku::stokMenipis()->get() atau BahanBaku::stokMenipis()->count()
    public function scopeStokMenipis(Builder $query): void
    {
        // whereColumn membandingkan dua kolom di baris yang sama.
        $query->whereColumn('stok', '<=', 'stok_minimum');
    }

    // Status stok untuk penanda di daftar bahan baku:
    // 'habis' jika stok 0, 'menipis' jika 0 < stok <= stok minimum, null jika stok masih aman.
    public function statusStok(): ?string
    {
        $stok = (float) $this->stok;

        if ($stok <= 0) {
            return 'habis';
        }

        return $stok <= (float) $this->stok_minimum ? 'menipis' : null;
    }

    /**
     * Pemakaian bahan baku per hari, dari catatan pemakaian yang disimpan SAAT TRANSAKSI TERJADI
     * (transaksi -> detail_transaksi -> pemakaian_bahan). Data ini menjadi masukan peramalan.
     *
     * Pemakaian satu hari = jumlah pemakaian_bahan.jumlah untuk bahan ini dari seluruh transaksi hari itu,
     * yaitu jumlah yang benar-benar dipotong dari stok. Resep yang berlaku sekarang (menu_bahan_baku)
     * TIDAK dipakai, jadi mengubah resep tidak mengubah riwayat pemakaian maupun hasil MAPE.
     *
     * Hasil: array [tanggal => pemakaian], urut dari tanggal terlama ke terbaru,
     * contoh ['2026-10-07' => 34.5, '2026-10-08' => 33, ...].
     *
     * Dua keadaan dibedakan:
     *   - Tanggal yang ADA transaksi, tetapi tidak ada menu berbahan ini yang terjual
     *     -> muncul dengan nilai 0, karena memang pemakaiannya nol.
     *   - Tanggal yang TIDAK ADA transaksi sama sekali (warung tutup atau belum dicatat)
     *     -> tidak dimasukkan ke deret, karena tidak ada data, bukan pemakaian nol.
     */
    public static function getPemakaianHarian(int $bahanBakuId, $tanggalAwal, $tanggalAkhir): array
    {
        // Ubah masukan (teks atau objek tanggal) menjadi objek tanggal tanpa jam.
        $awal = Carbon::parse($tanggalAwal)->startOfDay();
        $akhir = Carbon::parse($tanggalAkhir)->startOfDay();

        // Rentang terbalik (awal setelah akhir) tidak punya hari sama sekali.
        if ($awal->gt($akhir)) {
            return [];
        }

        // SATU query untuk seluruh rentang, berangkat dari tabel transaksi:
        // setiap tanggal yang punya transaksi pasti muncul tepat satu kali.
        //
        // LEFT JOIN (bukan JOIN) dan syarat bahan baku diletakkan DI DALAM join,
        // bukan di WHERE. Akibatnya tanggal yang transaksinya tidak memakai bahan ini
        // tidak hilang: kolom pemakaian_bahan-nya kosong (NULL), SUM-nya kosong,
        // lalu COALESCE mengubahnya menjadi 0.
        $pemakaianPerTanggal = DB::table('transaksi')
            ->leftJoin('detail_transaksi', 'detail_transaksi.transaksi_id', '=', 'transaksi.id')
            ->leftJoin('pemakaian_bahan', function ($join) use ($bahanBakuId) {
                $join->on('pemakaian_bahan.detail_transaksi_id', '=', 'detail_transaksi.id')
                    ->where('pemakaian_bahan.bahan_baku_id', '=', $bahanBakuId);
            })
            // DATE(...) dan whereDate: yang dibandingkan hanya bagian tanggalnya. Di MySQL kolom tanggal
            // memang bertipe DATE (hasilnya sama), tetapi di SQLite (dipakai feature test) tanggal tersimpan
            // beserta jamnya, contoh "2026-11-18 00:00:00".
            ->whereDate('transaksi.tanggal', '>=', $awal->toDateString())
            ->whereDate('transaksi.tanggal', '<=', $akhir->toDateString())
            ->groupByRaw('DATE(transaksi.tanggal)')
            ->orderByRaw('DATE(transaksi.tanggal)')
            ->selectRaw('DATE(transaksi.tanggal) AS tanggal, COALESCE(SUM(pemakaian_bahan.jumlah), 0) AS pemakaian')
            ->pluck('pemakaian', 'tanggal');

        // Ubah nilai teks dari basis data menjadi angka. Urutan tanggal sudah dari query.
        $hasil = [];
        foreach ($pemakaianPerTanggal as $tanggal => $pemakaian) {
            $hasil[$tanggal] = (float) $pemakaian;
        }

        return $hasil;
    }

    /**
     * Moving average cost method: menghitung harga rata-rata baru bahan ini
     * jika menerima barang masuk. Dipanggil saat pencatatan barang masuk.
     *
     * Rumus (memakai total harga dari nota):
     *   harga rata-rata baru = (stok lama x harga rata-rata lama + total harga)
     *                          / (stok lama + jumlah masuk)
     *
     * Setara dengan rumus per satuan (jumlah masuk x harga beli = total harga), tetapi memakai angka
     * nota apa adanya, jadi tanpa selisih pembulatan harga per satuan (contoh: 100.000 / 3 liter).
     *
     * Contoh: stok 10 kg harga rata-rata 12.000, lalu masuk 10 kg dengan total Rp140.000.
     *   (10 x 12.000 + 140.000) / 20 = 13.000
     */
    public function hitungHargaRataRataBaru(float $jumlahMasuk, float $totalHarga): float
    {
        $stokLama = (float) $this->stok;
        $hargaRataRataLama = (float) $this->harga_rata_rata;

        // Jika stok lama kosong, harga rata-rata baru = harga per satuan pembelian ini.
        if ($stokLama <= 0) {
            return round($totalHarga / $jumlahMasuk, 2);
        }

        // Nilai uang stok lama ditambah nilai uang barang yang baru masuk (total di nota).
        $nilaiStokLama = $stokLama * $hargaRataRataLama;

        // Total nilai dibagi total stok setelah barang masuk.
        return round(($nilaiStokLama + $totalHarga) / ($stokLama + $jumlahMasuk), 2);
    }

    // Satu bahan baku dipakai di banyak menu (lewat tabel resep menu_bahan_baku).
    public function menu(): BelongsToMany
    {
        return $this->belongsToMany(Menu::class, 'menu_bahan_baku')
            ->using(MenuBahanBaku::class)
            ->withPivot('jumlah')
            ->withTimestamps();
    }

    // Satu bahan baku punya banyak catatan barang masuk.
    public function barangMasuk(): HasMany
    {
        return $this->hasMany(BarangMasuk::class);
    }

    // Satu bahan baku punya banyak hasil prediksi.
    public function prediksi(): HasMany
    {
        return $this->hasMany(Prediksi::class);
    }

    // Satu bahan baku punya banyak catatan pemakaian (dipotong saat transaksi penjualan).
    public function pemakaianBahan(): HasMany
    {
        return $this->hasMany(PemakaianBahan::class);
    }

    // Barang masuk paling baru (tanggal terbaru; jika tanggalnya sama, yang terakhir dicatat).
    // Dipakai untuk kolom Harga Beli Terakhir di daftar bahan baku.
    public function barangMasukTerakhir(): HasOne
    {
        return $this->hasOne(BarangMasuk::class)->ofMany(['tanggal' => 'max', 'id' => 'max']);
    }

    /**
     * Apakah satuan bahan ini sudah tidak boleh diubah.
     * Terkunci jika sudah punya barang masuk, sudah dipakai di resep menu, punya riwayat pemakaian,
     * atau stoknya lebih dari 0,
     * karena angka-angka itu sudah dicatat dalam satuan lama (contoh: 1 kg tidak sama dengan 1 gram).
     */
    public function satuanTerkunci(): bool
    {
        // pemakaianBahan: riwayat pemakaian dari transaksi juga tercatat dalam satuan lama,
        // walaupun bahan ini sudah tidak dipakai di resep mana pun.
        return $this->barangMasuk()->exists()
            || $this->menu()->exists()
            || $this->pemakaianBahan()->exists()
            || (float) $this->stok > 0;
    }
}
