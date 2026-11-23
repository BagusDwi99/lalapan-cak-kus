<?php

namespace App\Services;

use App\Models\BahanBaku;
use App\Models\Prediksi;
use App\Models\Transaksi;
use App\Models\TutupBuku;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Menyusun prediksi kebutuhan bahan baku: menyiapkan data, menggeser jendela,
// memilih varian terbaik, dan menyimpan hasil ke tabel prediksi.
//
// Semua angka SMA, WMA, APE, dan MAPE dihitung oleh MovingAverageService.
// Kelas ini hanya mengatur urutan langkah dan menyusun hasilnya.
class PrediksiService
{
    // Parameter peramalan yang sudah final (lihat CLAUDE.md).
    public const PERIODE_N = 3;
    public const BOBOT_WMA = [0.5, 0.3, 0.2]; // bobot pertama untuk periode paling baru
    public const JUMLAH_HARI = 30; // jendela data: 30 hari PENJUALAN terakhir (tanggal yang punya transaksi)

    // Satuan yang jumlah belinya dibulatkan ke atas SATU angka desimal (2,63 -> 2,7).
    // Satuan lain (potong, ekor, butir, bungkus, dan seterusnya) dibulatkan ke atas ke bilangan bulat.
    public const SATUAN_DESIMAL = ['kg', 'liter'];

    // Laravel otomatis memberikan MovingAverageService saat PrediksiService dibuat.
    public function __construct(private MovingAverageService $movingAverage)
    {
    }

    /**
     * Menghitung seluruh hasil prediksi untuk satu bahan baku (tanpa menyimpan).
     * Hasilnya array berisi deret per hari, MAPE, prediksi berikutnya, rekomendasi, dan data grafik.
     */
    public function hitung(BahanBaku $bahan): array
    {
        // 1. Tentukan rentang data (jendela = 30 hari penjualan terakhir, lihat jendela()).
        [$awal, $akhir, $jumlahHariPenjualan, $penjualanTerakhir] = $this->jendela();

        // 2. Ambil pemakaian harian dari transaksi penjualan.
        //    Hanya tanggal yang ada transaksinya yang masuk deret. Tanggal tanpa transaksi
        //    (warung tutup, belum dicatat, atau sebelum sistem dipakai) dilewati, sehingga
        //    jendela 3 hari selalu memakai 3 hari berurutan yang datanya tersedia.
        $pemakaian = BahanBaku::getPemakaianHarian($bahan->id, $awal, $akhir);

        // Prediksi selalu untuk hari setelah tanggal akhir (hari ini atau besok).
        $tanggalTarget = $akhir->copy()->addDay();

        $hasil = [
            'bahan' => $bahan,
            'tanggalAwal' => $awal,
            'tanggalAkhir' => $akhir,
            // Banyaknya tanggal bertransaksi di jendela (paling banyak 30), untuk teks "30 hari penjualan terakhir".
            'jumlahHariPenjualan' => $jumlahHariPenjualan,
            // Tanggal penjualan terakhir di jendela (null jika belum ada), hanya untuk teks rentang di antarmuka.
            'tanggalPenjualanTerakhir' => $penjualanTerakhir,
            'jumlahHari' => count($pemakaian),
            // Minimal 4 hari: 3 hari untuk jendela + 1 hari pembanding untuk MAPE.
            'minimalHari' => self::PERIODE_N + 1,
            'tanggalTarget' => $tanggalTarget,
            'targetBesok' => $tanggalTarget->isTomorrow(),
        ];

        $hasil['cukup'] = $hasil['jumlahHari'] >= $hasil['minimalHari'];
        if (! $hasil['cukup']) {
            return $hasil;
        }

        $daftarTanggal = array_keys($pemakaian);
        $aktual = array_values($pemakaian);

        // 3. Jendela bergeser: prediksi untuk hari ke-i hanya memakai data SEBELUM hari ke-i.
        //    Prediksi pertama untuk hari ke-4 (indeks 3), dari hari ke-1 sampai ke-3.
        $baris = [];
        for ($i = self::PERIODE_N; $i < count($aktual); $i++) {
            $dataSebelumnya = array_slice($aktual, 0, $i);

            $prediksiSma = $this->movingAverage->hitungSMA($dataSebelumnya, self::PERIODE_N);
            $prediksiWma = $this->movingAverage->hitungWMA($dataSebelumnya, self::BOBOT_WMA);

            // Tiga hari sebelumnya (a = paling lama, c = paling baru), untuk rincian hitung di halaman.
            $jendela = [];
            for ($j = $i - self::PERIODE_N; $j < $i; $j++) {
                $jendela[] = ['tanggal' => $daftarTanggal[$j], 'nilai' => $aktual[$j]];
            }

            $baris[] = [
                'tanggal' => $daftarTanggal[$i],
                'jendela' => $jendela,
                'aktual' => $aktual[$i],
                'sma' => $prediksiSma,
                // APE satu hari = MAPE dari satu pasangan data.
                // Hasilnya null jika aktual hari itu nol (tidak bisa dibagi nol).
                'apeSma' => $this->movingAverage->hitungMAPE([$aktual[$i]], [$prediksiSma]),
                'wma' => $prediksiWma,
                'apeWma' => $this->movingAverage->hitungMAPE([$aktual[$i]], [$prediksiWma]),
            ];
        }
        $hasil['baris'] = $baris;

        // 4. MAPE kedua varian, dari seluruh hari yang punya prediksi.
        $deretAktual = array_column($baris, 'aktual');
        $hasil['mapeSma'] = $this->movingAverage->hitungMAPE($deretAktual, array_column($baris, 'sma'));
        $hasil['mapeWma'] = $this->movingAverage->hitungMAPE($deretAktual, array_column($baris, 'wma'));

        // 5. Prediksi untuk periode berikutnya dari 3 hari terakhir.
        $hasil['prediksiSma'] = $this->movingAverage->hitungSMA($aktual, self::PERIODE_N);
        $hasil['prediksiWma'] = $this->movingAverage->hitungWMA($aktual, self::BOBOT_WMA);

        // 6. Varian terpilih = MAPE terkecil.
        $hasil['metodeTerpilih'] = $this->pilihMetode($hasil['mapeSma'], $hasil['mapeWma']);
        // Jika MAPE tidak bisa dihitung (semua aktual nol), prediksi tetap memakai SMA.
        $hasil['metodeDipakai'] = $hasil['metodeTerpilih'] ?? 'SMA';
        $hasil['prediksiTerpilih'] = $hasil['metodeDipakai'] === 'WMA' ? $hasil['prediksiWma'] : $hasil['prediksiSma'];
        $hasil['mapeTerpilih'] = $hasil['metodeDipakai'] === 'WMA' ? $hasil['mapeWma'] : $hasil['mapeSma'];
        $hasil['kategori'] = $this->kategoriLewis($hasil['mapeTerpilih']);

        // 7. Rekomendasi pembelian = prediksi - stok tersedia, minimal nol.
        $hasil['stok'] = (float) $bahan->stok;
        $hasil['selisih'] = $hasil['prediksiTerpilih'] - $hasil['stok'];
        $hasil['rekomendasi'] = max(0, $hasil['selisih']);
        // Jumlah yang ditampilkan sebagai "Perlu Dibeli": dibulatkan ke atas sesuai satuannya.
        $hasil['perluDibeli'] = $this->bulatkanPembelian($hasil['rekomendasi'], $bahan->satuan);

        // 8. Data grafik: seluruh hari + satu titik prediksi berikutnya.
        //    Prediksi kosong (null) untuk 3 hari pertama karena jendelanya belum penuh.
        $kosong = array_fill(0, self::PERIODE_N, null);
        $hasil['grafik'] = [
            'label' => array_merge(
                array_map(fn ($t) => Carbon::parse($t)->format('d/m'), $daftarTanggal),
                [$tanggalTarget->format('d/m')]
            ),
            'aktual' => array_merge($aktual, [null]),
            'sma' => array_merge($kosong, array_column($baris, 'sma'), [$hasil['prediksiSma']]),
            'wma' => array_merge($kosong, array_column($baris, 'wma'), [$hasil['prediksiWma']]),
        ];

        return $hasil;
    }

    /**
     * Jendela data prediksi: 30 hari PENJUALAN terakhir, bukan 30 hari kalender.
     *
     * - Tanggal akhir: hari ini jika hari ini sudah tutup buku (data hari ini sudah lengkap),
     *   jika belum, kemarin.
     * - Tanggal awal: tanggal paling lama di antara 30 tanggal terakhir (sampai tanggal akhir)
     *   yang punya transaksi. Hari tanpa transaksi (warung tutup) tidak ikut dihitung, jadi
     *   jeda beberapa hari tidak membuat datanya menyusut menjadi "Data belum cukup".
     *
     * Hasil: [tanggal awal, tanggal akhir, banyaknya tanggal bertransaksi (0 sampai 30),
     *         tanggal penjualan terakhir di jendela]. Tanggal penjualan terakhir hanya untuk teks
     *         rentang di antarmuka; perhitungan tetap memakai tanggal awal sampai tanggal akhir.
     * Jika belum ada transaksi sama sekali, tanggal awal = tanggal akhir, banyaknya 0, dan
     * tanggal penjualan terakhir null.
     */
    private function jendela(): array
    {
        $akhir = TutupBuku::whereDate('tanggal', today())->exists() ? today() : today()->subDay();

        // 30 tanggal bertransaksi terakhir, dari yang terbaru. DATE(...): hanya bagian tanggalnya
        // (di SQLite untuk feature test, tanggal tersimpan beserta jamnya).
        $tanggalPenjualan = Transaksi::whereDate('tanggal', '<=', $akhir->toDateString())
            ->selectRaw('DATE(tanggal) AS hari')
            ->distinct()
            ->orderByDesc('hari')
            ->limit(self::JUMLAH_HARI)
            ->pluck('hari');

        $awal = $tanggalPenjualan->isEmpty() ? $akhir->copy() : Carbon::parse($tanggalPenjualan->last())->startOfDay();

        $penjualanTerakhir = $tanggalPenjualan->isEmpty() ? null : Carbon::parse($tanggalPenjualan->first())->startOfDay();

        return [$awal, $akhir, $tanggalPenjualan->count(), $penjualanTerakhir];
    }

    /**
     * Rekomendasi belanja untuk SEMUA bahan baku, dipakai di atas formulir Tambah Barang Masuk.
     * Tidak ada rumus baru: setiap bahan dihitung dengan hitung() yang sama seperti halaman Prediksi,
     * jadi angka rekomendasinya pasti sama. Tidak ada yang disimpan ke tabel prediksi.
     *
     * Yang dikembalikan hanya bahan yang perlu dibeli (rekomendasi > 0) dan bahan yang datanya
     * belum cukup. Bahan yang stoknya masih mencukupi dilewati.
     */
    public function rekomendasiBelanja(): array
    {
        $baris = [];
        $contoh = null; // hasil hitung() salah satu bahan, untuk mengambil tanggal target dan rentang data
        $semuaBahan = BahanBaku::orderBy('nama')->get();

        foreach ($semuaBahan as $bahan) {
            $hasil = $this->hitung($bahan);
            $contoh ??= $hasil;

            if (! $hasil['cukup']) {
                $baris[] = ['bahan' => $bahan, 'cukup' => false];
                continue;
            }
            if ($hasil['rekomendasi'] <= 0) {
                continue;
            }

            $baris[] = [
                'bahan' => $bahan,
                'cukup' => true,
                'metode' => $hasil['metodeDipakai'],
                'prediksi' => $hasil['prediksiTerpilih'],
                'stok' => $hasil['stok'],
                // Sudah dibulatkan ke atas sesuai satuan (sama dengan halaman Prediksi),
                // dan dipakai juga untuk tombol "Pakai sebagai isian".
                'rekomendasi' => $hasil['perluDibeli'],
                'jumlahIsian' => $hasil['perluDibeli'],
            ];
        }

        return [
            'baris' => $baris,
            'adaBahan' => $contoh !== null,
            // Jumlah seluruh bahan baku, untuk kalimat ringkasan "1 dari 8 bahan perlu dibeli".
            'jumlahBahan' => $semuaBahan->count(),
            'tanggalAwal' => $contoh['tanggalAwal'] ?? null,
            'tanggalAkhir' => $contoh['tanggalAkhir'] ?? null,
            'jumlahHariPenjualan' => $contoh['jumlahHariPenjualan'] ?? 0,
            'tanggalPenjualanTerakhir' => $contoh['tanggalPenjualanTerakhir'] ?? null,
            'tanggalTarget' => $contoh['tanggalTarget'] ?? null,
            'targetBesok' => $contoh['targetBesok'] ?? false,
            'minimalHari' => self::PERIODE_N + 1,
        ];
    }

    /**
     * Ringkasan kebutuhan SEMUA bahan baku untuk tabel di atas halaman Prediksi.
     * Setiap bahan dihitung dengan hitung() yang sama, tidak ada yang disimpan ke tabel prediksi.
     *
     * Urutan: bahan yang perlu dibeli terbanyak di atas; jika sama, urut nama.
     * Bahan yang datanya belum cukup ditaruh paling bawah.
     */
    public function ringkasan(): array
    {
        $baris = [];
        $contoh = null; // hasil hitung() salah satu bahan, untuk mengambil tanggal target

        foreach (BahanBaku::orderBy('nama')->get() as $bahan) {
            $hasil = $this->hitung($bahan);
            $contoh ??= $hasil;

            $baris[] = $hasil['cukup']
                ? [
                    'bahan' => $bahan,
                    'cukup' => true,
                    'prediksi' => $hasil['prediksiTerpilih'],
                    'stok' => $hasil['stok'],
                    'perluDibeli' => $hasil['perluDibeli'],
                    'metode' => $hasil['metodeDipakai'],
                    'mape' => $hasil['mapeTerpilih'],
                    'kategori' => $hasil['kategori'],
                ]
                : ['bahan' => $bahan, 'cukup' => false, 'jumlahHari' => $hasil['jumlahHari']];
        }

        // usort tetap mempertahankan urutan nama untuk baris yang nilainya sama.
        usort($baris, fn ($a, $b) => [! $a['cukup'], -($a['perluDibeli'] ?? 0)] <=> [! $b['cukup'], -($b['perluDibeli'] ?? 0)]);

        return [
            'baris' => $baris,
            'tanggalAwal' => $contoh['tanggalAwal'] ?? null,
            'tanggalAkhir' => $contoh['tanggalAkhir'] ?? null,
            'jumlahHariPenjualan' => $contoh['jumlahHariPenjualan'] ?? 0,
            'tanggalPenjualanTerakhir' => $contoh['tanggalPenjualanTerakhir'] ?? null,
            'tanggalTarget' => $contoh['tanggalTarget'] ?? null,
            'targetBesok' => $contoh['targetBesok'] ?? false,
            'minimalHari' => self::PERIODE_N + 1,
        ];
    }

    /**
     * Membulatkan jumlah yang perlu dibeli KE ATAS supaya belanjanya tidak kurang.
     * - kg dan liter: satu angka desimal, contoh 2,63 kg -> 2,7 kg.
     * - satuan hitungan (potong, ekor, butir, bungkus, dan lainnya): bilangan bulat, contoh 14,8 potong -> 15 potong.
     * round(..., 6) dulu untuk membuang sisa pecahan komputer, misalnya 2,7 x 10 = 27,000000000000004
     * yang tanpa ini dibulatkan ke atas menjadi 2,8.
     */
    public function bulatkanPembelian(float $jumlah, string $satuan): float
    {
        if (in_array($satuan, self::SATUAN_DESIMAL, true)) {
            return ceil(round($jumlah * 10, 6)) / 10;
        }

        return ceil(round($jumlah, 6));
    }

    /**
     * Menyimpan hasil ke tabel prediksi: satu baris per varian per tanggal,
     * termasuk prediksi periode berikutnya (nilai aktual dan APE masih kosong).
     * Jika tombol ditekan lagi, baris yang sama diperbarui, bukan digandakan.
     * Baris lama di rentang yang sama untuk tanggal yang tidak lagi ada di deret
     * (misalnya tanggal tanpa transaksi yang dulu tersimpan sebagai pemakaian 0) dihapus.
     * Mengembalikan jumlah baris yang disimpan.
     */
    public function simpan(array $hasil): int
    {
        $bahanId = $hasil['bahan']->id;
        $jumlah = 0;

        DB::transaction(function () use ($hasil, $bahanId, &$jumlah) {
            // Tanggal yang sah untuk rentang ini: tanggal di deret prediksi + tanggal target.
            $tanggalSah = array_column($hasil['baris'], 'tanggal');
            $tanggalSah[] = $hasil['tanggalTarget']->toDateString();

            // Hapus baris lama di rentang ini yang tanggalnya tidak lagi ada di deret.
            Prediksi::where('bahan_baku_id', $bahanId)
                ->where('periode_n', self::PERIODE_N)
                ->whereBetween('tanggal', [$hasil['tanggalAwal']->toDateString(), $hasil['tanggalTarget']->toDateString()])
                ->whereNotIn('tanggal', $tanggalSah)
                ->delete();

            foreach ($hasil['baris'] as $b) {
                $this->simpanSatu($bahanId, $b['tanggal'], 'SMA', $b['sma'], $b['aktual'], $b['apeSma']);
                $this->simpanSatu($bahanId, $b['tanggal'], 'WMA', $b['wma'], $b['aktual'], $b['apeWma']);
                $jumlah += 2;
            }

            $target = $hasil['tanggalTarget']->toDateString();
            $this->simpanSatu($bahanId, $target, 'SMA', $hasil['prediksiSma'], null, null);
            $this->simpanSatu($bahanId, $target, 'WMA', $hasil['prediksiWma'], null, null);
            $jumlah += 2;
        });

        return $jumlah;
    }

    /**
     * Kategori akurasi menurut kriteria Lewis (istilah persis sesuai CLAUDE.md).
     */
    public function kategoriLewis(?float $mape): ?string
    {
        if ($mape === null) {
            return null;
        }

        if ($mape < 10) {
            return 'Sangat akurat';
        }
        if ($mape < 20) {
            return 'Akurat';
        }
        if ($mape < 50) {
            return 'Wajar';
        }

        return 'Tidak akurat';
    }

    // Varian dengan MAPE lebih kecil. Jika sama persis, dipilih SMA karena lebih sederhana.
    private function pilihMetode(?float $mapeSma, ?float $mapeWma): ?string
    {
        if ($mapeSma === null && $mapeWma === null) {
            return null;
        }
        if ($mapeWma === null) {
            return 'SMA';
        }
        if ($mapeSma === null) {
            return 'WMA';
        }

        return $mapeWma < $mapeSma ? 'WMA' : 'SMA';
    }

    // Simpan atau perbarui satu baris prediksi. Pembulatan dilakukan di sini, saat menyimpan.
    private function simpanSatu(int $bahanId, string $tanggal, string $metode, float $prediksi, ?float $aktual, ?float $ape): void
    {
        Prediksi::updateOrCreate(
            [
                'bahan_baku_id' => $bahanId,
                'tanggal' => $tanggal,
                'metode' => $metode,
                'periode_n' => self::PERIODE_N,
            ],
            [
                'nilai_prediksi' => round($prediksi, 3),
                'nilai_aktual' => $aktual === null ? null : round($aktual, 3),
                'ape' => $ape === null ? null : round($ape, 2),
            ]
        );
    }
}
