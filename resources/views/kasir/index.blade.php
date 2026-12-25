@extends('layouts.app')

@section('judul', 'Kasir')

@section('konten')
    @php
        // Kartu menu merah ("hampir habis") jika sisa porsinya <= angka ini.
        // Ini peringatan untuk MENJUAL (berapa porsi lagi yang bisa dilayani), berbeda dengan
        // stok_minimum per bahan yang dipakai untuk BELANJA (pop up saat tutup buku).
        // Dipakai Blade (keadaan awal) dan JavaScript (setiap isi keranjang berubah) lewat @json di bawah.
        $BATAS_PORSI_MENIPIS = 5;
        // Format stok gaya Indonesia tanpa nol di belakang koma: 6.5 -> "6,5", 4 -> "4".
        $formatStok = fn ($angka) => Number::format($angka, maxPrecision: 3, locale: 'id');
    @endphp

    {{-- Gaya khusus halaman kasir --}}
    <style>
        /* Dua kolom: menu sekitar 65%, pesanan sekitar 35%. Di layar sempit menjadi satu kolom. */
        .tata-kasir { display: grid; grid-template-columns: minmax(0, 65fr) minmax(320px, 35fr); gap: 20px; align-items: start; }
        @media (max-width: 991.98px) { .tata-kasir { grid-template-columns: minmax(0, 1fr); } }

        /* Panel pesanan menempel di atas saat halaman digulir */
        .kolom-pesanan { position: sticky; top: 24px; }

        /* Baris penyaring: tombol bersegmen kategori dan kolom cari */
        .baris-saring { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-bottom: 20px; }
        .baris-saring .kolom-cari { flex: 1 1 220px; }

        /* Grid kartu menu: 3 kartu per baris (2 di layar kecil) */
        .grid-menu { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
        @media (max-width: 767.98px) { .grid-menu { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

        /* Kelompok menu: Menu Utama lalu Tambahan, berjarak 20px */
        .kelompok-menu + .kelompok-menu { margin-top: 20px; }
        .judul-kelompok { margin-bottom: 10px; font-size: 13px; font-weight: 700; color: var(--teks-muted); }

        /* Kartu menu berupa tombol: mengklik di mana saja pada kartu sama dengan menekan Tambah */
        .kartu-menu {
            position: relative; display: flex; flex-direction: column; align-items: flex-start; gap: 2px; min-height: 150px;
            padding: 16px; text-align: left; color: var(--teks); background: #fff;
            border: 1px solid var(--card-border); border-radius: 14px;
            transition: border-color .15s, background-color .15s;
        }
        .kartu-menu:hover:not(:disabled) { border-color: var(--primary); }
        .kartu-menu:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
        .kartu-menu-nama { font-size: 15px; font-weight: 600; line-height: 1.3; padding-right: 30px; }
        .kartu-menu-harga { font-size: 18px; font-weight: 800; letter-spacing: -.01em; }
        /* Sisa porsi: selalu tampil. Biasa = redup; hampir habis = merah tebal. */
        .teks-sisa { font-size: 13px; color: var(--teks-muted); }
        .teks-pembatas { font-size: 12.5px; line-height: 1.35; color: var(--danger); }
        .kartu-menu-tombol {
            display: flex; align-items: center; justify-content: center; width: 100%; min-height: 40px; margin-top: auto;
            padding: 0 12px; border: 1px solid var(--biru-awan); border-radius: 10px;
            color: var(--primary); font-size: 14px; font-weight: 600; background: #fff;
        }
        /* Jarak antara teks sisa porsi dan tombol Tambah / label Habis */
        .kartu-menu > .teks-sisa, .kartu-menu > .teks-pembatas { margin-bottom: 10px; }
        .kartu-menu > .teks-sisa:has(+ .teks-pembatas:not(.d-none)) { margin-bottom: 0; }
        .kartu-menu:hover:not(:disabled) .kartu-menu-tombol { background: var(--primary-tipis); border-color: var(--primary); }

        /* Kartu yang sudah ada di pesanan: garis biru tebal di dalam kartu + lingkaran jumlah porsi di pojok kanan atas */
        .kartu-menu.terpilih { border-color: var(--primary); box-shadow: inset 0 0 0 1px var(--primary); }
        .jumlah-terpilih {
            position: absolute; top: 10px; right: 10px; min-width: 26px; height: 26px; padding: 0 7px; border-radius: 13px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 13px; font-weight: 700; color: #fff; background: var(--primary);
        }

        /* Hampir habis (sisa porsi 1 sampai batas): garis merah + teks merah tebal.
           Garis merah tetap menang walaupun kartu sudah dipilih, karena peringatan stok lebih penting. */
        .kartu-menu.kartu-menipis,
        .kartu-menu.kartu-menipis:hover:not(:disabled) { border-color: var(--danger); box-shadow: inset 0 0 0 1px var(--danger); }
        .kartu-menu.kartu-menipis .teks-sisa { color: var(--danger); font-weight: 700; }

        /* Menu habis (porsi maksimal 0): abu-abu dan tidak bisa diklik */
        .kartu-menu:disabled { cursor: not-allowed; color: var(--teks-muted); background: var(--page-bg); }
        .label-habis {
            margin-top: auto; padding: 4px 12px; border-radius: 999px; font-size: 13px; font-weight: 600;
            color: var(--teks-muted); background: var(--latar-segmen);
        }

        /* Label kecil "Tambahan" di keranjang dan ringkasan (warna sama dengan lencana Tambahan, kontras 6,13:1) */
        .label-tambahan {
            display: inline-block; margin-left: 6px; padding: 1px 6px; border-radius: 4px; vertical-align: 1px;
            font-size: 11px; font-weight: 600; background: #FBF0E6; color: #8A4B10;
        }

        /* ===== Panel Pesanan ===== */
        /* "Kosongkan": tombol teks bergaris bawah di kepala panel */
        .tombol-kosongkan { padding: 0; font-size: 14px; font-weight: 600; color: var(--danger); text-decoration: underline; }
        .tombol-kosongkan:hover { color: var(--danger-gelap); }
        .tombol-kosongkan:disabled { color: var(--teks-muted); opacity: 1; text-decoration: none; }
        /* Daftar pesanan: digulir sendiri kalau item banyak, supaya panel tetap muat di layar */
        .daftar-pesanan { max-height: 45vh; overflow-y: auto; }
        .baris-pesanan { padding: 12px 20px; border-bottom: 1px solid var(--garis-pemisah); }
        .baris-pesanan-atas, .baris-pesanan-bawah { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
        .baris-pesanan-bawah { margin-top: 6px; }
        .baris-pesanan-nama { font-weight: 600; }
        .harga-porsi { font-size: 13px; color: var(--teks-muted); }
        .pengatur-jumlah { display: inline-flex; align-items: center; gap: 6px; }
        .pengatur-jumlah .btn { width: 36px; height: 36px; min-height: 36px; padding: 0; display: inline-flex; align-items: center; justify-content: center; }
        /* Kotak jumlah yang bisa diketik. Panah bawaan peramban disembunyikan karena sudah ada tombol − dan +. */
        .input-jumlah { width: 52px; height: 36px; min-height: 36px; padding: 2px 4px; text-align: center; font-weight: 700; appearance: textfield; -moz-appearance: textfield; }
        .input-jumlah::-webkit-outer-spin-button,
        .input-jumlah::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        /* Peringatan jumlah melebihi perkiraan porsi maksimal */
        .peringatan-porsi { margin-top: 6px; font-size: 12.5px; color: var(--danger); }
        .pesanan-kosong { padding: 32px 20px; text-align: center; color: var(--teks-muted); }
        .tombol-bayar { min-height: 48px !important; font-size: 16px; }

        /* Bilah Bayar di bawah layar, hanya layar sempit (< 768px): panel pesanan ada di bawah daftar menu,
           jadi total dan tombol Bayar selalu terlihat tanpa menggulir. Bayangan tipis ke atas karena bilah melayang. */
        .bilah-bayar {
            position: fixed; left: 0; right: 0; bottom: 0; z-index: 1030;
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            padding: 10px 16px calc(10px + env(safe-area-inset-bottom)); background: #fff;
            border-top: 1px solid var(--card-border); box-shadow: 0 -4px 12px rgba(11, 57, 84, .08);
        }
        .bilah-bayar[hidden] { display: none; }
        .bilah-ringkas {
            min-height: 44px; padding: 0; border: 0; background: none; color: var(--teks); text-align: left;
            font-size: 16px; font-weight: 700; text-decoration: underline; text-underline-offset: 3px;
        }
        .bilah-ringkas:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; border-radius: 4px; }
        .bilah-bayar .btn { min-height: 48px !important; padding: 0 28px; font-size: 16px; }
        @media (min-width: 768px) { .bilah-bayar, .bilah-bayar[hidden] { display: none; } }
        /* Ruang bawah halaman supaya bilah tidak menutupi panel pesanan */
        @media (max-width: 767.98px) { body.ada-bilah-bayar .isi-halaman { padding-bottom: 96px; } }

        /* Layar sempit: target sentuh 44px untuk tombol − + dan tombol Tambah */
        @media (max-width: 767.98px) {
            .pengatur-jumlah .btn, .input-jumlah { width: 44px; height: 44px; min-height: 44px; }
            .input-jumlah { width: 56px; }
            .kartu-menu-tombol { min-height: 44px; }
            .kartu-menu { padding: 14px; }
            .kolom-pesanan { position: static; }
            .baris-saring .segmen { flex: 1 1 100%; }
        }

        /* ===== Pop up pembayaran ===== */
        /* Dua tombol besar Tunai dan QRIS, bersegmen. Yang dipilih berlatar biru muda dengan garis biru di dalam. */
        .pilihan-bayar { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; padding: 4px; background: var(--latar-segmen); border-radius: 12px; }
        .tombol-metode {
            min-height: 64px; padding: 12px; font-size: 18px; font-weight: 700; color: var(--teks);
            background: transparent; border: 0; border-radius: 10px;
        }
        .tombol-metode:hover { color: var(--primary); }
        /* Penanda fokus keyboard yang jelas (tombol ini bukan .btn Bootstrap, jadi diberi sendiri) */
        .tombol-metode:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
        .tombol-metode.active { color: var(--primary); background: var(--primary-tipis); box-shadow: inset 0 0 0 2px var(--primary); }
        .tombol-nominal { flex: 1 1 0; }
        /* Kotak kembalian berlatar warna halaman */
        .kotak-kembalian { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; padding: 14px 16px; background: var(--page-bg); border-radius: 10px; }
        .kotak-kembalian .nilai { font-size: 22px; font-weight: 800; }
        .kotak-kembalian.kurang { color: var(--danger); }
        .baris-ringkas { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; padding: 5px 0; }
        /* Daftar menu di Ringkasan Pesanan */
        .daftar-ringkasan { list-style: none; margin: 0 0 8px; padding: 0; }
        .daftar-ringkasan li { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; border-bottom: 1px solid var(--garis-pemisah); }
        .daftar-ringkasan .rincian { font-size: 13px; color: var(--teks-muted); }
        /* Kembalian di pop up Transaksi Berhasil: titik fokus layar */
        .angka-kembalian { font-size: 44px; font-weight: 800; line-height: 1.15; letter-spacing: -.02em; color: var(--teks); }
        /* Pop up halaman ini: kepala putih tanpa latar, garis tipis */
        .modal-header, .modal-footer { border-color: var(--garis-pemisah); }
        .modal-header { padding: 18px 20px; }
        .modal-title { font-weight: 700; }
        .modal-body { padding: 20px; }
    </style>

    {{-- Tanggal hari usaha (sebelum pukul 03.00 masih tanggal kemarin), plus catatan kecil pada jam itu --}}
    <x-kepala-halaman judul="Kasir" :keterangan="hariUsaha()->locale('id')->translatedFormat('l, j F Y')" :catatan="keteranganHariUsaha()">
        {{-- Status tutup buku hari ini --}}
        @if ($sudahTutupBuku)
            <span class="badge lencana-kuning lencana-status" id="status-hari-ini">Hari ini sudah ditutup buku</span>
        @else
            <span class="badge lencana-hijau lencana-status" id="status-hari-ini">Hari ini belum tutup buku</span>
        @endif
    </x-kepala-halaman>

    {{-- Hari ini sudah ditutup buku: kasir diberi tahu sebelum mengisi keranjang --}}
    @if ($sudahTutupBuku)
        <div class="alert alert-warning">
            <strong>Hari ini sudah ditutup buku.</strong>
            Transaksi baru tidak dapat dicatat sampai besok. Tombol Bayar dinonaktifkan.
        </div>
    @endif

    {{-- Pesan berhasil tampil sebagai pop up "Transaksi Berhasil" di bagian bawah halaman ini. --}}

    {{-- Stok tidak cukup (dari TransaksiService). Keranjang tetap terisi. --}}
    @if ($errors->has('stok'))
        <div class="alert alert-danger">
            <strong>Transaksi dibatalkan karena stok bahan baku tidak cukup:</strong>
            <ul class="mb-0">
                @foreach ($errors->get('stok') as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Kesalahan lain: dari TransaksiRequest (misalnya hari ini sudah ditutup buku)
         atau dari TransaksiService (uang yang diterima kurang dari total) --}}
    @php $kesalahanLain = collect($errors->getMessages())->except('stok')->flatten()->unique(); @endphp
    @if ($kesalahanLain->isNotEmpty())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($kesalahanLain as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="tata-kasir">
        {{-- ============ Kolom kiri: penyaring, pencarian, dan grid menu ============ --}}
        <section aria-label="Daftar menu">
            <div class="baris-saring">
                {{-- Penyaring kategori. Tombol asli dengan aria-pressed; diatur JavaScript di bawah. --}}
                <div class="segmen" role="group" aria-label="Kategori menu">
                    <button type="button" class="segmen-pilihan" data-kategori="semua" aria-pressed="true">Semua</button>
                    <button type="button" class="segmen-pilihan" data-kategori="utama" aria-pressed="false">Menu Utama</button>
                    <button type="button" class="segmen-pilihan" data-kategori="tambahan" aria-pressed="false">Tambahan</button>
                </div>
                <div class="kolom-cari">
                    <input type="search" id="cari-menu" class="form-control"
                           placeholder="Cari menu..." aria-label="Cari menu" autocomplete="off" autofocus>
                </div>
            </div>

            @php
                // Dua kelompok kartu: menu utama dulu, lalu tambahan (topping).
                // Kelompok yang belum punya menu tidak ditampilkan.
                $kelompokMenu = [
                    'utama' => ['judul' => 'Menu Utama', 'menu' => $daftarMenu->where('kategori', 'utama')],
                    'tambahan' => ['judul' => 'Tambahan', 'menu' => $daftarMenu->where('kategori', 'tambahan')],
                ];
            @endphp

            <div id="daftar-menu">
                @foreach ($kelompokMenu as $kategori => $kelompok)
                    @continue($kelompok['menu']->isEmpty())

                    <div class="kelompok-menu" data-kategori="{{ $kategori }}">
                        <h2 class="judul-kelompok">{{ $kelompok['judul'] }}</h2>
                        <div class="grid-menu">
                            @foreach ($kelompok['menu'] as $menu)
                                @php
                                    // Keadaan awal saat halaman dibuka (keranjang kosong). Setelah itu JavaScript
                                    // menghitung ulang sisa porsi, label Habis, dan teks peringatan setiap isi keranjang berubah.
                                    $porsi = $menu['porsiMaksimal'];          // null = menu belum punya resep
                                    $habis = $porsi === 0;
                                    $menipis = $porsi !== null && $porsi >= 1 && $porsi <= $BATAS_PORSI_MENIPIS;
                                    $teksSisa = match (true) {
                                        $porsi === null => 'Resep belum diisi',
                                        $habis => '',
                                        $menipis => "Sisa {$porsi} porsi, hampir habis",
                                        default => "Sisa {$porsi} porsi",
                                    };
                                    // Hanya bahan pembatas (yang menentukan angka sisa porsi) yang disebut.
                                    $teksPembatas = $menipis && $menu['pembatas']
                                        ? $menu['pembatas']['nama'] . ' tersisa ' . $formatStok($menu['pembatas']['stok']) . ' ' . $menu['pembatas']['satuan']
                                        : '';
                                @endphp
                                <button type="button" class="kartu-menu {{ $menipis ? 'kartu-menipis' : '' }}"
                                        data-id="{{ $menu['id'] }}" data-nama="{{ mb_strtolower($menu['nama']) }}" @disabled($habis)
                                        aria-label="{{ $habis ? $menu['nama'] . ', habis' : 'Tambah ' . $menu['nama'] . ', ' . $teksSisa }}">
                                    {{-- Lingkaran jumlah porsi di pesanan, tampil jika menu sudah dipilih --}}
                                    <span class="jumlah-terpilih d-none" aria-hidden="true"></span>
                                    <span class="kartu-menu-nama">{{ $menu['nama'] }}</span>
                                    {{-- Menu tambahan (contoh Nasi Putih) ditulis "+Rp5.000": harganya menambah menu utama --}}
                                    <span class="kartu-menu-harga">{{ ($menu['kategori'] === 'tambahan' ? '+' : '') . rupiah($menu['harga']) }}</span>
                                    <span class="teks-sisa {{ $habis ? 'd-none' : '' }}">{{ $teksSisa }}</span>
                                    <span class="teks-pembatas {{ $teksPembatas === '' ? 'd-none' : '' }}">{{ $teksPembatas }}</span>
                                    {{-- Dua-duanya selalu ada; JavaScript menampilkan salah satu --}}
                                    <span class="label-habis {{ $habis ? '' : 'd-none' }}">Habis</span>
                                    <span class="kartu-menu-tombol {{ $habis ? 'd-none' : '' }}">Tambah</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div id="menu-tidak-ada" class="pesanan-kosong d-none">Menu tidak ditemukan. Ubah kata pencarian atau pilih Semua.</div>
            @if ($daftarMenu->isEmpty())
                <div class="pesanan-kosong">Belum ada menu yang dijual. Owner dapat menambahkan menu di halaman Menu.</div>
            @endif
        </section>

        {{-- ============ Kolom kanan: pesanan (menempel saat digulir) ============ --}}
        <aside class="kolom-pesanan" aria-label="Pesanan">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <h2 class="fs-6 mb-0">Pesanan</h2>
                    <button type="button" id="tombol-kosongkan" class="btn btn-link tombol-kosongkan" disabled>Kosongkan</button>
                </div>

                {{-- Diisi JavaScript dari isi keranjang --}}
                <div class="daftar-pesanan" id="daftar-pesanan"></div>

                <div class="card-body border-top">
                    <div class="d-flex justify-content-between" style="color: var(--teks-muted);">
                        <span>Jumlah porsi</span>
                        <span id="jumlah-porsi">0 porsi</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-baseline mt-2">
                        <span class="label-kartu">Total</span>
                        <span class="angka-besar" id="total-pesanan">{{ rupiah(0) }}</span>
                    </div>

                    <form method="POST" action="/kasir" id="form-kasir" class="mt-3">
                        @csrf
                        {{-- Tanggal tidak dikirim: transaksi selalu dicatat pada hari ini (ditentukan server) --}}

                        {{-- Isian tersembunyi item[i][menu_id] dan item[i][jumlah], dibuat JavaScript. --}}
                        <div id="isian-item"></div>

                        {{-- Cara bayar, diisi JavaScript dari pop up Cara Pembayaran --}}
                        <input type="hidden" name="metode_pembayaran" id="isian-metode">
                        <input type="hidden" name="uang_diterima" id="isian-uang">

                        {{-- Tidak langsung menyimpan: membuka pop up Cara Pembayaran lebih dulu.
                             Formulir baru dikirim dari pop up Ringkasan Pesanan. --}}
                        <button type="button" id="tombol-bayar" class="btn btn-primary w-100 tombol-bayar" disabled>Bayar</button>
                    </form>
                </div>
            </div>
        </aside>
    </div>

    {{-- Bilah Bayar layar sempit. Tersembunyi (hidden) sampai pesanan berisi dan hari belum ditutup buku;
         diatur JavaScript bersama tombol Bayar di panel. --}}
    <div class="bilah-bayar" id="bilah-bayar" hidden>
        {{-- Menekan teks ini menggulir ke panel Pesanan --}}
        <button type="button" class="bilah-ringkas" id="bilah-ringkas" aria-label="Lihat pesanan"></button>
        <button type="button" class="btn btn-primary" id="bilah-tombol-bayar">Bayar</button>
    </div>

    {{-- ============ Pop up 1: Cara Pembayaran ============
         QRIS di warung ini statis (akrilik di meja): pembeli scan dan mengetik nominal sendiri.
         Sistem hanya MENCATAT cara bayar, tidak terhubung ke layanan pembayaran apa pun.
         data-bs-backdrop="static": klik di luar pop up tidak menutupnya, supaya tidak tertutup tak sengaja. --}}
    <div class="modal fade" id="modal-bayar" tabindex="-1" aria-labelledby="judul-modal-bayar" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="judul-modal-bayar">Cara Pembayaran</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Batal"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <div class="label-kartu">Total</div>
                        <div class="angka-besar" id="bayar-total"></div>
                    </div>

                    <div class="pilihan-bayar" role="group" aria-label="Cara pembayaran">
                        <button type="button" class="tombol-metode" data-metode="tunai" aria-pressed="false">Tunai</button>
                        <button type="button" class="tombol-metode" data-metode="qris" aria-pressed="false">QRIS</button>
                    </div>

                    {{-- Tampil jika Tunai dipilih --}}
                    <div id="panel-tunai" class="d-none mt-3">
                        <label for="uang-diterima" class="form-label fw-semibold">Uang diterima</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text">Rp</span>
                            {{-- Input teks (bukan number) supaya bisa tampil dengan titik ribuan, misalnya 80.000,
                                 dan tanpa panah naik-turun. inputmode="numeric" memunculkan papan angka di layar sentuh. --}}
                            <input type="text" id="uang-diterima" class="form-control" inputmode="numeric" autocomplete="off">
                        </div>
                        {{-- Tombol cepat: MENGGANTI isi Uang Diterima dengan nominalnya.
                             50.000 dan 100.000 hanya muncul jika nominalnya cukup untuk membayar total (diatur JavaScript). --}}
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <button type="button" class="btn btn-saring tombol-nominal" data-nominal="pas">Uang Pas</button>
                            <button type="button" class="btn btn-saring tombol-nominal d-none" data-nominal="50000">50.000</button>
                            <button type="button" class="btn btn-saring tombol-nominal d-none" data-nominal="100000">100.000</button>
                        </div>
                        {{-- Kembalian (atau kekurangan) dihitung langsung setiap uang diterima berubah --}}
                        <div class="kotak-kembalian mt-3" id="kotak-kembalian" aria-live="polite">
                            <span id="label-kembalian">Kembalian</span>
                            <span class="nilai" id="nilai-kembalian">-</span>
                        </div>
                    </div>

                    {{-- Tampil jika QRIS dipilih --}}
                    <div id="panel-qris" class="alert alert-info d-none mt-3 mb-0">
                        Minta pembeli scan QRIS di meja dan memasukkan nominal <strong id="qris-nominal"></strong>.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="tombol-lanjut" disabled>Lanjut</button>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ Pop up 2: Ringkasan Pesanan (seperti nota, tanpa tombol cetak) ============ --}}
    <div class="modal fade" id="modal-ringkasan" tabindex="-1" aria-labelledby="judul-modal-ringkasan" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="judul-modal-ringkasan">Ringkasan Pesanan</h2>
                </div>
                <div class="modal-body">
                    {{-- Daftar menu: nama, jumlah x harga, subtotal. Diisi JavaScript. --}}
                    <ul class="daftar-ringkasan" id="ringkasan-isi"></ul>

                    <div class="baris-ringkas fs-5 fw-bold"><span>Total</span><span id="ringkasan-total"></span></div>
                    <div class="baris-ringkas"><span>Cara bayar</span><span class="fw-semibold" id="ringkasan-metode"></span></div>
                    {{-- Hanya untuk tunai --}}
                    <div id="ringkasan-tunai">
                        <div class="baris-ringkas"><span>Uang diterima</span><span id="ringkasan-uang"></span></div>
                        <div class="baris-ringkas"><span>Kembalian</span><span class="fw-bold" id="ringkasan-kembalian"></span></div>
                    </div>
                    {{-- Hanya untuk QRIS --}}
                    <div id="ringkasan-qris" class="alert alert-warning mt-3 mb-0">
                        Pastikan notifikasi pembayaran <strong id="ringkasan-qris-nominal"></strong> sudah masuk sebelum menyimpan.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Kembali</button>
                    {{-- form="form-kasir": tombol ini mengirim formulir kasir meskipun letaknya di luar formulir --}}
                    <button type="submit" form="form-kasir" class="btn btn-primary" id="tombol-simpan-akhir">Ya, Simpan Transaksi</button>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ Pop up 3: Transaksi Berhasil ============
         Hanya dibuat jika ada flash dari KasirController::store(), dan terbuka otomatis.
         Tidak tertutup sendiri: kasir menutupnya dengan tombol Transaksi Baru. --}}
    @if (session('transaksiTersimpan'))
        @php $tersimpan = session('transaksiTersimpan'); @endphp
        <div class="modal fade" id="modal-berhasil" tabindex="-1" aria-labelledby="judul-modal-berhasil" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body text-center py-4">
                        <h2 class="fs-5 fw-bold mb-3" id="judul-modal-berhasil">Transaksi berhasil disimpan</h2>
                        @if ($tersimpan['metode_pembayaran'] === 'tunai')
                            <div class="label-kartu">Kembalian</div>
                            <div class="angka-kembalian">{{ rupiah($tersimpan['kembalian']) }}</div>
                            <div class="small mt-2" style="color: var(--teks-muted);">
                                Uang diterima {{ rupiah($tersimpan['uang_diterima']) }}, total {{ rupiah($tersimpan['total']) }}
                            </div>
                        @else
                            <div class="label-kartu">Dibayar dengan QRIS</div>
                            <div class="angka-kembalian">{{ rupiah($tersimpan['total']) }}</div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary w-100" data-bs-dismiss="modal">Transaksi Baru</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <script>
        (function () {
            // Data menu dari server: id, nama, kategori, harga jual, dan komposisi
            // (komposisi = [{ bahan_baku_id, jumlah per porsi }]).
            const daftarMenu = @json($daftarMenu);
            const petaMenu = new Map(daftarMenu.map((menu) => [menu.id, menu]));

            // Bahan baku yang dipakai menu beserta stok saat halaman dibuka: [{ id, nama, satuan, stok }].
            const daftarBahan = @json($daftarBahan);
            const petaBahan = new Map(daftarBahan.map((bahan) => [bahan.id, bahan]));

            // true jika hari ini sudah ditutup buku (dari server)
            const sudahTutupBuku = @json($sudahTutupBuku);

            // Kartu menu merah jika sisa porsinya <= angka ini (sama dengan $BATAS_PORSI_MENIPIS di atas).
            const BATAS_PORSI_MENIPIS = @json($BATAS_PORSI_MENIPIS);

            // Isi keranjang: [{ id: nomor menu, jumlah: porsi }]
            let keranjang = [];

            // Batas jumlah porsi per baris, sama dengan aturan max:1000 di TransaksiRequest.
            const JUMLAH_MAKS = 1000;

            const ambil = (id) => document.getElementById(id);
            // Wadah daftar pesanan di panel kanan
            const wadah = ambil('daftar-pesanan');
            // formatRupiah() (hasil "Rp15.000") berasal dari public/js/format.js yang dimuat di layout.

            // Membuat elemen dengan kelas dan teks. Teks diisi lewat textContent, bukan HTML,
            // supaya nama menu yang mengandung tanda khusus tetap aman ditampilkan.
            function buat(tag, kelas, teks) {
                const elemen = document.createElement(tag);
                if (kelas) elemen.className = kelas;
                if (teks !== undefined) elemen.textContent = teks;
                return elemen;
            }

            // ===== Batas jumlah dari stok, dihitung dari SELURUH isi keranjang =====
            // Satu bahan bisa dipakai beberapa menu (contoh: Ayam Potong untuk Ayam Goreng dan Soto Ayam),
            // jadi batas satu menu ikut dipengaruhi menu lain yang sudah ada di keranjang.
            // Ini hanya pembatas tampilan: penentu akhir tetap pemeriksaan stok di TransaksiService,
            // karena stok bisa berubah oleh transaksi di perangkat lain setelah halaman dibuka.

            // Toleransi kecil sebelum pembulatan ke bawah. Pembagian desimal di komputer kadang meleset
            // sedikit di bawah angka bulat (contoh: 0,3 / 0,1 = 2,9999...), yang bisa terbulat menjadi 2.
            const TOLERANSI = 1e-9;

            // Total pemakaian satu bahan oleh semua baris keranjang, kecuali baris menu kecualiBaris.
            // Contoh: 3 Ayam Goreng (1 potong) + 2 Soto Ayam (0,5 potong) -> Ayam Potong = 4 potong.
            function pemakaian(bahanId, kecualiBaris) {
                return keranjang.reduce((jumlah, item) => {
                    if (item.id === kecualiBaris) return jumlah;
                    const bahan = petaMenu.get(item.id).komposisi.find((k) => k.bahan_baku_id === bahanId);
                    return bahan ? jumlah + bahan.jumlah * item.jumlah : jumlah;
                }, 0);
            }

            // Berapa porsi menu ini yang masih muat di stok, setelah dikurangi pemakaian baris lain.
            // Untuk setiap bahan: (stok - pemakaian baris lain) / jumlah per porsi, lalu ambil yang terkecil.
            // Bahan yang menghasilkan angka terkecil itulah "bahan pembatas" (yang paling cepat habis).
            // Hasil: { porsi, bahan (pembatas), sisaStok (stok pembatas setelah dikurangi keranjang) }.
            // Menu tanpa komposisi tidak dibatasi stok: porsi Infinity, tanpa bahan pembatas.
            function hitungBatas(menu, kecualiBaris) {
                const hasil = { porsi: Infinity, bahan: null, sisaStok: 0 };
                menu.komposisi.forEach((k) => {
                    const bahan = petaBahan.get(k.bahan_baku_id);
                    const sisaStok = bahan.stok - pemakaian(k.bahan_baku_id, kecualiBaris);
                    const porsi = Math.max(0, Math.floor(sisaStok / k.jumlah + TOLERANSI));
                    if (porsi < hasil.porsi) {
                        hasil.porsi = porsi;
                        hasil.bahan = bahan;
                        hasil.sisaStok = sisaStok;
                    }
                });
                return hasil;
            }

            // Jumlah paling besar untuk baris menu ini: stok yang tersisa setelah dipakai baris lain,
            // dan tidak lebih dari batas 1000 porsi di TransaksiRequest.
            const maksJumlah = (idMenu) => Math.min(JUMLAH_MAKS, hitungBatas(petaMenu.get(idMenu), idMenu).porsi);

            // Sisa porsi untuk kartu menu: pemakaian seluruh keranjang ikut dihitung,
            // termasuk baris menu itu sendiri. 0 = kartu Habis.
            const sisaPorsi = (menu) => hitungBatas(menu, null);

            // Format stok gaya Indonesia tanpa nol di belakang koma: 6.5 -> "6,5", 4 -> "4".
            // Maksimal 3 angka di belakang koma, sama dengan kolom stok di basis data.
            const formatStok = (angka) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 }).format(angka);

            // Penanda "dibatasi" = jumlah baris itu baru saja diturunkan karena melebihi stok,
            // dipakai untuk menampilkan teks merah. Setiap kali isi keranjang berubah lagi, semua
            // penanda dihapus dulu, supaya teks merah tidak tertinggal dengan angka yang sudah basi.
            const hapusPenanda = () => keranjang.forEach((item) => { item.dibatasi = false; });

            // Menambah menu ke keranjang. Jika sudah ada, jumlahnya dinaikkan (bukan baris baru),
            // selama masih muat di stok.
            function tambahMenu(id) {
                hapusPenanda();
                const sudahAda = keranjang.find((item) => item.id === id);
                if (sudahAda) {
                    if (sudahAda.jumlah < maksJumlah(id)) sudahAda.jumlah += 1;
                } else if (maksJumlah(id) >= 1) {
                    keranjang.push({ id: id, jumlah: 1, dibatasi: false });
                }
                tampilkan();
            }

            // Mencari baris pesanan (elemen) milik menu tertentu.
            const barisMenu = (id) => wadah.querySelector(`.baris-pesanan[data-id="${id}"]`);

            // Mengubah isi kotak jumlah menjadi angka porsi yang sah.
            // Kosong, 0, atau minus menjadi 1; pecahan dibulatkan ke bawah (2,5 -> 2).
            function bacaJumlah(teks) {
                const angka = parseInt(teks, 10);
                if (!(angka >= 1)) return 1;
                return Math.min(angka, JUMLAH_MAKS);
            }

            // Tombol + dan −. Paling besar maksJumlah (tombol + nonaktif di angka itu).
            // Tombol − pada jumlah 1 menghapus menu itu dari pesanan.
            function ubahJumlah(id, selisih) {
                const item = keranjang.find((item) => item.id === id);
                if (!item) return;
                if (item.jumlah + selisih < 1) {
                    hapusItem(id);
                    return;
                }
                hapusPenanda();
                item.jumlah = Math.min(maksJumlah(id), item.jumlah + selisih);
                barisMenu(id).querySelector('.input-jumlah').value = item.jumlah;
                perbaruiAngka();
            }

            // Menghapus satu menu dari pesanan. Fokus pindah ke kolom cari supaya pengguna keyboard
            // tidak kehilangan posisi (tombol yang tadi ditekan ikut hilang).
            function hapusItem(id) {
                hapusPenanda();
                keranjang = keranjang.filter((item) => item.id !== id);
                tampilkan();
                ambil('cari-menu').focus();
            }

            // Ikon garis tanda kurang atau tambah (SVG), supaya letaknya pas di tengah tombol.
            // Huruf "−" dan "+" pada font Plus Jakarta Sans duduk terlalu rendah. Nama tombol tetap dari aria-label.
            function ikon(jenis) {
                const ns = 'http://www.w3.org/2000/svg';
                const svg = document.createElementNS(ns, 'svg');
                svg.setAttribute('width', '14'); svg.setAttribute('height', '14'); svg.setAttribute('viewBox', '0 0 14 14');
                svg.setAttribute('aria-hidden', 'true'); svg.setAttribute('focusable', 'false');
                const garis = document.createElementNS(ns, 'path');
                garis.setAttribute('d', jenis === 'tambah' ? 'M2 7h10M7 2v10' : 'M2 7h10');
                garis.setAttribute('stroke', 'currentColor'); garis.setAttribute('stroke-width', '2'); garis.setAttribute('stroke-linecap', 'round');
                svg.append(garis);
                return svg;
            }

            // Membuat tombol kecil dengan aksi tertentu (kurang, tambah) untuk satu menu.
            function buatTombol(kelas, teks, aksi, id, label) {
                const tombol = buat('button', kelas, teks);
                tombol.type = 'button';
                tombol.dataset.aksi = aksi;
                tombol.dataset.id = id;
                tombol.setAttribute('aria-label', label);
                tombol.append(ikon(aksi));
                return tombol;
            }

            // Urutan tampil keranjang: menu utama lebih dulu, menu tambahan di bawahnya.
            // Di dalam tiap kelompok urutannya tetap sesuai urutan dipilih. Isi keranjang sendiri tidak diubah.
            const urutanTampil = () => [
                ...keranjang.filter((item) => petaMenu.get(item.id).kategori !== 'tambahan'),
                ...keranjang.filter((item) => petaMenu.get(item.id).kategori === 'tambahan'),
            ];

            // Nama menu, ditambah label kecil "Tambahan" untuk menu tambahan.
            function isiNamaMenu(elemen, menu) {
                elemen.textContent = menu.nama;
                if (menu.kategori === 'tambahan') elemen.append(buat('span', 'label-tambahan', 'Tambahan'));
                return elemen;
            }

            // Menggambar ulang seluruh daftar pesanan dari isi keranjang.
            // Dipanggil hanya saat baris bertambah atau berkurang. Perubahan jumlah cukup memanggil
            // perbaruiAngka(), supaya kotak jumlah yang sedang diketik tidak ikut digambar ulang.
            function tampilkan() {
                wadah.replaceChildren();

                if (keranjang.length === 0) {
                    wadah.append(buat('div', 'pesanan-kosong', 'Belum ada pesanan. Pilih menu di daftar menu.'));
                }

                urutanTampil().forEach((item) => {
                    const menu = petaMenu.get(item.id);
                    const baris = buat('div', 'baris-pesanan');
                    baris.dataset.id = item.id;

                    // Baris atas: nama menu di kiri, subtotal di kanan (subtotal diisi perbaruiAngka)
                    const atas = buat('div', 'baris-pesanan-atas');
                    atas.append(isiNamaMenu(buat('span', 'baris-pesanan-nama'), menu), buat('span', 'fw-bold subtotal-baris'));

                    // Kotak jumlah yang bisa diketik langsung
                    const inputJumlah = buat('input', 'form-control form-control-sm input-jumlah');
                    inputJumlah.type = 'number';
                    inputJumlah.min = 1;
                    inputJumlah.max = JUMLAH_MAKS;
                    inputJumlah.step = 1;
                    inputJumlah.inputMode = 'numeric'; // papan ketik angka di layar sentuh
                    inputJumlah.value = item.jumlah;
                    inputJumlah.dataset.id = item.id;
                    inputJumlah.setAttribute('aria-label', 'Jumlah porsi ' + menu.nama);

                    // Baris bawah: harga per porsi di kiri, [−] [jumlah] [+] di kanan
                    const pengatur = buat('div', 'pengatur-jumlah');
                    pengatur.append(
                        buatTombol('btn btn-sm btn-saring', '', 'kurang', item.id, 'Kurangi ' + menu.nama),
                        inputJumlah,
                        buatTombol('btn btn-sm btn-saring', '', 'tambah', item.id, 'Tambah ' + menu.nama),
                    );

                    const bawah = buat('div', 'baris-pesanan-bawah');
                    bawah.append(buat('span', 'harga-porsi', formatRupiah(menu.harga) + ' per porsi'), pengatur);

                    // Peringatan jika jumlah melebihi perkiraan porsi (diisi perbaruiAngka)
                    const peringatan = buat('div', 'peringatan-porsi d-none');

                    baris.append(atas, bawah, peringatan);
                    wadah.append(baris);
                });

                perbaruiAngka();
            }

            // Total harga keranjang (hanya tampilan; server menghitung ulang dari harga di basis data).
            const hitungTotal = () => keranjang.reduce((jumlah, item) => jumlah + petaMenu.get(item.id).harga * item.jumlah, 0);

            // Menghitung ulang subtotal tiap baris, peringatan stok, total, dan isian tersembunyi.
            // Dipanggil setiap kali jumlah berubah (tombol − / +, atau diketik).
            function perbaruiAngka() {
                keranjang.forEach((item) => {
                    const menu = petaMenu.get(item.id);
                    const baris = barisMenu(item.id);

                    baris.querySelector('.subtotal-baris').textContent = formatRupiah(menu.harga * item.jumlah);

                    // Tombol + nonaktif jika jumlah sudah sama dengan batas stok
                    const maks = maksJumlah(item.id);
                    baris.querySelector('[data-aksi="tambah"]').disabled = item.jumlah >= maks;

                    // Teks merah jika jumlah tadi diturunkan karena melebihi stok
                    // (atau, setelah gagal simpan, jumlah yang dipulihkan memang melebihi stok).
                    const tampilPeringatan = item.dibatasi || item.jumlah > maks;
                    const peringatan = baris.querySelector('.peringatan-porsi');
                    peringatan.textContent = tampilPeringatan ? `Stok hanya cukup ${maks} porsi` : '';
                    peringatan.classList.toggle('d-none', !tampilPeringatan);
                });

                perbaruiKartu();

                // Total porsi dan total harga
                const totalPorsi = keranjang.reduce((jumlah, item) => jumlah + item.jumlah, 0);
                ambil('jumlah-porsi').textContent = totalPorsi + ' porsi';
                ambil('total-pesanan').textContent = formatRupiah(hitungTotal());

                // Isian tersembunyi yang dikirim ke server
                const isian = ambil('isian-item');
                isian.replaceChildren();
                keranjang.forEach((item, urutan) => {
                    [['menu_id', item.id], ['jumlah', item.jumlah]].forEach(([kolom, nilai]) => {
                        const input = buat('input');
                        input.type = 'hidden';
                        input.name = `item[${urutan}][${kolom}]`;
                        input.value = nilai;
                        isian.append(input);
                    });
                });

                // Tombol Bayar dan Kosongkan nonaktif selama keranjang kosong.
                // Bayar juga selalu nonaktif jika hari ini sudah ditutup buku.
                ambil('tombol-bayar').disabled = keranjang.length === 0 || sudahTutupBuku;
                ambil('tombol-kosongkan').disabled = keranjang.length === 0;

                // Bilah Bayar layar sempit: hanya jika pesanan berisi dan hari belum ditutup buku.
                const tampilBilah = keranjang.length > 0 && !sudahTutupBuku;
                ambil('bilah-bayar').hidden = !tampilBilah;
                document.body.classList.toggle('ada-bilah-bayar', tampilBilah);
                ambil('bilah-ringkas').textContent = totalPorsi + ' porsi · ' + formatRupiah(hitungTotal());
                ambil('bilah-ringkas').setAttribute('aria-label', 'Lihat pesanan, ' + totalPorsi + ' porsi, total ' + formatRupiah(hitungTotal()));
            }

            // Memperbarui kartu menu sesuai isi keranjang. Sisa porsi selalu tampil:
            // - sisa porsi 0                          -> Habis (abu-abu, tidak bisa diklik)
            // - sisa porsi 1 s.d. BATAS_PORSI_MENIPIS -> garis merah, "Sisa N porsi, hampir habis" (merah tebal)
            //                                            dan "<bahan pembatas> tersisa X <satuan>"
            // - di atas batas                         -> "Sisa N porsi" (redup)
            // - menu tanpa resep                      -> "Resep belum diisi" (stok tidak membatasi)
            // Yang disebut di teks selalu bahan pembatas, yaitu bahan yang menentukan angka N.
            // Kartu yang sudah ada di pesanan bergaris biru dengan lingkaran jumlah porsi.
            function perbaruiKartu() {
                document.querySelectorAll('.kartu-menu').forEach((kartu) => {
                    const menu = petaMenu.get(Number(kartu.dataset.id));
                    const sisa = sisaPorsi(menu);
                    const tanpaResep = sisa.bahan === null;
                    const habis = !tanpaResep && sisa.porsi <= 0;
                    const menipis = !tanpaResep && !habis && sisa.porsi <= BATAS_PORSI_MENIPIS;

                    kartu.disabled = habis;
                    kartu.querySelector('.label-habis').classList.toggle('d-none', !habis);
                    kartu.querySelector('.kartu-menu-tombol').classList.toggle('d-none', habis);

                    const teksSisa = kartu.querySelector('.teks-sisa');
                    teksSisa.textContent = tanpaResep ? 'Resep belum diisi'
                        : habis ? ''
                        : `Sisa ${sisa.porsi} porsi` + (menipis ? ', hampir habis' : '');
                    teksSisa.classList.toggle('d-none', habis);

                    // Stok yang ditampilkan = stok bahan pembatas dikurangi pemakaian isi keranjang,
                    // jadi angkanya sejalan dengan sisa porsi.
                    const teksPembatas = kartu.querySelector('.teks-pembatas');
                    teksPembatas.textContent = menipis ? `${sisa.bahan.nama} tersisa ${formatStok(sisa.sisaStok)} ${sisa.bahan.satuan}` : '';
                    teksPembatas.classList.toggle('d-none', !menipis);
                    kartu.classList.toggle('kartu-menipis', menipis);

                    // Jumlah porsi menu ini di pesanan
                    const item = keranjang.find((baris) => baris.id === menu.id);
                    const lingkaran = kartu.querySelector('.jumlah-terpilih');
                    lingkaran.textContent = item ? item.jumlah : '';
                    lingkaran.classList.toggle('d-none', !item);
                    kartu.classList.toggle('terpilih', Boolean(item));

                    kartu.setAttribute('aria-label', habis ? menu.nama + ', habis'
                        : 'Tambah ' + menu.nama + ', ' + teksSisa.textContent
                          + (menipis ? ', ' + teksPembatas.textContent : '')
                          + (item ? ', ' + item.jumlah + ' porsi di pesanan' : ''));
                });
            }

            // Klik kartu menu (utama maupun tambahan) = tambah ke keranjang sebagai baris item biasa.
            // Kartu menu yang habis nonaktif (disabled), jadi tidak bisa ditambahkan.
            ambil('daftar-menu').addEventListener('click', (event) => {
                const kartu = event.target.closest('.kartu-menu');
                if (kartu && !kartu.disabled) {
                    tambahMenu(Number(kartu.dataset.id));
                }
            });

            // Tombol kurang dan tambah di daftar pesanan
            wadah.addEventListener('click', (event) => {
                const tombol = event.target.closest('button[data-aksi]');
                if (!tombol) return;
                const id = Number(tombol.dataset.id);
                if (tombol.dataset.aksi === 'tambah') ubahJumlah(id, 1);
                if (tombol.dataset.aksi === 'kurang') ubahJumlah(id, -1);
            });

            // Kotak jumlah diklik atau mendapat fokus: isinya langsung terpilih semua,
            // jadi kasir tinggal mengetik angka baru tanpa menghapus angka lama.
            ['focusin', 'click'].forEach((jenis) => {
                wadah.addEventListener(jenis, (event) => {
                    if (event.target.classList.contains('input-jumlah')) event.target.select();
                });
            });

            // Setiap ketikan di kotak jumlah: subtotal dan total langsung dihitung ulang.
            // Selama kotak masih kosong atau 0, jumlah dianggap 1 (nilai yang akan dipakai).
            // Angka yang melebihi batas stok langsung diturunkan ke batasnya, disertai teks merah.
            wadah.addEventListener('input', (event) => {
                if (!event.target.classList.contains('input-jumlah')) return;
                const item = keranjang.find((item) => item.id === Number(event.target.dataset.id));
                if (!item) return;

                hapusPenanda();
                const diminta = bacaJumlah(event.target.value);
                const maks = maksJumlah(item.id);
                if (diminta > maks) {
                    item.jumlah = Math.max(1, maks);
                    item.dibatasi = true;
                    event.target.value = item.jumlah;
                } else {
                    // Angka yang masih cukup: teks merah hilang lagi
                    item.jumlah = diminta;
                }
                perbaruiAngka();
            });

            // Kotak jumlah ditinggalkan (kehilangan fokus): isian kosong, 0, atau pecahan dirapikan
            // menjadi angka yang benar-benar dipakai, misalnya kosong -> 1.
            wadah.addEventListener('focusout', (event) => {
                if (!event.target.classList.contains('input-jumlah')) return;
                const item = keranjang.find((item) => item.id === Number(event.target.dataset.id));
                if (item) event.target.value = item.jumlah;
            });

            // Kosongkan keranjang, dengan konfirmasi supaya tidak terhapus tidak sengaja
            ambil('tombol-kosongkan').addEventListener('click', () => {
                if (keranjang.length > 0 && confirm('Kosongkan semua pesanan? Semua menu di keranjang akan dihapus.')) {
                    keranjang = [];
                    tampilkan();
                    ambil('cari-menu').focus();
                }
            });

            // ===== Penyaring kategori (Semua | Menu Utama | Tambahan) dan pencarian menu =====
            // Keduanya berlaku bersamaan. Judul kelompok ikut disembunyikan jika semua kartunya tersembunyi.
            let kategoriAktif = 'semua';
            function terapkanSaring() {
                const kata = ambil('cari-menu').value.trim().toLowerCase();
                let jumlahTampil = 0;
                document.querySelectorAll('.kelompok-menu').forEach((kelompok) => {
                    const kategoriCocok = kategoriAktif === 'semua' || kelompok.dataset.kategori === kategoriAktif;
                    let tampilDiKelompok = 0;
                    kelompok.querySelectorAll('.kartu-menu').forEach((kartu) => {
                        const cocok = kategoriCocok && kartu.dataset.nama.includes(kata);
                        kartu.classList.toggle('d-none', !cocok);
                        if (cocok) tampilDiKelompok++;
                    });
                    kelompok.classList.toggle('d-none', tampilDiKelompok === 0);
                    jumlahTampil += tampilDiKelompok;
                });
                ambil('menu-tidak-ada').classList.toggle('d-none', jumlahTampil > 0 || daftarMenu.length === 0);
            }
            document.querySelectorAll('[data-kategori].segmen-pilihan').forEach((tombol) => {
                tombol.addEventListener('click', () => {
                    kategoriAktif = tombol.dataset.kategori;
                    document.querySelectorAll('[data-kategori].segmen-pilihan').forEach((lain) => {
                        lain.setAttribute('aria-pressed', lain === tombol ? 'true' : 'false');
                    });
                    terapkanSaring();
                });
            });
            ambil('cari-menu').addEventListener('input', terapkanSaring);

            // ================= Alur pembayaran: Cara Pembayaran -> Ringkasan -> simpan =================
            // Pop up memakai Modal Bootstrap. JavaScript Bootstrap dimuat di akhir layout (setelah skrip ini),
            // jadi objek modal baru diambil saat dibutuhkan lewat getOrCreateInstance.
            const modal = (id) => bootstrap.Modal.getOrCreateInstance(ambil(id));

            // Cara bayar yang dipilih di pop up 1: null (belum dipilih), 'tunai', atau 'qris'.
            let metode = null;
            const inputUang = ambil('uang-diterima');

            // Uang diterima sebagai angka murni. Kolom tampil dengan titik ribuan ("80.000"),
            // jadi semua yang bukan angka dibuang dulu ("80.000" -> 80000). NaN jika kolom kosong.
            const bacaUang = () => {
                const angka = inputUang.value.replace(/\D/g, '');
                return angka === '' ? NaN : Number(angka);
            };
            // Perbandingan dalam satuan sen (dikali 100) supaya pecahan desimal tidak membuat selisih kecil.
            const uangCukup = (uang, total) => Math.round(uang * 100) >= Math.round(total * 100);

            // Format ribuan gaya Indonesia tanpa "Rp": 80000 -> "80.000".
            const formatRibuan = (angka) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(angka);

            // Menulis angka ke kolom Uang Diterima dengan titik ribuan. null = kosongkan kolom.
            const tulisUang = (angka) => { inputUang.value = angka === null ? '' : formatRibuan(angka); };

            // Tombol Bayar (panel atau bilah bawah): buka pop up 1 dalam keadaan bersih.
            // Tombol yang membuka pop up (Bayar di panel atau di bilah bawah), supaya fokus kembali ke sana.
            let pembukaBayar = ambil('tombol-bayar');
            ambil('tombol-bayar').addEventListener('click', () => bukaPembayaran(ambil('tombol-bayar')));
            ambil('bilah-tombol-bayar').addEventListener('click', () => bukaPembayaran(ambil('bilah-tombol-bayar')));
            // Teks porsi di bilah: menggulir ke panel Pesanan.
            ambil('bilah-ringkas').addEventListener('click', () => {
                document.querySelector('.kolom-pesanan').scrollIntoView({ block: 'start' });
                ambil('tombol-bayar').focus({ preventScroll: true });
            });

            function bukaPembayaran(pembuka) {
                if (keranjang.length === 0 || sudahTutupBuku) return;
                pembukaBayar = pembuka;
                metode = null;
                tulisUang(null);
                const total = hitungTotal();
                ambil('bayar-total').textContent = formatRupiah(total);
                ambil('qris-nominal').textContent = formatRupiah(total);
                // Tombol 50.000 dan 100.000 hanya tampil jika nominalnya cukup untuk membayar total.
                document.querySelectorAll('[data-nominal]').forEach((tombol) => {
                    if (tombol.dataset.nominal !== 'pas') {
                        tombol.classList.toggle('d-none', !uangCukup(Number(tombol.dataset.nominal), total));
                    }
                });
                perbaruiPembayaran();
                modal('modal-bayar').show();
            }

            // Memilih Tunai atau QRIS.
            document.querySelectorAll('.tombol-metode').forEach((tombol) => {
                tombol.addEventListener('click', () => {
                    metode = tombol.dataset.metode;
                    perbaruiPembayaran();
                    if (metode === 'tunai') inputUang.focus();
                });
            });

            // Tombol cepat: MENGGANTI isi Uang Diterima.
            // - Uang Pas      : sama dengan total (dibulatkan ke atas ke rupiah utuh, karena uang tunai tidak punya sen).
            // - 50.000/100.000: nominal uang yang diberikan pembeli.
            document.querySelectorAll('[data-nominal]').forEach((tombol) => {
                tombol.addEventListener('click', () => {
                    tulisUang(tombol.dataset.nominal === 'pas' ? Math.ceil(hitungTotal()) : Number(tombol.dataset.nominal));
                    perbaruiPembayaran();
                });
            });

            // Kasir mengetik sendiri: hanya angka yang diterima (huruf dan tanda lain dibuang),
            // lalu langsung ditampilkan ulang dengan titik ribuan.
            // Paling banyak 10 angka, sesuai batas kolom uang_diterima di basis data.
            inputUang.addEventListener('input', () => {
                const angka = inputUang.value.replace(/\D/g, '').slice(0, 10);
                tulisUang(angka === '' ? null : Number(angka));
                perbaruiPembayaran();
            });

            // Menyesuaikan isi pop up 1 dengan pilihan saat ini: panel yang tampil, kembalian,
            // dan apakah tombol Lanjut boleh ditekan. Dipanggil setiap kali nilai berubah.
            function perbaruiPembayaran() {
                const total = hitungTotal();
                const uang = bacaUang();

                document.querySelectorAll('.tombol-metode').forEach((tombol) => {
                    const dipilih = tombol.dataset.metode === metode;
                    tombol.classList.toggle('active', dipilih);
                    tombol.setAttribute('aria-pressed', dipilih ? 'true' : 'false');
                });
                ambil('panel-tunai').classList.toggle('d-none', metode !== 'tunai');
                ambil('panel-qris').classList.toggle('d-none', metode !== 'qris');

                // Kembalian = uang diterima - total. Jika uang kurang, yang tampil kekurangannya (merah).
                const kotak = ambil('kotak-kembalian');
                if (isNaN(uang)) {
                    ambil('label-kembalian').textContent = 'Kembalian';
                    ambil('nilai-kembalian').textContent = '-';
                    kotak.classList.remove('kurang');
                } else if (uangCukup(uang, total)) {
                    ambil('label-kembalian').textContent = 'Kembalian';
                    ambil('nilai-kembalian').textContent = formatRupiah(uang - total);
                    kotak.classList.remove('kurang');
                } else {
                    ambil('label-kembalian').textContent = 'Uang kurang';
                    ambil('nilai-kembalian').textContent = formatRupiah(total - uang);
                    kotak.classList.add('kurang');
                }

                // Lanjut hanya boleh jika: QRIS, atau Tunai dengan uang diterima >= total.
                const bolehLanjut = metode === 'qris' || (metode === 'tunai' && !isNaN(uang) && uangCukup(uang, total));
                ambil('tombol-lanjut').disabled = !bolehLanjut;
            }

            // Tombol Lanjut: isi cara bayar ke formulir, susun ringkasan, lalu pindah ke pop up 2.
            ambil('tombol-lanjut').addEventListener('click', () => {
                const total = hitungTotal();
                const uang = bacaUang();

                // Isian tersembunyi yang ikut dikirim. QRIS tidak mengirim uang diterima.
                ambil('isian-metode').value = metode;
                ambil('isian-uang').value = metode === 'tunai' ? uang : '';

                // Daftar menu seperti nota: nama, jumlah x harga, subtotal. Menu utama dulu, tambahan di bawahnya.
                const isi = ambil('ringkasan-isi');
                isi.replaceChildren();
                urutanTampil().forEach((item) => {
                    const menu = petaMenu.get(item.id);
                    const kiri = buat('div');
                    kiri.append(isiNamaMenu(buat('div', 'fw-semibold'), menu),
                        buat('div', 'rincian', item.jumlah + ' × ' + formatRupiah(menu.harga)));
                    const li = buat('li');
                    li.append(kiri, buat('span', 'fw-semibold text-nowrap', formatRupiah(menu.harga * item.jumlah)));
                    isi.append(li);
                });

                ambil('ringkasan-total').textContent = formatRupiah(total);
                ambil('ringkasan-metode').textContent = metode === 'tunai' ? 'Tunai' : 'QRIS';
                ambil('ringkasan-tunai').classList.toggle('d-none', metode !== 'tunai');
                ambil('ringkasan-qris').classList.toggle('d-none', metode !== 'qris');
                if (metode === 'tunai') {
                    ambil('ringkasan-uang').textContent = formatRupiah(uang);
                    ambil('ringkasan-kembalian').textContent = formatRupiah(uang - total);
                } else {
                    ambil('ringkasan-qris-nominal').textContent = formatRupiah(total);
                }

                // Pop up 2 dibuka setelah pop up 1 benar-benar tertutup, supaya latar gelapnya tidak bertumpuk.
                pindahKeRingkasan = true;
                ambil('modal-bayar').addEventListener('hidden.bs.modal', () => modal('modal-ringkasan').show(), { once: true });
                modal('modal-bayar').hide();
            });

            // ===== Fokus keyboard =====
            // Pop up dibuka lewat JavaScript, jadi Bootstrap tidak mengembalikan fokus ke tombol pembukanya.
            // Setelah pop up 1 ditutup (Batal, tombol X, atau Escape) atau pop up 2 ditutup (Kembali atau Escape),
            // fokus dikembalikan ke tombol Bayar, supaya pengguna keyboard tidak kehilangan posisi.
            // Keranjang tidak disentuh sama sekali saat pop up ditutup.
            let pindahKeRingkasan = false;
            ambil('modal-bayar').addEventListener('hidden.bs.modal', () => {
                if (!pindahKeRingkasan) pembukaBayar.focus();
                pindahKeRingkasan = false;
            });
            ambil('modal-ringkasan').addEventListener('hidden.bs.modal', () => {
                if (!sedangMenyimpan) pembukaBayar.focus();
            });
            // Tab di elemen terakhir pop up kembali ke elemen pertama (Shift+Tab sebaliknya).
            // Tanpa ini, karena pop up ada di akhir halaman, Tab dari tombol terakhir membuat fokus
            // keluar ke bilah alamat peramban dan baru kembali pada Tab berikutnya.
            function putarTab(event) {
                if (event.key !== 'Tab') return;
                const popUp = event.currentTarget;
                // Hanya elemen yang aktif dan sedang tampil (bukan d-none)
                const bisaFokus = [...popUp.querySelectorAll('button, input, a[href]')]
                    .filter((elemen) => !elemen.disabled && elemen.getClientRects().length > 0);
                if (bisaFokus.length === 0) return;
                const pertama = bisaFokus[0];
                const terakhir = bisaFokus[bisaFokus.length - 1];
                if (!event.shiftKey && document.activeElement === terakhir) {
                    event.preventDefault();
                    pertama.focus();
                } else if (event.shiftKey && (document.activeElement === pertama || document.activeElement === popUp)) {
                    event.preventDefault();
                    terakhir.focus();
                }
            }
            ['modal-bayar', 'modal-ringkasan', 'modal-berhasil'].forEach((id) => {
                if (ambil(id)) ambil(id).addEventListener('keydown', putarTab);
            });

            // Saat pop up terbuka, fokus sengaja tidak dipindahkan langsung ke tombol simpan atau tutup:
            // Enter yang ditekan dua kali cepat bisa menyimpan tanpa membaca ringkasan, atau menutup
            // layar kembalian sebelum terbaca. Fokus awal di bingkai pop up, lalu Tab ke tombol pertama.

            // "Ya, Simpan Transaksi": formulir dikirim. Tombol langsung nonaktif dan bertuliskan
            // "Menyimpan..." supaya transaksi tidak tersimpan dua kali karena tombol diklik berulang.
            let sedangMenyimpan = false;
            ambil('form-kasir').addEventListener('submit', (event) => {
                if (sedangMenyimpan) {
                    event.preventDefault();
                    return;
                }
                sedangMenyimpan = true;
                const tombol = ambil('tombol-simpan-akhir');
                tombol.disabled = true;
                tombol.textContent = 'Menyimpan...';
            });

            // Pop up 3 (Transaksi Berhasil) terbuka otomatis jika ada di halaman.
            // DOMContentLoaded menunggu sampai JavaScript Bootstrap selesai dimuat.
            if (ambil('modal-berhasil')) {
                document.addEventListener('DOMContentLoaded', () => modal('modal-berhasil').show());
                // Setelah ditutup lewat Transaksi Baru, kursor langsung di kotak pencarian menu.
                ambil('modal-berhasil').addEventListener('hidden.bs.modal', () => ambil('cari-menu').focus());
            }

            // Jika penyimpanan sebelumnya gagal (misalnya stok tidak cukup), isi keranjang dikembalikan.
            // Stok di halaman ini sudah yang terbaru, jadi jumlah yang melebihi stok diturunkan ke batasnya
            // dan diberi teks merah. Baris dimasukkan satu per satu supaya batasnya ikut menghitung baris sebelumnya.
            const keranjangAwal = @json($keranjangAwal);
            keranjangAwal.forEach((item) => {
                const id = Number(item.menu_id);
                const jumlah = parseInt(item.jumlah, 10);
                if (!petaMenu.has(id) || !(jumlah > 0) || keranjang.some((b) => b.id === id)) return;

                const maks = maksJumlah(id);
                keranjang.push({
                    id: id,
                    // Paling kecil 1: jika stoknya sudah 0, baris tetap tampil dengan teks merah
                    // supaya kasir yang memutuskan menghapusnya.
                    jumlah: Math.max(1, Math.min(jumlah, maks)),
                    dibatasi: jumlah > maks,
                });
            });

            tampilkan();
        })();
    </script>
@endsection
