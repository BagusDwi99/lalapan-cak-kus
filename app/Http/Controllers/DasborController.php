<?php

namespace App\Http\Controllers;

use App\Services\DasborService;
use Illuminate\Http\Request;

// Halaman dasbor (khusus owner). Kasir dialihkan ke halaman Kasir.
// Perhitungannya berada di DasborService.
class DasborController extends Controller
{
    public function index(Request $request, DasborService $dasbor)
    {
        // Kasir tidak punya Dasbor: langsung ke halaman Kasir.
        // Bagian khusus kasir di dasbor.blade.php dan DasborService::dataKasir() sengaja belum dihapus
        // (daftar bahan baku menipis belum ada di halaman Kasir maupun Transaksi Harian).
        if ($request->user()->peran !== 'owner') {
            return redirect('/kasir');
        }

        // Owner melihat laba, ringkasan bulanan, grafik, dan menu terlaris.
        $tampilkanLaba = $request->user()->bolehLihatLaba();

        $data = $tampilkanLaba ? $dasbor->dataOwner() : $dasbor->dataKasir();

        return view('dasbor', $data + ['tampilkanLaba' => $tampilkanLaba]);
    }
}
