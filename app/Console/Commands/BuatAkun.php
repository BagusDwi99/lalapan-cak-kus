<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

// Command untuk membuat akun pengguna (Owner atau Kasir) lewat terminal.
//
// Dipakai saat menyiapkan basis data warung yang masih kosong: aplikasi tidak punya halaman daftar akun,
// dan akun TIDAK dibuat lewat seeder supaya kata sandinya hanya diketahui pemiliknya.
//
// Yang ditanyakan: nama, email, peran (owner atau kasir), lalu kata sandi dua kali.
// Kata sandi diketik lewat secret(), jadi ketikannya tidak terlihat di layar.
// Isian yang salah ditanyakan ulang:
// - email dengan format salah, atau email yang sudah terdaftar (huruf besar/kecil dianggap sama);
// - kata sandi kurang dari 8 karakter, atau tidak sama saat diulang.
//
// Kata sandi disimpan ter-hash oleh model User (cast 'password' => 'hashed'), jadi di sini
// tidak di-hash lagi. Pesan berhasil hanya menampilkan nama, email, dan peran.
//
// Cara menjalankan: php artisan akun:buat
class BuatAkun extends Command
{
    protected $signature = 'akun:buat';

    protected $description = 'Buat akun pengguna (Owner atau Kasir) dengan kata sandi yang diketik sendiri';

    // Pilihan peran, sama dengan isi kolom enum peran di tabel users.
    private const DAFTAR_PERAN = ['owner', 'kasir'];

    // Panjang kata sandi paling sedikit.
    private const PANJANG_MINIMAL = 8;

    public function handle(): int
    {
        // secret() butuh terminal yang bisa diketik. Tanpa itu (misalnya dijalankan otomatis),
        // kata sandi tidak bisa ditanyakan, jadi command berhenti tanpa membuat akun.
        if (! $this->input->isInteractive()) {
            $this->error('Command ini harus dijalankan langsung di terminal, karena kata sandi diketik sendiri.');

            return self::FAILURE;
        }

        $nama = $this->tanyaNama();
        $email = $this->tanyaEmail();
        $peran = $this->choice('Peran', self::DAFTAR_PERAN);
        $kataSandi = $this->tanyaKataSandi();

        // Kata sandi diberikan apa adanya: model User yang meng-hash saat disimpan.
        $user = User::create([
            'name' => $nama,
            'email' => $email,
            'peran' => $peran,
            'password' => $kataSandi,
        ]);

        $this->info('Akun berhasil dibuat.');
        $this->line("Nama : {$user->name}");
        $this->line("Email: {$user->email}");
        $this->line("Peran: {$user->peran}");

        return self::SUCCESS;
    }

    // Nama wajib diisi, paling banyak 255 karakter (panjang kolom name).
    private function tanyaNama(): string
    {
        while (true) {
            $nama = trim((string) $this->ask('Nama'));

            if ($nama === '') {
                $this->error('Nama wajib diisi.');
            } elseif (mb_strlen($nama) > 255) {
                $this->error('Nama paling banyak 255 karakter.');
            } else {
                return $nama;
            }
        }
    }

    // Email harus berformat benar dan belum dipakai akun lain.
    // Disimpan dalam huruf kecil, supaya "Budi@contoh.com" dan "budi@contoh.com" dianggap email yang sama.
    private function tanyaEmail(): string
    {
        while (true) {
            $email = mb_strtolower(trim((string) $this->ask('Email')));

            $validasi = Validator::make(['email' => $email], [
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            ], [
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak benar, contoh: nama@contoh.com.',
                'email.max' => 'Email paling banyak 255 karakter.',
                'email.unique' => 'Email ini sudah terdaftar. Pakai email lain.',
            ]);

            if ($validasi->fails()) {
                $this->error($validasi->errors()->first('email'));

                continue;
            }

            return $email;
        }
    }

    // Kata sandi diketik dua kali tanpa terlihat. Jika terlalu pendek atau tidak sama, keduanya ditanyakan ulang.
    private function tanyaKataSandi(): string
    {
        while (true) {
            $kataSandi = (string) $this->secret('Kata sandi (minimal ' . self::PANJANG_MINIMAL . ' karakter)');

            if (mb_strlen($kataSandi) < self::PANJANG_MINIMAL) {
                $this->error('Kata sandi minimal ' . self::PANJANG_MINIMAL . ' karakter.');

                continue;
            }

            $ulangi = (string) $this->secret('Ulangi kata sandi');

            if ($ulangi !== $kataSandi) {
                $this->error('Kata sandi tidak sama. Ketik ulang keduanya.');

                continue;
            }

            return $kataSandi;
        }
    }
}
