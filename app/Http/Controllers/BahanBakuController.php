<?php

namespace App\Http\Controllers;

use App\Http\Requests\BahanBakuRequest;
use App\Models\BahanBaku;

// Mengatur halaman daftar, tambah, ubah, dan hapus bahan baku.
class BahanBakuController extends Controller
{
    // Halaman daftar bahan baku: semua bahan tanpa pagination (jumlahnya sedikit),
    // bahan habis paling atas, lalu stok menipis, lalu sisanya menurut nama.
    public function index()
    {
        // Semua bahan dikirim ke tampilan. Pencarian nama dilakukan di browser (langsung saat diketik),
        // karena jumlah bahan sedikit dan semuanya sudah tampil di satu halaman.
        $daftarBahanBaku = BahanBaku::query()
            // Barang masuk terbaru ikut dimuat untuk kolom Harga Beli Terakhir.
            ->with('barangMasukTerakhir')
            // Urutan: habis (stok 0) paling atas, lalu stok menipis, lalu sisanya; di dalam kelompok menurut nama.
            ->orderByRaw('CASE WHEN stok <= 0 THEN 0 WHEN stok <= stok_minimum THEN 1 ELSE 2 END')
            ->orderBy('nama')
            ->get();

        // Ringkasan untuk subjudul. "Perlu segera dibeli" = stok menipis yang belum habis.
        $ringkasan = [
            'jumlah' => $daftarBahanBaku->count(),
            'habis' => $daftarBahanBaku->filter(fn ($bahan) => $bahan->statusStok() === 'habis')->count(),
            'menipis' => $daftarBahanBaku->filter(fn ($bahan) => $bahan->statusStok() === 'menipis')->count(),
        ];

        return view('bahan_baku.index', compact('daftarBahanBaku', 'ringkasan'));
    }

    // Formulir tambah bahan baku.
    public function create()
    {
        // Objek kosong supaya formulir tambah dan ubah bisa memakai tampilan yang sama.
        $bahanBaku = new BahanBaku(['stok' => 0, 'harga_rata_rata' => 0]);

        return view('bahan_baku.create', compact('bahanBaku'));
    }

    // Menyimpan bahan baku baru. Validasi sudah dijalankan oleh BahanBakuRequest.
    public function store(BahanBakuRequest $request)
    {
        // validated() berisi nama, satuan, dan stok_minimum. Stok dan harga rata-rata selalu mulai dari 0:
        // stok awal tanpa harga beli akan mencampur harga rata-rata dengan nilai 0, sehingga HPP terlalu kecil
        // dan laba terlihat lebih besar dari kenyataan. Stok pertama dicatat lewat Barang Masuk.
        $bahanBaku = BahanBaku::create($request->validated() + ['stok' => 0, 'harga_rata_rata' => 0]);

        // Pesan berhasil beserta tautan ke formulir Barang Masuk dengan bahan ini sudah terpilih.
        return redirect('/bahan-baku')
            ->with('berhasil', "Bahan baku {$bahanBaku->nama} berhasil ditambahkan.")
            ->with('tautan', [
                'url' => '/barang-masuk/create?bahan_baku_id=' . $bahanBaku->id,
                'teks' => "Catat barang masuk untuk {$bahanBaku->nama}",
            ]);
    }

    // Formulir ubah bahan baku.
    public function edit(BahanBaku $bahanBaku)
    {
        return view('bahan_baku.edit', [
            'bahanBaku' => $bahanBaku,
            // Satuan dikunci jika sudah dipakai di resep, pembelian, atau stoknya lebih dari 0.
            'satuanTerkunci' => $bahanBaku->satuanTerkunci(),
        ]);
    }

    // Menyimpan perubahan bahan baku.
    public function update(BahanBakuRequest $request, BahanBaku $bahanBaku)
    {
        // validated() hanya berisi nama, satuan, dan stok_minimum.
        // Stok dan harga rata-rata tidak ikut berubah.
        $bahanBaku->update($request->validated());

        return redirect('/bahan-baku')
            ->with('berhasil', "Bahan baku {$bahanBaku->nama} berhasil diubah.");
    }

    // Menghapus bahan baku, kecuali jika masih dipakai di data lain.
    public function destroy(BahanBaku $bahanBaku)
    {
        // Ditolak jika masih dipakai di resep menu.
        if ($bahanBaku->menu()->exists()) {
            $namaMenu = $bahanBaku->menu()->pluck('nama')->implode(', ');

            return back()->with('gagal',
                "Bahan baku {$bahanBaku->nama} tidak dapat dihapus karena masih dipakai di resep menu: {$namaMenu}. "
                . 'Hapus dulu bahan ini dari resep menu tersebut.');
        }

        // Ditolak jika sudah punya riwayat barang masuk.
        if ($bahanBaku->barangMasuk()->exists()) {
            return back()->with('gagal',
                "Bahan baku {$bahanBaku->nama} tidak dapat dihapus karena sudah punya riwayat barang masuk. "
                . 'Riwayat ini dibutuhkan untuk perhitungan harga rata-rata dan laporan.');
        }

        // Ditolak jika sudah punya riwayat pemakaian dari transaksi penjualan (data peramalan).
        if ($bahanBaku->pemakaianBahan()->exists()) {
            return back()->with('gagal',
                "Bahan baku {$bahanBaku->nama} tidak dapat dihapus karena sudah punya riwayat pemakaian dari transaksi penjualan. "
                . 'Riwayat ini dibutuhkan untuk prediksi kebutuhan stok.');
        }

        // Ditolak jika sudah punya riwayat prediksi.
        if ($bahanBaku->prediksi()->exists()) {
            return back()->with('gagal',
                "Bahan baku {$bahanBaku->nama} tidak dapat dihapus karena sudah punya riwayat prediksi kebutuhan stok.");
        }

        $nama = $bahanBaku->nama;
        $bahanBaku->delete();

        return redirect('/bahan-baku')->with('berhasil', "Bahan baku {$nama} berhasil dihapus.");
    }
}
