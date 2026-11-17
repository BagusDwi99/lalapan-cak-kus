<?php

namespace App\Http\Controllers;

use App\Http\Requests\BarangMasukRequest;
use App\Models\BahanBaku;
use App\Models\BarangMasuk;
use App\Services\PrediksiService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;

// Mengatur pencatatan barang masuk (pembelian bahan baku).
// Mengikuti cara belanja warung: setiap pagi Owner membeli semua bahan sekaligus di pasar,
// dan nota berisi HARGA TOTAL per bahan. Satu kali belanja dicatat dalam satu formulir.
//
// Barang masuk tidak bisa diubah atau dihapus, seperti jurnal akuntansi:
// kesalahan dibetulkan dengan catatan baru, bukan dengan menghapus.
class BarangMasukController extends Controller
{
    // Daftar barang masuk per bulan (bawaan bulan berjalan), dikelompokkan per tanggal belanja.
    public function index(Request $request)
    {
        // 1. Filter. Nilai yang tidak sah dikembalikan ke bulan dan tahun berjalan.
        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);
        if ($bulan < 1 || $bulan > 12) {
            $bulan = now()->month;
        }
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = now()->year;
        }
        $bahanId = filter_var($request->query('bahan_baku_id'), FILTER_VALIDATE_INT) ?: null;

        $awalBulan = Carbon::create($tahun, $bulan, 1)->startOfDay();
        $rentang = [$awalBulan->toDateString(), $awalBulan->copy()->endOfMonth()->toDateString()];

        // Query dasar yang dipakai beberapa kali: barang masuk bulan itu (dan bahan itu, jika dipilih).
        $dasar = fn () => BarangMasuk::query()
            ->whereBetween('tanggal', $rentang)
            ->when($bahanId, fn ($query) => $query->where('bahan_baku_id', $bahanId));

        // 2. Satu baris per tanggal belanja, terbaru di atas: total belanja dan waktu pencatatan hari itu.
        //    Pagination per tanggal (10 hari belanja per halaman), bukan per baris bahan.
        $hariBelanja = $dasar()
            ->groupBy('tanggal')
            ->selectRaw('tanggal, SUM(total_harga) AS total, MIN(created_at) AS dicatat_awal, MAX(created_at) AS dicatat_akhir')
            ->orderByDesc('tanggal')
            ->paginate(10)
            ->withQueryString();

        // 3. Baris bahan untuk tanggal-tanggal di halaman ini, dikelompokkan per tanggal.
        $tanggalHalaman = $hariBelanja->getCollection()->map(fn ($hari) => $hari->tanggal->toDateString());
        $barisPerTanggal = $dasar()
            ->with('bahanBaku')
            ->whereIn('tanggal', $tanggalHalaman)
            ->orderBy('id')
            ->get()
            ->groupBy(fn ($barangMasuk) => $barangMasuk->tanggal->toDateString());

        return view('barang_masuk.index', [
            'hariBelanja' => $hariBelanja,
            'barisPerTanggal' => $barisPerTanggal,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'bahanId' => $bahanId,
            'namaBulan' => $awalBulan->locale('id')->translatedFormat('F Y'),
            // Ringkasan seluruh bulan (bukan hanya halaman ini).
            'totalBulan' => (float) $dasar()->sum('total_harga'),
            'jumlahHari' => $dasar()->distinct()->count('tanggal'),
            'daftarBahan' => BahanBaku::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    // Formulir "Catat Barang Masuk": satu kali belanja, banyak baris bahan.
    public function create(Request $request, PrediksiService $prediksiService)
    {
        // Panel "Rekomendasi belanja": dihitung oleh PrediksiService (sama dengan halaman Prediksi).
        // Jika perhitungan gagal, formulir tetap bisa dipakai; panel menampilkan pesan galat.
        try {
            $rekomendasi = $prediksiService->rekomendasiBelanja();
        } catch (\Throwable $galat) {
            report($galat); // dicatat di storage/logs supaya penyebabnya bisa diperiksa
            $rekomendasi = null;
        }

        // Data bahan untuk JavaScript formulir: satuan, stok sekarang, dan harga beli terakhir
        // (untuk info baris dan peringatan harga). Harga rata-rata tidak perlu di sini.
        $daftarBahan = BahanBaku::with('barangMasukTerakhir')->orderBy('nama')->get()->map(fn ($bahan) => [
            'id' => $bahan->id,
            'nama' => $bahan->nama,
            'satuan' => $bahan->satuan,
            'stok' => (float) $bahan->stok,
            'harga_terakhir' => $bahan->barangMasukTerakhir ? (float) $bahan->barangMasukTerakhir->harga_beli : null,
        ]);

        // Baris awal: isian sebelumnya jika validasi gagal; jika tidak, satu baris kosong.
        // ?bahan_baku_id=... (tautan dari halaman Bahan Baku) mengisi bahan di baris pertama.
        $barisAwal = old('item')
            ? array_values(old('item'))
            : [['bahan_baku_id' => $request->query('bahan_baku_id'), 'jumlah' => '', 'total_harga' => '']];

        return view('barang_masuk.create', [
            'daftarBahan' => $daftarBahan,
            'barisAwal' => $barisAwal,
            'tanggalAwal' => old('tanggal', today()->toDateString()),
            'batasHarga' => ['atas' => BarangMasuk::BATAS_HARGA_ATAS, 'bawah' => BarangMasuk::BATAS_HARGA_BAWAH],
            'rekomendasi' => $rekomendasi,
            // Untuk tombol "Pakai sebagai isian": hanya bahan yang datanya cukup (punya angka saran).
            'isianRekomendasi' => collect($rekomendasi['baris'] ?? [])
                ->where('cukup', true)
                ->map(fn ($baris) => ['bahan_baku_id' => $baris['bahan']->id, 'jumlah' => $baris['jumlahIsian']])
                ->values(),
            'jumlahHariData' => PrediksiService::JUMLAH_HARI,
        ]);
    }

    // Pratinjau untuk modal ringkasan: dihitung di server dengan rumus yang sama seperti saat menyimpan,
    // tetapi TIDAK menyimpan apa pun. Validasinya sama (BarangMasukRequest); jika gagal, Laravel
    // mengembalikan pesan kesalahan dalam bentuk JSON (kode 422) untuk ditampilkan di formulir.
    public function pratinjau(BarangMasukRequest $request)
    {
        $data = $request->validated();
        $daftarBahan = BahanBaku::with('barangMasukTerakhir')
            ->findMany(array_column($data['item'], 'bahan_baku_id'))
            ->keyBy('id');

        $baris = [];
        $total = 0;
        foreach ($data['item'] as $item) {
            $bahan = $daftarBahan[$item['bahan_baku_id']];
            $hargaPerSatuan = BarangMasuk::hitungHargaPerSatuan($item['total_harga'], $item['jumlah']);
            $hargaTerakhir = $bahan->barangMasukTerakhir ? (float) $bahan->barangMasukTerakhir->harga_beli : null;
            $rataBaru = $bahan->hitungHargaRataRataBaru($item['jumlah'], $item['total_harga']);

            $baris[] = [
                'nama' => $bahan->nama,
                'jumlah' => Number::format((float) $item['jumlah'], maxPrecision: 3, locale: 'id') . ' ' . $bahan->satuan,
                'total_harga' => rupiah($item['total_harga']),
                'harga_per_satuan' => rupiah($hargaPerSatuan, desimal: true) . ' / ' . $bahan->satuan,
                'rata_lama' => rupiah($bahan->harga_rata_rata),
                'rata_baru' => rupiah($rataBaru),
                'rata_baru_angka' => $rataBaru,
                'peringatan' => BarangMasuk::hargaJauhBerbeda($hargaPerSatuan, $hargaTerakhir),
                'harga_terakhir' => $hargaTerakhir === null ? null : rupiah($hargaTerakhir, desimal: true),
                'satuan' => $bahan->satuan,
            ];
            $total += $item['total_harga'];
        }

        return response()->json(['baris' => $baris, 'total' => rupiah($total)]);
    }

    // Menyimpan SEMUA baris belanja dalam SATU transaksi basis data.
    // Jika satu baris gagal, tidak ada yang tersimpan.
    public function store(BarangMasukRequest $request)
    {
        $data = $request->validated();

        $totalBelanja = DB::transaction(function () use ($data) {
            // Kunci semua bahan yang dibeli sekaligus (urut id supaya dua pencatatan bersamaan tidak saling
            // menunggu). lockForUpdate(): transaksi lain yang memakai bahan yang sama harus menunggu,
            // jadi stok dan harga rata-rata yang dibaca di sini pasti yang terbaru.
            $daftarBahan = BahanBaku::whereIn('id', array_column($data['item'], 'bahan_baku_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $total = 0;
            foreach ($data['item'] as $item) {
                $bahan = $daftarBahan[$item['bahan_baku_id']];

                // 1. Harga rata-rata baru (moving average cost) dari total harga nota.
                $rataBaru = $bahan->hitungHargaRataRataBaru($item['jumlah'], $item['total_harga']);

                // 2. Perbarui stok dan harga rata-rata bahan baku.
                $bahan->update([
                    'stok' => round($bahan->stok + $item['jumlah'], 3),
                    'harga_rata_rata' => $rataBaru,
                ]);

                // 3. Simpan catatan barang masuk: total dari nota apa adanya, harga per satuan untuk tampilan.
                $bahan->barangMasuk()->create([
                    'tanggal' => $data['tanggal'],
                    'jumlah' => $item['jumlah'],
                    'total_harga' => $item['total_harga'],
                    'harga_beli' => BarangMasuk::hitungHargaPerSatuan($item['total_harga'], $item['jumlah']),
                    'harga_rata_rata_setelah' => $rataBaru,
                ]);

                $total += $item['total_harga'];
            }

            return $total;
        });

        // Kembali ke daftar bulan dari tanggal belanja itu.
        $tanggal = Carbon::parse($data['tanggal']);

        return redirect('/barang-masuk?bulan=' . $tanggal->month . '&tahun=' . $tanggal->year)
            ->with('berhasil', count($data['item']) . ' bahan tercatat, total belanja ' . rupiah($totalBelanja) . '.');
    }
}
