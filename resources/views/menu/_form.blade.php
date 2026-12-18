{{--
    Isian formulir yang dipakai bersama oleh halaman tambah dan ubah menu.
    Variabel: $menu, $komposisi (baris-baris komposisi), $daftarBahan (bahan baku beserta harga rata-ratanya),
    $labelSimpan (tulisan tombol simpan), $ringkasanAwal (mode ubah: harga, modal, untung, persen dari server).
    Khusus tambah: $resepSemua (resep semua menu, untuk "Salin resep dari menu yang sudah ada").
    Halaman ini khusus owner, jadi harga rata-rata bahan boleh dikirim ke browser untuk menghitung modal.
--}}
@php
    // Nomor untuk baris baru yang ditambahkan lewat JavaScript, dimulai setelah nomor terbesar.
    $indeksBerikutnya = empty($komposisi) ? 0 : max(array_map('intval', array_keys($komposisi))) + 1;

    // Salin resep hanya ada di halaman Tambah.
    $modeSalin = isset($resepSemua);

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

<div class="tata-menu">
    {{-- ===== Kolom kiri: data menu dan komposisi ===== --}}
    <div class="kolom-isian">
        <section class="card jarak-bagian" aria-labelledby="judul-data-menu">
            <div class="card-header"><h2 class="fs-6 mb-0" id="judul-data-menu">Data menu</h2></div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="nama" class="form-label">Nama menu</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $menu->nama) }}"
                           class="form-control @error('nama') is-invalid @enderror" autofocus>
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
                        Contoh: untuk membuat Ayam Bakar, salin dari Ayam Goreng, lalu ganti Ayam dengan bahan yang dipakai. Menu asalnya tidak ikut berubah.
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

                <div class="d-grid gap-2 mt-3">
                    <button type="submit" class="btn btn-primary">{{ $labelSimpan }}</button>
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
    })();
</script>
