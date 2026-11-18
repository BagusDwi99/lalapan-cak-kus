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
        if ($request->user()->peran !== 'owner') {
            return redirect('/kasir');
        }

        // Owner melihat laba, ringkasan bulanan, grafik, menu terlaris, dan bahan menipis.
        return view('dasbor', $dasbor->dataOwner());
    }
}
