<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') · Warung Lalapan Cak Kus</title>
    {{-- Bootstrap disimpan lokal di public/vendor/bootstrap, jadi tetap tampil tanpa internet.
         asset() menghasilkan alamat lengkap ke folder public. --}}
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">

    {{-- Gaya tampilan aplikasi (huruf, palet, komponen), dipakai juga oleh halaman login --}}
    @include('partials.gaya')

    {{-- Fungsi format bersama (formatRupiah). Dimuat di head supaya sudah siap
         sebelum skrip di dalam isi halaman dijalankan. --}}
    <script src="{{ asset('js/format.js') }}"></script>
    {{-- Perilaku kolom tanggal (komponen x-input-tanggal), tampil dd/mm/yyyy di semua browser --}}
    <script src="{{ asset('js/input-tanggal.js') }}"></script>
</head>
<body>
@php
    // Daftar menu sidebar, disusun per kelompok.
    // url      = alamat halaman
    // aktif    = pola alamat untuk menandai menu yang sedang dibuka (tanda * = termasuk sub-halaman;
    //            'transaksi*' juga cocok untuk rincian /transaksi/{id})
    // owner    = true jika menu hanya tampil untuk owner (kasir hanya melihat Kasir dan Transaksi Harian)
    // kelompok = judul kecil di atas kelompok menu (null = tanpa judul). Judul hanya tampil untuk owner.
    $daftarMenu = [
        ['judul' => 'Dasbor',                   'url' => '/dasbor',            'aktif' => 'dasbor*',            'owner' => true,  'kelompok' => null],
        // Pekerjaan harian: paling sering dipakai.
        ['judul' => 'Kasir',                    'url' => '/kasir',             'aktif' => 'kasir*',             'owner' => false, 'kelompok' => null],
        ['judul' => 'Transaksi Harian',         'url' => '/transaksi-harian',  'aktif' => 'transaksi*',         'owner' => false, 'kelompok' => null],
        ['judul' => 'Bahan Baku',               'url' => '/bahan-baku',        'aktif' => 'bahan-baku*',        'owner' => true,  'kelompok' => 'Data'],
        ['judul' => 'Menu',                     'url' => '/menu',              'aktif' => 'menu*',              'owner' => true,  'kelompok' => 'Data'],
        ['judul' => 'Barang Masuk',             'url' => '/barang-masuk',      'aktif' => 'barang-masuk*',      'owner' => true,  'kelompok' => 'Data'],
        ['judul' => 'Biaya Operasional',        'url' => '/biaya-operasional', 'aktif' => 'biaya-operasional*', 'owner' => true,  'kelompok' => 'Data'],
        ['judul' => 'Prediksi Kebutuhan Stok',  'url' => '/prediksi',          'aktif' => 'prediksi*',          'owner' => true,  'kelompok' => 'Analisis'],
        ['judul' => 'Laporan',                  'url' => '/laporan',           'aktif' => 'laporan*',           'owner' => true,  'kelompok' => 'Analisis'],
    ];

    $pengguna = auth()->user();
@endphp

<div class="tata-utama d-flex min-vh-100">
    {{-- Sidebar gelap di sebelah kiri. d-print-none: tidak ikut tercetak.
         Di layar HP (di bawah 768px) sidebar menjadi bilah di atas halaman. --}}
    <aside class="sidebar d-flex flex-column flex-shrink-0 d-print-none">
        <div class="d-flex align-items-start justify-content-between gap-2">
            <div>
                {{-- Nama warung menuju halaman awal: owner ke Dasbor, kasir ke Kasir --}}
                <a href="{{ $pengguna->halamanAwal() }}" class="sidebar-nama">Lalapan Cak Kus</a>
                <div class="sidebar-sub">Sistem Pencatatan Stok &amp; Laba</div>
            </div>
            {{-- Hanya tampil di HP: membuka dan menutup daftar halaman (collapse Bootstrap) --}}
            <button type="button" class="btn btn-keluar btn-menu-hp d-md-none" data-bs-toggle="collapse"
                    data-bs-target="#menu-sidebar" aria-expanded="false" aria-controls="menu-sidebar">Menu</button>
        </div>

        {{-- Di HP tersembunyi sampai tombol Menu ditekan. Di layar lebar (d-md-flex) selalu tampil. --}}
        <div class="sidebar-menu collapse d-md-flex flex-column flex-grow-1" id="menu-sidebar">
        <hr class="sidebar-garis">

        {{-- flex-grow-1 mendorong bagian pengguna ke bawah sidebar --}}
        <ul class="nav flex-column flex-grow-1">
            @php $kelompokSebelumnya = null; @endphp
            @foreach ($daftarMenu as $menu)
                {{-- Lewati menu khusus owner jika pengguna bukan owner --}}
                @if ($menu['owner'] && $pengguna->peran !== 'owner')
                    @continue
                @endif

                {{-- Judul kelompok kecil (DATA, ANALISIS) di awal setiap kelompok baru.
                     Kasir tidak pernah melihatnya karena semua menu berkelompok khusus owner. --}}
                @if ($menu['kelompok'] && $menu['kelompok'] !== $kelompokSebelumnya)
                    <li class="sidebar-kelompok" role="presentation">{{ $menu['kelompok'] }}</li>
                @endif
                @php $kelompokSebelumnya = $menu['kelompok']; @endphp

                <li class="nav-item">
                    {{-- request()->is() bernilai true jika alamat yang dibuka cocok dengan pola --}}
                    <a href="{{ $menu['url'] }}"
                       class="nav-link {{ request()->is($menu['aktif']) ? 'active' : '' }}"
                       @if (request()->is($menu['aktif'])) aria-current="page" @endif>
                        {{ $menu['judul'] }}
                    </a>
                </li>
            @endforeach
        </ul>

        <hr class="sidebar-garis">
        {{-- Nama pengguna yang sedang masuk dan tombol keluar --}}
        <div>
            <div class="sidebar-pengguna">{{ $pengguna->name }}</div>
            <div class="sidebar-peran">{{ ucfirst($pengguna->peran) }}</div>

            {{-- Keluar memakai POST, bukan link biasa, supaya aman dari CSRF --}}
            <form method="POST" action="/logout">
                @csrf
                <button type="submit" class="btn btn-keluar btn-sm w-100">Keluar</button>
            </form>
        </div>
        </div>{{-- akhir .sidebar-menu --}}
    </aside>

    {{-- Isi halaman --}}
    <main class="isi-halaman flex-grow-1">
        {{-- Pesan berhasil atau gagal dari controller, contoh: ->with('berhasil', '...').
             Berlaku untuk semua halaman. alert-dismissible + tombol close = bisa ditutup. --}}
        @if (session('berhasil'))
            <div class="alert alert-success alert-dismissible fade show">
                {{ session('berhasil') }}
                {{-- Tautan langkah berikutnya (tidak wajib), contoh: ->with('tautan', ['url' => ..., 'teks' => ...]) --}}
                @if (session('tautan'))
                    <a href="{{ session('tautan')['url'] }}" class="alert-link ms-1">{{ session('tautan')['teks'] }}</a>
                @endif
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif
        @if (session('gagal'))
            <div class="alert alert-danger alert-dismissible fade show">
                {{ session('gagal') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @yield('konten')
    </main>
</div>

{{-- JavaScript Bootstrap (versi bundle sudah termasuk Popper) untuk komponen
     seperti dropdown, modal, dan alert yang bisa ditutup.
     Ditaruh di akhir body supaya halaman tampil lebih dulu. --}}
<script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
