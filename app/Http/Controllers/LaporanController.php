<?php

namespace App\Http\Controllers;

use App\Models\BiayaOperasional;
use App\Services\LaporanService;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Halaman Laporan (khusus owner) dengan tiga tab: Penjualan, Persediaan, dan Laba Rugi.
// Perhitungannya berada di LaporanService; controller hanya membaca penyaring dan menyiapkan data.
class LaporanController extends Controller
{
    // Nama tab yang sah. Tab yang terbuka disimpan di alamat (?tab=laba-rugi).
    private const DAFTAR_TAB = ['penjualan', 'persediaan', 'laba-rugi'];

    public function index(Request $request, LaporanService $laporan)
    {
        $tab = in_array($request->query('tab'), self::DAFTAR_TAB, true) ? $request->query('tab') : 'penjualan';

        // Penjualan dan Persediaan: rentang tanggal sendiri-sendiri. Bawaannya bulan berjalan.
        [$jualDari, $jualSampai] = $this->rentang($request->query('jual_dari'), $request->query('jual_sampai'));
        [$stokDari, $stokSampai] = $this->rentang($request->query('stok_dari'), $request->query('stok_sampai'));

        // Laba Rugi: bulan dan tahun. Jika kosong atau tidak valid, pakai bulan ini.
        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);
        if ($bulan < 1 || $bulan > 12 || $tahun < 2000 || $tahun > 2100) {
            $bulan = now()->month;
            $tahun = now()->year;
        }

        return view('laporan.index', [
            'tab' => $tab,
            'jualDari' => $jualDari,
            'jualSampai' => $jualSampai,
            'stokDari' => $stokDari,
            'stokSampai' => $stokSampai,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'penjualan' => $laporan->penjualan($jualDari->toDateString(), $jualSampai->toDateString()),
            'persediaan' => $laporan->persediaan($stokDari->toDateString(), $stokSampai->toDateString()),
            'labaRugi' => $this->labaRugi($laporan, Carbon::create($tahun, $bulan, 1)),
        ]);
    }

    // Menyiapkan data tab Laba Rugi: bulan terpilih dan bulan sebelumnya sebagai pembanding.
    private function labaRugi(LaporanService $laporan, Carbon $awalBulan): array
    {
        $bulanLalu = $awalBulan->copy()->subMonth();

        // Isi masing-masing: totalPenjualan, totalHpp, labaKotor, daftarBiaya, totalBiaya, labaBersih, transaksiTerakhir
        $terpilih = $laporan->labaRugi($awalBulan);
        $pembanding = $laporan->labaRugi($bulanLalu);

        // Kolom pembanding hanya tampil jika bulan sebelumnya punya transaksi atau biaya operasional.
        $adaPembanding = $pembanding['transaksiTerakhir'] !== null || $pembanding['daftarBiaya']->isNotEmpty();

        // Baris biaya per kelompok: bulanan per nama, gas satu baris, tak terduga per nama.
        $barisBiaya = $this->barisBiaya($terpilih['daftarBiaya'], $adaPembanding ? $pembanding['daftarBiaya'] : collect());

        return [
            'terpilih' => $terpilih,
            'pembanding' => $pembanding,
            'adaPembanding' => $adaPembanding,
            'barisBiaya' => $barisBiaya,
            'namaBulan' => $awalBulan->locale('id')->translatedFormat('F Y'),
            'namaBulanLalu' => $bulanLalu->locale('id')->translatedFormat('F Y'),
            // Bulan berjalan: penjualan dan biaya bulan ini masih bisa bertambah.
            'bulanBerjalan' => $awalBulan->isSameMonth(now()),
            // Tautan ke daftar Biaya Operasional bulan itu, untuk peringatan biaya belum dicatat.
            'tautanBiaya' => '/biaya-operasional?bulan=' . $awalBulan->month . '&tahun=' . $awalBulan->year,
        ];
    }

    // Menyusun baris biaya tab Laba Rugi, dikelompokkan:
    // - Bulanan     : satu baris per nama (urut abjad).
    // - Gas         : satu baris "Gas LPG (N tabung)", atau "Gas LPG (N tabung + M pembelian belum dicatat)" jika
    //                 sebagian pembelian tanpa jumlah tabung. Jika semuanya tanpa jumlah tabung, "Gas LPG" saja.
    // - Tak terduga : satu baris per nama (urut abjad).
    // Nama yang sama dijumlahkan dan tidak peka huruf besar/kecil. Nilai null jika tidak dicatat di bulan itu (tampil "-").
    // Hasil: [['judul' => 'Bulanan', 'baris' => [['nama' => ..., 'terpilih' => ..., 'pembanding' => ...], ...]], ...]
    // Kelompok tanpa baris tidak ikut.
    private function barisBiaya(\Illuminate\Support\Collection $biayaTerpilih, \Illuminate\Support\Collection $biayaPembanding): array
    {
        $kelompok = [];

        foreach (['bulanan' => 'Bulanan', 'tak_terduga' => 'Tak terduga'] as $jenis => $judul) {
            $terpilih = $biayaTerpilih->where('jenis', $jenis)->groupBy(fn ($b) => mb_strtolower($b->nama));
            $pembanding = $biayaPembanding->where('jenis', $jenis)->groupBy(fn ($b) => mb_strtolower($b->nama));
            $baris = $terpilih->keys()->merge($pembanding->keys())->unique()->sort()->values()
                ->map(fn ($kunci) => [
                    'nama' => ($terpilih[$kunci] ?? $pembanding[$kunci])->first()->nama,
                    'terpilih' => isset($terpilih[$kunci]) ? (float) $terpilih[$kunci]->sum('jumlah') : null,
                    'pembanding' => isset($pembanding[$kunci]) ? (float) $pembanding[$kunci]->sum('jumlah') : null,
                ])->all();
            $kelompok[$jenis] = ['judul' => $judul, 'baris' => $baris];
        }

        $gasTerpilih = $biayaTerpilih->where('jenis', 'gas');
        $gasPembanding = $biayaPembanding->where('jenis', 'gas');
        $barisGas = [];
        if ($gasTerpilih->isNotEmpty() || $gasPembanding->isNotEmpty()) {
            // Keterangan tabung bulan terpilih: "(4 tabung)" atau "(4 tabung + 1 pembelian belum dicatat)".
            // Jika semua pembelian bulan itu tanpa jumlah tabung (atau bulan itu tidak ada gas), ditulis "Gas LPG" saja.
            $teksTabung = $gasTerpilih->isNotEmpty() ? BiayaOperasional::teksTabung($gasTerpilih) : 'belum dicatat';
            $barisGas[] = [
                'nama' => BiayaOperasional::NAMA_GAS . ($teksTabung !== 'belum dicatat' ? " ({$teksTabung})" : ''),
                'terpilih' => $gasTerpilih->isNotEmpty() ? (float) $gasTerpilih->sum('jumlah') : null,
                'pembanding' => $gasPembanding->isNotEmpty() ? (float) $gasPembanding->sum('jumlah') : null,
            ];
        }

        // Urutan tampil: bulanan, gas, tak terduga. Kelompok kosong dibuang.
        return array_values(array_filter([
            $kelompok['bulanan'],
            ['judul' => 'Gas', 'baris' => $barisGas],
            $kelompok['tak_terduga'],
        ], fn ($k) => ! empty($k['baris'])));
    }

    // Membaca rentang tanggal dari penyaring.
    // Kosong atau tidak valid -> bulan berjalan. Jika terbalik (awal setelah akhir), ditukar.
    private function rentang(?string $dari, ?string $sampai): array
    {
        $awal = $this->bacaTanggal($dari) ?? now()->startOfMonth()->startOfDay();
        $akhir = $this->bacaTanggal($sampai) ?? now()->endOfMonth()->startOfDay();

        if ($awal->gt($akhir)) {
            [$awal, $akhir] = [$akhir, $awal];
        }

        return [$awal, $akhir];
    }

    // Mengubah teks "2026-11-01" menjadi tanggal. Mengembalikan null jika formatnya salah
    // atau tanggalnya tidak ada (misalnya 2026-02-30).
    private function bacaTanggal(?string $teks): ?Carbon
    {
        if (! $teks) {
            return null;
        }

        $tanggal = DateTime::createFromFormat('!Y-m-d', $teks);

        // Dicocokkan ulang supaya tanggal yang "meluap" (2026-02-30 -> 2026-03-02) ditolak.
        if ($tanggal === false || $tanggal->format('Y-m-d') !== $teks) {
            return null;
        }

        return Carbon::instance($tanggal);
    }
}
