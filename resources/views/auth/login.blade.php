<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Warung Lalapan Cak Kus</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">

    {{-- Palet, huruf Plus Jakarta Sans, dan gaya kartu yang sama dengan halaman lain --}}
    @include('partials.gaya')
    <style>
        /* Layar HP: target sentuh minimal 44px (aturan yang sama dengan .isi-halaman di partials/gaya) */
        @media (max-width: 767.98px) {
            #form-login .btn, #form-login .form-control { min-height: 44px; }
        }
    </style>
</head>
<body>
    {{-- d-flex + align-items-center + justify-content-center membuat kotak login berada di tengah layar.
         px-3: jarak tepi di layar ponsel. --}}
    <div class="d-flex align-items-center justify-content-center min-vh-100 px-3">
        <div style="width: 100%; max-width: 400px;">
            {{-- Nama warung di atas kartu --}}
            <div class="text-center mb-3">
                <div class="fw-bold" style="font-size: 18px;">Lalapan Cak Kus</div>
                <div class="subjudul" style="font-size: 12px;">Sistem Pencatatan Stok &amp; Laba</div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h1 class="h3 mb-1" style="font-size: 24px; font-weight: 600;">Masuk</h1>
                    <div class="subjudul mb-4">Gunakan email dan kata sandi akun Anda.</div>

                    {{-- Pesan umum: email/kata sandi salah, atau terlalu banyak percobaan.
                         Tidak menyebut bagian mana yang salah, jadi tidak ada kolom yang ditandai merah. --}}
                    @error('login')
                        <div class="alert alert-danger" role="alert" id="pesan-login">{{ $message }}</div>
                    @enderror

                    <form method="POST" action="/login" id="form-login">
                        {{-- Token wajib untuk setiap formulir POST di Laravel (perlindungan CSRF) --}}
                        @csrf

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            {{-- autocomplete="username": pengelola kata sandi browser mengenali kolom ini sebagai nama akun --}}
                            <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username"
                                   class="form-control @error('email') is-invalid @enderror"
                                   @if (! old('email')) autofocus @endif>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label">Kata sandi</label>
                            {{-- has-validation: sudut kanan tombol tetap membulat walaupun ada pesan galat di bawahnya --}}
                            <div class="input-group has-validation">
                                {{-- Jika email sudah terisi (setelah gagal masuk), fokus langsung ke kata sandi --}}
                                <input type="password" id="password" name="password" autocomplete="current-password"
                                       class="form-control @error('password') is-invalid @enderror"
                                       @if (old('email')) autofocus @endif>
                                {{-- Tombol tampilkan/sembunyikan kata sandi. Tombol asli, jadi bisa dengan Tab lalu Enter/Spasi.
                                     aria-label menjelaskan aksinya untuk pembaca layar dan ikut berganti. --}}
                                <button type="button" class="btn btn-outline-secondary tombol-sandi" id="tombol-sandi"
                                        aria-controls="password" aria-label="Tampilkan kata sandi">Tampilkan</button>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100" id="tombol-masuk">Masuk</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script>
        (function () {
            const isian = document.getElementById('password');
            const tombolSandi = document.getElementById('tombol-sandi');
            const tombolMasuk = document.getElementById('tombol-masuk');

            // Tampilkan/sembunyikan kata sandi: jenis isian diganti antara "password" dan "text".
            tombolSandi.addEventListener('click', function () {
                const tampil = isian.type === 'password';
                isian.type = tampil ? 'text' : 'password';
                tombolSandi.textContent = tampil ? 'Sembunyikan' : 'Tampilkan';
                tombolSandi.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            });

            // Setelah ditekan, tombol Masuk nonaktif bertuliskan "Memproses..." supaya tidak terkirim dua kali.
            // Kata sandi disembunyikan lagi supaya tidak disimpan browser sebagai teks biasa.
            document.getElementById('form-login').addEventListener('submit', function () {
                isian.type = 'password';
                tombolMasuk.disabled = true;
                tombolMasuk.textContent = 'Memproses...';
            });

            // Kembali ke halaman ini lewat tombol Back browser (halaman dari cache): tombol aktif lagi.
            window.addEventListener('pageshow', function () {
                tombolMasuk.disabled = false;
                tombolMasuk.textContent = 'Masuk';
            });
        })();
    </script>
</body>
</html>
