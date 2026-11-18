<?php

namespace App\Http\Controllers;

use App\Http\Requests\BiayaOperasionalRequest;
use App\Http\Requests\SalinBiayaRequest;
use App\Models\BiayaOperasional;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Mengatur biaya operasional bulanan (khusus owner).
// Berbeda dengan barang masuk, biaya operasional boleh diubah dan dihapus,
// karena hanya catatan beban bulanan dan tidak memengaruhi stok maupun harga rata-rata.
class BiayaOperasionalController extends Controller
{
    // Halaman daftar, dikelompokkan per bulan. Penyaring bulan dan tahun langsung berjalan saat diubah.
    // Bawaan: tahun berjalan, semua bulan.
    public function index(Request $request)
    {
        // "tahun" ada di alamat tetapi kosong = pengguna memilih "Semua tahun".
        // "tahun" tidak ada sama sekali = halaman baru dibuka, pakai tahun berjalan.
        $tahun = $request->has('tahun') ? $this->angkaDalamRentang($request->query('tahun'), 2000, 2100) : now()->year;
        $bulan = $this->angkaDalamRentang($request->query('bulan'), 1, 12);

        // Semua biaya diambil sekali (tabel ini kecil: beberapa baris per bulan),
        // dipakai untuk daftar, total per bulan, dan tombol Salin.
        $semuaBiaya = BiayaOperasional::orderByDesc('periode')->orderBy('nama')->get();
        $kunciBulan = fn ($biaya) => $biaya->periode->format('Y-m');
        $totalPerBulan = $semuaBiaya->groupBy($kunciBulan)->map(fn ($daftar) => (float) $daftar->sum('jumlah'));

        // Biaya yang tampil sesuai penyaring, dikelompokkan per bulan, contoh ['2026-11' => [...], '2026-10' => [...]].
        $kelompokBiaya = $semuaBiaya
            ->filter(fn ($biaya) => (! $tahun || $biaya->periode->year === $tahun) && (! $bulan || $biaya->periode->month === $bulan))
            ->groupBy($kunciBulan);

        // Perbandingan subtotal dengan bulan sebelumnya (hanya jika bulan sebelumnya punya data).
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

        // Tombol "Salin dari <bulan lalu>": tampil jika bulan berjalan belum memuat semua nama biaya bulan lalu.
        $bulanIni = now()->startOfMonth();
        $bulanLalu = $bulanIni->copy()->subMonth();
        $belumDisalin = $this->namaBelumAda($bulanLalu, $bulanIni);

        // Keadaan kosong untuk satu bulan tertentu: tawarkan salin dari bulan sebelumnya jika ada datanya.
        $periodeKosong = $bulan && $tahun ? Carbon::create($tahun, $bulan, 1) : null;
        $salinKosong = $periodeKosong && $kelompokBiaya->isEmpty() && $totalPerBulan->has($periodeKosong->copy()->subMonth()->format('Y-m'))
            ? $periodeKosong->copy()->subMonth()
            : null;

        return view('biaya_operasional.index', [
            'kelompokBiaya' => $kelompokBiaya,
            'perbandingan' => $perbandingan,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'bulanLalu' => $belumDisalin->isNotEmpty() ? $bulanLalu : null,
            'periodeKosong' => $periodeKosong,
            'salinKosong' => $salinKosong,
        ]);
    }

    public function create(Request $request)
    {
        // Periode bawaan: dari alamat (?bulan=12&tahun=2026, misalnya dari keadaan kosong) atau bulan berjalan.
        $bulan = $this->angkaDalamRentang($request->query('bulan'), 1, 12);
        $tahun = $this->angkaDalamRentang($request->query('tahun'), 2000, 2100);
        $periode = $bulan && $tahun ? Carbon::create($tahun, $bulan, 1) : now()->startOfMonth();

        return view('biaya_operasional.create', [
            'biaya' => new BiayaOperasional(['periode' => $periode]),
            'daftarNama' => $this->daftarNama(),
        ]);
    }

    // Menyimpan biaya baru. Jika nama yang sama sudah ada di bulan yang sama (contoh: gas dibeli lagi),
    // tidak ditolak: pengguna diminta konfirmasi, lalu jumlahnya ditambahkan ke biaya yang sudah ada.
    public function store(BiayaOperasionalRequest $request)
    {
        $data = $request->dataBiaya();
        $namaPeriode = BiayaOperasional::namaBulan(Carbon::parse($data['periode']));
        $sudahAda = $this->cariBiaya($data['nama'], $data['periode']);

        if (! $sudahAda) {
            $biaya = BiayaOperasional::create($data);

            return redirect($this->alamatDaftar($biaya->periode))
                ->with('berhasil', "Biaya {$biaya->nama} {$namaPeriode} berhasil ditambahkan.");
        }

        // 1. Belum dikonfirmasi: kembali ke formulir (isian tetap) dan buka modal konfirmasi.
        //    Angka di modal hanya perkiraan; angka akhir dihitung ulang di langkah 2.
        if (! $request->boolean('tambahkan')) {
            return back()->withInput()->with('konfirmasiTambah', [
                'teks' => "{$sudahAda->nama} {$namaPeriode} sudah tercatat " . rupiah($sudahAda->jumlah) . '. '
                    . 'Tambahkan ' . rupiah($data['jumlah']) . ' sehingga menjadi ' . rupiah((float) $sudahAda->jumlah + (float) $data['jumlah']) . '?',
            ]);
        }

        // 2. Sudah dikonfirmasi (tombol Tambahkan): tambahkan jumlahnya di dalam DB::transaction.
        //    lockForUpdate(): permintaan lain yang mengubah biaya ini harus menunggu, jadi jumlah lama
        //    yang dibaca di sini pasti yang terbaru dan tidak ada penambahan yang hilang.
        $biaya = DB::transaction(function () use ($data) {
            $biaya = BiayaOperasional::where('nama', $data['nama'])->whereDate('periode', $data['periode'])->lockForUpdate()->first();

            // Biaya itu sempat dihapus di tab lain sebelum Tambahkan ditekan: catat sebagai biaya baru.
            if (! $biaya) {
                return BiayaOperasional::create($data);
            }

            $biaya->update(['jumlah' => round((float) $biaya->jumlah + (float) $data['jumlah'], 2)]);

            return $biaya;
        });

        return redirect($this->alamatDaftar($biaya->periode))
            ->with('berhasil', "{$biaya->nama} {$namaPeriode} ditambah " . rupiah($data['jumlah']) . ', total sekarang ' . rupiah($biaya->jumlah) . '.');
    }

    // Biaya dengan nama yang sama di periode yang sama (tidak peka huruf besar/kecil, mengikuti basis data).
    private function cariBiaya(string $nama, string $periode): ?BiayaOperasional
    {
        return BiayaOperasional::where('nama', $nama)->whereDate('periode', $periode)->first();
    }

    public function edit(BiayaOperasional $biayaOperasional)
    {
        return view('biaya_operasional.edit', [
            'biaya' => $biayaOperasional,
            'daftarNama' => $this->daftarNama(),
            // Periode sebelum bulan berjalan: laba bersih bulan itu di Laporan Laba Rugi ikut berubah.
            'periodeLalu' => $biayaOperasional->periode->lt(now()->startOfMonth()),
        ]);
    }

    public function update(BiayaOperasionalRequest $request, BiayaOperasional $biayaOperasional)
    {
        $biayaOperasional->update($request->dataBiaya());

        return redirect($this->alamatDaftar($biayaOperasional->periode))
            ->with('berhasil', "Biaya {$biayaOperasional->nama} " . BiayaOperasional::namaBulan($biayaOperasional->periode) . ' berhasil diubah.');
    }

    public function destroy(BiayaOperasional $biayaOperasional)
    {
        $keterangan = $biayaOperasional->nama . ' ' . BiayaOperasional::namaBulan($biayaOperasional->periode);
        $biayaOperasional->delete();

        // Kembali ke daftar dengan penyaring yang sama.
        return back()->with('berhasil', "Biaya {$keterangan} berhasil dihapus.");
    }

    // Formulir "Salin dari bulan lalu": satu baris per biaya bulan sumber yang belum ada di bulan tujuan.
    // ?dari=2026-10 = bulan sumber (bawaan: bulan lalu), ?bulan=12&tahun=2026 = bulan tujuan (bawaan: bulan berjalan).
    public function salin(Request $request)
    {
        $dari = $this->bulanDariTeks($request->query('dari')) ?? now()->startOfMonth()->subMonth();
        $bulan = $this->angkaDalamRentang($request->query('bulan'), 1, 12);
        $tahun = $this->angkaDalamRentang($request->query('tahun'), 2000, 2100);
        $tujuan = $bulan && $tahun ? Carbon::create($tahun, $bulan, 1) : now()->startOfMonth();

        return view('biaya_operasional.salin', [
            'dari' => $dari,
            'tujuan' => $tujuan,
            'adaDiSumber' => BiayaOperasional::whereDate('periode', $dari)->exists(),
            'daftarBaris' => $tujuan->equalTo($dari) ? collect() : $this->namaBelumAda($dari, $tujuan),
            // "Bulan lalu" hanya jika sumber tepat satu bulan sebelum tujuan; selain itu sebut nama bulannya.
            'labelSumber' => $tujuan->copy()->subMonth()->equalTo($dari) ? 'Bulan lalu' : BiayaOperasional::namaBulan($dari),
        ]);
    }

    // Menyimpan semua baris yang dicentang dalam SATU transaksi basis data: berhasil semua atau batal semua.
    public function simpanSalinan(SalinBiayaRequest $request)
    {
        $periode = Carbon::parse($request->input('periode'));
        $daftar = $request->validated('item');

        DB::transaction(function () use ($daftar, $periode) {
            foreach ($daftar as $baris) {
                BiayaOperasional::create(['nama' => $baris['nama'], 'jumlah' => $baris['jumlah'], 'periode' => $periode->toDateString()]);
            }
        });

        return redirect($this->alamatDaftar($periode))
            ->with('berhasil', count($daftar) . ' biaya disalin ke ' . BiayaOperasional::namaBulan($periode) . '.');
    }

    // Biaya bulan sumber yang namanya belum ada di bulan tujuan (tidak peka huruf besar/kecil).
    private function namaBelumAda(Carbon $sumber, Carbon $tujuan)
    {
        $namaTujuan = BiayaOperasional::whereDate('periode', $tujuan)->pluck('nama')->map(fn ($nama) => mb_strtolower($nama));

        return BiayaOperasional::whereDate('periode', $sumber)->orderBy('nama')->get()
            ->reject(fn ($biaya) => $namaTujuan->contains(mb_strtolower($biaya->nama)))
            ->values();
    }

    // Nama biaya yang pernah dicatat, untuk <datalist> supaya penulisannya seragam.
    private function daftarNama()
    {
        return BiayaOperasional::query()->distinct()->orderBy('nama')->pluck('nama');
    }

    // Alamat daftar yang langsung menampilkan bulan suatu biaya.
    private function alamatDaftar(Carbon $periode): string
    {
        return '/biaya-operasional?bulan=' . $periode->month . '&tahun=' . $periode->year;
    }

    // Angka bulat dalam rentang tertentu, atau null jika kosong atau tidak sah.
    private function angkaDalamRentang($nilai, int $min, int $maks): ?int
    {
        $angka = filter_var($nilai, FILTER_VALIDATE_INT);

        return $angka !== false && $angka >= $min && $angka <= $maks ? $angka : null;
    }

    // "2026-10" -> tanggal 1 Oktober 2026, atau null jika formatnya tidak sah.
    private function bulanDariTeks($teks): ?Carbon
    {
        if (! is_string($teks) || ! preg_match('/^(\d{4})-(\d{2})$/', $teks, $cocok)) {
            return null;
        }
        $bulan = (int) $cocok[2];

        return $bulan >= 1 && $bulan <= 12 ? Carbon::create((int) $cocok[1], $bulan, 1) : null;
    }
}
