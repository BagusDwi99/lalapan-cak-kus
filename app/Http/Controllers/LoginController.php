<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

// Mengatur proses masuk (login) dan keluar (logout).
class LoginController extends Controller
{
    // Batas percobaan masuk yang gagal: 5 kali per 60 detik untuk pasangan email dan alamat IP yang sama.
    private const MAKS_PERCOBAAN = 5;
    private const DETIK_TUNGGU = 60;

    // Menampilkan halaman formulir login.
    public function showForm()
    {
        return view('auth.login');
    }

    // Memeriksa email dan kata sandi yang dikirim dari formulir login.
    public function login(Request $request)
    {
        // Pastikan kedua isian tidak kosong dan email berformat benar.
        $kredensial = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        // Kunci pencatat percobaan: email (huruf kecil) + alamat IP, contoh "owner@cakkus.test|127.0.0.1".
        // RateLimiter menyimpan hitungannya di cache Laravel.
        $kunci = Str::lower($kredensial['email']) . '|' . $request->ip();

        // Sudah 5 kali gagal dalam semenit: tolak dulu tanpa memeriksa kata sandi.
        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PERCOBAAN)) {
            return back()
                ->withErrors(['login' => 'Terlalu banyak percobaan masuk. Coba lagi dalam ' . RateLimiter::availableIn($kunci) . ' detik.'])
                ->onlyInput('email');
        }

        // Auth::attempt mencocokkan email dan kata sandi dengan tabel users.
        // Hasilnya true jika cocok, dan pengguna langsung tercatat sudah masuk.
        if (Auth::attempt($kredensial)) {
            // Berhasil: hitungan percobaan gagal dihapus.
            RateLimiter::clear($kunci);

            // Buat ulang ID sesi untuk mencegah pencurian sesi (session fixation).
            $request->session()->regenerate();

            // intended() mengarahkan ke halaman yang tadi ingin dibuka. Jika tidak ada,
            // ke halaman awal sesuai peran: owner ke /dasbor, kasir ke /kasir.
            return redirect()->intended(Auth::user()->halamanAwal());
        }

        // Gagal: catat satu percobaan (hitungan hilang sendiri setelah 60 detik).
        RateLimiter::hit($kunci, self::DETIK_TUNGGU);

        // Pesan umum, tanpa menyebut email atau kata sandi yang salah, supaya orang lain
        // tidak bisa menebak email mana yang terdaftar. Disimpan dengan kunci "login"
        // (bukan "email") supaya kolom email tidak ditandai merah seolah-olah emailnya yang salah.
        // onlyInput('email') supaya email tetap terisi, kata sandi dikosongkan.
        return back()
            ->withErrors(['login' => 'Email atau kata sandi salah.'])
            ->onlyInput('email');
    }

    // Mengeluarkan pengguna dan menghapus sesinya.
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
