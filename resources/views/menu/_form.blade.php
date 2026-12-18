{{--
    Isian formulir yang dipakai bersama oleh halaman tambah dan ubah menu.
    Variabel: $menu, $komposisi (baris-baris komposisi), $daftarBahan (bahan baku beserta harga rata-ratanya),
    $labelSimpan (tulisan tombol simpan), $ringkasanAwal (mode ubah: harga, modal, untung, persen dari server).
    Khusus tambah: $resepSemua (resep semua menu, untuk "Salin resep dari menu yang sudah ada").
    Khusus ubah: $resepAsli, $versiResep, $menuLain (untuk panel "Ubah juga di menu lain?").
    Halaman ini khusus owner, jadi harga rata-rata bahan boleh dikirim ke browser untuk menghitung modal.
--}}
@php
    // Nomor untuk baris baru yang ditambahkan lewat JavaScript, dimulai setelah nomor terbesar.
    $indeksBerikutnya = empty($komposisi) ? 0 : max(array_map('intval', array_keys($komposisi))) + 1;

    // Fitur yang aktif: salin resep (halaman Tambah) dan panel ubah juga (halaman Ubah).
    $modeSalin = isset($resepSemua);
    $modeUbahJuga = isset($menuLain);

    // Menu lain yang tadi dicentang, supaya centangnya kembali setelah validasi gagal.
    $samakanLama = array_values(array_map('intval', array_filter((array) old('samakan', []), 'is_numeric')));

    // Pesan galat versi resep dan menu lain yang dicentang (tidak punya kolom sendiri, jadi tampil di atas formulir).
    $galatResep = collect(['versi_resep', 'samakan', 'samakan.*', 'versi_menu', 'versi_menu.*'])
        ->flatMap(fn ($kunci) => \Illuminate\Support\Arr::flatten($errors->get($kunci)))
        ->unique()->values();

    // Harga jual awal: isian sebelumnya (teks asli, contoh "13.000") atau dari basis data dengan titik ribuan.
    $hargaAwal = old('harga_jual', $menu->exists ? number_format((float) $menu->harga_jual, 0, ',', '.') : '');

    // Status jual awal: isian sebelumnya ("1"/"0"), dari basis data, atau tercentang untuk menu baru.
    $dijualAwal = (bool) old('dijual', $menu->exists ? $menu->dijual : true);
@endphp

{{-- Gaya khusus formulir menu --}}
<style>
    /* Tata letak: dua kolom di layar >= 1200px (kiri: Data menu dan Komposisi; kanan: Ringkasan per porsi
       yang menempel saat digulir). Di layar lebih kecil satu kolom, ringkasan di bawah komposisi. */
    .tata-menu { display: grid; grid-template-columns: minmax(0, 1fr); gap: 20px; align-items: start; max-width: 1180px; }
    @media (min-width: 1200px) {
        .tata-menu { grid-template-columns: minmax(0, 1fr) 340px; }
        .kolom-ringkasan { position: sticky; top: 24px; }
    }

    /* Label isian di baris komposisi: tidak terlihat di layar lebar (sudah ada judul kolom),
       tetap dibaca pembaca layar, dan terlihat di HP saat tabel bertumpuk */
    .label-baris { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
    /* Lebar tetap untuk kolom kecil, sisanya untuk nama bahan */
    .tabel-komposisi .kol-modal { width: 125px; text-align: right; }
    .tabel-komposisi .kol-jumlah { width: 200px; }
    /* Kotak satuan selebar tetap (muat "bungkus"), supaya semua kotak input jumlah sama lebar */
    .tabel-komposisi .satuan-bahan { flex: 0 0 88px; justify-content: center; }
    .tabel-komposisi .kol-hapus { width: 92px; text-align: right; }
    .tabel-komposisi td { vertical-align: top; }
    .tabel-komposisi .modal-baris { display: inline-block; padding-top: 10px; font-weight: 600; }
    /* Harga rata-rata bahan masih 0: teks peringatan kuning kalem (tidak memblokir) */
    .teks-belum-ada-harga { color: #7A5C18; font-size: 13px; font-weight: 400 !important; padding-top: 0 !important; }
    /* Peringatan takaran tidak wajar (kg/liter >= 1 per porsi): kuning kalem, tidak memblokir simpan.
       Garis bawah baris isian dihapus saat peringatan tampil, supaya peringatan menyatu dengan barisnya. */
    .peringatan-takaran { padding: 8px 12px; font-size: 13px; border-radius: 8px; background: #FDF6E3; color: #7A5C18; border: 1px solid #E8D9A8; }
    .tabel-komposisi .baris-takaran > td { padding-top: 0; }
    .baris-komposisi:has(> .baris-takaran:not([hidden])) > .baris-utama > td { border-bottom: 0; }
    /* Tabel komposisi di dalam kartu: tepi kiri-kanan sejajar dengan padding kartu */
    .tabel-komposisi :is(th, td):first-child { padding-left: 20px; }
    .tabel-komposisi :is(th, td):last-child { padding-right: 20px; }

    /* Kotak centang Masih dijual: label ikut bisa diklik, target sentuh minimal 44px */
    .kotak-dijual .form-check-label { min-height: 44px; display: inline-flex; align-items: center; cursor: pointer; }
    .kotak-dijual .form-check-input { margin-top: 14px; }

    /* Ringkasan per porsi */
    .ringkasan-menu dl { margin: 0; }
    .ringkasan-menu .baris { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; padding: 6px 0; }
    .ringkasan-menu dt { font-weight: 400; color: var(--teks-muted); }
    .ringkasan-menu dd { margin: 0; font-weight: 700; text-align: right; white-space: nowrap; }
    .ringkasan-menu .baris-untung { border-top: 1px solid var(--garis-pemisah); margin-top: 6px; padding-top: 12px; }
    .ringkasan-menu .baris-untung dt { color: var(--teks); font-weight: 700; }
    .ringkasan-menu .angka-untung { font-size: 26px; font-weight: 800; letter-spacing: -.01em; }
    .ringkasan-menu .rugi { color: var(--danger); }
    .catatan-belum-lengkap { padding: 8px 12px; border-radius: 8px; background: #FDF6E3; color: #7A5C18; border: 1px solid #E8D9A8; }

    /* Keterangan kecil di bawah judul kartu Komposisi */
    .keterangan-kartu { font-size: 13px; font-weight: 400; color: var(--teks-muted); margin: 2px 0 0; }

    /* Panel ubah juga di menu lain (halaman Ubah): garis dan kepala biru muda seperti kotak informasi */
    .panel-ubah-juga { border-color: var(--biru-awan); }
    .panel-ubah-juga > .card-header { background: var(--primary-tipis); border-bottom-color: var(--biru-awan); }
    /* Satu baris = satu <label> yang membungkus kotak centang, jadi seluruh baris bisa diklik. Minimal 44px. */
    .baris-ubah-juga { display: flex; flex-wrap: wrap; gap: 4px 12px; align-items: flex-start; min-height: 44px;
        padding: 12px; margin-bottom: 8px; border: 1px solid var(--card-border); border-radius: 10px; cursor: pointer; }
    .baris-ubah-juga:has(.form-check-input:checked) { border-color: var(--primary); }
    .baris-ubah-juga .form-check-input { flex: 0 0 auto; width: 20px; height: 20px; margin: 1px 0 0; }
    .baris-ubah-juga .isi-baris { flex: 1 1 220px; min-width: 0; }
    .baris-ubah-juga .daftar-perubahan { margin: 2px 0 0; padding-left: 0; list-style: none; }
    .baris-ubah-juga .teks-diganti { color: #7A5C18; }
    .baris-ubah-juga .dampak-modal { flex: 0 0 auto; text-align: right; margin-left: auto; }
    .baris-ubah-juga .dampak-modal span { display: block; white-space: nowrap; }
    /* Menu yang tidak bisa ikut (akan kehilangan semua bahannya): latar redup, kotak centang nonaktif */
    .baris-ubah-juga.nonaktif { background: var(--latar-segmen); cursor: not-allowed; }
    .baris-ubah-juga .alasan-nonaktif { color: var(--teks); margin: 4px 0 0; }

    /* Tautan biru muda di atas tombol Simpan: menggulir ke panel ubah juga di menu lain */
    .tautan-ubah-juga { display: block; min-height: 44px; padding: 10px 12px; border-radius: 10px; background: var(--primary-tipis);
        border: 1px solid var(--biru-awan); color: var(--primary); text-decoration: none; }
    .tautan-ubah-juga:hover { border-color: var(--primary); color: var(--primary-gelap); }
    .tautan-ubah-juga .lihat { font-weight: 700; text-decoration: underline; }

    /* HP: setiap baris komposisi menjadi kartu bertumpuk dengan label terlihat */
    @media (max-width: 575.98px) {
        .tabel-komposisi thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
        .tabel-komposisi, .tabel-komposisi tbody, .tabel-komposisi tr, .tabel-komposisi td { display: block; width: auto !important; }
        .tabel-komposisi .baris-komposisi { padding: 12px 16px; border-bottom: 1px solid var(--card-border); }
        .tabel-komposisi td { border: 0 !important; padding: 4px 0 !important; text-align: left !important; }
        .label-baris { position: static; width: auto; height: auto; overflow: visible; clip: auto; display: block; margin-bottom: 4px; font-size: 13px; color: var(--teks-muted); }
        .tabel-komposisi .kol-modal { display: flex; justify-content: space-between; }
        .tabel-komposisi .kol-modal .label-baris { margin: 0; }
        .tabel-komposisi .modal-baris { padding-top: 0; text-align: right; }
        .tabel-komposisi .tombol-hapus-baris { width: 100%; }
    }
</style>

@php
    // Ringkasan awal dari server (mode ubah, dihitung di MenuController dengan Menu::hitungHppPerPorsi()).
    // Setelah halaman terbuka, JavaScript menghitung ulang setiap kali harga atau komposisi berubah.
    $awal = $ringkasanAwal ?? null;
    $rugiAwal = $awal && $awal['untung'] < 0;
    $tidakUntungAwal = $awal && $awal['untung'] <= 0;
@endphp

@if ($galatResep->isNotEmpty())
    {{-- tabindex="-1": kotak bisa diberi fokus oleh JavaScript saat halaman kembali, tanpa masuk urutan Tab --}}
    <div class="alert alert-danger" role="alert" id="galat-resep" tabindex="-1" style="max-width: 1180px;">
        @foreach ($galatResep as $pesan)
            <p class="mb-0">{{ $pesan }}</p>
        @endforeach
    </div>
@endif

@if ($modeUbahJuga)
    {{-- Versi resep saat halaman dibuka (Menu::versiResep()). Jika resep sudah diubah dari halaman lain,
         versinya berbeda dan perubahan ditolak. Setelah validasi gagal tetap dipakai versi lama,
         supaya perubahan dari halaman lain tidak tertimpa tanpa memuat ulang halaman. --}}
    <input type="hidden" name="versi_resep" value="{{ old('versi_resep', $versiResep) }}">
@endif

<div class="tata-menu">
    {{-- ===== Kolom kiri: data menu dan komposisi ===== --}}
    <div class="kolom-isian">
        <section class="card jarak-bagian" aria-labelledby="judul-data-menu">
            <div class="card-header"><h2 class="fs-6 mb-0" id="judul-data-menu">Data menu</h2></div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="nama" class="form-label">Nama menu</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $menu->nama) }}"
                           class="form-control @error('nama') is-invalid @enderror" @if ($galatResep->isEmpty()) autofocus @endif>
                    @error('nama')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label for="kategori" class="form-label">Kategori</label>
                        {{-- Menu baru bawaannya "Menu Utama". Tambahan = topping berbayar, misalnya untuk bakso dan soto. --}}
                        @php $kategoriTerpilih = old('kategori', $menu->kategori ?? 'utama'); @endphp
                        <select id="kategori" name="kategori" class="form-select @error('kategori') is-invalid @enderror">
                            <option value="utama" @selected($kategoriTerpilih === 'utama')>Menu Utama</option>
                            <option value="tambahan" @selected($kategoriTerpilih === 'tambahan')>Tambahan</option>
                        </select>
                        @error('kategori')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-sm-6">
                        <label for="harga_jual" class="form-label">Harga jual</label>
                        {{-- Teks biasa tanpa panah: titik ribuan muncul saat diketik (13000 -> 13.000).
                             Titiknya dibuang lagi di MenuRequest, jadi yang tersimpan angka murni 13000. --}}
                        <div class="input-group has-validation">
                            <span class="input-group-text">Rp</span>
                            <input type="text" id="harga_jual" name="harga_jual" value="{{ $hargaAwal }}" inputmode="numeric" autocomplete="off"
                                   placeholder="contoh: 13.000" class="form-control @error('harga_jual') is-invalid @enderror">
                            @error('harga_jual')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="form-check kotak-dijual mb-0">
                    {{-- Isian tersembunyi "0" dikirim jika kotak tidak dicentang (kotak yang tidak dicentang tidak ikut terkirim) --}}
                    <input type="hidden" name="dijual" value="0">
                    <input type="checkbox" id="dijual" name="dijual" value="1" class="form-check-input" @checked($dijualAwal) aria-describedby="bantuan-dijual">
                    <label for="dijual" class="form-check-label">Masih dijual</label>
                    <div class="form-text mt-0" id="bantuan-dijual">
                        Hapus centang untuk berhenti menjual menu ini. Menu tidak tampil di halaman Kasir, tetapi riwayat penjualannya tetap ada.
                    </div>
                </div>
            </div>
        </section>

        <section class="card" aria-labelledby="judul-komposisi">
            <div class="card-header">
                <h2 class="fs-6 mb-0" id="judul-komposisi">Komposisi per porsi</h2>
                <p class="keterangan-kartu">Bahan dan jumlahnya untuk membuat 1 porsi menu ini.</p>
            </div>

            @error('komposisi')
                <div class="card-body pb-0"><div class="alert alert-danger py-2 mb-0">{{ $message }}</div></div>
            @enderror

            @if ($modeSalin)
                {{-- Salin resep (halaman Tambah saja). Pilihan ini tidak punya name, jadi tidak ikut terkirim:
                     yang disimpan tetap baris komposisi di tabel di bawahnya. Menu asal tidak berubah. --}}
                <div class="card-body border-bottom">
                    <label for="salin-resep" class="form-label">
                        Salin resep dari menu yang sudah ada <span style="color: var(--teks-muted); font-weight: 400;">(boleh dilewati)</span>
                    </label>
                    <select id="salin-resep" class="form-select" aria-describedby="bantuan-salin-resep">
                        <option value="">Pilih menu untuk disalin</option>
                        @foreach ($resepSemua as $menuAsal)
                            <option value="{{ $menuAsal['id'] }}">{{ $menuAsal['nama'] }}{{ $menuAsal['dijual'] ? '' : ' (tidak dijual)' }}</option>
                        @endforeach
                    </select>
                    <div class="form-text" id="bantuan-salin-resep">
                        Contoh: untuk membuat menu lalapan baru, salin dari menu lalapan yang sudah ada, lalu ganti bahan utamanya. Menu asalnya tidak ikut berubah.
                    </div>

                    {{-- Kotak biru: resep sudah disalin. Diisi JavaScript. --}}
                    <div class="alert alert-info mt-3 mb-0" id="kotak-salin-berhasil" role="status" hidden></div>

                    {{-- Kotak kuning: tabel sudah berisi bahan, minta konfirmasi sebelum diganti (tanpa confirm()). --}}
                    <div class="alert alert-warning mt-3 mb-0" id="kotak-salin-konfirmasi" role="status" hidden>
                        <p class="mb-2" id="teks-salin-konfirmasi"></p>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-outline-primary" id="tombol-salin-ganti">Ya, ganti</button>
                            <button type="button" class="btn btn-outline-secondary" id="tombol-salin-batal">Batal</button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- id daftar-komposisi ada di tabel: setiap baris komposisi adalah satu <tbody> (lihat _baris_komposisi) --}}
            <table class="table mb-0 tabel-komposisi" id="daftar-komposisi">
                <thead>
                    <tr>
                        <th scope="col">Bahan baku</th>
                        <th scope="col" class="kol-jumlah">Jumlah per porsi</th>
                        {{-- Modal baris memakai tanda ≈ karena dihitung dari modal per satuan saat ini --}}
                        <th scope="col" class="kol-modal">Modal</th>
                        <th scope="col" class="kol-hapus"><span class="visually-hidden">Hapus baris</span></th>
                    </tr>
                </thead>
                @foreach ($komposisi as $i => $baris)
                    @include('menu._baris_komposisi', ['i' => $i, 'baris' => $baris])
                @endforeach
            </table>

            <div class="card-body border-top">
                <button type="button" id="tombol-tambah-bahan" class="btn btn-outline-primary">Tambah Bahan</button>
            </div>
        </section>

        @if ($modeUbahJuga)
            {{-- Panel "Ubah juga di menu lain?" (halaman Ubah saja). Tampil jika perubahan resep di formulir
                 juga cocok untuk menu lain. Isinya dibuat JavaScript dengan aturan yang meniru
                 Menu::terapkanKeMenuLain(); yang benar-benar disimpan diputuskan ulang di server. --}}
            <section class="card panel-ubah-juga mt-3" id="ubah-juga" role="status" aria-live="polite" aria-labelledby="judul-ubah-juga" hidden>
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h2 class="fs-6 mb-0" id="judul-ubah-juga">Ubah juga di menu lain?</h2>
                    <button type="button" class="btn btn-outline-primary" id="tombol-centang-semua">Centang semua</button>
                </div>
                <div class="card-body">
                    <p id="kalimat-ubah-juga"></p>
                    <div id="daftar-ubah-juga"></div>
                    <p class="small mb-0 mt-2" style="color: var(--teks-muted);">
                        Menu yang tidak dicentang tidak berubah. Bahan lain di menu yang dicentang juga tidak diubah.
                    </p>
                </div>
            </section>
        @endif
    </div>

    {{-- ===== Kolom kanan: ringkasan per porsi dan tombol Simpan =====
         Terhitung langsung setiap kali harga jual atau komposisi berubah.
         Rumus modal sama dengan Menu::hitungHppPerPorsi(): jumlah (pemakaian x harga rata-rata), dibulatkan 2 desimal. --}}
    <aside class="kolom-ringkasan">
        <section class="card ringkasan-menu" aria-labelledby="judul-ringkasan-menu">
            <div class="card-header"><h2 class="fs-6 mb-0" id="judul-ringkasan-menu">Ringkasan per porsi</h2></div>
            <div class="card-body">
                <dl>
                    <div class="baris"><dt>Harga jual</dt><dd id="ringkasan-harga">{{ $awal ? rupiah($awal['harga']) : '-' }}</dd></div>
                    <div class="baris"><dt>Modal per porsi</dt><dd id="ringkasan-modal">{{ $awal ? rupiah($awal['modal']) : '-' }}</dd></div>
                    {{-- Label berubah menjadi "Rugi ..." jika untung negatif (diatur JavaScript) --}}
                    <div class="baris baris-untung">
                        <dt id="label-untung">{{ $rugiAwal ? 'Rugi per porsi' : 'Untung per porsi' }}</dt>
                        <dd id="ringkasan-untung" class="angka-untung {{ $rugiAwal ? 'rugi' : '' }}">{{ $awal ? rupiah(abs($awal['untung'])) : '-' }}</dd>
                    </div>
                    <div class="baris">
                        <dt id="label-persen">{{ $rugiAwal ? 'Rugi dari harga jual' : 'Untung dari harga jual' }}</dt>
                        <dd id="ringkasan-persen" class="{{ $rugiAwal ? 'rugi' : '' }}">{{ $awal ? abs($awal['persen']) . '%' : '-' }}</dd>
                    </div>
                </dl>
                {{-- Contoh "Dari setiap Rp10.000 penjualan, untungnya sekitar Rp7.300." Diisi JavaScript dari persentase di atas. --}}
                <p class="small mt-1 mb-0" id="ringkasan-per-10000" style="color: var(--teks-muted);"></p>
                <p class="small catatan-belum-lengkap mt-2 mb-0 d-none" id="ringkasan-belum-lengkap">
                    Ringkasan belum lengkap: ada bahan yang belum punya harga (belum ada barang masuk), jadi modal sebenarnya lebih besar.
                </p>
                {{-- Kotak peringatan merah jika harga jual di bawah (atau sama dengan) modal. Hanya peringatan, simpan tetap bisa. --}}
                <div class="alert alert-danger mt-3 mb-0 {{ $tidakUntungAwal ? '' : 'd-none' }}" id="peringatan-rugi" role="status">
                    @if ($rugiAwal)
                        Harga jual lebih kecil dari modal. Menu ini rugi {{ rupiah(abs($awal['untung'])) }} per porsi.
                    @elseif ($tidakUntungAwal)
                        Harga jual sama dengan modal. Menu ini tidak menghasilkan untung.
                    @endif
                </div>
                {{-- Modal tiap baris tampil dibulatkan ke rupiah, sedangkan total dijumlah dari angka sebelum dibulatkan --}}
                <p class="small mt-3 mb-0" style="color: var(--teks-muted);">Modal per baris dibulatkan, sehingga jumlahnya bisa selisih Rp1 dari total.</p>
                <p class="small mt-1 mb-0" style="color: var(--teks-muted);">
                    Modal adalah harga semua bahan untuk 1 porsi.@if ($menu->exists) Perubahan berlaku untuk penjualan berikutnya, penjualan sebelumnya tidak berubah.@endif
                </p>

                @if ($modeUbahJuga)
                    {{-- Tampil jika panel "Ubah juga" tampil tetapi belum ada yang dicentang. Diisi JavaScript. --}}
                    <a href="#ubah-juga" class="tautan-ubah-juga small mt-3" id="tautan-ubah-juga" hidden></a>
                @endif

                <div class="d-grid gap-2 mt-3">
                    {{-- Tulisan berubah menjadi "Simpan N menu" jika ada menu lain yang dicentang --}}
                    <button type="submit" class="btn btn-primary" id="tombol-simpan">{{ $labelSimpan }}</button>
                    @if ($modeUbahJuga)
                        <p class="small mb-0" id="yang-akan-disimpan" hidden></p>
                    @endif
                    <a href="/menu" class="btn btn-outline-secondary">Batal</a>
                </div>
            </div>
        </section>
    </aside>
</div>

{{-- Cetakan baris kosong. Tidak tampil di layar; JavaScript menyalinnya
     setiap kali tombol "Tambah Bahan" ditekan. __INDEX__ diganti nomor baris. --}}
<template id="template-baris">
    @include('menu._baris_komposisi', ['i' => '__INDEX__', 'baris' => []])
</template>

<script>
    (function () {
        // Bahan baku dari server: id, nama, satuan, harga rata-rata saat ini.
        const daftarBahan = @json($daftarBahan);
        const petaBahan = new Map(daftarBahan.map((bahan) => [String(bahan.id), bahan]));

        const ambil = (id) => document.getElementById(id);
        const daftarKomposisi = ambil('daftar-komposisi');
        const kolomHarga = ambil('harga_jual');
        const form = kolomHarga.form;
        const semuaBaris = () => [...daftarKomposisi.querySelectorAll('.baris-komposisi')];
        let indeksBerikutnya = {{ $indeksBerikutnya }};

        // Angka gaya Indonesia: 150 -> "150", 1.5 -> "1,5".
        const angkaID = (nilai) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(nilai);
        // Jumlah per porsi apa adanya (sampai 3 desimal): 1.5 -> "1,5", 0.125 -> "0,125".
        const jumlahID = (nilai) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 }).format(nilai);

        // Pembulatan seperti round() di PHP: angka setengah dibulatkan menjauhi nol (-18,5 -> -19).
        const bulatkan = (nilai, desimal) => {
            const faktor = 10 ** desimal;
            return Math.sign(nilai) * Math.round(Math.abs(nilai) * faktor) / faktor;
        };

        // Jumlah boleh memakai koma desimal ("0,15"). Jika ada koma, titik dianggap pemisah ribuan.
        function bacaJumlah(teks) {
            let bersih = teks.replace(/\s/g, '');
            if (bersih.includes(',')) bersih = bersih.replace(/\./g, '').replace(',', '.');
            const angka = parseFloat(bersih);
            return isNaN(angka) ? NaN : angka;
        }
        // Harga jual: hanya angka ("13.000" -> 13000).
        function bacaHarga(teks) {
            const angka = teks.replace(/\D/g, '');
            return angka === '' ? NaN : Number(angka);
        }

        // Satu baris: satuan, terjemahan satuan, dan modal baris (jumlah x harga rata-rata).
        function perbaruiBaris(baris) {
            const bahan = petaBahan.get(baris.querySelector('.pilih-bahan').value);
            const jumlah = bacaJumlah(baris.querySelector('.isi-jumlah').value);
            baris.querySelector('.satuan-bahan').textContent = bahan ? bahan.satuan : 'satuan';

            // Terjemahan supaya takaran tidak salah: 0,15 kg = 150 gram, 0,05 liter = 50 ml.
            const terjemahan = { kg: 'gram', liter: 'ml' }[bahan ? bahan.satuan : ''];
            baris.querySelector('.terjemahan-satuan').textContent = terjemahan && jumlah > 0 ? `= ${angkaID(jumlah * 1000)} ${terjemahan}` : '';

            // Peringatan takaran tidak wajar: hanya satuan kg dan liter, jika 1 atau lebih per porsi.
            // Tidak memblokir simpan (bisa saja memang benar), hanya mengingatkan kemungkinan salah ketik.
            const takaranBesar = Boolean(terjemahan) && jumlah >= 1;
            const barisTakaran = baris.querySelector('.baris-takaran');
            barisTakaran.hidden = !takaranBesar;
            barisTakaran.querySelector('.peringatan-takaran').textContent = takaranBesar
                ? `${jumlahID(jumlah)} ${bahan.satuan} untuk satu porsi cukup banyak. Pastikan bukan salah ketik (misal 0,15 ${bahan.satuan} = 150 ${terjemahan}).`
                : '';

            const sel = baris.querySelector('.modal-baris');
            sel.classList.remove('teks-belum-ada-harga');
            if (!bahan || !(jumlah > 0)) {
                sel.textContent = '-';
            } else if (bahan.harga_rata_rata <= 0) {
                sel.textContent = 'Belum ada harga (belum ada barang masuk)';
                sel.classList.add('teks-belum-ada-harga');
            } else {
                sel.textContent = '≈ ' + formatRupiah(jumlah * bahan.harga_rata_rata);
            }
        }

        // Hitung ringkasan dengan rumus yang sama seperti Menu::hitungHppPerPorsi() dan Menu::hitungPersenUntung().
        function hitungRingkasan() {
            let jumlahModal = 0;
            let adaBahan = false;
            let belumLengkap = false;
            semuaBaris().forEach((baris) => {
                const bahan = petaBahan.get(baris.querySelector('.pilih-bahan').value);
                const jumlah = bacaJumlah(baris.querySelector('.isi-jumlah').value);
                if (!bahan || !(jumlah > 0)) return;
                adaBahan = true;
                if (bahan.harga_rata_rata <= 0) belumLengkap = true;
                jumlahModal += jumlah * bahan.harga_rata_rata;
            });
            const modal = bulatkan(jumlahModal, 2);
            const harga = bacaHarga(kolomHarga.value);
            const lengkap = adaBahan && harga > 0;
            const untung = lengkap ? harga - modal : null;
            return {
                adaBahan, belumLengkap, modal, harga, untung,
                persen: lengkap ? bulatkan(untung / harga * 100, 0) : null,
                rugi: lengkap && modal >= harga,
            };
        }

        function perbaruiRingkasan() {
            const r = hitungRingkasan();
            ambil('ringkasan-modal').textContent = r.adaBahan ? formatRupiah(r.modal) : '-';
            ambil('ringkasan-harga').textContent = r.harga > 0 ? formatRupiah(r.harga) : '-';
            // Untung negatif: label menjadi "Rugi ..." dan angkanya tanpa tanda minus (tetap merah).
            const rugiPerPorsi = r.untung !== null && r.untung < 0;
            ambil('label-untung').textContent = rugiPerPorsi ? 'Rugi per porsi' : 'Untung per porsi';
            ambil('label-persen').textContent = rugiPerPorsi ? 'Rugi dari harga jual' : 'Untung dari harga jual';
            ambil('ringkasan-untung').textContent = r.untung !== null ? formatRupiah(Math.abs(r.untung)) : '-';
            ambil('ringkasan-persen').textContent = r.persen !== null ? Math.abs(r.persen) + '%' : '-';
            ambil('ringkasan-untung').classList.toggle('rugi', rugiPerPorsi);
            ambil('ringkasan-persen').classList.toggle('rugi', rugiPerPorsi);

            // Penjelasan persentase dalam rupiah: persen x Rp100 = untung dari setiap Rp10.000 penjualan.
            let teks10000 = '';
            if (r.persen > 0) teks10000 = `Dari setiap Rp10.000 penjualan, untungnya sekitar ${formatRupiah(r.persen * 100)}.`;
            else if (r.persen < 0) teks10000 = `Dari setiap Rp10.000 penjualan, ruginya sekitar ${formatRupiah(-r.persen * 100)}.`;
            else if (r.persen === 0) teks10000 = 'Dari setiap Rp10.000 penjualan, hampir tidak ada untung.';
            ambil('ringkasan-per-10000').textContent = teks10000;
            ambil('ringkasan-belum-lengkap').classList.toggle('d-none', !r.belumLengkap);

            const peringatan = ambil('peringatan-rugi');
            peringatan.textContent = !r.rugi ? ''
                : (r.modal > r.harga
                    ? `Harga jual lebih kecil dari modal. Menu ini rugi ${formatRupiah(r.modal - r.harga)} per porsi.`
                    : 'Harga jual sama dengan modal. Menu ini tidak menghasilkan untung.');
            peringatan.classList.toggle('d-none', !r.rugi);
        }

        // Bahan yang sudah dipilih di satu baris tidak bisa dipilih di baris lain.
        function kunciPilihan() {
            const pilihanSemua = semuaBaris().map((b) => b.querySelector('.pilih-bahan'));
            const terpilih = pilihanSemua.map((p) => p.value).filter(Boolean);
            pilihanSemua.forEach((pilih) => {
                [...pilih.options].forEach((opsi) => {
                    if (opsi.value) opsi.disabled = opsi.value !== pilih.value && terpilih.includes(opsi.value);
                });
            });
        }

        function perbaruiSemua() {
            semuaBaris().forEach(perbaruiBaris);
            kunciPilihan();
            perbaruiRingkasan();
            perbaruiUbahJuga();
            // Tombol Hapus dinonaktifkan jika tinggal satu baris (minimal satu bahan).
            const tunggal = semuaBaris().length === 1;
            semuaBaris().forEach((baris) => {
                const tombol = baris.querySelector('.tombol-hapus-baris');
                const pilihan = baris.querySelector('.pilih-bahan').selectedOptions[0];
                tombol.disabled = tunggal;
                // Keterangan saat tombol nonaktif (tampil saat kursor di atas tombol)
                if (tunggal) tombol.title = 'Menu harus punya minimal satu bahan.';
                else tombol.removeAttribute('title');
                tombol.setAttribute('aria-label', 'Hapus ' + (pilihan && pilihan.value ? pilihan.text : 'baris kosong'));
            });
        }

        // ===== Kejadian =====
        // Harga jual: hanya angka, tampil dengan titik ribuan. Paling banyak 10 angka.
        kolomHarga.addEventListener('input', () => {
            const angka = kolomHarga.value.replace(/\D/g, '').slice(0, 10);
            kolomHarga.value = angka === '' ? '' : formatRibuan(Number(angka));
            perbaruiRingkasan();
        });

        daftarKomposisi.addEventListener('input', (event) => {
            if (!event.target.classList.contains('isi-jumlah')) return;
            // Hanya angka, koma, dan titik.
            event.target.value = event.target.value.replace(/[^\d.,]/g, '');
            perbaruiBaris(event.target.closest('.baris-komposisi'));
            perbaruiRingkasan();
            perbaruiUbahJuga();
        });

        daftarKomposisi.addEventListener('change', (event) => {
            if (event.target.classList.contains('pilih-bahan')) perbaruiSemua();
        });

        // Tambah satu baris: salin cetakan, ganti __INDEX__ dengan nomor baru, tempel di akhir tabel.
        // data (tidak wajib): isi awal baris, contoh { bahan_baku_id: 6, jumlah: '0,15' } (dipakai fitur salin).
        // Fungsi ini TIDAK memindahkan fokus dan TIDAK menghitung ulang; pemanggil yang memanggil perbaruiSemua().
        function tambahBaris(data) {
            const html = ambil('template-baris').innerHTML.replaceAll('__INDEX__', indeksBerikutnya);
            indeksBerikutnya++;
            daftarKomposisi.insertAdjacentHTML('beforeend', html);
            const baris = semuaBaris().at(-1);
            if (data) {
                baris.querySelector('.pilih-bahan').value = String(data.bahan_baku_id);
                baris.querySelector('.isi-jumlah').value = data.jumlah;
            }
            return baris;
        }

        // Tombol Tambah Bahan: satu baris kosong, lalu fokus ke pilihan bahannya.
        ambil('tombol-tambah-bahan').addEventListener('click', () => {
            const baris = tambahBaris();
            perbaruiSemua();
            baris.querySelector('.pilih-bahan').focus();
        });

        // Hapus baris, lalu fokus pindah ke baris tetangga supaya pengguna keyboard tidak kehilangan posisi.
        daftarKomposisi.addEventListener('click', (event) => {
            const tombol = event.target.closest('.tombol-hapus-baris');
            if (!tombol) return;
            const baris = tombol.closest('.baris-komposisi');
            const daftar = semuaBaris();
            const urutan = daftar.indexOf(baris);
            const tetangga = daftar[urutan - 1] || daftar[urutan + 1];
            baris.remove();
            perbaruiSemua();
            if (tetangga) tetangga.querySelector('.pilih-bahan').focus();
        });

@if ($modeSalin)
        // ===== Salin resep dari menu yang sudah ada (halaman Tambah) =====
        // Hanya mengisi tabel komposisi di formulir ini. Tidak ada yang tersimpan sebelum tombol Simpan ditekan,
        // dan menu asal tidak berubah sama sekali.
        const resepSemua = @json($resepSemua);
        const pilihSalin = ambil('salin-resep');
        const kotakSalinBerhasil = ambil('kotak-salin-berhasil');
        const kotakSalinKonfirmasi = ambil('kotak-salin-konfirmasi');
        let pilihanSalinSebelumnya = '';   // dipakai tombol Batal untuk mengembalikan pilihan
        let menuMenungguSalin = null;      // menu yang menunggu jawaban "Ya, ganti"

        // Jumlah untuk kolom isian: koma desimal tanpa titik ribuan (0.15 -> "0,15").
        const jumlahIsian = (nilai) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3, useGrouping: false }).format(nilai);

        // Baris yang sudah diisi: bahan sudah dipilih atau jumlah sudah diketik.
        const barisTerisi = () => semuaBaris().filter((baris) =>
            baris.querySelector('.pilih-bahan').value !== '' || baris.querySelector('.isi-jumlah').value.trim() !== '');

        // Hapus semua baris lama, tambahkan baris dari resep menu asal, lalu hitung ulang SEKALI di akhir.
        function salinResep(menuAsal) {
            semuaBaris().forEach((baris) => baris.remove());
            if (menuAsal.resep.length === 0) tambahBaris();
            menuAsal.resep.forEach((baris) => tambahBaris({ bahan_baku_id: baris.bahan_baku_id, jumlah: jumlahIsian(baris.jumlah) }));
            perbaruiSemua();

            pilihanSalinSebelumnya = String(menuAsal.id);
            menuMenungguSalin = null;
            kotakSalinKonfirmasi.hidden = true;
            kotakSalinBerhasil.textContent = `Resep ${menuAsal.nama} sudah disalin. Sekarang ganti bahan yang berbeda, hapus yang tidak dipakai, lalu periksa jumlahnya.`;
            kotakSalinBerhasil.hidden = false;
        }

        pilihSalin.addEventListener('change', () => {
            const menuAsal = resepSemua.find((menuAda) => String(menuAda.id) === pilihSalin.value);
            kotakSalinBerhasil.hidden = true;
            if (!menuAsal) {
                // Kembali ke "Pilih menu untuk disalin": tidak ada yang diubah.
                kotakSalinKonfirmasi.hidden = true;
                menuMenungguSalin = null;
                pilihanSalinSebelumnya = '';
                return;
            }

            const jumlahTerisi = barisTerisi().length;
            if (jumlahTerisi === 0) {
                salinResep(menuAsal);
                return;
            }
            // Tabel sudah berisi bahan: minta konfirmasi dulu supaya isian tidak hilang tanpa sengaja.
            menuMenungguSalin = menuAsal;
            ambil('teks-salin-konfirmasi').textContent =
                `Tabel sudah berisi ${jumlahTerisi} bahan. Kalau diganti dengan resep ${menuAsal.nama}, isian sekarang akan hilang.`;
            kotakSalinKonfirmasi.hidden = false;
        });

        ambil('tombol-salin-ganti').addEventListener('click', () => {
            if (menuMenungguSalin) salinResep(menuMenungguSalin);
            pilihSalin.focus();   // tombol ini ikut tersembunyi, jadi fokus dikembalikan ke pilihan menu
        });

        ambil('tombol-salin-batal').addEventListener('click', () => {
            pilihSalin.value = pilihanSalinSebelumnya;
            menuMenungguSalin = null;
            kotakSalinKonfirmasi.hidden = true;
            pilihSalin.focus();
        });
@endif

@if ($modeUbahJuga)
        // ===== Panel "Ubah juga di menu lain?" (halaman Ubah) =====
        // Aturan di bawah MENIRU Menu::perubahanResep() dan Menu::terapkanKeMenuLain(). Acuan utamanya di server:
        // MenuController::update() menghitung ulang semuanya dan menolak menu yang tidak cocok.
        // Jumlah dibandingkan sebagai teks 3 desimal ("0.015"), sama dengan Menu::teksJumlah().
        const namaMenuIni = @json($menu->nama);
        const menuLain = @json($menuLain);
        const teks3 = (nilai) => (Math.round(Number(nilai) * 1000) / 1000).toFixed(3);
        const kePeta = (daftar) => Object.fromEntries(daftar.map((baris) => [String(baris.bahan_baku_id), teks3(baris.jumlah)]));
        const resepAsli = kePeta(@json($resepAsli));
        menuLain.forEach((lain) => { lain.peta = kePeta(lain.resep); });

        const panelUbahJuga = ambil('ubah-juga');
        const daftarUbahJuga = ambil('daftar-ubah-juga');
        const tombolCentangSemua = ambil('tombol-centang-semua');
        const tautanUbahJuga = ambil('tautan-ubah-juga');
        const tombolSimpan = ambil('tombol-simpan');
        const teksYangDisimpan = ambil('yang-akan-disimpan');
        const labelSimpanAsli = tombolSimpan.textContent;
        const versiMenuLama = @json((object) old('versi_menu', []));
        let centangLama = @json($samakanLama);   // centang sebelum validasi gagal, dipakai sekali saja
        let kunciPanel = '';                        // panel hanya digambar ulang jika isinya berubah
        let hasilUbahJuga = null;

        const namaBahan = (id) => (petaBahan.get(String(id)) || { nama: 'Bahan' }).nama;

        // Takaran mudah dibaca: kg ditulis gram, liter ditulis ml, satuan lain apa adanya.
        function teksTakaran(idBahan, jumlah) {
            const bahan = petaBahan.get(String(idBahan));
            const nilai = Number(jumlah);
            if (bahan && bahan.satuan === 'kg') return `${jumlahID(nilai * 1000)} gram`;
            if (bahan && bahan.satuan === 'liter') return `${jumlahID(nilai * 1000)} ml`;
            return bahan ? `${jumlahID(nilai)} ${bahan.satuan}` : jumlahID(nilai);
        }

        // Resep di formulir sebagai peta { id bahan: "0.015" }. Hasil null jika ada baris yang belum sah
        // (bahan tanpa jumlah, jumlah 0, lebih dari 3 desimal, dan sebagainya): panel disembunyikan,
        // karena formulir seperti itu memang akan ditolak saat disimpan.
        function resepFormulir() {
            const peta = {};
            for (const baris of semuaBaris()) {
                const idBahan = baris.querySelector('.pilih-bahan').value;
                const teks = baris.querySelector('.isi-jumlah').value.trim();
                if (idBahan === '' && teks === '') continue;   // baris kosong diabaikan
                if (idBahan === '') return null;
                const jumlah = bacaJumlah(teks);
                const tigaDesimal = Math.abs(jumlah * 1000 - Math.round(jumlah * 1000)) < 1e-6;
                if (!(jumlah > 0) || jumlah > 999999 || !tigaDesimal) return null;
                peta[idBahan] = teks3(jumlah);
            }
            return Object.keys(peta).length > 0 ? peta : null;
        }

        // Sama dengan Menu::perubahanResep(): diubah, dihapus, ditambah.
        function perubahanResep(lama, baru) {
            const hasil = { diubah: {}, dihapus: {}, ditambah: {} };
            for (const [id, jumlahLama] of Object.entries(lama)) {
                if (!(id in baru)) hasil.dihapus[id] = jumlahLama;
                else if (baru[id] !== jumlahLama) hasil.diubah[id] = { lama: jumlahLama, baru: baru[id] };
            }
            for (const [id, jumlahBaru] of Object.entries(baru)) {
                if (!(id in lama)) hasil.ditambah[id] = jumlahBaru;
            }
            return hasil;
        }

        // Sama dengan Menu::terapkanKeMenuLain(): perubahan yang cocok untuk satu menu lain, dan resep sesudahnya.
        function terapkanKeMenuLain(asli, perubahan, lain) {
            const resep = { ...lain };
            const cocok = [];
            for (const [id, ubah] of Object.entries(perubahan.diubah)) {
                if (lain[id] === ubah.lama) { resep[id] = ubah.baru; cocok.push({ jenis: 'diubah', bahan: id, lama: ubah.lama, baru: ubah.baru }); }
            }
            for (const [id, jumlahLama] of Object.entries(perubahan.dihapus)) {
                if (lain[id] === jumlahLama) { delete resep[id]; cocok.push({ jenis: 'dihapus', bahan: id, lama: jumlahLama, baru: null }); }
            }
            if (Object.keys(perubahan.ditambah).length > 0) {
                // Minimal satu baris resep asli yang TIDAK ikut berubah juga ada (bahan dan jumlah sama) di menu lain.
                const punyaBarisSama = Object.entries(asli).some(([id, jumlah]) =>
                    !(id in perubahan.diubah) && !(id in perubahan.dihapus) && lain[id] === jumlah);
                if (punyaBarisSama) {
                    for (const [id, jumlahBaru] of Object.entries(perubahan.ditambah)) {
                        if (!(id in lain)) { resep[id] = jumlahBaru; cocok.push({ jenis: 'ditambah', bahan: id, lama: null, baru: jumlahBaru }); }
                        else if (lain[id] !== jumlahBaru) { resep[id] = jumlahBaru; cocok.push({ jenis: 'diganti', bahan: id, lama: lain[id], baru: jumlahBaru }); }
                    }
                }
            }
            return { cocok, resep };
        }

        // Menu lain yang ditawarkan. Hasil null jika resep tidak berubah atau tidak ada menu yang cocok.
        function hitungTawaran() {
            const baru = resepFormulir();
            if (!baru) return null;
            const perubahan = perubahanResep(resepAsli, baru);
            const jumlahPerubahan = Object.keys(perubahan.diubah).length + Object.keys(perubahan.dihapus).length + Object.keys(perubahan.ditambah).length;
            if (jumlahPerubahan === 0) return null;

            const tawaran = [];
            menuLain.forEach((lain) => {
                const hasil = terapkanKeMenuLain(resepAsli, perubahan, lain.peta);
                if (hasil.cocok.length === 0) return;
                // bisa = false: menu ini akan kehilangan semua bahannya, jadi tidak boleh dicentang.
                tawaran.push({ menu: lain, cocok: hasil.cocok, resep: hasil.resep, bisa: Object.keys(hasil.resep).length > 0 });
            });
            return tawaran.length > 0 ? { perubahan, jumlahPerubahan, tawaran } : null;
        }

        // Kalimat pembuka panel.
        function kalimatPembuka(hasil) {
            if (hasil.jumlahPerubahan > 1) {
                return `Anda mengubah ${hasil.jumlahPerubahan} bahan di ${namaMenuIni}. Centang menu yang ingin ikut diubah.`;
            }
            const [idUbah, ubah] = Object.entries(hasil.perubahan.diubah)[0] || [];
            if (ubah) {
                const bahan = namaBahan(idUbah), lama = teksTakaran(idUbah, ubah.lama), baru = teksTakaran(idUbah, ubah.baru);
                return `Anda mengubah ${bahan} dari ${lama} menjadi ${baru} per porsi. Menu di bawah juga memakai ${bahan} ${lama} per porsi. Centang menu yang ingin ikut diubah menjadi ${baru}.`;
            }
            const [idHapus, jumlahHapus] = Object.entries(hasil.perubahan.dihapus)[0] || [];
            if (idHapus) {
                const bahan = namaBahan(idHapus), lama = teksTakaran(idHapus, jumlahHapus);
                return `Anda menghapus ${bahan} (${lama} per porsi) dari ${namaMenuIni}. Menu di bawah juga memakai ${bahan} ${lama} per porsi. Centang menu yang juga ingin dihapus ${bahan}-nya.`;
            }
            const [idTambah, jumlahTambah] = Object.entries(hasil.perubahan.ditambah)[0];
            const bahan = namaBahan(idTambah);
            return `Anda menambahkan ${bahan} ${teksTakaran(idTambah, jumlahTambah)} per porsi ke ${namaMenuIni}. Menu di bawah memakai bahan lain yang sama dengan ${namaMenuIni}. Centang menu yang juga ingin ditambah ${bahan}.`;
        }

        // Satu baris daftar perubahan untuk satu menu.
        function teksPerubahan(ubah) {
            const bahan = namaBahan(ubah.bahan);
            if (ubah.jenis === 'diubah') return `${bahan} ${teksTakaran(ubah.bahan, ubah.lama)} menjadi ${teksTakaran(ubah.bahan, ubah.baru)}`;
            if (ubah.jenis === 'dihapus') return `${bahan} dihapus dari resep`;
            if (ubah.jenis === 'ditambah') return `Ditambah ${bahan} ${teksTakaran(ubah.bahan, ubah.baru)}`;
            return `Sudah memakai ${bahan} ${teksTakaran(ubah.bahan, ubah.lama)}. Kalau dicentang, diganti menjadi ${teksTakaran(ubah.bahan, ubah.baru)}.`;
        }

        // Modal satu resep dengan rumus yang sama seperti Menu::hitungHppPerPorsi().
        // lengkap = false jika ada bahan yang belum punya harga (belum ada barang masuk).
        function modalResep(peta) {
            let modal = 0;
            let lengkap = true;
            for (const [id, jumlah] of Object.entries(peta)) {
                const bahan = petaBahan.get(id);
                const harga = bahan ? bahan.harga_rata_rata : 0;
                if (!(harga > 0)) lengkap = false;
                modal += Number(jumlah) * harga;
            }
            return { modal: bulatkan(modal, 2), lengkap };
        }

        // Dua baris di kanan: dampak ke modal per porsi.
        function teksDampakModal(tawaran) {
            const sebelum = modalResep(tawaran.menu.peta);
            const sesudah = modalResep(tawaran.resep);
            if (!sebelum.lengkap || !sesudah.lengkap) return ['Modal belum bisa dihitung', 'ada bahan yang belum punya harga'];
            const selisih = sesudah.modal - sebelum.modal;
            if (Math.round(Math.abs(selisih)) === 0) return ['Modal tidak berubah', `tetap ${formatRupiah(sesudah.modal)}`];
            return [`Modal ${selisih > 0 ? 'naik' : 'turun'} ${formatRupiah(Math.abs(selisih))} per porsi`, `menjadi ${formatRupiah(sesudah.modal)}`];
        }

        // Satu baris panel: <label> yang membungkus kotak centang, nama menu, daftar perubahan, dampak modal.
        // Teks diisi lewat textContent supaya nama menu dan bahan tidak pernah dibaca sebagai HTML.
        function buatBarisPanel(tawaran, kunciBaris, tercentang) {
            const label = document.createElement('label');
            label.className = 'baris-ubah-juga' + (tawaran.bisa ? '' : ' nonaktif');
            label.dataset.kunci = kunciBaris;

            const kotak = document.createElement('input');
            kotak.type = 'checkbox';
            kotak.className = 'form-check-input';
            kotak.name = 'samakan[]';
            kotak.value = tawaran.menu.id;
            kotak.disabled = !tawaran.bisa;
            kotak.checked = tawaran.bisa && tercentang;

            // Versi resep menu ini, ikut terkirim hanya jika dicentang.
            const versi = document.createElement('input');
            versi.type = 'hidden';
            versi.name = `versi_menu[${tawaran.menu.id}]`;
            versi.value = versiMenuLama[tawaran.menu.id] ?? tawaran.menu.versi;

            const isi = document.createElement('span');
            isi.className = 'isi-baris';
            const nama = document.createElement('strong');
            nama.textContent = tawaran.menu.nama;
            const daftar = document.createElement('ul');
            daftar.className = 'daftar-perubahan';
            tawaran.cocok.forEach((ubah) => {
                const butir = document.createElement('li');
                butir.textContent = teksPerubahan(ubah);
                if (ubah.jenis === 'diganti') butir.className = 'teks-diganti';
                daftar.append(butir);
            });
            isi.append(nama, daftar);

            if (!tawaran.bisa) {
                const dihapus = tawaran.cocok.find((ubah) => ubah.jenis === 'dihapus');
                const alasan = document.createElement('span');
                alasan.className = 'alasan-nonaktif d-block';
                alasan.textContent = `Tidak bisa ikut: ${namaBahan(dihapus ? dihapus.bahan : '')} satu-satunya bahan di menu ini. Setiap menu wajib punya minimal satu bahan.`;
                isi.append(alasan);
                label.append(kotak, versi, isi);
            } else {
                const dampak = document.createElement('span');
                dampak.className = 'dampak-modal';
                const [baris1, baris2] = teksDampakModal(tawaran);
                const atas = document.createElement('span');
                atas.textContent = baris1;
                const bawah = document.createElement('span');
                bawah.className = 'small';
                bawah.style.color = 'var(--teks-muted)';
                bawah.textContent = baris2;
                dampak.append(atas, bawah);
                label.append(kotak, versi, isi, dampak);
            }
            return label;
        }

        // Tombol Simpan, tautan biru, tombol Centang semua, dan versi yang terkirim, sesuai centang saat ini.
        function perbaruiTombolSimpan() {
            const semuaLabel = [...daftarUbahJuga.querySelectorAll('.baris-ubah-juga')];
            const dicentang = semuaLabel.filter((label) => label.querySelector('input[type=checkbox]').checked);
            semuaLabel.forEach((label) => {
                label.querySelector('input[type=hidden]').disabled = !label.querySelector('input[type=checkbox]').checked;
            });

            const bisaDicentang = [...daftarUbahJuga.querySelectorAll('input[type=checkbox]:not(:disabled)')];
            const semuaTercentang = bisaDicentang.length > 0 && bisaDicentang.every((kotak) => kotak.checked);
            tombolCentangSemua.disabled = bisaDicentang.length === 0;
            tombolCentangSemua.textContent = semuaTercentang ? 'Hapus semua centang' : 'Centang semua';

            // Tautan "Lihat pilihannya": panel tampil tetapi belum ada yang dicentang.
            const hasil = hasilUbahJuga;
            if (hasil && dicentang.length === 0) {
                const n = hasil.tawaran.length;
                const satuUbahAtauHapus = hasil.jumlahPerubahan === 1 && Object.keys(hasil.perubahan.ditambah).length === 0;
                const idBahan = Object.keys(hasil.perubahan.diubah)[0] || Object.keys(hasil.perubahan.dihapus)[0];
                const lihat = document.createElement('span');
                lihat.className = 'lihat';
                lihat.textContent = 'Lihat pilihannya';
                tautanUbahJuga.replaceChildren(
                    satuUbahAtauHapus
                        ? `${namaBahan(idBahan)} yang sama juga dipakai di ${n} menu lain. `
                        : `Perubahan ini juga bisa diterapkan ke ${n} menu lain. `,
                    lihat);
                tautanUbahJuga.hidden = false;
            } else {
                tautanUbahJuga.hidden = true;
            }

            // "Simpan N menu" (termasuk menu ini) dan daftar nama yang akan disimpan.
            if (dicentang.length > 0) {
                const namaIni = ambil('nama').value.trim() || namaMenuIni;
                const namaLain = dicentang.map((label) => label.querySelector('strong').textContent);
                tombolSimpan.textContent = `Simpan ${dicentang.length + 1} menu`;
                teksYangDisimpan.textContent = `Yang akan disimpan: ${[namaIni, ...namaLain].join(', ')}.`;
                teksYangDisimpan.hidden = false;
            } else {
                tombolSimpan.textContent = labelSimpanAsli;
                teksYangDisimpan.hidden = true;
            }
        }

        // Dipanggil setiap kali formulir berubah. Panel digambar ulang hanya jika isinya berubah.
        // Centang dipertahankan hanya untuk baris yang isinya sama persis; baris baru selalu kosong.
        function perbaruiUbahJuga() {
            const hasil = hitungTawaran();
            hasilUbahJuga = hasil;
            const kunci = hasil ? JSON.stringify([hasil.perubahan, hasil.tawaran.map((t) => [t.menu.id, t.bisa, t.cocok])]) : '';

            if (kunci !== kunciPanel) {
                kunciPanel = kunci;
                const centangSebelumnya = new Map([...daftarUbahJuga.querySelectorAll('.baris-ubah-juga')]
                    .map((label) => [label.dataset.kunci, label.querySelector('input[type=checkbox]').checked]));
                daftarUbahJuga.replaceChildren();
                panelUbahJuga.hidden = !hasil;

                if (hasil) {
                    ambil('kalimat-ubah-juga').textContent = kalimatPembuka(hasil);
                    hasil.tawaran.forEach((tawaran) => {
                        const kunciBaris = JSON.stringify([tawaran.menu.id, tawaran.bisa, tawaran.cocok]);
                        const tercentang = centangLama
                            ? centangLama.includes(tawaran.menu.id)
                            : centangSebelumnya.get(kunciBaris) === true;
                        daftarUbahJuga.append(buatBarisPanel(tawaran, kunciBaris, tercentang));
                    });
                }
            }
            centangLama = null;   // centang lama hanya dipulihkan saat halaman pertama kali dibuka
            perbaruiTombolSimpan();
        }

        daftarUbahJuga.addEventListener('change', perbaruiTombolSimpan);
        ambil('nama').addEventListener('input', perbaruiTombolSimpan);

        // Centang semua / Hapus semua centang (menu yang tidak bisa ikut tetap tidak tercentang).
        tombolCentangSemua.addEventListener('click', () => {
            const bisaDicentang = [...daftarUbahJuga.querySelectorAll('input[type=checkbox]:not(:disabled)')];
            const centang = !bisaDicentang.every((kotak) => kotak.checked);
            bisaDicentang.forEach((kotak) => { kotak.checked = centang; });
            perbaruiTombolSimpan();
        });

        // Tautan "Lihat pilihannya": gulir ke panel lalu fokus ke kotak centang pertama.
        tautanUbahJuga.addEventListener('click', (event) => {
            event.preventDefault();
            panelUbahJuga.scrollIntoView({ block: 'start' });
            const pertama = daftarUbahJuga.querySelector('input[type=checkbox]:not(:disabled)');
            if (pertama) pertama.focus({ preventScroll: true });
        });
@else
        // Halaman Tambah tidak punya panel menu lain.
        function perbaruiUbahJuga() {}
@endif

        // ===== Simpan =====
        // Menu yang rugi hanya diberi peringatan di kartu ringkasan, tanpa konfirmasi tambahan.
        // Tombol langsung nonaktif bertuliskan "Menyimpan..." supaya tidak tersimpan dua kali.
        let sedangMenyimpan = false;
        form.addEventListener('submit', (event) => {
            if (sedangMenyimpan) { event.preventDefault(); return; }
            sedangMenyimpan = true;
            const tombol = form.querySelector('button[type=submit]');
            tombol.disabled = true;
            tombol.textContent = 'Menyimpan...';
        });

        // ===== Mulai =====
        // Harga dari isian sebelumnya ("13000" atau "13.000") dirapikan menjadi "13.000".
        const hargaAwal = bacaHarga(kolomHarga.value);
        kolomHarga.value = isNaN(hargaAwal) ? '' : formatRibuan(hargaAwal);
        perbaruiSemua();

        // Pesan bentrok versi atau menu lain (kotak merah di atas formulir): gulir ke kotaknya dan beri fokus,
        // supaya tidak tersembunyi di atas layar dan langsung dibacakan pembaca layar.
        const kotakGalatResep = ambil('galat-resep');
        if (kotakGalatResep) {
            kotakGalatResep.scrollIntoView({ block: 'start' });
            kotakGalatResep.focus({ preventScroll: true });
        }
    })();
</script>
