<?php

use App\Http\Controllers\BahanBakuController;
use App\Http\Controllers\BarangMasukController;
use App\Http\Controllers\BiayaOperasionalController;
use App\Http\Controllers\DasborController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PrediksiController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\TutupBukuController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Halaman login hanya untuk tamu (pengguna yang belum masuk).
// Pengguna yang sudah masuk akan diarahkan ke halaman awalnya (owner /dasbor, kasir /kasir).
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

// Semua halaman di dalam grup ini wajib login (middleware auth).
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Alamat utama diarahkan ke halaman awal sesuai peran (owner /dasbor, kasir /kasir).
    Route::get('/', fn (Request $request) => redirect($request->user()->halamanAwal()));

    // ===== Halaman untuk kasir dan owner =====
    // Kasir hanya boleh: halaman kasir (mencatat transaksi) dan transaksi harian (daftar dan rincian).

    // Dasbor khusus owner. Kasir yang membuka /dasbor dialihkan ke halaman Kasir (di DasborController),
    // bukan ditolak 403, karena alamat ini bisa saja masih tersimpan di browser kasir.
    Route::get('/dasbor', [DasborController::class, 'index'])->name('dasbor');

    // Kasir: halaman mencatat transaksi baru.
    Route::get('/kasir', [KasirController::class, 'index']);
    Route::post('/kasir', [KasirController::class, 'store']);

    // Alamat lama formulir transaksi diarahkan ke halaman kasir.
    // Ditulis sebelum resource supaya "create" tidak dibaca sebagai nomor transaksi.
    Route::redirect('/transaksi/create', '/kasir');

    // Transaksi Harian: daftar transaksi per hari, ringkasan, dan status tutup buku (gabungan
    // halaman Riwayat Transaksi dan Tutup Buku). Transaksi tidak bisa diubah atau dihapus.
    Route::get('/transaksi-harian', [TransaksiController::class, 'index']);

    // Alamat lama dialihkan ke Transaksi Harian, dengan query string tetap terbawa (contoh ?tanggal=2026-11-16).
    $keTransaksiHarian = fn (Request $request) => redirect('/transaksi-harian' . ($request->getQueryString() ? '?' . $request->getQueryString() : ''));
    Route::get('/transaksi', $keTransaksiHarian);
    Route::get('/riwayat-transaksi', $keTransaksiHarian);
    Route::get('/tutup-buku', $keTransaksiHarian);

    // Rincian satu transaksi.
    Route::resource('transaksi', TransaksiController::class)->only(['show']);

    // ===== Halaman khusus owner =====
    // Kasir yang membuka alamat di grup ini mendapat 403 (ditolak middleware peran:owner).
    Route::middleware('peran:owner')->group(function () {
        // Resource membuat 6 rute sekaligus: index, create, store, edit, update, destroy.
        // Rute show (lihat detail) tidak dipakai.
        Route::resource('bahan-baku', BahanBakuController::class)->except('show');
        Route::resource('menu', MenuController::class)->except('show');

        // Barang masuk hanya bisa dilihat dan ditambah, tidak bisa diubah atau dihapus.
        Route::resource('barang-masuk', BarangMasukController::class)->only(['index', 'create', 'store']);
        // Pratinjau ringkasan sebelum menyimpan (menghitung harga rata-rata baru tanpa menyimpan).
        Route::post('/barang-masuk/pratinjau', [BarangMasukController::class, 'pratinjau']);

        // Tutup buku harian (tombol di halaman Transaksi Harian). Kasir yang mengirim POST ini mendapat 403.
        Route::post('/transaksi-harian/tutup-buku', [TutupBukuController::class, 'store']);

        // Biaya operasional boleh diubah dan dihapus, jadi semua rute dipakai kecuali show.
        // "Salin dari bulan lalu" ditulis sebelum resource supaya /salin tidak dianggap id biaya.
        Route::get('/biaya-operasional/salin', [BiayaOperasionalController::class, 'salin']);
        Route::post('/biaya-operasional/salin', [BiayaOperasionalController::class, 'simpanSalinan']);
        Route::resource('biaya-operasional', BiayaOperasionalController::class)->except('show');

        // Prediksi: GET menampilkan hasil, POST (tombol Hitung Prediksi) menghitung dan menyimpan.
        Route::get('/prediksi', [PrediksiController::class, 'index']);
        Route::post('/prediksi', [PrediksiController::class, 'store']);

        // Laporan: tab Penjualan, Persediaan, dan Laba Rugi dalam satu halaman.
        Route::get('/laporan', [LaporanController::class, 'index']);
        // Alamat lama Laba Rugi dialihkan ke tab Laba Rugi, dengan bulan dan tahun tetap terbawa.
        Route::get('/laba-rugi', fn (Request $request) => redirect('/laporan?' . http_build_query(
            ['tab' => 'laba-rugi'] + $request->only(['bulan', 'tahun'])
        )));
    });
});
