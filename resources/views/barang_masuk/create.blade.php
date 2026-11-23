@extends('layouts.app')

@section('judul', 'Tambah Barang Masuk')

@section('konten')
    {{-- Gaya khusus formulir belanja --}}
    <style>
        /* Tata letak: dua kolom di layar >= 1200px (kiri: Nota belanja; kanan: Rekomendasi belanja).
           Di layar lebih kecil satu kolom dan rekomendasi pindah ke atas nota. */
        .tata-belanja { display: grid; grid-template-columns: minmax(0, 1fr); gap: 20px; align-items: start; }
        .kolom-rekomendasi { order: -1; }
        @media (min-width: 1200px) {
            .tata-belanja { grid-template-columns: minmax(0, 1fr) 380px; }
            .kolom-rekomendasi { order: 0; position: sticky; top: 24px; }
        }

        /* Kolom cari bahan (combobox): daftar hasil melayang tepat di bawah kolom.
           Bayangan dipakai karena daftar ini elemen melayang (lihat DESIGN.md). */
        .kotak-cari-bahan { position: relative; }
        .daftar-bahan {
            position: absolute; top: calc(100% + 4px); left: 0; right: 0; z-index: 1000;
            max-height: 300px; overflow-y: auto; margin: 0; padding: 4px 0; list-style: none;
            background: #fff; border: 1px solid var(--card-border); border-radius: var(--bs-border-radius);
            box-shadow: 0 8px 20px rgba(11, 57, 84, .12);
        }
        /* Setiap pilihan minimal 44px supaya mudah disentuh di HP. Nama di kiri, stok di kanan. */
        .daftar-bahan [role="option"] {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            min-height: 44px; padding: 8px 12px; cursor: pointer;
        }
        .daftar-bahan .stok-opsi { font-size: 13px; color: var(--teks-muted); white-space: nowrap; }
        /* Sorotan keyboard/mouse: latar biru tipis dan garis kiri, bukan warna teks saja */
        .daftar-bahan [role="option"].disorot { background: var(--primary-tipis); box-shadow: inset 3px 0 0 var(--primary); }
        /* Bahan yang sudah ada di nota: abu-abu, tidak bisa dipilih, disertai keterangan teks */
        .daftar-bahan [role="option"][aria-disabled="true"] { color: var(--teks-muted); cursor: not-allowed; }
        .daftar-bahan .bahan-tidak-ada { cursor: default; }

        /* Satu baris nota: nama bahan dan satuan sebagai label tetap di atas,
           lalu Jumlah | Total harga | Harga per satuan | Hapus. */
        .baris-nota {
            display: grid; gap: 6px 12px; align-items: start; padding: 14px 20px; border-bottom: 1px solid var(--garis-pemisah);
            grid-template-columns: minmax(0, 1.2fr) minmax(0, 1.3fr) minmax(0, 1fr) auto;
            grid-template-areas: "bahan bahan bahan bahan" "jumlah total harga hapus" "peringatan peringatan peringatan peringatan";
        }
        .baris-nota .kol-bahan { grid-area: bahan; }
        .baris-nota .kol-jumlah { grid-area: jumlah; }
        .baris-nota .kol-total { grid-area: total; }
        .baris-nota .kol-harga { grid-area: harga; }
        .baris-nota .kol-hapus { grid-area: hapus; align-self: end; }
        .baris-nota .peringatan-harga { grid-area: peringatan; }
        .nama-bahan { font-weight: 700; }
        .nama-bahan .satuan-label { font-weight: 400; color: var(--teks-muted); }
        .info-bahan { font-size: 13px; color: var(--teks-muted); }
        .label-isian { display: block; margin-bottom: 4px; font-size: 13px; color: var(--teks-muted); }
        .harga-satuan { min-height: 44px; display: flex; align-items: center; font-weight: 600; overflow-wrap: anywhere; }
        /* Peringatan harga: warna kotak "peringatan" (kuning kalem), bukan merah, karena tidak memblokir */
        .peringatan-harga { padding: 8px 12px; font-size: 13px; border-radius: 8px; background: #FDF6E3; color: #7A5C18; border: 1px solid #E8D9A8; }
        .nota-kosong { padding: 28px 20px; text-align: center; color: var(--teks-muted); border-bottom: 1px solid var(--garis-pemisah); }
        /* HP: isian bertumpuk satu kolom */
        @media (max-width: 575.98px) {
            .baris-nota { grid-template-columns: minmax(0, 1fr); grid-template-areas: "bahan" "jumlah" "total" "harga" "peringatan" "hapus"; padding: 14px 16px; }
            .baris-nota .tombol-hapus-baris { width: 100%; }
        }

        /* Rekomendasi belanja: daftar bahan dengan alasan singkat dan tombol Pakai */
        .daftar-rekomendasi { list-style: none; margin: 0; padding: 0; }
        .daftar-rekomendasi li { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 20px; border-bottom: 1px solid var(--garis-pemisah); }
        .daftar-rekomendasi .alasan { font-size: 13px; color: var(--teks-muted); }
        .daftar-rekomendasi .saran-beli { font-size: 14px; font-weight: 700; }
        .tombol-ciutkan { padding: 0; font-size: 14px; text-decoration: underline; }

        /* Pop up ringkasan (gaya pop up tahap 3): kepala putih, judul tebal, garis tipis.
           Tabel 6 kolom: angka tidak dipotong ke baris baru; jika lebih lebar dari layar,
           tabel digeser ke samping di dalam .table-responsive. Kolom nama boleh turun baris. */
        #modal-ringkasan .modal-header, #modal-ringkasan .modal-footer { border-color: var(--garis-pemisah); }
        #modal-ringkasan .modal-header { padding: 18px 20px; }
        #modal-ringkasan .modal-title { font-weight: 700; }
        .tabel-ringkasan :is(th, td):not(:first-child) { white-space: nowrap; }
        .tabel-ringkasan td:first-child { min-width: 150px; }
        .baris-peringatan > td { --bs-table-bg: #FDF6E3; }
        .catatan-peringatan { display: block; font-size: 12px; color: #7A5C18; }
    </style>

    <x-kepala-halaman judul="Tambah Barang Masuk" keterangan="Satu kali belanja, semua bahan sekaligus. Isi jumlah dan harga total sesuai nota." />

    {{-- Pesan galat umum: dari server (setelah dikirim) atau dari pratinjau --}}
    <div id="galat-umum" class="alert alert-danger {{ $errors->any() ? '' : 'd-none' }}" role="alert">
        Belum tersimpan. Periksa kembali isian yang ditandai merah.
    </div>

    @php
        // Angka gaya Indonesia, maksimal 2 angka desimal, sama dengan halaman Prediksi: 2.7 -> "2,7".
        $angka = fn ($nilai) => Number::format((float) $nilai, maxPrecision: 2, locale: 'id');
        $namaHari = ($rekomendasi['targetBesok'] ?? false) ? 'besok' : 'hari ini';
    @endphp

    <div class="tata-belanja">
        {{-- ================= Kiri: Nota belanja ================= --}}
        <form method="POST" action="/barang-masuk" id="form-belanja" novalidate>
            @csrf
            <section class="card" aria-labelledby="judul-nota">
                <div class="card-header"><h2 class="fs-6 mb-0" id="judul-nota">Nota belanja</h2></div>
                <div class="card-body">
                    <div style="max-width: 260px;">
                        <label for="tanggal-tombol" class="form-label">Tanggal belanja</label>
                        {{-- Tampil dd/mm/yyyy, dikirim yyyy-mm-dd. Bawaan hari ini, paling lambat hari ini. --}}
                        <x-input-tanggal name="tanggal" label="Tanggal belanja" :value="$tanggalAwal"
                                         :max="today()->toDateString()" :invalid="$errors->has('tanggal')" />
                        <div class="invalid-feedback d-block" id="galat-tanggal">{{ $errors->first('tanggal') }}</div>
                    </div>
                    {{-- Muncul jika tanggal belanja sebelum hari ini (diatur JavaScript di bawah). Tidak memblokir. --}}
                    <div class="alert alert-warning small mt-3 mb-0 d-none" id="peringatan-tanggal" role="status"></div>

                    {{-- Kolom cari bahan (pola ARIA combobox). Memilih bahan menambah satu baris nota. --}}
                    <div class="mt-3">
                        <label for="cari-bahan" class="form-label">Tambah bahan ke nota</label>
                        <div class="kotak-cari-bahan">
                            <input type="text" id="cari-bahan" class="form-control" role="combobox" aria-autocomplete="list"
                                   aria-expanded="false" aria-controls="daftar-bahan" aria-describedby="galat-cari"
                                   autocomplete="off" spellcheck="false" placeholder="Ketik nama bahan, contoh: ayam">
                            <ul class="daftar-bahan" id="daftar-bahan" role="listbox" aria-label="Daftar bahan baku" hidden></ul>
                        </div>
                        <div class="invalid-feedback d-block" id="galat-cari"></div>
                    </div>
                </div>

                {{-- Baris nota dibuat JavaScript dari templat di bawah --}}
                <div id="daftar-baris" class="border-top"></div>
                <div class="nota-kosong" id="nota-kosong">Belum ada bahan di nota. Cari bahan di atas, atau tekan Pakai di rekomendasi belanja.</div>

                <div class="card-body d-flex flex-wrap justify-content-between align-items-end gap-3">
                    <div>
                        <div class="label-kartu">Total nota</div>
                        {{-- Angka uang menjadi titik fokus (motif DESIGN.md) --}}
                        <div class="angka-besar" id="total-belanja" aria-live="polite">Rp0</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="/barang-masuk" class="btn btn-outline-secondary">Batal</a>
                        <button type="button" class="btn btn-primary" id="tombol-periksa">Periksa dan Simpan</button>
                    </div>
                </div>
            </section>
        </form>

        {{-- ================= Kanan: Rekomendasi belanja =================
             Angkanya dari PrediksiService (sama dengan halaman Prediksi); Blade hanya menampilkan.
             Ikut tampil lagi jika formulir gagal divalidasi, karena halaman ini dimuat ulang. --}}
        <aside class="kolom-rekomendasi">
            <section class="card" aria-labelledby="judul-rekomendasi">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <h2 class="fs-6 mb-0" id="judul-rekomendasi">Rekomendasi belanja {{ $namaHari }}</h2>
                    <button type="button" class="btn btn-link tombol-ciutkan" id="tombol-ciutkan"
                            data-bs-toggle="collapse" data-bs-target="#isi-rekomendasi" aria-expanded="true" aria-controls="isi-rekomendasi">Ciutkan</button>
                </div>
                <div class="collapse show" id="isi-rekomendasi">
                    @if ($rekomendasi === null)
                        {{-- Galat: apa yang gagal dan apa yang harus dilakukan --}}
                        <div class="card-body">
                            <div class="alert alert-danger mb-0" role="alert">
                                Rekomendasi belanja gagal dihitung. Nota belanja tetap bisa dipakai.
                                Muat ulang halaman ini, atau buka halaman <a href="/prediksi">Prediksi</a> untuk memeriksa data per bahan.
                            </div>
                        </div>
                    @elseif (! $rekomendasi['adaBahan'])
                        <div class="card-body" style="color: var(--teks-muted);">
                            Belum ada bahan baku, jadi belum ada yang bisa direkomendasikan.
                            <a href="/bahan-baku/create">Tambah bahan baku</a> terlebih dahulu.
                        </div>
                    @else
                        @php
                            $adaKurang = collect($rekomendasi['baris'])->contains('cukup', false);
                            // Nama metode di catatan: satu nama jika semua bahan yang tampil memakai metode yang sama.
                            $daftarMetode = collect($rekomendasi['baris'])->where('cukup', true)->pluck('metode')->unique();
                            $teksMetode = $daftarMetode->count() === 1 ? $daftarMetode->first() : 'SMA/WMA';

                            // Kalimat ringkasan, dari data rekomendasi (bukan angka tetap).
                            // Pembagi = bahan yang sudah punya prediksi; bahan yang datanya kurang disebut terpisah,
                            // supaya kalimat "stoknya masih cukup" tidak berlaku untuk bahan yang belum bisa diprediksi.
                            $jumlahPerluDibeli = collect($rekomendasi['baris'])->where('cukup', true)->count();
                            $namaBelumPrediksi = collect($rekomendasi['baris'])->where('cukup', false)->map(fn ($baris) => $baris['bahan']->nama);
                            $jumlahPunyaPrediksi = $rekomendasi['jumlahBahan'] - $namaBelumPrediksi->count();
                        @endphp

                        @if (! empty($rekomendasi['baris']))
                            <ul class="daftar-rekomendasi">
                                @foreach ($rekomendasi['baris'] as $baris)
                                    @php $satuan = $baris['bahan']->satuan; @endphp
                                    <li>
                                        <div>
                                            <div class="fw-bold">{{ $baris['bahan']->nama }}</div>
                                            @if ($baris['cukup'])
                                                {{-- Alasan singkat: perkiraan kebutuhan (metode) dan stok sekarang --}}
                                                <div class="alasan">Butuh {{ $angka($baris['prediksi']) }} {{ $satuan }} ({{ $baris['metode'] }}), stok {{ $angka($baris['stok']) }} {{ $satuan }}</div>
                                                <div class="saran-beli">Beli {{ $angka($baris['rekomendasi']) }} {{ $satuan }}</div>
                                            @else
                                                {{-- Tanpa angka sama sekali --}}
                                                <div class="alasan">Data belum cukup untuk prediksi</div>
                                            @endif
                                        </div>
                                        @if ($baris['cukup'])
                                            {{-- Menambah bahan ini ke nota dengan jumlah saran; total harga tetap diisi dari nota --}}
                                            <button type="button" class="btn btn-outline-primary tombol-pakai"
                                                    data-bahan="{{ $baris['bahan']->id }}" data-jumlah="{{ $baris['jumlahIsian'] }}"
                                                    aria-label="Pakai {{ $baris['bahan']->nama }} {{ $angka($baris['jumlahIsian']) }} {{ $satuan }}">Pakai</button>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <div class="card-body">
                            {{-- Ringkasan rekomendasi --}}
                            <div class="ringkasan-rekomendasi mb-2" id="ringkasan-rekomendasi">
                                @if ($jumlahPunyaPrediksi > 0)
                                    @if ($jumlahPerluDibeli > 0)
                                        <p class="mb-1">
                                            <strong>{{ $jumlahPerluDibeli }} dari {{ $jumlahPunyaPrediksi }} bahan perlu dibeli.</strong>
                                            @if ($jumlahPerluDibeli < $jumlahPunyaPrediksi)
                                                Bahan lain stoknya masih cukup untuk perkiraan {{ $namaHari }}.
                                            @endif
                                        </p>
                                    @elseif ($namaBelumPrediksi->isEmpty())
                                        <p class="mb-1">Semua bahan masih cukup untuk perkiraan {{ $namaHari }}.</p>
                                    @else
                                        <p class="mb-1">Semua bahan yang sudah punya prediksi masih cukup untuk perkiraan {{ $namaHari }}.</p>
                                    @endif
                                @endif
                                @if ($namaBelumPrediksi->isNotEmpty())
                                    <p class="mb-1">Belum ada prediksi: {{ $namaBelumPrediksi->join(', ', ' dan ') }}.</p>
                                @endif
                            </div>

                            <p class="small mb-1" style="color: var(--teks-muted);">
                                @include('prediksi._jendela', ['jendela' => $rekomendasi, 'awalan' => 'Berdasarkan prediksi ' . $teksMetode . ' dari pemakaian'])
                                Metode tiap bahan dipilih dari MAPE terkecil.
                            </p>
                            @if ($adaKurang)
                                <p class="small mb-1" style="color: var(--teks-muted);">
                                    Data belum cukup: prediksi membutuhkan pemakaian minimal {{ $rekomendasi['minimalHari'] }} hari transaksi.
                                    Lanjutkan pencatatan penjualan di Kasir.
                                </p>
                            @endif
                            @if ($isianRekomendasi->isNotEmpty())
                                <p class="small mb-2" style="color: var(--teks-muted);">
                                    Jumlah beli dibulatkan ke atas (kg dan liter satu angka desimal, satuan lain bilangan bulat).
                                    Pakai menambahkan bahan ke nota dengan jumlah itu; total harga tetap diisi dari nota.
                                </p>
                                @if ($isianRekomendasi->count() > 1)
                                    <button type="button" class="btn btn-outline-primary" id="tombol-pakai-rekomendasi">Pakai semua</button>
                                @endif
                            @endif
                            <div class="small mt-2" id="status-rekomendasi" role="status" aria-live="polite"></div>
                        </div>
                    @endif
                </div>
            </section>
        </aside>
    </div>

    {{-- Templat satu baris nota. id, name, label, dan teks diisi JavaScript. --}}
    <template id="templat-baris">
        <div class="baris-nota">
            <div class="kol-bahan">
                {{-- Nama bahan dan satuannya: label tetap (bahan tidak diganti; hapus baris lalu cari bahan lain) --}}
                <div class="nama-bahan"></div>
                <div class="info-bahan"></div>
                {{-- Nilai yang dikirim ke server (item[i][bahan_baku_id]) --}}
                <input type="hidden" class="pilih-bahan">
                <div class="invalid-feedback d-block galat" data-kolom="bahan_baku_id"></div>
            </div>
            <div class="kol-jumlah">
                <label class="label-isian label-jumlah">Jumlah</label>
                <div class="input-group">
                    <input type="text" class="form-control isi-jumlah" inputmode="decimal" autocomplete="off" placeholder="contoh: 1,5">
                    <span class="input-group-text satuan-baris"></span>
                </div>
                <div class="invalid-feedback d-block galat" data-kolom="jumlah"></div>
            </div>
            <div class="kol-total">
                <label class="label-isian label-total">Total harga</label>
                <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input type="text" class="form-control isi-total" inputmode="numeric" autocomplete="off" placeholder="sesuai nota">
                </div>
                <div class="invalid-feedback d-block galat" data-kolom="total_harga"></div>
            </div>
            <div class="kol-harga">
                <span class="label-isian">Harga per satuan</span>
                <div class="harga-satuan">-</div>
            </div>
            <div class="kol-hapus">
                <button type="button" class="btn btn-outline-danger tombol-hapus-baris">Hapus</button>
            </div>
            <div class="peringatan-harga d-none" role="status"></div>
        </div>
    </template>

    {{-- Pop up ringkasan sebelum menyimpan. Angka modal baru dihitung di server (pratinjau). --}}
    <div class="modal fade" id="modal-ringkasan" tabindex="-1" aria-labelledby="judul-ringkasan" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="judul-ringkasan">Ringkasan belanja</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kembali"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Tanggal <strong id="ringkasan-tanggal"></strong></p>
                    <div class="alert alert-warning small d-none" id="ringkasan-peringatan-tanggal"></div>
                    {{-- Peringatan harga tidak wajar: kotak kuning --}}
                    <div class="alert alert-warning d-none" id="ringkasan-peringatan"></div>
                    {{-- 6 kolom: di layar HP tabel digeser ke samping di dalam pembungkus ini, halaman tidak ikut melebar --}}
                    <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle tabel-ringkasan mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Bahan</th>
                                <th scope="col" class="text-end">Jumlah</th>
                                <th scope="col" class="text-end">Total</th>
                                <th scope="col" class="text-end">Harga per satuan</th>
                                <th scope="col" class="text-end">Modal lama</th>
                                <th scope="col" class="text-end">Modal baru</th>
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
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                    </div>
                    <p class="small mb-1" style="color: var(--teks-muted);">Modal baru dipakai untuk menghitung modal menu dan laba pada transaksi setelah belanja ini disimpan.</p>
                    <p class="small mb-0" style="color: var(--teks-muted);">Barang masuk tidak dapat diubah atau dihapus setelah disimpan.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" id="tombol-kembali-ringkasan">Kembali</button>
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
            // Tanggal hari ini menurut server (zona waktu aplikasi), bukan jam komputer pengguna.
            const hariIni = @json(today()->toDateString());

            const ambil = (id) => document.getElementById(id);
            const form = ambil('form-belanja');
            const wadah = ambil('daftar-baris');
            const cari = ambil('cari-bahan');
            const daftar = ambil('daftar-bahan');
            const semuaBaris = () => [...wadah.querySelectorAll('.baris-nota')];
            const idDiNota = () => semuaBaris().map((b) => b.querySelector('.pilih-bahan').value);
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

            // Menambah satu baris nota untuk satu bahan. data = { bahan_baku_id, jumlah, total_harga }.
            // Bahan yang tidak dikenal atau sudah ada di nota tidak ditambahkan (hasil null).
            function tambahBaris(data) {
                const id = String(data.bahan_baku_id || '');
                const bahan = petaBahan.get(id);
                if (!bahan || idDiNota().includes(id)) return null;

                const baris = ambil('templat-baris').content.firstElementChild.cloneNode(true);
                const no = nomorBaris++;
                baris.querySelector('.pilih-bahan').value = id;

                // Nama dan satuan sebagai label tetap; info stok dan harga beli terakhir di bawahnya.
                const nama = baris.querySelector('.nama-bahan');
                nama.textContent = bahan.nama + ' ';
                const satuanLabel = document.createElement('span');
                satuanLabel.className = 'satuan-label';
                satuanLabel.textContent = '(' + bahan.satuan + ')';
                nama.append(satuanLabel);
                baris.querySelector('.info-bahan').textContent = `Stok sekarang ${angkaID(bahan.stok)} ${bahan.satuan}, `
                    + (bahan.harga_terakhir !== null ? `beli terakhir ${formatRupiah(bahan.harga_terakhir)} / ${bahan.satuan}` : 'belum pernah dibeli');
                baris.querySelector('.satuan-baris').textContent = bahan.satuan;

                // id unik + label yang terhubung ke isiannya; nama isian juga menyebut bahannya untuk pembaca layar.
                const jumlah = baris.querySelector('.isi-jumlah');
                const total = baris.querySelector('.isi-total');
                jumlah.id = 'jumlah-' + no;
                total.id = 'total-' + no;
                baris.querySelector('.label-jumlah').htmlFor = jumlah.id;
                baris.querySelector('.label-total').htmlFor = total.id;
                jumlah.setAttribute('aria-label', `Jumlah ${bahan.nama} dalam ${bahan.satuan}`);
                total.setAttribute('aria-label', `Total harga ${bahan.nama}`);
                baris.querySelector('.tombol-hapus-baris').setAttribute('aria-label', `Hapus ${bahan.nama} dari nota`);

                // Nilai dari isian sebelumnya (teks asli yang diketik, contoh "25.000" dan "1,5"):
                // jumlah tampil dengan koma, total hanya angkanya lalu diberi titik ribuan lagi.
                jumlah.value = data.jumlah ? String(data.jumlah).replace('.', ',') : '';
                const nilaiTotal = data.total_harga ? bacaTotal(String(data.total_harga)) : NaN;
                total.value = isNaN(nilaiTotal) ? '' : formatRibuan(nilaiTotal);

                wadah.append(baris);
                return baris;
            }

            // Harga per satuan dan peringatan harga satu baris.
            function perbaruiBaris(baris) {
                const bahan = petaBahan.get(baris.querySelector('.pilih-bahan').value);
                const satuan = bahan.satuan;
                // Harga per satuan = total / jumlah (hanya tampilan; server menghitung ulang saat menyimpan).
                const jumlah = bacaJumlah(baris.querySelector('.isi-jumlah').value);
                const total = bacaTotal(baris.querySelector('.isi-total').value);
                const harga = jumlah > 0 && total > 0 ? total / jumlah : null;
                baris.querySelector('.harga-satuan').textContent = harga !== null ? `${formatRupiah(harga)} / ${satuan}` : '-';

                // Peringatan (tidak memblokir) jika jauh dari harga beli terakhir: di atas 1,5x atau di bawah 0,5x.
                const peringatan = baris.querySelector('.peringatan-harga');
                const terakhir = bahan.harga_terakhir;
                const jauh = harga !== null && terakhir && (harga > terakhir * batas.atas || harga < terakhir * batas.bawah);
                peringatan.textContent = jauh
                    ? `Harga per ${satuan} jauh berbeda dari pembelian terakhir (${formatRupiah(terakhir)}). Periksa jumlah dan total.`
                    : '';
                peringatan.classList.toggle('d-none', !jauh);
            }

            // Total nota = jumlah total harga semua baris.
            function perbaruiTotal() {
                const total = semuaBaris().reduce((jumlah, b) => jumlah + (bacaTotal(b.querySelector('.isi-total').value) || 0), 0);
                ambil('total-belanja').textContent = formatRupiah(total);
            }

            function perbaruiSemua() {
                semuaBaris().forEach(perbaruiBaris);
                perbaruiTotal();
                susunNama();
                ambil('nota-kosong').classList.toggle('d-none', semuaBaris().length > 0);
            }

            // Nama isian disusun ulang setiap baris bertambah atau berkurang: item[0], item[1], ...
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
                ambil('galat-cari').textContent = '';

                const kunci = Object.keys(galat);
                ambil('galat-umum').classList.toggle('d-none', kunci.length === 0);
                ambil('galat-umum').textContent = 'Belum tersimpan. Periksa kembali isian yang ditandai merah.';
                kunci.forEach((nama) => {
                    const pesan = galat[nama][0];
                    if (nama === 'tanggal') {
                        ambil('galat-tanggal').textContent = pesan;
                        ambil('tanggal-tombol').classList.add('is-invalid');
                        return;
                    }
                    // item.i = baris nota ke-i.
                    const cocok = /^item\.(\d+)\.(\w+)$/.exec(nama);
                    if (cocok && semuaBaris()[cocok[1]]) {
                        const baris = semuaBaris()[cocok[1]];
                        baris.querySelector(`.galat[data-kolom="${cocok[2]}"]`).textContent = pesan;
                        const isian = { jumlah: '.isi-jumlah', total_harga: '.isi-total' }[cocok[2]];
                        if (isian) baris.querySelector(isian).classList.add('is-invalid');
                        return;
                    }
                    // Galat lain (misalnya belum ada bahan sama sekali) tampil di bawah kolom cari.
                    ambil('galat-cari').textContent = pesan;
                    cari.classList.add('is-invalid');
                });
            }

            // Peringatan tanggal belanja sebelum hari ini. Harga rata-rata baru dihitung saat nota disimpan,
            // jadi transaksi penjualan yang sudah tercatat sejak tanggal itu tidak ikut berubah HPP-nya.
            // Format yyyy-mm-dd bisa dibandingkan langsung sebagai teks ("2026-11-17" < "2026-11-18").
            function teksPeringatanTanggal(nilai) {
                if (!nilai || nilai >= hariIni) return '';
                return 'Modal per satuan dihitung saat nota disimpan. Transaksi yang sudah tercatat sejak '
                    + formatTanggal(nilai) + ' tetap memakai modal lama.';
            }
            function perbaruiPeringatanTanggal() {
                const teks = teksPeringatanTanggal(ambil('tanggal').value);
                ambil('peringatan-tanggal').textContent = teks;
                ambil('peringatan-tanggal').classList.toggle('d-none', !teks);
            }

            // ===== Kejadian di baris nota =====
            ambil('tanggal').addEventListener('change', perbaruiPeringatanTanggal);
            ambil('tanggal').addEventListener('input', perbaruiPeringatanTanggal);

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
                perbaruiBaris(isian.closest('.baris-nota'));
                perbaruiTotal();
            });
            wadah.addEventListener('click', (event) => {
                const tombol = event.target.closest('.tombol-hapus-baris');
                if (!tombol) return;
                const baris = tombol.closest('.baris-nota');
                const tetangga = baris.nextElementSibling || baris.previousElementSibling;
                baris.remove();
                perbaruiSemua();
                // Fokus pindah ke baris tetangga (atau kolom cari) supaya pengguna keyboard tidak kehilangan posisi.
                if (tetangga) tetangga.querySelector('.isi-jumlah').focus();
                else fokusTanpaDaftar(cari);
            });

            // ===== Kolom cari bahan (combobox) =====
            let tanpaDaftar = false; // true sesaat: fokus dipindah skrip tanpa membuka daftar

            function fokusTanpaDaftar(isian) {
                tanpaDaftar = true;
                isian.focus();
                tanpaDaftar = false;
            }

            // Menampilkan daftar bahan di bawah kolom, disaring dari kata yang diketik (tidak peka huruf besar/kecil,
            // mencocokkan bagian nama: "ay" -> Ayam Potong, Sayuran). Setiap pilihan menampilkan stok sekarang.
            // Bahan yang sudah ada di nota tampil abu-abu dengan keterangan dan tidak bisa dipilih.
            function bukaDaftar() {
                const kata = cari.value.trim().toLowerCase();
                const sudah = idDiNota();
                daftar.replaceChildren();
                const cocok = daftarBahan.filter((bahan) => bahan.nama.toLowerCase().includes(kata));
                cocok.forEach((bahan) => {
                    const li = document.createElement('li');
                    li.id = 'opsi-bahan-' + bahan.id;
                    li.setAttribute('role', 'option');
                    li.setAttribute('aria-selected', 'false');
                    li.dataset.id = bahan.id;
                    const nama = document.createElement('span');
                    nama.textContent = bahan.nama;
                    const stok = document.createElement('span');
                    stok.className = 'stok-opsi';
                    const diNota = sudah.includes(String(bahan.id));
                    stok.textContent = diNota ? 'sudah di nota' : `stok ${angkaID(bahan.stok)} ${bahan.satuan}`;
                    li.append(nama, stok);
                    // Dibaca dengan jeda yang benar oleh pembaca layar
                    li.setAttribute('aria-label', bahan.nama + ', ' + stok.textContent);
                    if (diNota) li.setAttribute('aria-disabled', 'true');
                    daftar.append(li);
                });
                if (!cocok.length) {
                    const li = document.createElement('li');
                    li.id = 'opsi-bahan-kosong';
                    li.className = 'bahan-tidak-ada';
                    li.setAttribute('role', 'option');
                    li.setAttribute('aria-disabled', 'true');
                    li.textContent = 'Bahan tidak ditemukan';
                    daftar.append(li);
                }
                daftar.hidden = false;
                cari.setAttribute('aria-expanded', 'true');
                cari.removeAttribute('aria-activedescendant');
            }

            function tutupDaftar() {
                daftar.hidden = true;
                cari.setAttribute('aria-expanded', 'false');
                cari.removeAttribute('aria-activedescendant');
            }

            // Menyorot satu pilihan: ditandai visual, diumumkan lewat aria-activedescendant, dan (untuk keyboard)
            // digulir agar terlihat. Sorotan dari gerakan mouse tidak menggulir supaya daftar tidak melompat.
            function sorot(li, gulir = true) {
                daftar.querySelectorAll('.disorot').forEach((e) => e.classList.remove('disorot'));
                li.classList.add('disorot');
                cari.setAttribute('aria-activedescendant', li.id);
                if (gulir) li.scrollIntoView({ block: 'nearest' });
            }

            // Panah bawah (+1) atau atas (-1): pindah ke pilihan yang bisa dipilih berikutnya (yang abu-abu dilewati).
            function geserSorotan(arah) {
                const bisa = [...daftar.querySelectorAll('[role="option"]:not([aria-disabled="true"])')];
                if (!bisa.length) return;
                const posisi = bisa.indexOf(daftar.querySelector('.disorot'));
                const tujuan = posisi === -1 ? (arah > 0 ? 0 : bisa.length - 1) : Math.min(Math.max(posisi + arah, 0), bisa.length - 1);
                sorot(bisa[tujuan]);
            }

            // Memilih bahan: tambah satu baris nota, kosongkan kolom cari, fokus ke Jumlah di baris baru.
            function pilihBahan(id) {
                const baris = tambahBaris({ bahan_baku_id: id });
                cari.value = '';
                tutupDaftar();
                perbaruiSemua();
                tampilkanGalat({});
                if (baris) baris.querySelector('.isi-jumlah').focus();
            }

            cari.addEventListener('focus', () => { if (!tanpaDaftar) bukaDaftar(); });
            cari.addEventListener('click', () => { if (daftar.hidden) bukaDaftar(); });
            cari.addEventListener('input', bukaDaftar);
            cari.addEventListener('blur', tutupDaftar);
            // Keyboard: panah memindah sorotan, Enter memilih, Escape menutup. Tab berjalan seperti biasa.
            cari.addEventListener('keydown', (event) => {
                const terbuka = !daftar.hidden;
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    if (!terbuka) bukaDaftar();
                    geserSorotan(event.key === 'ArrowDown' ? 1 : -1);
                } else if (event.key === 'Enter') {
                    event.preventDefault(); // Enter di kolom ini tidak memicu "Periksa dan Simpan"
                    if (!terbuka) { bukaDaftar(); return; }
                    let li = daftar.querySelector('.disorot');
                    // Tanpa sorotan tetapi hanya satu bahan yang bisa dipilih: Enter langsung memilihnya.
                    const bisa = daftar.querySelectorAll('[role="option"]:not([aria-disabled="true"])');
                    if (!li && bisa.length === 1) li = bisa[0];
                    if (li && li.getAttribute('aria-disabled') !== 'true') pilihBahan(li.dataset.id);
                } else if (event.key === 'Escape') {
                    if (terbuka) { event.preventDefault(); tutupDaftar(); }
                }
            });
            // Mouse/sentuh pada daftar: mousedown dicegah supaya fokus tetap di kolom (daftar tidak tertutup
            // sebelum klik selesai), lalu klik memilih bahan yang tidak abu-abu.
            daftar.addEventListener('mousedown', (event) => event.preventDefault());
            daftar.addEventListener('click', (event) => {
                const li = event.target.closest('[role="option"]');
                if (li && li.getAttribute('aria-disabled') !== 'true' && li.dataset.id) pilihBahan(li.dataset.id);
            });
            daftar.addEventListener('mousemove', (event) => {
                const li = event.target.closest('[role="option"]:not([aria-disabled="true"])');
                if (li && !li.classList.contains('disorot')) sorot(li, false);
            });

            // ===== Rekomendasi belanja =====
            // Tulisan tombol mengikuti keadaan panel (aria-expanded diatur Bootstrap).
            const isiRekomendasi = ambil('isi-rekomendasi');
            isiRekomendasi.addEventListener('shown.bs.collapse', () => { ambil('tombol-ciutkan').textContent = 'Ciutkan'; });
            isiRekomendasi.addEventListener('hidden.bs.collapse', () => { ambil('tombol-ciutkan').textContent = 'Tampilkan'; });

            const status = ambil('status-rekomendasi');
            // "Pakai" satu bahan: tambah ke nota dengan jumlah saran (sudah dibulatkan ke atas oleh server).
            // Total harga dibiarkan kosong untuk diisi dari nota. Bahan yang sudah ada di nota tidak diubah.
            document.querySelectorAll('.tombol-pakai').forEach((tombol) => {
                tombol.addEventListener('click', () => {
                    const bahan = petaBahan.get(tombol.dataset.bahan);
                    const baris = tambahBaris({ bahan_baku_id: tombol.dataset.bahan, jumlah: tombol.dataset.jumlah });
                    perbaruiSemua();
                    if (baris) {
                        status.textContent = `${bahan.nama} ditambahkan ke nota. Isi total harga dari nota.`;
                        baris.querySelector('.isi-total').focus();
                    } else {
                        status.textContent = `${bahan.nama} sudah ada di nota, jumlahnya tidak diubah.`;
                    }
                });
            });
            // "Pakai semua": sama, untuk semua bahan yang disarankan.
            const isianRekomendasi = @json($isianRekomendasi);
            const tombolPakaiSemua = ambil('tombol-pakai-rekomendasi');
            if (tombolPakaiSemua) {
                tombolPakaiSemua.addEventListener('click', () => {
                    const barisBaru = isianRekomendasi.map((r) => tambahBaris({ bahan_baku_id: r.bahan_baku_id, jumlah: r.jumlah })).filter(Boolean);
                    perbaruiSemua();
                    const dilewati = isianRekomendasi.length - barisBaru.length;
                    let pesan = barisBaru.length
                        ? `${barisBaru.length} bahan ditambahkan ke nota. Isi total harga dari nota.`
                        : 'Semua bahan rekomendasi sudah ada di nota.';
                    if (barisBaru.length && dilewati) pesan += ` ${dilewati} bahan sudah ada di nota, jumlahnya tidak diubah.`;
                    status.textContent = pesan;
                    if (barisBaru.length) barisBaru[0].querySelector('.isi-total').focus();
                });
            }

            // ===== Periksa dan Simpan: minta pratinjau ke server, lalu tampilkan pop up ringkasan =====
            const modal = () => bootstrap.Modal.getOrCreateInstance(ambil('modal-ringkasan'));

            ambil('tombol-periksa').addEventListener('click', async () => {
                susunNama();
                // Nota kosong: tidak ada yang bisa diperiksa, jadi permintaan tidak dikirim.
                if (!semuaBaris().length) {
                    tampilkanGalat({ item: ['Pilih minimal satu bahan baku.'] });
                    fokusTanpaDaftar(cari);
                    return;
                }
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
                        if (pertama) fokusTanpaDaftar(pertama);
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
                const peringatanTanggal = teksPeringatanTanggal(ambil('tanggal').value);
                ambil('ringkasan-peringatan-tanggal').textContent = peringatanTanggal;
                ambil('ringkasan-peringatan-tanggal').classList.toggle('d-none', !peringatanTanggal);
                const isi = ambil('ringkasan-isi');
                isi.replaceChildren();
                let jumlahPeringatan = 0;
                hasil.baris.forEach((b) => {
                    const tr = document.createElement('tr');
                    if (b.peringatan) { tr.className = 'baris-peringatan'; jumlahPeringatan++; }
                    const sel = (teks, kelas) => {
                        const td = document.createElement('td');
                        td.textContent = teks;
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
                        sel(b.jumlah, 'text-end'),
                        sel(b.total_harga, 'text-end'),
                        sel(b.harga_per_satuan, 'text-end'),
                        // Modal per satuan sebelum dan sesudah belanja ini, masing-masing dengan satuan bahan.
                        sel(`${b.rata_lama} / ${b.satuan}`, 'text-end'),
                        sel(`${b.rata_baru} / ${b.satuan}`, 'text-end'));
                    isi.append(tr);
                });
                ambil('ringkasan-total').textContent = hasil.total;
                const kotak = ambil('ringkasan-peringatan');
                kotak.textContent = jumlahPeringatan ? `${jumlahPeringatan} baris punya harga yang jauh berbeda dari pembelian terakhir (ditandai kuning). Periksa sebelum menyimpan.` : '';
                kotak.classList.toggle('d-none', !jumlahPeringatan);
            }

            let sedangMenyimpan = false;

            // Pop up terbuka: jika ada baris bertanda harga tidak wajar, fokus awal di tombol Kembali,
            // supaya Enter yang tidak sengaja ditekan tidak langsung menyimpan harga yang mungkin salah ketik.
            ambil('modal-ringkasan').addEventListener('shown.bs.modal', () => {
                if (ambil('ringkasan-isi').querySelector('.baris-peringatan')) ambil('tombol-kembali-ringkasan').focus();
            });
            // Pop up ditutup (Kembali, X, atau Escape): fokus kembali ke tombol Periksa dan Simpan.
            ambil('modal-ringkasan').addEventListener('hidden.bs.modal', () => {
                if (!sedangMenyimpan) ambil('tombol-periksa').focus();
            });

            // Enter di kolom isian tidak langsung menyimpan (yang akan melewati ringkasan),
            // tetapi sama dengan menekan "Periksa dan Simpan". Enter di kolom cari bahan hanya memilih bahan.
            form.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' && event.target.matches('input, select')) {
                    event.preventDefault();
                    if (event.target === cari) return;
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
            // Baris awal: isian sebelumnya (validasi gagal) atau bahan dari tautan ?bahan_baku_id= di halaman Bahan Baku.
            barisAwal.forEach((data) => tambahBaris(data));
            perbaruiSemua();
            tampilkanGalat(galatServer);
            perbaruiPeringatanTanggal(); // tanggal lama yang terbawa setelah validasi gagal
        })();
    </script>
@endsection
