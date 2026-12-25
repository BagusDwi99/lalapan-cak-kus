<?php

namespace App\Http\Controllers;

use App\Http\Requests\BiayaOperasionalRequest;
use App\Models\BiayaOperasional;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Mengatur biaya operasional warung (khusus owner). Satu baris = satu kali bayar, dengan tanggal bayar sebenarnya.
// Jenis biaya (BiayaOperasional::JENIS): gas, bumbu dan pelengkap, bulanan (sewa, listrik, air, gaji), tak terduga.
// Berbeda dengan barang masuk, biaya operasional boleh diubah dan dihapus, karena hanya catatan beban
// dan tidak memengaruhi stok maupun modal per satuan bahan.
//
// Semua dikerjakan di SATU halaman (/biaya-operasional): pilih bulan, catat biaya lewat satu formulir,
// dan lihat daftar biaya bulan itu di bawahnya. Halaman Ubah tetap terpisah.
class BiayaOperasionalController extends Controller
{
    // Halaman utama: pemilih bulan, formulir Tambah Biaya, dan daftar biaya satu bulan (per jenis).
    // Bulan dari alamat (?bulan=11&tahun=2026), bawaan bulan berjalan, paling lambat bulan berjalan
    // (tanggal bayar tidak boleh melewati hari ini, jadi bulan depan tidak berguna).
    public function index(Request $request)
    {
        $bulanTerpilih = $this->bulanDariAlamat($request);
        $bulanLalu = $bulanTerpilih->copy()->subMonth();

        // Biaya bulan terpilih, urut tanggal bayar, dikelompokkan per jenis (urutan BiayaOperasional::JENIS).
        $biayaBulanIni = BiayaOperasional::dalamBulan($bulanTerpilih)->orderBy('tanggal')->orderBy('id')->get();
        $kelompok = [];
        foreach (array_keys(BiayaOperasional::JENIS) as $jenis) {
            $kelompok[$jenis] = $biayaBulanIni->where('jenis', $jenis)->values();
        }
        $totalBulanIni = (float) $biayaBulanIni->sum('jumlah');

        // Perbandingan total dengan bulan sebelumnya (hanya jika bulan sebelumnya punya biaya).
        $perbandingan = null;
        if (BiayaOperasional::dalamBulan($bulanLalu)->exists()) {
            $perbandingan = [
                'selisih' => $totalBulanIni - (float) BiayaOperasional::dalamBulan($bulanLalu)->sum('jumlah'),
                // Nama bulan saja jika tahunnya sama ("Oktober"), dengan tahun jika berbeda ("Desember 2025").
                'bulan' => $bulanLalu->year === $bulanTerpilih->year ? $bulanLalu->locale('id')->translatedFormat('F') : BiayaOperasional::namaBulan($bulanLalu),
            ];
        }

        // Biaya bulanan yang BELUM dicatat bulan ini: nama dari bulan sumber (bulan sebelumnya, atau bulan
        // terakhir yang punya biaya bulanan) yang belum ada di bulan terpilih. Dipakai untuk pilihan nama di
        // formulir (jumlahnya dari bulan sumber) dan pengingat "Belum dicatat" di atas daftar.
        $sumber = $this->sumberDaftarBulanan($bulanTerpilih);
        $namaTercatat = $kelompok['bulanan']->map(fn ($b) => mb_strtolower($b->nama));
        $belumDicatat = $sumber['biaya']
            ->reject(fn ($b) => $namaTercatat->contains(mb_strtolower($b->nama)))
            ->map(fn ($b) => ['nama' => $b->nama, 'jumlahLalu' => (float) $b->jumlah])
            ->values();

        // Jenis yang terpilih di formulir. Saat halaman dibuka tidak ada yang terpilih (null), kecuali:
        // - simpan tadi gagal divalidasi: jenis yang tadi dikirim (old);
        // - dibuka dari tautan pengingat "Belum dicatat" (?jenis=bulanan&nama=Sampah): Bulanan.
        $jenisTerpilih = old('jenis') ?? ($request->query('jenis') === 'bulanan' ? 'bulanan' : null);
        if (! is_string($jenisTerpilih) || ! isset(BiayaOperasional::JENIS[$jenisTerpilih])) {
            $jenisTerpilih = null;
        }

        return view('biaya_operasional.index', [
            'bulanTerpilih' => $bulanTerpilih,
            'kelompok' => $kelompok,
            'totalBulanIni' => $totalBulanIni,
            'perbandingan' => $perbandingan,
            'belumDicatat' => $belumDicatat,
            'bulanSumber' => $sumber['bulan'],
            'jenisTerpilih' => $jenisTerpilih,
            // Nama bulanan yang dipilih lewat tautan pengingat (?nama=Sampah), jika memang belum dicatat.
            'namaDariTautan' => $belumDicatat->firstWhere('nama', $request->query('nama'))['nama'] ?? null,
            // Tanggal bawaan isian: hari ini untuk bulan berjalan, tanggal 1 untuk bulan yang sudah lewat.
            'tanggalBawaan' => $bulanTerpilih->isSameMonth(hariUsaha()) ? hariUsaha() : $bulanTerpilih->copy(),
            // Saran nama untuk kolom "Biaya bulanan baru" (nama biaya bulanan yang pernah dicatat).
            'daftarNamaBulanan' => BiayaOperasional::where('jenis', 'bulanan')->distinct()->orderBy('nama')->pluck('nama'),
            // Saran "Pernah dicatat" untuk bumbu: 6 nama berbeda yang paling baru (tidak peka huruf besar/kecil).
            'saranBumbu' => BiayaOperasional::where('jenis', 'bumbu')->orderByDesc('tanggal')->orderByDesc('id')->pluck('nama')
                ->unique(fn ($nama) => mb_strtolower($nama))->take(6)->values(),
        ]);
    }

    // Halaman Tambah lama sudah digabung ke halaman utama: alamat lama dialihkan, bulan dan tahun ikut terbawa.
    public function create(Request $request)
    {
        $bulan = $this->bulanDariAlamat($request);

        return redirect($this->alamatDaftar($bulan));
    }

    // Menyimpan satu biaya dari formulir Tambah Biaya, lalu kembali ke halaman utama pada bulan yang sama.
    // Formulir kembali kosong tanpa jenis terpilih, supaya biaya berikutnya tidak tercatat di jenis yang salah.
    public function store(BiayaOperasionalRequest $request)
    {
        $biaya = BiayaOperasional::create($request->dataBiaya());

        // Bulan halaman yang sedang dibuka (isian tersembunyi "halaman", contoh "2026-11").
        $halaman = $this->bulanDariTeks($request->input('halaman')) ?? $biaya->tanggal->copy()->startOfMonth();

        return redirect($this->alamatDaftar($halaman))
            ->with('berhasil', $this->keterangan($biaya) . ' berhasil dicatat.');
    }

    public function edit(BiayaOperasional $biayaOperasional)
    {
        return view('biaya_operasional.edit', [
            'biaya' => $biayaOperasional,
            'daftarNamaBulanan' => BiayaOperasional::where('jenis', 'bulanan')->distinct()->orderBy('nama')->pluck('nama'),
            // Tanggal sebelum bulan berjalan: laba bersih bulan itu di Laporan Laba Rugi ikut berubah.
            'periodeLalu' => $biayaOperasional->tanggal->lt(hariUsaha()->startOfMonth()),
        ]);
    }

    // Jenis tidak bisa diganti (BiayaOperasionalRequest mengambil jenis dari biaya yang diubah).
    // Setelah simpan, kembali ke halaman utama pada bulan biaya itu.
    public function update(BiayaOperasionalRequest $request, BiayaOperasional $biayaOperasional)
    {
        $biayaOperasional->update($request->dataBiaya());

        return redirect($this->alamatDaftar($biayaOperasional->tanggal))
            ->with('berhasil', $this->keterangan($biayaOperasional) . ' berhasil diubah.');
    }

    public function destroy(BiayaOperasional $biayaOperasional)
    {
        $keterangan = $this->keterangan($biayaOperasional);
        $bulan = $biayaOperasional->tanggal->copy();
        $biayaOperasional->delete();

        return redirect($this->alamatDaftar($bulan))->with('berhasil', "{$keterangan} berhasil dihapus.");
    }

    // Bulan dari alamat (?bulan=11&tahun=2026). Kosong atau tidak sah -> bulan berjalan;
    // bulan depan dan seterusnya -> bulan berjalan.
    private function bulanDariAlamat(Request $request): Carbon
    {
        $bulan = $this->angkaDalamRentang($request->query('bulan'), 1, 12);
        $tahun = $this->angkaDalamRentang($request->query('tahun'), 2000, 2100);
        $bulanIni = hariUsaha()->startOfMonth();
        $terpilih = $bulan && $tahun ? Carbon::create($tahun, $bulan, 1) : $bulanIni->copy();

        return $terpilih->gt($bulanIni) ? $bulanIni->copy() : $terpilih;
    }

    // Sumber daftar biaya bulanan: biaya bulanan pada bulan sebelum bulan terpilih.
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

    // Alamat halaman utama yang langsung menampilkan bulan suatu tanggal.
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
