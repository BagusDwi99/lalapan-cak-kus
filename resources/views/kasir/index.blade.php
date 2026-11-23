@extends('layouts.app')

@section('judul', 'Kasir')

@section('konten')
    {{-- Gaya khusus halaman kasir --}}
    <style>
        /* Dua kolom: menu sekitar 65%, pesanan sekitar 35%. Di layar sempit menjadi satu kolom. */
        .tata-kasir { display: grid; grid-template-columns: minmax(0, 65fr) minmax(300px, 35fr); gap: 20px; align-items: start; }
        @media (max-width: 991.98px) { .tata-kasir { grid-template-columns: minmax(0, 1fr); } }

        /* Panel pesanan menempel di atas saat halaman digulir */
        .kolom-pesanan { position: sticky; top: 24px; }

        /* Grid kartu menu: 3 kartu per baris (2 di layar kecil) */
        .grid-menu { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
        @media (max-width: 767.98px) { .grid-menu { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

        /* Kelompok menu: Menu Utama lalu Tambahan, berjarak 20px */
        .kelompok-menu + .kelompok-menu { margin-top: 20px; }
        .judul-kelompok {
            margin-bottom: 10px; font-size: 12px; font-weight: 700; text-transform: none;
            letter-spacing: .06em; color: var(--teks-muted);
        }

        /* Kartu menu berupa tombol: mengklik di mana saja pada kartu sama dengan menekan Tambah */
        .kartu-menu {
            display: flex; flex-direction: column; align-items: flex-start; gap: 4px; min-height: 118px;
            padding: 16px; text-align: left; color: var(--teks); background: #fff;
            border: 1px solid var(--card-border); border-radius: 12px;
            transition: border-color .15s, background-color .15s;
        }
        .kartu-menu:hover:not(:disabled) { border-color: var(--primary); background: var(--primary-tipis); }
        .kartu-menu:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
        .kartu-menu-nama { font-weight: 600; font-size: 15px; line-height: 1.3; }
        .kartu-menu-harga { color: var(--teks-muted); }
        /* Label kecil "Tambahan" di keranjang dan ringkasan (warna sama dengan lencana Tambahan, kontras 6,13:1) */
        .label-tambahan {
            display: inline-block; margin-left: 6px; padding: 1px 6px; border-radius: 4px; vertical-align: 1px;
            font-size: 11px; font-weight: 600; background: #FBF0E6; color: #8A4B10;
        }
        .kartu-menu-tombol {
            margin-top: auto; padding: 4px 14px; border: 1px solid var(--primary); border-radius: 6px;
            color: var(--primary); font-size: 13px; font-weight: 500;
        }
        .kartu-menu:hover:not(:disabled) .kartu-menu-tombol { background: var(--primary); color: #fff; }

        /* Menu yang punya bahan di bawah atau sama dengan stok minimum: bingkai merah + teks merah */
        .kartu-menu.kartu-menipis,
        .kartu-menu.kartu-menipis:hover:not(:disabled) { border-color: var(--danger); box-shadow: inset 0 0 0 1px var(--danger); }
        .teks-menipis { font-size: 12.5px; line-height: 1.35; color: var(--danger); }

        /* Menu habis (porsi maksimal 0): abu-abu dan tidak bisa diklik */
        .kartu-menu:disabled { cursor: not-allowed; color: var(--teks-muted); background: var(--page-bg); }
        .label-habis {
            margin-top: auto; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600;
            color: var(--teks-muted); background: var(--latar-segmen);
        }

        /* Daftar pesanan: digulir sendiri kalau item banyak, supaya panel tetap muat di layar */
        .daftar-pesanan { max-height: 45vh; overflow-y: auto; }
        .baris-pesanan { padding: 12px 20px; border-bottom: 1px solid var(--card-border); }
        .baris-pesanan-atas, .baris-pesanan-bawah { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
        .baris-pesanan-bawah { margin-top: 8px; }
        .baris-pesanan-nama { font-weight: 600; }
        .pengatur-jumlah { display: inline-flex; align-items: center; gap: 6px; }
        .pengatur-jumlah .btn { width: 32px; padding: 1px 0; font-weight: 600; }
        /* Kotak jumlah yang bisa diketik. Panah bawaan peramban disembunyikan karena sudah ada tombol − dan +. */
        .input-jumlah { width: 60px; padding: 2px 4px; text-align: center; font-weight: 600; appearance: textfield; -moz-appearance: textfield; }
        .input-jumlah::-webkit-outer-spin-button,
        .input-jumlah::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        /* Tombol hapus satu baris: ikon tong sampah + teks kecil */
        .tombol-hapus-item {
            display: inline-flex; align-items: center; gap: 4px; padding: 2px 4px;
            font-size: 13px; color: var(--danger); text-decoration: none;
        }
        .tombol-hapus-item:hover { color: var(--danger-gelap); text-decoration: underline; }
        /* Peringatan jumlah melebihi perkiraan porsi maksimal */
        .peringatan-porsi { margin-top: 6px; font-size: 12px; color: var(--danger); }
        .pesanan-kosong { padding: 32px 20px; text-align: center; color: var(--teks-muted); }

        /* ===== Pop up pembayaran ===== */
        /* Dua tombol besar Tunai dan QRIS. Yang dipilih bergaris dan berlatar biru muda. */
        .pilihan-bayar { display: flex; gap: 12px; }
        .tombol-metode {
            flex: 1; padding: 18px 12px; font-size: 18px; font-weight: 600; color: var(--teks);
            background: #fff; border: 1px solid var(--card-border); border-radius: 10px;
        }
        .tombol-metode:hover { border-color: var(--primary); }
        /* Penanda fokus keyboard yang jelas (tombol ini bukan .btn Bootstrap, jadi diberi sendiri) */
        .tombol-metode:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
        .tombol-metode.active { color: var(--primary); background: var(--primary-tipis); border-color: var(--primary); box-shadow: inset 0 0 0 1px var(--primary); }
        .baris-ringkas { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; padding: 4px 0; }
        .baris-ringkas.kurang { color: var(--danger); }
        /* Kembalian di pop up Transaksi Berhasil: elemen paling menonjol */
        .angka-kembalian { font-size: 44px; font-weight: 700; line-height: 1.15; color: var(--teks); }
    </style>

    <x-kepala-halaman judul="Kasir" keterangan="Pilih menu untuk mencatat pesanan pembeli" />

    {{-- Hari ini sudah ditutup buku: kasir diberi tahu sebelum mengisi keranjang --}}
    @if ($sudahTutupBuku)
        <div class="alert alert-warning">
            <strong>Hari ini sudah ditutup buku.</strong>
            Transaksi baru tidak dapat dicatat sampai besok. Tombol Simpan Transaksi dinonaktifkan.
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
        {{-- ============ Kolom kiri: pencarian dan grid menu ============ --}}
        <section aria-label="Daftar menu">
            <input type="search" id="cari-menu" class="form-control form-control-lg jarak-bagian"
                   placeholder="Cari menu..." aria-label="Cari menu" autocomplete="off" autofocus>

            @php
                // Dua kelompok kartu: menu utama dulu, lalu tambahan (topping).
                // Kelompok yang belum punya menu tidak ditampilkan.
                $kelompokMenu = [
                    'Menu Utama' => $daftarMenu->where('kategori', 'utama'),
                    'Tambahan' => $daftarMenu->where('kategori', 'tambahan'),
                ];
            @endphp

            <div id="daftar-menu">
                @foreach ($kelompokMenu as $judulKelompok => $menuKelompok)
                    @continue($menuKelompok->isEmpty())

                    <div class="kelompok-menu">
                        <h2 class="judul-kelompok">{{ $judulKelompok }}</h2>
                        <div class="grid-menu">
                            @foreach ($menuKelompok as $menu)
                                @php
                                    // Keadaan awal saat halaman dibuka. Setelah itu JavaScript menghitung ulang
                                    // sisa porsi, label Habis, dan teks peringatan setiap isi keranjang berubah.
                                    // Habis = stok bahan tidak cukup untuk satu porsi pun.
                                    $habis = $menu['porsiMaksimal'] === 0;
                                @endphp
                                <button type="button" class="kartu-menu"
                                        data-id="{{ $menu['id'] }}" data-nama="{{ mb_strtolower($menu['nama']) }}" @disabled($habis)
                                        aria-label="{{ $habis ? $menu['nama'] . ', habis' : 'Tambah ' . $menu['nama'] }}">
                                    <span class="kartu-menu-nama">{{ $menu['nama'] }}</span>
                                    {{-- Menu tambahan (contoh Nasi Putih) ditulis "+Rp5.000": harganya menambah menu utama --}}
                                    <span class="kartu-menu-harga">{{ ($menu['kategori'] === 'tambahan' ? '+' : '') . rupiah($menu['harga']) }}</span>
                                    {{-- Teks peringatan sisa porsi, diisi JavaScript jika sisa porsi menu sudah sedikit --}}
                                    <span class="teks-menipis d-none"></span>
                                    {{-- Dua-duanya selalu ada; JavaScript menampilkan salah satu --}}
                                    <span class="label-habis {{ $habis ? '' : 'd-none' }}">Habis</span>
                                    <span class="kartu-menu-tombol {{ $habis ? 'd-none' : '' }}">Tambah</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div id="menu-tidak-ada" class="pesanan-kosong d-none">Menu tidak ditemukan.</div>
            @if ($daftarMenu->isEmpty())
                <div class="pesanan-kosong">Belum ada menu. Tambahkan menu di halaman Menu.</div>
            @endif
        </section>

        {{-- ============ Kolom kanan: pesanan (menempel saat digulir) ============ --}}
        <aside class="kolom-pesanan" aria-label="Pesanan">
            <div class="card">
                <div class="card-header fw-semibold">Pesanan</div>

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
                        {{-- Tanggal tidak bisa diubah: transaksi selalu dicatat pada hari ini (ditentukan server) --}}
                        <div class="d-flex justify-content-between align-items-baseline">
                            <span class="small" style="color: var(--teks-muted);">Tanggal</span>
                            <span class="fw-semibold">{{ today()->locale('id')->translatedFormat('l, j F Y') }}</span>
                        </div>

                        {{-- Isian tersembunyi item[i][menu_id] dan item[i][jumlah], dibuat JavaScript. --}}
                        <div id="isian-item"></div>

                        {{-- Cara bayar, diisi JavaScript dari pop up Cara Pembayaran --}}
                        <input type="hidden" name="metode_pembayaran" id="isian-metode">
                        <input type="hidden" name="uang_diterima" id="isian-uang">

                        <div class="d-flex align-items-center gap-2 mt-3">
                            {{-- Tidak langsung menyimpan: membuka pop up Cara Pembayaran lebih dulu.
                                 Formulir baru dikirim dari pop up Ringkasan Pesanan. --}}
                            <button type="button" id="tombol-simpan" class="btn btn-primary flex-grow-1" disabled>Simpan Transaksi</button>
                            <button type="button" id="tombol-kosongkan" class="btn btn-sm btn-outline-danger" disabled>Kosongkan</button>
                        </div>
                    </form>
                </div>
            </div>
        </aside>
    </div>

    {{-- Ikon tong sampah (gambar SVG biasa, tanpa pustaka ikon). <template> tidak tampil di layar;
         JavaScript menyalinnya ke setiap tombol Hapus di daftar pesanan. --}}
    <template id="ikon-hapus">
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
            <path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0z"/>
            <path d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4zM2.5 3h11V2h-11z"/>
        </svg>
    </template>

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
                        <label for="uang-diterima" class="form-label">Uang Diterima</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text">Rp</span>
                            {{-- Input teks (bukan number) supaya bisa tampil dengan titik ribuan, misalnya 80.000,
                                 dan tanpa panah naik-turun. inputmode="numeric" memunculkan papan angka di layar sentuh. --}}
                            <input type="text" id="uang-diterima" class="form-control" inputmode="numeric" autocomplete="off">
                        </div>
                        {{-- Rincian tombol cepat yang diklik, misalnya "100.000 + 100.000" --}}
                        <div class="small mt-1" id="rincian-uang" style="color: var(--teks-muted); min-height: 1.5em;"></div>
                        {{-- Tombol cepat. Uang Pas mengganti nilai, 50.000 dan 100.000 menambah nilai, Ulang mengosongkan. --}}
                        <div class="d-flex flex-wrap gap-2 mt-1">
                            <button type="button" class="btn btn-saring" data-nominal="pas">Uang Pas</button>
                            <button type="button" class="btn btn-saring" data-nominal="50000">50.000</button>
                            <button type="button" class="btn btn-saring" data-nominal="100000">100.000</button>
                            <button type="button" class="btn btn-outline-secondary" id="tombol-ulang">Ulang</button>
                        </div>
                        {{-- Kembalian (atau kekurangan) dihitung langsung setiap uang diterima berubah --}}
                        <div class="baris-ringkas mt-3 fs-5" id="baris-kembalian">
                            <span id="label-kembalian">Kembalian</span>
                            <span class="fw-semibold" id="nilai-kembalian">-</span>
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
                    <table class="table table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Menu</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-end">Harga</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="ringkasan-isi"></tbody>
                    </table>

                    <div class="baris-ringkas fs-5 fw-bold"><span>Total</span><span id="ringkasan-total"></span></div>
                    <div class="baris-ringkas"><span>Cara Bayar</span><span class="fw-semibold" id="ringkasan-metode"></span></div>
                    {{-- Hanya untuk tunai --}}
                    <div id="ringkasan-tunai">
                        <div class="baris-ringkas"><span>Uang Diterima</span><span id="ringkasan-uang"></span></div>
                        <div class="baris-ringkas"><span>Kembalian</span><span class="fw-semibold" id="ringkasan-kembalian"></span></div>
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
                        <h2 class="fs-5 mb-3" id="judul-modal-berhasil">Transaksi berhasil disimpan</h2>
                        @if ($tersimpan['metode_pembayaran'] === 'tunai')
                            <div class="label-kartu">Kembalian</div>
                            <div class="angka-kembalian">{{ rupiah($tersimpan['kembalian']) }}</div>
                            <div class="small mt-2" style="color: var(--teks-muted);">
                                Uang diterima {{ rupiah($tersimpan['uang_diterima']) }} &middot; Total {{ rupiah($tersimpan['total']) }}
                            </div>
                        @else
                            <div class="fs-5">Dibayar dengan QRIS &middot; <span class="fw-semibold">{{ rupiah($tersimpan['total']) }}</span></div>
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
            // Data menu dari server: id, nama, harga jual, dan komposisi
            // (komposisi = [{ bahan_baku_id, jumlah per porsi }]).
            const daftarMenu = @json($daftarMenu);
            const petaMenu = new Map(daftarMenu.map((menu) => [menu.id, menu]));

            // Bahan baku yang dipakai menu beserta stok saat halaman dibuka: [{ id, nama, satuan, stok }].
            const daftarBahan = @json($daftarBahan);
            const petaBahan = new Map(daftarBahan.map((bahan) => [bahan.id, bahan]));

            // true jika hari ini sudah ditutup buku (dari server)
            const sudahTutupBuku = @json($sudahTutupBuku);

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

            // Kartu menu diberi bingkai dan teks merah jika sisa porsinya <= angka ini.
            // Ini peringatan untuk MENJUAL (berapa porsi lagi yang bisa dilayani), berbeda dengan
            // stok_minimum per bahan yang dipakai untuk BELANJA (pop up saat tutup buku).
            const BATAS_PORSI_MENIPIS = 5;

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

            // Tombol + dan −. Jumlah paling kecil 1 (menghapus baris hanya lewat tombol Hapus)
            // dan paling besar maksJumlah (tombol + nonaktif di angka itu).
            function ubahJumlah(id, selisih) {
                const item = keranjang.find((item) => item.id === id);
                if (!item) return;
                hapusPenanda();
                item.jumlah = Math.max(1, Math.min(maksJumlah(id), item.jumlah + selisih));
                barisMenu(id).querySelector('.input-jumlah').value = item.jumlah;
                perbaruiAngka();
            }

            function hapusItem(id) {
                hapusPenanda();
                keranjang = keranjang.filter((item) => item.id !== id);
                tampilkan();
            }

            // Membuat tombol kecil dengan aksi tertentu (kurang, tambah, hapus) untuk satu menu.
            function buatTombol(kelas, teks, aksi, id, label) {
                const tombol = buat('button', kelas, teks);
                tombol.type = 'button';
                tombol.dataset.aksi = aksi;
                tombol.dataset.id = id;
                tombol.setAttribute('aria-label', label);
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
                    wadah.append(buat('div', 'pesanan-kosong', 'Belum ada item. Pilih menu di sebelah kiri.'));
                }

                urutanTampil().forEach((item) => {
                    const menu = petaMenu.get(item.id);
                    const baris = buat('div', 'baris-pesanan');
                    baris.dataset.id = item.id;

                    // Baris atas: nama menu di kiri, subtotal di kanan (subtotal diisi perbaruiAngka)
                    const atas = buat('div', 'baris-pesanan-atas');
                    atas.append(isiNamaMenu(buat('span', 'baris-pesanan-nama'), menu), buat('span', 'fw-semibold subtotal-baris'));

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

                    // Baris bawah: [−] [jumlah] [+] di kiri, tombol Hapus di ujung kanan
                    const pengatur = buat('div', 'pengatur-jumlah');
                    pengatur.append(
                        buatTombol('btn btn-sm btn-saring', '−', 'kurang', item.id, 'Kurangi ' + menu.nama),
                        inputJumlah,
                        buatTombol('btn btn-sm btn-saring', '+', 'tambah', item.id, 'Tambah ' + menu.nama),
                    );
                    const tombolHapus = buatTombol('btn btn-link tombol-hapus-item', '', 'hapus', item.id, 'Hapus ' + menu.nama);
                    tombolHapus.title = 'Hapus menu ini dari pesanan';
                    tombolHapus.append(ambil('ikon-hapus').content.firstElementChild.cloneNode(true), 'Hapus');

                    const bawah = buat('div', 'baris-pesanan-bawah');
                    bawah.append(pengatur, tombolHapus);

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
                    // Tombol − nonaktif di jumlah 1 (baris dihapus lewat tombol Hapus)
                    baris.querySelector('[data-aksi="kurang"]').disabled = item.jumlah <= 1;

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

                // Tombol Simpan dan Kosongkan nonaktif selama keranjang kosong
                // Simpan juga selalu nonaktif jika hari ini sudah ditutup buku.
                ambil('tombol-simpan').disabled = keranjang.length === 0 || sudahTutupBuku;
                ambil('tombol-kosongkan').disabled = keranjang.length === 0;
            }

            // Memperbarui kartu menu sesuai isi keranjang:
            // - sisa porsi 0                       -> Habis (abu-abu, tidak bisa diklik)
            // - sisa porsi 1 s.d. BATAS_PORSI_MENIPIS -> bingkai merah + "Sisa ±N porsi (<bahan pembatas> tersisa ...)"
            // - di atas batas                      -> kartu biasa, tanpa teks peringatan
            // Yang disebut di teks selalu bahan pembatas, yaitu bahan yang menentukan angka N.
            // Kartu kembali normal jika baris di keranjang dihapus atau jumlahnya dikurangi.
            function perbaruiKartu() {
                document.querySelectorAll('.kartu-menu').forEach((kartu) => {
                    const menu = petaMenu.get(Number(kartu.dataset.id));
                    const sisa = sisaPorsi(menu);
                    const habis = sisa.porsi <= 0;
                    const menipis = !habis && sisa.porsi <= BATAS_PORSI_MENIPIS;

                    kartu.disabled = habis;
                    kartu.querySelector('.label-habis').classList.toggle('d-none', !habis);
                    kartu.querySelector('.kartu-menu-tombol').classList.toggle('d-none', habis);

                    // Stok yang ditampilkan = stok bahan pembatas dikurangi pemakaian isi keranjang,
                    // jadi angkanya sejalan dengan sisa porsi.
                    const teks = kartu.querySelector('.teks-menipis');
                    teks.textContent = menipis
                        ? `Sisa ±${sisa.porsi} porsi (${sisa.bahan.nama} tersisa ${formatStok(sisa.sisaStok)} ${sisa.bahan.satuan})`
                        : '';
                    teks.classList.toggle('d-none', !menipis);
                    kartu.classList.toggle('kartu-menipis', menipis);

                    kartu.setAttribute('aria-label', habis ? menu.nama + ', habis'
                        : 'Tambah ' + menu.nama + (menipis ? ', ' + teks.textContent : ''));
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

            // Tombol kurang, tambah, dan hapus di daftar pesanan
            wadah.addEventListener('click', (event) => {
                const tombol = event.target.closest('button[data-aksi]');
                if (!tombol) return;
                const id = Number(tombol.dataset.id);
                if (tombol.dataset.aksi === 'tambah') ubahJumlah(id, 1);
                if (tombol.dataset.aksi === 'kurang') ubahJumlah(id, -1);
                if (tombol.dataset.aksi === 'hapus') hapusItem(id);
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

            // Pencarian menu: sembunyikan kartu yang namanya tidak cocok.
            // Judul kelompok (Menu Utama / Tambahan) ikut disembunyikan jika semua kartunya tersembunyi.
            ambil('cari-menu').addEventListener('input', (event) => {
                const kata = event.target.value.trim().toLowerCase();
                let jumlahTampil = 0;
                document.querySelectorAll('.kelompok-menu').forEach((kelompok) => {
                    let tampilDiKelompok = 0;
                    kelompok.querySelectorAll('.kartu-menu').forEach((kartu) => {
                        const cocok = kartu.dataset.nama.includes(kata);
                        kartu.classList.toggle('d-none', !cocok);
                        if (cocok) tampilDiKelompok++;
                    });
                    kelompok.classList.toggle('d-none', tampilDiKelompok === 0);
                    jumlahTampil += tampilDiKelompok;
                });
                ambil('menu-tidak-ada').classList.toggle('d-none', jumlahTampil > 0 || daftarMenu.length === 0);
            });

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

            // Rincian tombol cepat yang diklik, contoh [100000, 100000] -> "100.000 + 100.000".
            let rincian = [];
            const tampilkanRincian = () => { ambil('rincian-uang').textContent = rincian.map(formatRibuan).join(' + '); };

            // Tombol Simpan Transaksi di keranjang: buka pop up 1 dalam keadaan bersih.
            ambil('tombol-simpan').addEventListener('click', () => {
                metode = null;
                tulisUang(null);
                rincian = [];
                tampilkanRincian();
                const total = hitungTotal();
                ambil('bayar-total').textContent = formatRupiah(total);
                ambil('qris-nominal').textContent = formatRupiah(total);
                perbaruiPembayaran();
                modal('modal-bayar').show();
            });

            // Memilih Tunai atau QRIS.
            document.querySelectorAll('.tombol-metode').forEach((tombol) => {
                tombol.addEventListener('click', () => {
                    metode = tombol.dataset.metode;
                    perbaruiPembayaran();
                    if (metode === 'tunai') inputUang.focus();
                });
            });

            // Tombol cepat. Semua selalu aktif.
            // - Uang Pas      : MENGGANTI nilai menjadi sama dengan total (dibulatkan ke atas ke rupiah utuh,
            //                   karena uang tunai tidak punya sen), rincian dikosongkan.
            // - 50.000/100.000: MENAMBAH ke nilai yang sudah ada (kosong dihitung 0).
            //                   Contoh: klik 100.000 dua kali -> 200.000, rincian "100.000 + 100.000".
            document.querySelectorAll('[data-nominal]').forEach((tombol) => {
                tombol.addEventListener('click', () => {
                    if (tombol.dataset.nominal === 'pas') {
                        tulisUang(Math.ceil(hitungTotal()));
                        rincian = [];
                    } else {
                        const sekarang = bacaUang() || 0; // NaN (kolom kosong) dihitung 0
                        const nominal = Number(tombol.dataset.nominal);
                        // Jika kasir sudah mengetik angka sendiri, angka itu ikut menjadi awal rincian,
                        // supaya rinciannya tetap sama dengan isi kolom (contoh "20.000 + 50.000").
                        if (rincian.length === 0 && sekarang > 0) rincian.push(sekarang);
                        rincian.push(nominal);
                        tulisUang(sekarang + nominal);
                    }
                    tampilkanRincian();
                    perbaruiPembayaran();
                });
            });

            // Tombol Ulang: kosongkan Uang Diterima dan rinciannya, lalu kursor kembali ke kolom.
            ambil('tombol-ulang').addEventListener('click', () => {
                tulisUang(null);
                rincian = [];
                tampilkanRincian();
                perbaruiPembayaran();
                inputUang.focus();
            });

            // Kasir mengetik sendiri: hanya angka yang diterima (huruf dan tanda lain dibuang),
            // lalu langsung ditampilkan ulang dengan titik ribuan. Rincian tombol cepat direset.
            // Paling banyak 10 angka, sesuai batas kolom uang_diterima di basis data.
            inputUang.addEventListener('input', () => {
                const angka = inputUang.value.replace(/\D/g, '').slice(0, 10);
                tulisUang(angka === '' ? null : Number(angka));
                rincian = [];
                tampilkanRincian();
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
                const baris = ambil('baris-kembalian');
                if (isNaN(uang)) {
                    ambil('label-kembalian').textContent = 'Kembalian';
                    ambil('nilai-kembalian').textContent = '-';
                    baris.classList.remove('kurang');
                } else if (uangCukup(uang, total)) {
                    ambil('label-kembalian').textContent = 'Kembalian';
                    ambil('nilai-kembalian').textContent = formatRupiah(uang - total);
                    baris.classList.remove('kurang');
                } else {
                    ambil('label-kembalian').textContent = 'Uang kurang';
                    ambil('nilai-kembalian').textContent = formatRupiah(total - uang);
                    baris.classList.add('kurang');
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

                // Daftar menu seperti nota: nama, jumlah, harga, subtotal. Menu utama dulu, tambahan di bawahnya.
                const isi = ambil('ringkasan-isi');
                isi.replaceChildren();
                urutanTampil().forEach((item) => {
                    const menu = petaMenu.get(item.id);
                    const tr = buat('tr');
                    tr.append(
                        isiNamaMenu(buat('td'), menu),
                        buat('td', 'text-end', String(item.jumlah)),
                        buat('td', 'text-end', formatRupiah(menu.harga)),
                        buat('td', 'text-end', formatRupiah(menu.harga * item.jumlah)),
                    );
                    isi.append(tr);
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
            // fokus dikembalikan ke tombol Simpan Transaksi, supaya pengguna keyboard tidak kehilangan posisi.
            // Keranjang tidak disentuh sama sekali saat pop up ditutup.
            let pindahKeRingkasan = false;
            ambil('modal-bayar').addEventListener('hidden.bs.modal', () => {
                if (!pindahKeRingkasan) ambil('tombol-simpan').focus();
                pindahKeRingkasan = false;
            });
            ambil('modal-ringkasan').addEventListener('hidden.bs.modal', () => {
                if (!sedangMenyimpan) ambil('tombol-simpan').focus();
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
