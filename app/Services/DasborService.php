<?php

namespace App\Services;

use App\Models\BahanBaku;
use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\TutupBuku;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

// Menyusun data ringkasan untuk halaman Dashboard (alamat /dasbor).
// Dashboard khusus owner (kasir langsung ke halaman Kasir), jadi hanya ada satu method publik.
// Semua angka dihitung di sini; Blade hanya menampilkan.
class DasborService
{
    // Laravel otomatis memberikan LaporanService (laba rugi, menu terlaris) dan
    // PrediksiService (kolom "Disarankan beli") saat DasborService dibuat.
    public function __construct(private LaporanService $laporan, private PrediksiService $prediksi)
    {
    }

    /**
     * Data Dashboard owner: penjualan hari ini dan pembandingnya dengan kemarin, transaksi dan porsi hari ini,
     * bahan baku menipis, status tutup buku, ringkasan bulan berjalan, grafik 14 hari, dan menu terlaris.
     */
    public function dataOwner(): array
    {
        $penjualanHariIni = (float) Transaksi::whereDate('tanggal', hariUsaha())->sum('total');
        $penjualanKemarin = (float) Transaksi::whereDate('tanggal', hariUsaha()->subDay())->sum('total');
        $bahanMenipis = BahanBaku::stokMenipis()->orderBy('nama')->get();

        return [
            'penjualanHariIni' => $penjualanHariIni,
            'pembandingKemarin' => $this->pembanding($penjualanHariIni, $penjualanKemarin),
            'jumlahTransaksiHariIni' => Transaksi::whereDate('tanggal', hariUsaha())->count(),
            // Porsi terjual hari ini = jumlah semua item di detail transaksi hari ini (menu utama dan tambahan).
            'porsiHariIni' => (int) DetailTransaksi::whereHas('transaksi', fn ($query) => $query->whereDate('tanggal', hariUsaha()))
                ->sum('jumlah'),
            'bahanMenipis' => $bahanMenipis,
            'jumlahMenipis' => $bahanMenipis->count(),
            'persenSisa' => $this->persenSisa($bahanMenipis),
            'saranBeli' => $this->saranBeli($bahanMenipis),
            // Baris tutup buku hari ini, atau null jika belum tutup buku.
            'tutupBukuHariIni' => TutupBuku::whereDate('tanggal', hariUsaha())->first(),
            // Penjualan, HPP, laba kotor, biaya operasional, dan laba bersih bulan ini.
            'bulanIni' => $this->laporan->labaRugi(hariUsaha()),
            'grafik' => $this->penjualanHarian(14),
            'menuTerlaris' => $this->menuTerlaris(5),
        ];
    }

    /**
     * Pembanding penjualan hari ini dengan kemarin (hari kalender sebelumnya).
     * Hasil: ['jenis' => 'naik'|'turun'|'sama'|'kemarinKosong', 'persen' => bilangan bulat atau null].
     * Persen = selisih dibagi penjualan kemarin x 100, dibulatkan ke bilangan bulat.
     * Jika kemarin Rp0, persen tidak bisa dihitung (pembagian dengan nol), jadi 'kemarinKosong'.
     */
    private function pembanding(float $hariIni, float $kemarin): array
    {
        if ($kemarin <= 0) {
            return ['jenis' => 'kemarinKosong', 'persen' => null];
        }
        if ($hariIni == $kemarin) {
            return ['jenis' => 'sama', 'persen' => 0];
        }

        return [
            'jenis' => $hariIni > $kemarin ? 'naik' : 'turun',
            'persen' => (int) round(abs($hariIni - $kemarin) / $kemarin * 100),
        ];
    }

    /**
     * Sisa stok terhadap stok minimum untuk setiap bahan menipis, dalam persen (bilah di tabel).
     * Persen = stok / stok minimum x 100, dibulatkan, paling besar 100 dan paling kecil 0.
     * Stok minimum 0 dianggap 0% (tidak bisa dibagi nol). Hasil per id bahan: [4 => 30, 6 => 74, ...].
     */
    private function persenSisa($bahanMenipis): array
    {
        $hasil = [];
        foreach ($bahanMenipis as $bahan) {
            $minimum = (float) $bahan->stok_minimum;
            $persen = $minimum > 0 ? (float) $bahan->stok / $minimum * 100 : 0;
            $hasil[$bahan->id] = (int) round(max(0, min(100, $persen)));
        }

        return $hasil;
    }

    /**
     * Jumlah yang disarankan dibeli untuk setiap bahan menipis, dari prediksi kebutuhan
     * (PrediksiService::hitung, sama dengan halaman Prediksi, dibulatkan ke atas ke bilangan bulat).
     * Hasil per id bahan: ['cukup' => true, 'perluDibeli' => 17.0] atau ['cukup' => false] jika data kurang dari 4 hari.
     * Mengembalikan null jika perhitungan gagal, supaya Dashboard tetap tampil dengan pesan galat.
     */
    private function saranBeli($bahanMenipis): ?array
    {
        try {
            $hasil = [];
            foreach ($bahanMenipis as $bahan) {
                $prediksi = $this->prediksi->hitung($bahan);
                $hasil[$bahan->id] = $prediksi['cukup']
                    ? ['cukup' => true, 'perluDibeli' => $prediksi['perluDibeli']]
                    : ['cukup' => false];
            }

            return $hasil;
        } catch (\Throwable $galat) {
            report($galat); // dicatat di storage/logs supaya penyebabnya bisa diperiksa

            return null;
        }
    }

    /**
     * Total penjualan per hari selama $jumlahHari terakhir, termasuk hari ini (batang paling kanan).
     * Hari tanpa transaksi bernilai 0.
     * Hasil: label (dd/mm), nilai, tanggal lengkap per batang, serta hari tertinggi dan terendah
     * (untuk kepala kartu dan aria-label grafik).
     */
    private function penjualanHarian(int $jumlahHari): array
    {
        $akhir = hariUsaha();
        $awal = hariUsaha()->subDays($jumlahHari - 1);

        // Satu query: total penjualan per tanggal.
        $perTanggal = DB::table('transaksi')
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->groupBy('tanggal')
            ->selectRaw('tanggal, SUM(total) AS penjualan')
            ->pluck('penjualan', 'tanggal');

        // Susun deret tanggal lengkap; tanggal tanpa transaksi diisi 0.
        $hasil = ['label' => [], 'nilai' => [], 'tanggal' => []];
        foreach (CarbonPeriod::create($awal, $akhir) as $hari) {
            $hasil['label'][] = $hari->format('d/m');
            $hasil['tanggal'][] = $hari->format('d/m/Y');
            $hasil['nilai'][] = (float) ($perTanggal[$hari->toDateString()] ?? 0);
        }

        // Hari tertinggi (jika sama, yang paling baru) dan nilai terendah.
        $tertinggi = max($hasil['nilai']);
        $indeksTertinggi = max(array_keys($hasil['nilai'], $tertinggi));
        // 'singkat' untuk kepala kartu, contoh "21 Nov"; 'tanggal' lengkap untuk aria-label.
        $hariTertinggi = $awal->copy()->addDays($indeksTertinggi);
        $hasil['tertinggi'] = [
            'nilai' => $tertinggi,
            'tanggal' => $hasil['tanggal'][$indeksTertinggi],
            'singkat' => $hariTertinggi->locale('id')->translatedFormat('j M'),
        ];
        $hasil['terendah'] = min($hasil['nilai']);
        $hasil['awal'] = $awal->format('d/m/Y');
        $hasil['akhir'] = $akhir->format('d/m/Y');

        return $hasil;
    }

    /**
     * Menu terlaris bulan ini berdasarkan jumlah porsi terjual.
     * Memakai laporan penjualan bulan ini, lalu diambil $jumlah teratas yang pernah terjual.
     *
     * Hanya menu berkategori UTAMA. Menu tambahan (topping) terjual mengikuti menu induknya,
     * jadi kalau ikut dihitung, daftar terlaris menjadi menyesatkan.
     * Laporan penjualan dan laba rugi tetap menghitung menu tambahan seperti biasa.
     */
    private function menuTerlaris(int $jumlah): array
    {
        $penjualan = $this->laporan->penjualan(
            hariUsaha()->startOfMonth()->toDateString(),
            hariUsaha()->endOfMonth()->toDateString()
        );

        // Nama menu utama. Nama menu unik (divalidasi di MenuRequest), jadi aman dipakai sebagai penanda.
        $namaMenuUtama = Menu::utama()->pluck('nama')->all();

        // Hanya menu utama yang terjual bulan ini.
        $terjual = array_filter(
            $penjualan['baris'],
            fn ($baris) => $baris['porsi'] > 0 && in_array($baris['nama'], $namaMenuUtama, true)
        );

        // Urutkan dari porsi terbanyak; jika porsinya sama, dari penjualan terbesar.
        usort($terjual, fn ($a, $b) => [$b['porsi'], $b['penjualan']] <=> [$a['porsi'], $a['penjualan']]);

        return array_slice($terjual, 0, $jumlah);
    }
}
