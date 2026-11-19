<?php

namespace App\Services;

use App\Models\BahanBaku;
use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\TutupBuku;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

// Menyusun data ringkasan untuk halaman dasbor.
// Dasbor khusus owner (kasir langsung ke halaman Kasir), jadi hanya ada satu method.
class DasborService
{
    // Laravel otomatis memberikan LaporanService (laba rugi, menu terlaris) dan
    // PrediksiService (kolom "Disarankan beli") saat DasborService dibuat.
    public function __construct(private LaporanService $laporan, private PrediksiService $prediksi)
    {
    }

    /**
     * Data dasbor owner: transaksi, penjualan, dan laba hari ini, bahan baku menipis,
     * status tutup buku, ringkasan bulan berjalan, grafik penjualan, dan menu terlaris.
     */
    public function dataOwner(): array
    {
        $bahanMenipis = BahanBaku::stokMenipis()->orderBy('nama')->get();

        return [
            'jumlahTransaksiHariIni' => Transaksi::whereDate('tanggal', today())->count(),
            'penjualanHariIni' => (float) Transaksi::whereDate('tanggal', today())->sum('total'),
            'bahanMenipis' => $bahanMenipis,
            'saranBeli' => $this->saranBeli($bahanMenipis),
            'jumlahMenipis' => $bahanMenipis->count(),
            // Baris tutup buku hari ini, atau null jika belum tutup buku.
            'tutupBukuHariIni' => TutupBuku::whereDate('tanggal', today())->first(),
            // Laba kotor hari ini = jumlah laba_kotor detail transaksi hari ini.
            'labaHariIni' => (float) DetailTransaksi::whereHas('transaksi', fn ($query) => $query->whereDate('tanggal', today()))
                ->sum('laba_kotor'),
            // Penjualan, HPP, laba kotor, biaya operasional, dan laba bersih bulan ini.
            'bulanIni' => $this->laporan->labaRugi(today()),
            'grafik' => $this->penjualanHarian(14),
            'menuTerlaris' => $this->menuTerlaris(5),
        ];
    }

    /**
     * Jumlah yang disarankan dibeli untuk setiap bahan menipis, dari prediksi kebutuhan
     * (PrediksiService::hitung, sama dengan halaman Prediksi, dibulatkan ke atas sesuai satuan).
     * Hasil per id bahan: ['cukup' => true, 'perluDibeli' => 17.0] atau ['cukup' => false] jika data kurang dari 4 hari.
     * Mengembalikan null jika perhitungan gagal, supaya dasbor tetap tampil dengan pesan galat.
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
     * Total penjualan per hari selama $jumlahHari terakhir, termasuk hari ini.
     * Hari tanpa transaksi bernilai 0. Hasil: ['label' => [...], 'nilai' => [...]].
     */
    private function penjualanHarian(int $jumlahHari): array
    {
        $akhir = today();
        $awal = today()->subDays($jumlahHari - 1);

        // Satu query: total penjualan per tanggal.
        $perTanggal = DB::table('transaksi')
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->groupBy('tanggal')
            ->selectRaw('tanggal, SUM(total) AS penjualan')
            ->pluck('penjualan', 'tanggal');

        // Susun deret tanggal lengkap; tanggal tanpa transaksi diisi 0.
        $hasil = ['label' => [], 'nilai' => []];
        foreach (CarbonPeriod::create($awal, $akhir) as $hari) {
            $hasil['label'][] = $hari->format('d/m');
            $hasil['nilai'][] = (float) ($perTanggal[$hari->toDateString()] ?? 0);
        }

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
            today()->startOfMonth()->toDateString(),
            today()->endOfMonth()->toDateString()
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
