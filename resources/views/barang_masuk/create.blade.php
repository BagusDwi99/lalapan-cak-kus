@extends('layouts.app')

@section('judul', 'Catat Barang Masuk')

@section('konten')
    {{-- Gaya khusus formulir belanja --}}
    <style>
        /* Satu baris belanja: Bahan | Jumlah | Total harga | Harga per satuan | Hapus.
           Judul kolom (kepala-baris) memakai susunan grid yang sama supaya sejajar. */
        .kepala-baris, .baris-belanja {
            display: grid; gap: 12px; align-items: start; padding: 12px 20px;
            grid-template-columns: minmax(180px, 2fr) minmax(160px, 1.4fr) minmax(160px, 1.4fr) minmax(130px, 1fr) 84px;
        }
        .kepala-baris {
            padding-top: 10px; padding-bottom: 10px; background: #F7F9FB; border-bottom: 1px solid var(--card-border);
            font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--teks-muted);
        }
        .baris-belanja { border-bottom: 1px solid var(--card-border); }
        /* Label tiap isian: tidak terlihat di layar lebar (sudah ada judul kolom), tetap dibaca pembaca layar */
        .label-baris { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
        .info-bahan { margin-top: 4px; color: var(--teks-muted); }
        .harga-satuan { padding-top: 7px; font-weight: 600; overflow-wrap: anywhere; }
        .tombol-hapus-baris { display: inline-flex; align-items: center; gap: 4px; padding: 7px 0; font-size: 13px; color: var(--danger); text-decoration: none; }
        .tombol-hapus-baris:hover { color: var(--danger-gelap); text-decoration: underline; }
        /* Peringatan harga: warna kotak "peringatan" (kuning kalem), bukan merah, karena tidak memblokir */
        .peringatan-harga {
            grid-column: 1 / -1; padding: 8px 12px; font-size: 13px; border-radius: 8px;
            background: #FDF6E3; color: #7A5C18; border: 1px solid #E8D9A8;
        }
        .baris-peringatan > td { --bs-table-bg: #FDF6E3; }
        .catatan-peringatan { display: block; font-size: 12px; color: #7A5C18; }

        /* Di bawah 992px setiap baris menjadi kartu bertumpuk dengan label terlihat */
        @media (max-width: 991.98px) {
            .kepala-baris { display: none; }
            .baris-belanja { grid-template-columns: minmax(0, 1fr); padding: 16px; }
            .label-baris { position: static; width: auto; height: auto; overflow: visible; clip: auto; display: block; margin-bottom: 4px; font-size: 13px; color: var(--teks-muted); }
            .harga-satuan { padding-top: 0; }
            .tombol-hapus-baris { min-height: 44px; }
        }
        /* Tabel ringkasan di modal: bertumpuk di layar HP */
        @media (max-width: 575.98px) {
            .tabel-ringkasan thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
            .tabel-ringkasan, .tabel-ringkasan tbody, .tabel-ringkasan tfoot, .tabel-ringkasan tr { display: block; }
            .tabel-ringkasan tr { padding: 8px 0; border-bottom: 1px solid var(--card-border); }
            .tabel-ringkasan td { display: flex; justify-content: space-between; gap: 12px; border: 0 !important; padding: 2px 4px !important; text-align: right !important; }
            .tabel-ringkasan td::before { content: attr(data-label); color: var(--teks-muted); text-align: left; }
            .tabel-ringkasan td:first-child { display: block; text-align: left !important; font-weight: 600; }
            .tabel-ringkasan td:first-child::before { content: none; }
        }
    </style>

    <x-kepala-halaman judul="Catat Barang Masuk" keterangan="Satu kali belanja, semua bahan sekaligus. Isi jumlah dan harga total sesuai nota." />

    {{-- Pesan galat umum: dari server (setelah dikirim) atau dari pratinjau --}}
    <div id="galat-umum" class="alert alert-danger {{ $errors->any() ? '' : 'd-none' }}" role="alert">
        Belum tersimpan. Periksa kembali isian yang ditandai merah.
    </div>

    <form method="POST" action="/barang-masuk" id="form-belanja" novalidate>
        @csrf

        <div class="card jarak-bagian">
            <div class="card-body">
                <div style="max-width: 260px;">
                    <label for="tanggal-tombol" class="form-label">Tanggal belanja</label>
                    {{-- Tampil dd/mm/yyyy, dikirim yyyy-mm-dd. Bawaan hari ini, paling lambat hari ini. --}}
                    <x-input-tanggal name="tanggal" label="Tanggal belanja" :value="$tanggalAwal"
                                     :max="today()->toDateString()" :invalid="$errors->has('tanggal')" />
                    <div class="invalid-feedback d-block" id="galat-tanggal">{{ $errors->first('tanggal') }}</div>
                </div>
            </div>
        </div>

        <div class="card jarak-bagian">
            <div class="card-header fw-semibold">Daftar belanja</div>
            <div class="kepala-baris" aria-hidden="true">
                <span>Bahan baku</span><span>Jumlah</span><span>Total harga</span><span>Harga per satuan</span><span></span>
            </div>

            {{-- Baris belanja dibuat JavaScript dari templat di bawah --}}
            <div id="daftar-baris"></div>

            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                <button type="button" class="btn btn-saring" id="tombol-tambah-baris">Tambah baris</button>
                <div class="text-sm-end">
                    <div class="label-kartu">Total belanja</div>
                    {{-- Angka uang menjadi titik fokus (motif DESIGN.md) --}}
                    <div class="angka-besar" id="total-belanja" aria-live="polite">Rp0</div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary" id="tombol-periksa">Periksa dan Simpan</button>
            <a href="/barang-masuk" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>

    {{-- Templat satu baris belanja. id, name, dan label diisi JavaScript. --}}
    <template id="templat-baris">
        <div class="baris-belanja">
            <div class="kol-bahan">
                <label class="label-baris">Bahan baku</label>
                <select class="form-select pilih-bahan"></select>
                <div class="info-bahan small"></div>
                <div class="invalid-feedback d-block galat" data-kolom="bahan_baku_id"></div>
            </div>
            <div class="kol-jumlah">
                <label class="label-baris">Jumlah</label>
                <div class="input-group">
                    <input type="text" class="form-control isi-jumlah" inputmode="decimal" autocomplete="off" placeholder="contoh: 1,5">
                    <span class="input-group-text satuan-baris">satuan</span>
                </div>
                <div class="form-text bantuan-satuan"></div>
                <div class="invalid-feedback d-block galat" data-kolom="jumlah"></div>
            </div>
            <div class="kol-total">
                <label class="label-baris">Total harga</label>
                <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input type="text" class="form-control isi-total" inputmode="numeric" autocomplete="off" placeholder="sesuai nota">
                </div>
                <div class="invalid-feedback d-block galat" data-kolom="total_harga"></div>
            </div>
            <div class="kol-harga">
                <span class="label-baris">Harga per satuan</span>
                <div class="harga-satuan">-</div>
            </div>
            <div class="kol-hapus">
                <button type="button" class="btn btn-link tombol-hapus-baris"></button>
            </div>
            <div class="peringatan-harga d-none" role="status"></div>
        </div>
    </template>

    {{-- Ikon tong sampah (SVG biasa), selalu bersama teks "Hapus" --}}
    <template id="ikon-hapus">
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
            <path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0z"/>
            <path d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4zM2.5 3h11V2h-11z"/>
        </svg>
    </template>

    {{-- Modal ringkasan sebelum menyimpan. Angka harga rata-rata baru dihitung di server (pratinjau). --}}
    <div class="modal fade" id="modal-ringkasan" tabindex="-1" aria-labelledby="judul-ringkasan" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="judul-ringkasan">Ringkasan belanja</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kembali"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Tanggal <strong id="ringkasan-tanggal"></strong></p>
                    <table class="table table-sm align-middle tabel-ringkasan">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Bahan</th>
                                <th scope="col" class="text-end">Jumlah</th>
                                <th scope="col" class="text-end">Total</th>
                                <th scope="col" class="text-end">Harga per satuan</th>
                                <th scope="col" class="text-end">Harga rata-rata</th>
                            </tr>
                        </thead>
                        <tbody id="ringkasan-isi"></tbody>
                        <tfoot>
                            <tr>
                                <td>Total belanja</td>
                                <td></td>
                                <td class="text-end" id="ringkasan-total"></td>
                                <td></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                    <div class="alert alert-warning d-none" id="ringkasan-peringatan"></div>
                    <p class="small mb-0" style="color: var(--teks-muted);">Barang masuk tidak dapat diubah atau dihapus setelah disimpan.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Kembali</button>
                    {{-- form="form-belanja": mengirim formulir di atas walaupun tombolnya di luar formulir --}}
                    <button type="submit" form="form-belanja" class="btn btn-primary" id="tombol-simpan-semua">Ya, Simpan Semua</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            // Data dari server: bahan (satuan, stok, harga beli terakhir), baris awal, batas peringatan harga,
            // dan pesan galat dari penyimpanan sebelumnya (jika ada).
            const daftarBahan = @json($daftarBahan);
            const petaBahan = new Map(daftarBahan.map((bahan) => [String(bahan.id), bahan]));
            const barisAwal = @json($barisAwal);
            const batas = @json($batasHarga);
            const galatServer = @json($errors->getMessages());

            const ambil = (id) => document.getElementById(id);
            const form = ambil('form-belanja');
            const wadah = ambil('daftar-baris');
            const semuaBaris = () => [...wadah.querySelectorAll('.baris-belanja')];
            let nomorBaris = 0; // untuk id unik setiap baris (tidak dipakai ulang)

            // Angka gaya Indonesia tanpa nol di belakang koma: 1.5 -> "1,5".
            const angkaID = (nilai) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 }).format(nilai);

            // Jumlah boleh memakai koma desimal ("1,5"). Jika ada koma, titik dianggap pemisah ribuan.
            function bacaJumlah(teks) {
                let bersih = teks.replace(/\s/g, '');
                if (bersih.includes(',')) bersih = bersih.replace(/\./g, '').replace(',', '.');
                const angka = parseFloat(bersih);
                return isNaN(angka) ? NaN : angka;
            }
            // Total harga: hanya angka ("189.000" -> 189000).
            function bacaTotal(teks) {
                const angka = teks.replace(/\D/g, '');
                return angka === '' ? NaN : Number(angka);
            }

            // Menambah satu baris dari templat. data = { bahan_baku_id, jumlah, total_harga } (boleh kosong).
            function tambahBaris(data) {
                data = data || {};
                const baris = ambil('templat-baris').content.firstElementChild.cloneNode(true);
                const no = nomorBaris++;

                // id unik + label yang terhubung ke isiannya
                [['.pilih-bahan', '.kol-bahan label', 'bahan'], ['.isi-jumlah', '.kol-jumlah label', 'jumlah'], ['.isi-total', '.kol-total label', 'total']]
                    .forEach(([isian, label, awalan]) => {
                        baris.querySelector(isian).id = awalan + '-' + no;
                        baris.querySelector(label).htmlFor = awalan + '-' + no;
                    });

                const pilih = baris.querySelector('.pilih-bahan');
                pilih.append(new Option('Pilih bahan baku', ''));
                daftarBahan.forEach((bahan) => pilih.append(new Option(bahan.nama, bahan.id)));
                pilih.value = data.bahan_baku_id && petaBahan.has(String(data.bahan_baku_id)) ? String(data.bahan_baku_id) : '';

                // Nilai dari isian sebelumnya (teks asli yang diketik, contoh "25.000" dan "1,5"):
                // jumlah tampil dengan koma, total hanya angkanya lalu diberi titik ribuan lagi.
                baris.querySelector('.isi-jumlah').value = data.jumlah ? String(data.jumlah).replace('.', ',') : '';
                const total = data.total_harga ? bacaTotal(String(data.total_harga)) : NaN;
                baris.querySelector('.isi-total').value = isNaN(total) ? '' : formatRibuan(total);

                const tombolHapus = baris.querySelector('.tombol-hapus-baris');
                tombolHapus.append(ambil('ikon-hapus').content.firstElementChild.cloneNode(true), 'Hapus');

                wadah.append(baris);
                return baris;
            }

            // Menyesuaikan satu baris: satuan, info bahan, harga per satuan, dan peringatan harga.
            function perbaruiBaris(baris) {
                const bahan = petaBahan.get(baris.querySelector('.pilih-bahan').value);
                const satuan = bahan ? bahan.satuan : 'satuan';
                baris.querySelector('.satuan-baris').textContent = satuan;
                baris.querySelector('.bantuan-satuan').textContent = bahan ? `Dalam ${satuan}, sesuai satuan resep (bukan berat timbangan)` : '';
                baris.querySelector('.info-bahan').textContent = bahan
                    ? `Stok sekarang ${angkaID(bahan.stok)} ${satuan}, ` + (bahan.harga_terakhir !== null
                        ? `beli terakhir ${formatRupiah(bahan.harga_terakhir, true)} / ${satuan}`
                        : 'belum pernah dibeli')
                    : '';

                // Harga per satuan = total / jumlah (hanya tampilan; server menghitung ulang saat menyimpan).
                const jumlah = bacaJumlah(baris.querySelector('.isi-jumlah').value);
                const total = bacaTotal(baris.querySelector('.isi-total').value);
                const harga = jumlah > 0 && total > 0 ? total / jumlah : null;
                baris.querySelector('.harga-satuan').textContent = harga !== null ? `${formatRupiah(harga, true)} / ${satuan}` : '-';

                // Peringatan (tidak memblokir) jika jauh dari harga beli terakhir: di atas 1,5x atau di bawah 0,5x.
                const peringatan = baris.querySelector('.peringatan-harga');
                const terakhir = bahan ? bahan.harga_terakhir : null;
                const jauh = harga !== null && terakhir && (harga > terakhir * batas.atas || harga < terakhir * batas.bawah);
                peringatan.textContent = jauh
                    ? `Harga per ${satuan} jauh berbeda dari pembelian terakhir (${formatRupiah(terakhir, true)}). Periksa jumlah dan total.`
                    : '';
                peringatan.classList.toggle('d-none', !jauh);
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

            // Total belanja = jumlah total harga semua baris.
            function perbaruiTotal() {
                const total = semuaBaris().reduce((jumlah, b) => jumlah + (bacaTotal(b.querySelector('.isi-total').value) || 0), 0);
                ambil('total-belanja').textContent = formatRupiah(total);
            }

            function perbaruiSemua() {
                semuaBaris().forEach(perbaruiBaris);
                kunciPilihan();
                perbaruiTotal();
                // Nama isian selalu disusun ulang setiap baris bertambah atau berkurang.
                susunNama();
                // Satu baris terakhir tidak bisa dihapus (formulir minimal satu baris).
                const tunggal = semuaBaris().length === 1;
                semuaBaris().forEach((b) => {
                    const tombol = b.querySelector('.tombol-hapus-baris');
                    tombol.disabled = tunggal;
                    tombol.setAttribute('aria-label', 'Hapus baris ' + (b.querySelector('.pilih-bahan').selectedOptions[0].value ? b.querySelector('.pilih-bahan').selectedOptions[0].text : 'kosong'));
                });
            }

            // Nama isian disusun ulang sesuai urutan baris (item[0], item[1], ...) sebelum dikirim,
            // supaya nomor baris di pesan galat sama dengan urutan baris di layar.
            function susunNama() {
                semuaBaris().forEach((baris, i) => {
                    baris.querySelector('.pilih-bahan').name = `item[${i}][bahan_baku_id]`;
                    baris.querySelector('.isi-jumlah').name = `item[${i}][jumlah]`;
                    baris.querySelector('.isi-total').name = `item[${i}][total_harga]`;
                });
            }

            // Menampilkan pesan galat di bawah isian masing-masing.
            // galat = { 'tanggal': [...], 'item.0.jumlah': [...], 'item.1.bahan_baku_id': [...], ... }
            function tampilkanGalat(galat) {
                document.querySelectorAll('#daftar-baris .galat').forEach((e) => { e.textContent = ''; });
                document.querySelectorAll('#form-belanja .is-invalid').forEach((e) => e.classList.remove('is-invalid'));
                ambil('galat-tanggal').textContent = '';

                const kunci = Object.keys(galat);
                ambil('galat-umum').classList.toggle('d-none', kunci.length === 0);
                kunci.forEach((nama) => {
                    const pesan = galat[nama][0];
                    if (nama === 'tanggal') {
                        ambil('galat-tanggal').textContent = pesan;
                        ambil('tanggal-tombol').classList.add('is-invalid');
                        return;
                    }
                    const cocok = /^item\.(\d+)\.(\w+)$/.exec(nama);
                    if (cocok && semuaBaris()[cocok[1]]) {
                        const baris = semuaBaris()[cocok[1]];
                        baris.querySelector(`.galat[data-kolom="${cocok[2]}"]`).textContent = pesan;
                        const isian = { bahan_baku_id: '.pilih-bahan', jumlah: '.isi-jumlah', total_harga: '.isi-total' }[cocok[2]];
                        if (isian) baris.querySelector(isian).classList.add('is-invalid');
                        return;
                    }
                    // Galat lain (misalnya belum ada baris sama sekali) tampil di kotak atas.
                    ambil('galat-umum').textContent = pesan;
                });
            }

            // ===== Kejadian =====
            wadah.addEventListener('change', (event) => {
                if (event.target.classList.contains('pilih-bahan')) perbaruiSemua();
            });
            wadah.addEventListener('input', (event) => {
                const isian = event.target;
                if (isian.classList.contains('isi-jumlah')) {
                    // Hanya angka, koma, dan titik.
                    isian.value = isian.value.replace(/[^\d.,]/g, '');
                } else if (isian.classList.contains('isi-total')) {
                    // Hanya angka, tampil dengan pemisah ribuan (189000 -> 189.000). Paling banyak 12 angka.
                    const angka = isian.value.replace(/\D/g, '').slice(0, 12);
                    isian.value = angka === '' ? '' : formatRibuan(Number(angka));
                } else {
                    return;
                }
                perbaruiBaris(isian.closest('.baris-belanja'));
                perbaruiTotal();
            });
            wadah.addEventListener('click', (event) => {
                const tombol = event.target.closest('.tombol-hapus-baris');
                if (!tombol) return;
                const baris = tombol.closest('.baris-belanja');
                const sebelumnya = baris.previousElementSibling || baris.nextElementSibling;
                baris.remove();
                perbaruiSemua();
                // Fokus pindah ke baris tetangga supaya pengguna keyboard tidak kehilangan posisi.
                if (sebelumnya) sebelumnya.querySelector('.pilih-bahan').focus();
            });

            ambil('tombol-tambah-baris').addEventListener('click', () => {
                const baris = tambahBaris();
                perbaruiSemua();
                baris.querySelector('.pilih-bahan').focus();
            });

            // ===== Periksa dan Simpan: minta pratinjau ke server, lalu tampilkan modal ringkasan =====
            const modal = () => bootstrap.Modal.getOrCreateInstance(ambil('modal-ringkasan'));

            ambil('tombol-periksa').addEventListener('click', async () => {
                susunNama();
                const tombol = ambil('tombol-periksa');
                tombol.disabled = true;
                tombol.textContent = 'Memeriksa...';
                try {
                    const respons = await fetch('/barang-masuk/pratinjau', {
                        method: 'POST', headers: { Accept: 'application/json' }, body: new FormData(form),
                    });
                    if (respons.status === 422) {
                        // Validasi gagal: pesan ditampilkan di bawah isian masing-masing.
                        tampilkanGalat((await respons.json()).errors);
                        const pertama = form.querySelector('.is-invalid');
                        if (pertama) pertama.focus();
                        return;
                    }
                    if (!respons.ok) throw new Error('kode ' + respons.status);
                    tampilkanGalat({});
                    isiRingkasan(await respons.json());
                    modal().show();
                } catch (galat) {
                    ambil('galat-umum').textContent = 'Ringkasan gagal dimuat (' + galat.message + '). Periksa koneksi lalu tekan Periksa dan Simpan lagi.';
                    ambil('galat-umum').classList.remove('d-none');
                } finally {
                    tombol.disabled = false;
                    tombol.textContent = 'Periksa dan Simpan';
                }
            });

            // Mengisi tabel ringkasan dari hasil pratinjau server. Teks diisi lewat textContent (aman).
            function isiRingkasan(hasil) {
                ambil('ringkasan-tanggal').textContent = formatTanggal(ambil('tanggal').value);
                const isi = ambil('ringkasan-isi');
                isi.replaceChildren();
                let jumlahPeringatan = 0;
                hasil.baris.forEach((b) => {
                    const tr = document.createElement('tr');
                    if (b.peringatan) { tr.className = 'baris-peringatan'; jumlahPeringatan++; }
                    const sel = (teks, label, kelas) => {
                        const td = document.createElement('td');
                        td.textContent = teks;
                        if (label) td.dataset.label = label;
                        if (kelas) td.className = kelas;
                        return td;
                    };
                    const tdNama = sel(b.nama);
                    if (b.peringatan) {
                        const catatan = document.createElement('span');
                        catatan.className = 'catatan-peringatan';
                        catatan.textContent = `Harga jauh berbeda dari pembelian terakhir (${b.harga_terakhir} / ${b.satuan})`;
                        tdNama.append(catatan);
                    }
                    tr.append(tdNama,
                        sel(b.jumlah, 'Jumlah', 'text-end'),
                        sel(b.total_harga, 'Total', 'text-end'),
                        sel(b.harga_per_satuan, 'Harga per satuan', 'text-end'),
                        sel(`${b.rata_lama} → ${b.rata_baru}`, 'Harga rata-rata', 'text-end'));
                    isi.append(tr);
                });
                ambil('ringkasan-total').textContent = hasil.total;
                const kotak = ambil('ringkasan-peringatan');
                kotak.textContent = jumlahPeringatan ? `${jumlahPeringatan} baris punya harga yang jauh berbeda dari pembelian terakhir (ditandai kuning). Periksa sebelum menyimpan.` : '';
                kotak.classList.toggle('d-none', !jumlahPeringatan);
            }

            // Modal ditutup (Kembali, X, atau Escape): fokus kembali ke tombol Periksa dan Simpan.
            let sedangMenyimpan = false;
            ambil('modal-ringkasan').addEventListener('hidden.bs.modal', () => {
                if (!sedangMenyimpan) ambil('tombol-periksa').focus();
            });

            // Enter di kolom isian tidak langsung menyimpan (yang akan melewati ringkasan),
            // tetapi sama dengan menekan "Periksa dan Simpan".
            form.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' && event.target.matches('input, select')) {
                    event.preventDefault();
                    ambil('tombol-periksa').click();
                }
            });

            // "Ya, Simpan Semua": tombol langsung nonaktif bertuliskan "Menyimpan..." supaya tidak tersimpan dua kali.
            form.addEventListener('submit', (event) => {
                if (sedangMenyimpan) { event.preventDefault(); return; }
                susunNama();
                sedangMenyimpan = true;
                const tombol = ambil('tombol-simpan-semua');
                tombol.disabled = true;
                tombol.textContent = 'Menyimpan...';
            });

            // ===== Mulai =====
            (barisAwal.length ? barisAwal : [{}]).forEach((data) => tambahBaris(data));
            perbaruiSemua();
            susunNama();
            tampilkanGalat(galatServer);
        })();
    </script>
@endsection
