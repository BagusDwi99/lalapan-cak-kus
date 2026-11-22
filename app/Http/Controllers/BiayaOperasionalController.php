<?php

namespace App\Http\Controllers;

use App\Http\Requests\BiayaOperasionalRequest;
use App\Models\BiayaOperasional;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Mengatur biaya operasional warung (khusus owner). Satu baris = satu kali bayar, dengan tanggal bayar sebenarnya.
// Jenis biaya: bulanan (sewa, listrik, air, gaji), gas (dibeli berkali-kali), dan tak terduga.
// Berbeda dengan barang masuk, biaya operasional boleh diubah dan dihapus, karena hanya catatan beban
// dan tidak memengaruhi stok maupun modal per satuan bahan.
class BiayaOperasionalController extends Controller
{
    // Halaman daftar, dikelompokkan per bulan, lalu per jenis (bulanan, gas, tak terduga).
    // Penyaring bulan dan tahun langsung berjalan saat diubah. Bawaan: tahun berjalan, semua bulan.
    public function index(Request $request)
    {
        // "tahun" ada di alamat tetapi kosong = pengguna memilih "Semua tahun".
        // "tahun" tidak ada sama sekali = halaman baru dibuka, pakai tahun berjalan.
        $tahun = $request->has('tahun') ? $this->angkaDalamRentang($request->query('tahun'), 2000, 2100) : now()->year;
        $bulan = $this->angkaDalamRentang($request->query('bulan'), 1, 12);

        // Semua biaya diambil sekali (tabel ini kecil), urut tanggal bayar.
        $semuaBiaya = BiayaOperasional::orderBy('tanggal')->orderBy('id')->get();
        $kunciBulan = fn ($biaya) => $biaya->tanggal->format('Y-m');
        $totalPerBulan = $semuaBiaya->groupBy($kunciBulan)->map(fn ($daftar) => (float) $daftar->sum('jumlah'));

        // Biaya yang tampil sesuai penyaring, per bulan (terbaru di atas), lalu per jenis.
        // Contoh: ['2026-11' => ['bulan' => Carbon 2026-11-01, 'bulanan' => [...], 'gas' => [...], 'tak_terduga' => [...]]]
        $kelompokBiaya = $semuaBiaya
            ->filter(fn ($biaya) => (! $tahun || $biaya->tanggal->year === $tahun) && (! $bulan || $biaya->tanggal->month === $bulan))
            ->groupBy($kunciBulan)
            ->sortKeysDesc()
            ->map(fn ($daftar, $kunci) => [
                'bulan' => Carbon::parse($kunci . '-01'),
                'bulanan' => $daftar->where('jenis', 'bulanan')->values(),
                'gas' => $daftar->where('jenis', 'gas')->values(),
                'tak_terduga' => $daftar->where('jenis', 'tak_terduga')->values(),
                'total' => (float) $daftar->sum('jumlah'),
            ]);

        // Perbandingan total dengan bulan sebelumnya (hanya jika bulan sebelumnya punya data).
        // Contoh: ['2026-11' => ['selisih' => 120000, 'bulan' => 'Oktober']].
        $perbandingan = [];
        foreach ($kelompokBiaya->keys() as $kunci) {
            $periode = Carbon::parse($kunci . '-01');
            $sebelum = $periode->copy()->subMonth();
            if ($totalPerBulan->has($sebelum->format('Y-m'))) {
                $perbandingan[$kunci] = [
                    'selisih' => $totalPerBulan[$kunci] - $totalPerBulan[$sebelum->format('Y-m')],
                    // Nama bulan saja jika tahunnya sama ("Oktober"), dengan tahun jika berbeda ("Desember 2025").
                    'bulan' => $sebelum->year === $periode->year ? $sebelum->locale('id')->translatedFormat('F') : BiayaOperasional::namaBulan($sebelum),
                ];
            }
        }

        return view('biaya_operasional.index', [
            'kelompokBiaya' => $kelompokBiaya,
            'perbandingan' => $perbandingan,
            'bulan' => $bulan,
            'tahun' => $tahun,
            // Keadaan kosong untuk satu bulan tertentu: tombol Tambah langsung ke bulan itu.
            'periodeKosong' => $bulan && $tahun ? Carbon::create($tahun, $bulan, 1) : null,
        ]);
    }

    // Halaman Tambah Biaya: tiga bagian (bulanan, gas, tak terduga) untuk bulan terpilih.
    // Bulan dari alamat (?bulan=11&tahun=2026), bawaan bulan berjalan, paling lambat bulan berjalan
    // (tanggal bayar tidak boleh melewati hari ini, jadi bulan depan tidak berguna).
    public function create(Request $request)
    {
        $bulan = $this->angkaDalamRentang($request->query('bulan'), 1, 12);
        $tahun = $this->angkaDalamRentang($request->query('tahun'), 2000, 2100);
        $bulanIni = now()->startOfMonth();
        $bulanTerpilih = $bulan && $tahun ? Carbon::create($tahun, $bulan, 1) : $bulanIni->copy();
        if ($bulanTerpilih->gt($bulanIni)) {
            $bulanTerpilih = $bulanIni->copy();
        }

        // Tanggal bawaan isian: hari ini jika bulan terpilih adalah bulan berjalan,
        // tanggal 1 bulan terpilih jika bulan itu sudah lewat.
        $tanggalBawaan = $bulanTerpilih->isSameMonth(now()) ? today() : $bulanTerpilih->copy();

        $biayaBulanIni = BiayaOperasional::dalamBulan($bulanTerpilih)->orderBy('tanggal')->orderBy('id')->get();
        $bulananTercatat = $biayaBulanIni->where('jenis', 'bulanan');
        $gas = $biayaBulanIni->where('jenis', 'gas')->values();

        // a. Daftar periksa biaya bulanan.
        $sumber = $this->sumberDaftarBulanan($bulanTerpilih);
        $daftarPeriksa = collect();
        foreach ($sumber['biaya'] as $biayaLalu) {
            $tercatat = $bulananTercatat->first(fn ($b) => mb_strtolower($b->nama) === mb_strtolower($biayaLalu->nama));
            $daftarPeriksa->push([
                'nama' => $biayaLalu->nama,
                'jumlahLalu' => (float) $biayaLalu->jumlah,
                'tercatat' => $tercatat,
            ]);
        }
        // Biaya bulanan yang sudah dicatat bulan ini tetapi tidak ada di bulan sumber (misalnya karyawan baru)
        // ikut ditampilkan sebagai "Sudah dicatat", supaya daftar bulan ini lengkap.
        foreach ($bulananTercatat as $biaya) {
            if (! $daftarPeriksa->contains(fn ($baris) => mb_strtolower($baris['nama']) === mb_strtolower($biaya->nama))) {
                $daftarPeriksa->push(['nama' => $biaya->nama, 'jumlahLalu' => null, 'tercatat' => $biaya]);
            }
        }

        return view('biaya_operasional.create', [
            'bulanTerpilih' => $bulanTerpilih,
            'tanggalBawaan' => $tanggalBawaan,
            'daftarPeriksa' => $daftarPeriksa,
            'bulanSumber' => $sumber['bulan'],
            'gas' => $gas,
            'takTerduga' => $biayaBulanIni->where('jenis', 'tak_terduga')->values(),
            'daftarNamaBulanan' => BiayaOperasional::where('jenis', 'bulanan')->distinct()->orderBy('nama')->pluck('nama'),
        ]);
    }

    // Menyimpan satu biaya (satu baris daftar periksa, satu pembelian gas, atau satu biaya tak terduga).
    // Kembali ke halaman Tambah pada bulan yang sama dengan pesan berhasil.
    public function store(BiayaOperasionalRequest $request)
    {
        $biaya = BiayaOperasional::create($request->dataBiaya());

        // Bulan halaman Tambah yang sedang dibuka (isian tersembunyi "halaman", contoh "2026-11").
        $halaman = $this->bulanDariTeks($request->input('halaman')) ?? $biaya->tanggal->copy()->startOfMonth();

        return redirect('/biaya-operasional/create?bulan=' . $halaman->month . '&tahun=' . $halaman->year)
            ->with('berhasil', $this->keterangan($biaya) . ' berhasil dicatat.');
    }

    public function edit(BiayaOperasional $biayaOperasional)
    {
        return view('biaya_operasional.edit', [
            'biaya' => $biayaOperasional,
            'daftarNamaBulanan' => BiayaOperasional::where('jenis', 'bulanan')->distinct()->orderBy('nama')->pluck('nama'),
            // Tanggal sebelum bulan berjalan: laba bersih bulan itu di Laporan Laba Rugi ikut berubah.
            'periodeLalu' => $biayaOperasional->tanggal->lt(now()->startOfMonth()),
        ]);
    }

    // Jenis tidak bisa diganti (BiayaOperasionalRequest mengambil jenis dari biaya yang diubah).
    public function update(BiayaOperasionalRequest $request, BiayaOperasional $biayaOperasional)
    {
        $biayaOperasional->update($request->dataBiaya());

        return redirect($this->alamatDaftar($biayaOperasional->tanggal))
            ->with('berhasil', $this->keterangan($biayaOperasional) . ' berhasil diubah.');
    }

    public function destroy(BiayaOperasional $biayaOperasional)
    {
        $keterangan = $this->keterangan($biayaOperasional);
        $biayaOperasional->delete();

        // Kembali ke daftar dengan penyaring yang sama.
        return back()->with('berhasil', "{$keterangan} berhasil dihapus.");
    }

    // Sumber daftar periksa biaya bulanan: biaya bulanan pada bulan sebelum bulan terpilih.
    // Jika bulan itu kosong, pakai bulan terakhir (sebelum bulan terpilih) yang punya biaya bulanan.
    // Hasil: ['bulan' => Carbon atau null, 'biaya' => koleksi biaya bulanan bulan itu, satu per nama].
    private function sumberDaftarBulanan(Carbon $bulanTerpilih): array
    {
        $terakhir = BiayaOperasional::where('jenis', 'bulanan')
            ->whereDate('tanggal', '<', $bulanTerpilih->toDateString())
            ->max('tanggal');
        if (! $terakhir) {
            return ['bulan' => null, 'biaya' => collect()];
        }

        $bulanSumber = Carbon::parse($terakhir)->startOfMonth();
        $biaya = BiayaOperasional::where('jenis', 'bulanan')->dalamBulan($bulanSumber)
            ->orderBy('nama')->get()
            ->unique(fn ($b) => mb_strtolower($b->nama))
            ->values();

        return ['bulan' => $bulanSumber, 'biaya' => $biaya];
    }

    // Keterangan singkat untuk pesan berhasil, contoh:
    // "Gaji Karyawan 1 tanggal 03/11/2026 (Rp2.500.000)" atau "Gas LPG 2 tabung tanggal 05/11/2026 (Rp44.000)".
    private function keterangan(BiayaOperasional $biaya): string
    {
        $tabung = $biaya->jenis === 'gas' && $biaya->jumlah_tabung ? " {$biaya->jumlah_tabung} tabung" : '';

        return "{$biaya->nama}{$tabung} tanggal " . $biaya->tanggal->format('d/m/Y') . ' (' . rupiah($biaya->jumlah) . ')';
    }

    // Alamat daftar yang langsung menampilkan bulan suatu biaya.
    private function alamatDaftar(Carbon $tanggal): string
    {
        return '/biaya-operasional?bulan=' . $tanggal->month . '&tahun=' . $tanggal->year;
    }

    // "2026-11" -> Carbon 2026-11-01, atau null jika kosong atau tidak sah.
    private function bulanDariTeks(?string $teks): ?Carbon
    {
        if (! $teks || ! preg_match('/^(\d{4})-(\d{2})$/', $teks, $bagian) || (int) $bagian[2] < 1 || (int) $bagian[2] > 12) {
            return null;
        }

        return Carbon::create((int) $bagian[1], (int) $bagian[2], 1);
    }

    // Angka bulat dalam rentang tertentu, atau null jika kosong atau tidak sah.
    private function angkaDalamRentang($nilai, int $min, int $maks): ?int
    {
        $angka = filter_var($nilai, FILTER_VALIDATE_INT);

        return $angka !== false && $angka >= $min && $angka <= $maks ? $angka : null;
    }
}
