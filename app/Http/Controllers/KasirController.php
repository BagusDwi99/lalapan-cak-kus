<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransaksiRequest;
use App\Models\Menu;
use App\Models\TutupBuku;
use App\Services\TransaksiService;

// Halaman kasir: mencatat transaksi penjualan baru dengan cepat.
// Bisa diakses kasir maupun owner. Riwayat transaksi ada di TransaksiController.
class KasirController extends Controller
{
    // Menampilkan halaman kasir: daftar menu di kiri, keranjang pesanan di kanan.
    public function index()
    {
        // Data untuk halaman kasir. Sengaja hanya nama, harga jual, stok, dan komposisi:
        // HPP, harga rata-rata, dan laba TIDAK dikirim ke browser.
        $semuaMenu = Menu::with('bahanBaku')->orderBy('nama')->get();

        $daftarMenu = $semuaMenu->map(function ($menu) {
            // Perhitungannya ada di model Menu; controller hanya menyusun data untuk tampilan.
            $bahanMenipis = $menu->bahanPalingMenipis();

            return [
                'id' => $menu->id,
                'nama' => $menu->nama,
                'kategori' => $menu->kategori, // untuk mengelompokkan: Menu Utama lalu Tambahan
                // Harga selalu dibaca dari tabel menu, tidak pernah ditulis langsung di kode.
                'harga' => (float) $menu->harga_jual,
                // Perkiraan porsi maksimal saat halaman dibuka (0 = habis, null = menu tanpa komposisi).
                // Setelah itu sisa porsi dihitung ulang di browser sesuai isi keranjang.
                'porsiMaksimal' => $menu->hitungPorsiMaksimal(),
                // Komposisi: bahan apa saja dan berapa per porsi, untuk menghitung batas jumlah di keranjang.
                'komposisi' => $menu->bahanBaku->map(fn ($bahan) => [
                    'bahan_baku_id' => $bahan->id,
                    'jumlah' => (float) $bahan->pivot->jumlah,
                ])->values(),
                // Bahan yang stoknya <= stok minimum, untuk teks peringatan di kartu menu.
                'menipis' => $bahanMenipis ? [
                    'nama' => $bahanMenipis->nama,
                    'stok' => (float) $bahanMenipis->stok,
                    'satuan' => $bahanMenipis->satuan,
                ] : null,
            ];
        });

        // Bahan baku yang dipakai menu, beserta stok saat ini. Dikumpulkan dari komposisi semua menu,
        // unique('id') supaya bahan yang dipakai beberapa menu (misalnya Ayam Potong) hanya muncul sekali.
        $daftarBahan = $semuaMenu->pluck('bahanBaku')->flatten()->unique('id')->map(fn ($bahan) => [
            'id' => $bahan->id,
            'nama' => $bahan->nama,
            'satuan' => $bahan->satuan,
            'stok' => (float) $bahan->stok,
        ])->values();

        return view('kasir.index', [
            'daftarMenu' => $daftarMenu,
            'daftarBahan' => $daftarBahan,
            // Jika hari ini sudah ditutup buku, tombol Simpan dinonaktifkan sejak awal.
            'sudahTutupBuku' => TutupBuku::whereDate('tanggal', today())->exists(),
            // Jika penyimpanan gagal (misalnya stok tidak cukup), isi keranjang dikembalikan
            // dari data formulir sebelumnya, supaya kasir tidak perlu memilih ulang.
            'keranjangAwal' => array_values(old('item', [])),
        ]);
    }

    // Menyimpan transaksi. Validasi lewat TransaksiRequest, seluruh prosesnya di TransaksiService.
    public function store(TransaksiRequest $request, TransaksiService $transaksiService)
    {
        $transaksi = $transaksiService->simpan(
            // Tanggal selalu hari ini menurut server (WITA). Tanggal yang dikirim dari formulir diabaikan.
            today()->toDateString(),
            $request->validated('item'),
            $request->user()->id,
            $request->validated('metode_pembayaran'),
            // Kosong (QRIS) menjadi null; selain itu diubah ke angka.
            $request->filled('uang_diterima') ? (float) $request->validated('uang_diterima') : null
        );

        // Tetap di halaman kasir supaya bisa langsung melayani pembeli berikutnya.
        // Ringkasan pembayaran dikirim lewat flash untuk pop up "Transaksi Berhasil".
        return redirect('/kasir')->with('transaksiTersimpan', [
            'total' => (float) $transaksi->total,
            'metode_pembayaran' => $transaksi->metode_pembayaran,
            'uang_diterima' => $transaksi->uang_diterima === null ? null : (float) $transaksi->uang_diterima,
            // Kembalian dihitung di model Transaksi (null untuk QRIS).
            'kembalian' => $transaksi->hitungKembalian(),
        ]);
    }
}
