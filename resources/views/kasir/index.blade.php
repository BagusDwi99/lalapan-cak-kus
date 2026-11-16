@extends('layouts.app')

@section('judul', 'Kasir')

@section('konten')
    @php
        // Format rupiah gaya Indonesia (hanya tampilan).
        $rupiah = fn ($nilai) => Number::currency($nilai, in: 'IDR', locale: 'id');
    @endphp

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
            margin-bottom: 10px; font-size: 12px; font-weight: 600; text-transform: uppercase;
            letter-spacing: .06em; color: var(--teks-muted);
        }

        /* Kartu menu berupa tombol: mengklik di mana saja pada kartu sama dengan menekan Tambah */
        .kartu-menu {
            display: flex; flex-direction: column; align-items: flex-start; gap: 4px; min-height: 118px;
            padding: 16px; text-align: left; color: var(--teks); background: #fff;
            border: 1px solid var(--card-border); border-radius: 12px;
            transition: border-color .15s, background-color .15s;
        }
        .kartu-menu:hover:not(:disabled) { border-color: var(--primary); background: #FAFCFE; }
        .kartu-menu:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
        .kartu-menu-nama { font-weight: 600; font-size: 15px; line-height: 1.3; }
        .kartu-menu-harga { color: var(--teks-muted); }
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
            color: var(--teks-muted); background: #E2E6EC;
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
    </style>

    <x-kepala-halaman judul="Kasir" keterangan="Pilih menu untuk mencatat pesanan pembeli" />

    {{-- Hari ini sudah ditutup buku: kasir diberi tahu sebelum mengisi keranjang --}}
    @if ($sudahTutupBuku)
        <div class="alert alert-warning">
            <strong>Hari ini sudah ditutup buku.</strong>
            Transaksi baru tidak dapat dicatat sampai besok. Tombol Simpan Transaksi dinonaktifkan.
        </div>
    @endif

    {{-- Pesan berhasil: total transaksi dan tautan ke detailnya --}}
    @if (session('transaksiTersimpan'))
        @php $tersimpan = session('transaksiTersimpan'); @endphp
        <div class="alert alert-success alert-dismissible fade show">
            <strong>Transaksi berhasil disimpan.</strong>
            Total {{ $rupiah($tersimpan['total']) }}.
            <a href="/transaksi/{{ $tersimpan['id'] }}" class="alert-link ms-1">Lihat detail</a>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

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

    {{-- Kesalahan validasi lain dari TransaksiRequest (misalnya hari ini sudah ditutup buku) --}}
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
                                    // Habis = stok bahan tidak cukup untuk satu porsi pun.
                                    $habis = $menu['porsiMaksimal'] === 0;
                                    // Teks peringatan, contoh: "Stok menipis — Ayam Potong tersisa 4 potong (±4 porsi)".
                                    // Number::format dengan locale 'id' memakai koma desimal dan membuang nol di belakang
                                    // koma (4,000 -> 4, 1,500 -> 1,5).
                                    $teksMenipis = null;
                                    if (! $habis && $menu['menipis']) {
                                        $bahan = $menu['menipis'];
                                        $teksMenipis = 'Stok menipis — ' . $bahan['nama'] . ' tersisa '
                                            . Number::format($bahan['stok'], maxPrecision: 3, locale: 'id') . ' ' . $bahan['satuan']
                                            . ' (±' . $bahan['porsi'] . ' porsi)';
                                    }
                                @endphp
                                <button type="button" class="kartu-menu {{ $teksMenipis ? 'kartu-menipis' : '' }}"
                                        data-id="{{ $menu['id'] }}" data-nama="{{ mb_strtolower($menu['nama']) }}" @disabled($habis)
                                        aria-label="{{ $habis ? $menu['nama'] . ', habis' : 'Tambah ' . $menu['nama'] . ($teksMenipis ? ', ' . $teksMenipis : '') }}">
                                    <span class="kartu-menu-nama">{{ $menu['nama'] }}</span>
                                    <span class="kartu-menu-harga">{{ $rupiah($menu['harga']) }}</span>
                                    @if ($teksMenipis)
                                        <span class="teks-menipis">{{ $teksMenipis }}</span>
                                    @endif
                                    @if ($habis)
                                        <span class="label-habis">Habis</span>
                                    @else
                                        <span class="kartu-menu-tombol">Tambah</span>
                                    @endif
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
                        <span class="angka-besar" id="total-pesanan">{{ $rupiah(0) }}</span>
                    </div>

                    <form method="POST" action="/kasir" id="form-kasir" class="mt-3">
                        @csrf
                        {{-- Tanggal tidak bisa diubah: transaksi selalu dicatat pada hari ini (ditentukan server) --}}
                        <div class="d-flex justify-content-between align-items-baseline">
                            <span class="small" style="color: var(--teks-muted);">Tanggal</span>
                            <span class="fw-semibold">{{ today()->locale('id')->translatedFormat('l, j F Y') }}</span>
                        </div>

                        {{-- Isian tersembunyi item[i][menu_id] dan item[i][jumlah], dibuat JavaScript.
                             Bentuknya sama dengan formulir lama, jadi TransaksiRequest tidak berubah. --}}
                        <div id="isian-item"></div>

                        <div class="d-flex align-items-center gap-2 mt-3">
                            <button type="submit" id="tombol-simpan" class="btn btn-primary flex-grow-1" disabled>Simpan Transaksi</button>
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

    <script>
        (function () {
            // Data menu dari server: id, nama, harga jual, dan perkiraan porsi maksimal
            // (porsiMaksimal null = menu tanpa komposisi, tidak dibatasi stok).
            const daftarMenu = @json($daftarMenu);
            const petaMenu = new Map(daftarMenu.map((menu) => [menu.id, menu]));

            // true jika hari ini sudah ditutup buku (dari server)
            const sudahTutupBuku = @json($sudahTutupBuku);

            // Isi keranjang: [{ id: nomor menu, jumlah: porsi }]
            let keranjang = [];

            // Batas jumlah porsi per baris, sama dengan aturan max:1000 di TransaksiRequest.
            const JUMLAH_MAKS = 1000;

            const ambil = (id) => document.getElementById(id);
            // Wadah daftar pesanan di panel kanan
            const wadah = ambil('daftar-pesanan');
            // Dua angka di belakang koma ditulis tegas, supaya sama dengan format rupiah dari server
            // (sebagian peramban menampilkan rupiah tanpa desimal jika tidak diminta).
            const formatRupiah = (angka) => new Intl.NumberFormat('id-ID', {
                style: 'currency', currency: 'IDR', minimumFractionDigits: 2, maximumFractionDigits: 2,
            }).format(angka);

            // Membuat elemen dengan kelas dan teks. Teks diisi lewat textContent, bukan HTML,
            // supaya nama menu yang mengandung tanda khusus tetap aman ditampilkan.
            function buat(tag, kelas, teks) {
                const elemen = document.createElement(tag);
                if (kelas) elemen.className = kelas;
                if (teks !== undefined) elemen.textContent = teks;
                return elemen;
            }

            // Menambah menu ke keranjang. Jika sudah ada, jumlahnya dinaikkan (bukan baris baru).
            function tambahMenu(id, jumlah = 1) {
                const sudahAda = keranjang.find((item) => item.id === id);
                if (sudahAda) {
                    sudahAda.jumlah = Math.min(JUMLAH_MAKS, sudahAda.jumlah + jumlah);
                } else {
                    keranjang.push({ id: id, jumlah: jumlah });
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

            // Tombol + dan −. Jumlah paling kecil 1, karena menghapus baris hanya lewat tombol Hapus.
            function ubahJumlah(id, selisih) {
                const item = keranjang.find((item) => item.id === id);
                if (!item) return;
                item.jumlah = Math.min(JUMLAH_MAKS, Math.max(1, item.jumlah + selisih));
                barisMenu(id).querySelector('.input-jumlah').value = item.jumlah;
                perbaruiAngka();
            }

            function hapusItem(id) {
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

            // Menggambar ulang seluruh daftar pesanan dari isi keranjang.
            // Dipanggil hanya saat baris bertambah atau berkurang. Perubahan jumlah cukup memanggil
            // perbaruiAngka(), supaya kotak jumlah yang sedang diketik tidak ikut digambar ulang.
            function tampilkan() {
                wadah.replaceChildren();

                if (keranjang.length === 0) {
                    wadah.append(buat('div', 'pesanan-kosong', 'Belum ada item. Pilih menu di sebelah kiri.'));
                }

                keranjang.forEach((item) => {
                    const menu = petaMenu.get(item.id);
                    const baris = buat('div', 'baris-pesanan');
                    baris.dataset.id = item.id;

                    // Baris atas: nama menu di kiri, subtotal di kanan (subtotal diisi perbaruiAngka)
                    const atas = buat('div', 'baris-pesanan-atas');
                    atas.append(buat('span', 'baris-pesanan-nama', menu.nama), buat('span', 'fw-semibold subtotal-baris'));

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

            // Menghitung ulang subtotal tiap baris, peringatan stok, total, dan isian tersembunyi.
            // Dipanggil setiap kali jumlah berubah (tombol − / +, atau diketik).
            function perbaruiAngka() {
                keranjang.forEach((item) => {
                    const menu = petaMenu.get(item.id);
                    const baris = barisMenu(item.id);

                    baris.querySelector('.subtotal-baris').textContent = formatRupiah(menu.harga * item.jumlah);
                    // Tombol − nonaktif di jumlah 1 (baris dihapus lewat tombol Hapus)
                    baris.querySelector('[data-aksi="kurang"]').disabled = item.jumlah <= 1;

                    // Hanya peringatan tampilan. Penentu akhir tetap TransaksiService saat disimpan,
                    // karena satu bahan bisa dipakai banyak menu sekaligus.
                    const melebihi = menu.porsiMaksimal !== null && item.jumlah > menu.porsiMaksimal;
                    const peringatan = baris.querySelector('.peringatan-porsi');
                    peringatan.textContent = melebihi ? `Stok hanya cukup ±${menu.porsiMaksimal} porsi` : '';
                    peringatan.classList.toggle('d-none', !melebihi);
                });

                // Total porsi dan total harga (hanya tampilan; server menghitung ulang dari harga di basis data)
                const totalPorsi = keranjang.reduce((jumlah, item) => jumlah + item.jumlah, 0);
                const totalHarga = keranjang.reduce((jumlah, item) => jumlah + petaMenu.get(item.id).harga * item.jumlah, 0);
                ambil('jumlah-porsi').textContent = totalPorsi + ' porsi';
                ambil('total-pesanan').textContent = formatRupiah(totalHarga);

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
            wadah.addEventListener('input', (event) => {
                if (!event.target.classList.contains('input-jumlah')) return;
                const item = keranjang.find((item) => item.id === Number(event.target.dataset.id));
                if (!item) return;
                item.jumlah = bacaJumlah(event.target.value);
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

            // Cegah transaksi tersimpan dua kali karena tombol ditekan berulang
            ambil('form-kasir').addEventListener('submit', () => {
                const tombol = ambil('tombol-simpan');
                tombol.disabled = true;
                tombol.textContent = 'Menyimpan...';
            });

            // Jika penyimpanan sebelumnya gagal (misalnya stok tidak cukup), isi keranjang dikembalikan.
            const keranjangAwal = @json($keranjangAwal);
            keranjangAwal.forEach((item) => {
                const id = Number(item.menu_id);
                const jumlah = parseInt(item.jumlah, 10);
                if (petaMenu.has(id) && jumlah > 0) {
                    const sudahAda = keranjang.find((b) => b.id === id);
                    sudahAda ? (sudahAda.jumlah += jumlah) : keranjang.push({ id: id, jumlah: jumlah });
                }
            });

            tampilkan();
        })();
    </script>
@endsection
