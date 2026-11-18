<?php

namespace App\Http\Controllers;

use App\Http\Requests\PrediksiRequest;
use App\Models\BahanBaku;
use App\Services\PrediksiService;
use Illuminate\Http\Request;

// Halaman prediksi kebutuhan stok (khusus owner).
// Controller hanya meneruskan ke PrediksiService; tidak ada rumus di sini.
class PrediksiController extends Controller
{
    // Menampilkan tabel ringkasan semua bahan, penyaring, dan (jika bahan baku sudah dipilih)
    // rincian perhitungannya. Semua dihitung langsung, tidak ada yang disimpan ke tabel prediksi.
    public function index(Request $request, PrediksiService $prediksiService)
    {
        $bahanTerpilih = $request->filled('bahan_baku_id')
            ? BahanBaku::find($request->query('bahan_baku_id'))
            : null;

        // Tabel ringkasan semua bahan. Jika perhitungannya gagal, halaman tetap terbuka
        // dan tabel diganti pesan galat (rincian per bahan tetap bisa dibuka).
        try {
            $ringkasan = $prediksiService->ringkasan();
        } catch (\Throwable $galat) {
            report($galat); // dicatat di storage/logs supaya penyebabnya bisa diperiksa
            $ringkasan = null;
        }

        return view('prediksi.index', [
            'ringkasan' => $ringkasan,
            'daftarBahan' => BahanBaku::orderBy('nama')->get(['id', 'nama']),
            'bahanTerpilih' => $bahanTerpilih,
            'hasil' => $bahanTerpilih ? $prediksiService->hitung($bahanTerpilih) : null,
            'periodeN' => PrediksiService::PERIODE_N,
        ]);
    }

    // Tombol "Hitung Prediksi": hitung, simpan ke tabel prediksi, lalu tampilkan hasilnya.
    public function store(PrediksiRequest $request, PrediksiService $prediksiService)
    {
        $bahan = BahanBaku::findOrFail($request->validated('bahan_baku_id'));
        $hasil = $prediksiService->hitung($bahan);

        // Data belum cukup: tidak ada yang disimpan, halaman akan menampilkan pesannya.
        if (! $hasil['cukup']) {
            return redirect("/prediksi?bahan_baku_id={$bahan->id}");
        }

        $jumlahBaris = $prediksiService->simpan($hasil);

        // Kembali ke halaman (GET) supaya muat ulang halaman tidak mengirim formulir dua kali.
        return redirect("/prediksi?bahan_baku_id={$bahan->id}")
            ->with('berhasil', "Prediksi {$bahan->nama} berhasil dihitung dan disimpan ({$jumlahBaris} baris di tabel prediksi).");
    }
}
