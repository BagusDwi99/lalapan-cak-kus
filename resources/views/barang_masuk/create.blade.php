@extends('layouts.app')

@section('judul', 'Tambah Barang Masuk')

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

        /* Kolom pencarian bahan (combobox): daftar bahan melayang tepat di bawah kolom.
           Bayangan dipakai karena daftar ini elemen melayang (lihat DESIGN.md). */
        .kotak-cari-bahan { position: relative; }
        .daftar-bahan {
            position: absolute; top: calc(100% + 4px); left: 0; right: 0; z-index: 1000;
            max-height: 264px; overflow-y: auto; margin: 0; padding: 4px 0; list-style: none;
            background: #fff; border: 1px solid var(--card-border); border-radius: var(--bs-border-radius);
            box-shadow: 0 8px 20px rgba(21, 34, 53, .12);
        }
        /* Setiap pilihan minimal 44px supaya mudah disentuh di HP */
        .daftar-bahan [role="option"] {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            min-height: 44px; padding: 8px 12px; cursor: pointer;
        }
        /* Sorotan keyboard/mouse: latar biru tipis dan garis kiri, bukan warna teks saja */
        .daftar-bahan [role="option"].disorot { background: var(--primary-tipis); box-shadow: inset 3px 0 0 var(--primary); }
        .daftar-bahan [role="option"][aria-selected="true"] { font-weight: 600; }
        /* Bahan yang sudah dipakai di baris lain: abu-abu, tidak bisa dipilih, disertai keterangan teks */
        .daftar-bahan [role="option"][aria-disabled="true"] { color: var(--teks-muted); cursor: not-allowed; }
        .daftar-bahan .keterangan-opsi { font-size: 12px; font-weight: 400; }
        .daftar-bahan .bahan-tidak-ada { cursor: default; }

        /* Di bawah 992px setiap baris menjadi kartu bertumpuk dengan label terlihat */
        @media (max-width: 991.98px) {
            .kepala-baris { display: none; }
            .baris-belanja { grid-template-columns: minmax(0, 1fr); padding: 16px; }
            .label-baris { position: static; width: auto; height: auto; overflow: visible; clip: auto; display: block; margin-bottom: 4px; font-size: 13px; color: var(--teks-muted); }
            .harga-satuan { padding-top: 0; }
            .tombol-hapus-baris { min-height: 44px; }
        }
        /* Panel rekomendasi belanja */
        .tombol-ciutkan { padding: 4px 0; text-decoration: none; }
        .tombol-ciutkan:hover { text-decoration: underline; }
        .teks-metode { font-size: 12px; color: var(--teks-muted); }
        /* Tepi kiri dan kanan tabel sejajar dengan teks kartu (20px) */
        .tabel-rekomendasi :is(th, td):first-child { padding-left: 20px; }
        .tabel-rekomendasi :is(th, td):last-child { padding-right: 20px; }
        /* Tabel rekomendasi bertumpuk di layar HP (4 kolom tidak muat di 375px) */
        @media (max-width: 575.98px) {
            .tabel-rekomendasi thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
            .tabel-rekomendasi, .tabel-rekomendasi tbody, .tabel-rekomendasi tr { display: block; }
            .tabel-rekomendasi tr { padding: 8px 0; border-bottom: 1px solid var(--card-border); }
            .tabel-rekomendasi td { display: flex; justify-content: space-between; gap: 12px; border: 0 !important; padding: 2px 16px !important; text-align: right !important; }
            .tabel-rekomendasi td::before { content: attr(data-label); color: var(--teks-muted); text-align: left; }
            .tabel-rekomendasi td:first-child, .tabel-rekomendasi td.sel-kurang { display: block; text-align: left !important; }
            .tabel-rekomendasi td:first-child { font-weight: 600; }
            .tabel-rekomendasi td:first-child::before, .tabel-rekomendasi td.sel-kurang::before { content: none; }
        }

        /* Tabel ringkasan di modal (6 kolom): angka tidak dipotong ke baris baru; jika lebih lebar dari layar,
           tabel digeser ke samping di dalam .table-responsive. Kolom nama boleh turun baris (catatan peringatan). */
        .tabel-ringkasan :is(th, td):not(:first-child) { white-space: nowrap; }
        .tabel-ringkasan td:first-child { min-width: 150px; }
    </style>

    <x-kepala-halaman judul="Tambah Barang Masuk" keterangan="Satu kali belanja, semua bahan sekaligus. Isi jumlah dan harga total sesuai nota." />

    {{-- Pesan galat umum: dari server (setelah dikirim) atau dari pratinjau --}}
    <div id="galat-umum" class="alert alert-danger {{ $errors->any() ? '' : 'd-none' }}" role="alert">
        Belum tersimpan. Periksa kembali isian yang ditandai merah.
    </div>

    {{-- Panel rekomendasi belanja. Angkanya dari PrediksiService (sama dengan halaman Prediksi);
         Blade hanya menampilkan. Ikut tampil lagi jika formulir gagal divalidasi, karena halaman ini dimuat ulang. --}}
    @php
        // Angka gaya Indonesia, maksimal 2 angka desimal, sama dengan halaman Prediksi: 2.7 -> "2,7".
        $angka = fn ($nilai) => Number::format((float) $nilai, maxPrecision: 2, locale: 'id');
        $namaHari = ($rekomendasi['targetBesok'] ?? false) ? 'besok' : 'hari ini';
    @endphp
    <section class="card jarak-bagian" aria-labelledby="judul-rekomendasi">
        <div class="card-header d-flex justify-content-between align-items-center gap-2">
            <h2 class="fs-6 fw-semibold mb-0" id="judul-rekomendasi">Rekomendasi belanja {{ $namaHari }}</h2>
            <button type="button" class="btn btn-link btn-sm tombol-ciutkan" id="tombol-ciutkan"
                    data-bs-toggle="collapse" data-bs-target="#isi-rekomendasi" aria-expanded="true" aria-controls="isi-rekomendasi">Ciutkan</button>
        </div>
        <div class="collapse show" id="isi-rekomendasi">
            @if ($rekomendasi === null)
                {{-- Galat: apa yang gagal dan apa yang harus dilakukan --}}
                <div class="card-body">
                    <div class="alert alert-danger mb-0" role="alert">
                        Rekomendasi belanja gagal dihitung. Formulir di bawah tetap bisa dipakai.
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

                    // Kalimat ringkasan di bawah tabel, dari data rekomendasi (bukan angka tetap).
                    // Pembagi = bahan yang sudah punya prediksi; bahan yang datanya kurang disebut terpisah,
                    // supaya kalimat "stoknya masih cukup" tidak berlaku untuk bahan yang belum bisa diprediksi.
                    $jumlahPerluDibeli = collect($rekomendasi['baris'])->where('cukup', true)->count();
                    $namaBelumPrediksi = collect($rekomendasi['baris'])->where('cukup', false)->map(fn ($baris) => $baris['bahan']->nama);
                    $jumlahPunyaPrediksi = $rekomendasi['jumlahBahan'] - $namaBelumPrediksi->count();
                @endphp

                @if (! empty($rekomendasi['baris']))
                    <table class="table align-middle mb-0 tabel-rekomendasi">
                        <caption class="visually-hidden">Bahan yang disarankan dibeli {{ $namaHari }}</caption>
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Bahan</th>
                                <th scope="col" class="text-end">Perkiraan Kebutuhan</th>
                                <th scope="col" class="text-end">Stok Sekarang</th>
                                <th scope="col" class="text-end">Disarankan Beli</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rekomendasi['baris'] as $baris)
                                @php $satuan = $baris['bahan']->satuan; @endphp
                                <tr>
                                    <td>{{ $baris['bahan']->nama }}</td>
                                    @if ($baris['cukup'])
                                        <td class="text-end" data-label="Perkiraan kebutuhan">
                                            <span>{{ $angka($baris['prediksi']) }} {{ $satuan }} <span class="teks-metode">({{ $baris['metode'] }})</span></span>
                                        </td>
                                        <td class="text-end" data-label="Stok sekarang">{{ $angka($baris['stok']) }} {{ $satuan }}</td>
                                        <td class="text-end fw-semibold" data-label="Disarankan beli">{{ $angka($baris['rekomendasi']) }} {{ $satuan }}</td>
                                    @else
                                        {{-- Tanpa angka sama sekali --}}
                                        <td colspan="3" class="text-end sel-kurang" style="color: var(--teks-muted);">Data belum cukup</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                <div class="card-body">
                    {{-- Ringkasan rekomendasi --}}
                    <div class="ringkasan-rekomendasi mb-3" id="ringkasan-rekomendasi">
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
                        <p class="small mb-3" style="color: var(--teks-muted);">
                            Jumlah disarankan beli dibulatkan ke atas (kg dan liter satu angka desimal, satuan lain bilangan bulat). Pakai sebagai isian mengisi daftar belanja dengan jumlah itu.
                            Total harga tetap diisi dari nota.
                        </p>
                        <button type="button" class="btn btn-saring" id="tombol-pakai-rekomendasi">Pakai sebagai isian</button>
                        <div class="small mt-2" id="status-rekomendasi" role="status" aria-live="polite"></div>
                    @endif
                </div>
            @endif
        </div>
    </section>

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
                {{-- Muncul jika tanggal belanja sebelum hari ini (diatur JavaScript di bawah). Tidak memblokir. --}}
                <div class="alert alert-warning small mt-3 mb-0 d-none" id="peringatan-tanggal" role="status"></div>
            </div>
        </div>

        <div class="card jarak-bagian">
            <div class="card-header fw-semibold">Daftar belanja</div>
            <div class="kepala-baris" aria-hidden="true">
                <span>Bahan baku</span><span>Jumlah</span><span>Total harga</span><span>Harga beli / satuan</span><span></span>
            </div>

            {{-- Baris belanja dibuat JavaScript dari templat di bawah --}}
            <div id="daftar-baris"></div>

            {{-- Tidak ada tombol "Tambah baris": baris kosong baru muncul otomatis setelah bahan dipilih --}}
            <div class="card-body d-flex justify-content-end">
                <div class="text-end">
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
                {{-- Kolom pencarian (pola ARIA combobox). Yang terlihat dan bisa diketik hanya kolom ini. --}}
                <div class="kotak-cari-bahan">
                    <input type="text" class="form-control cari-bahan" role="combobox" aria-autocomplete="list"
                           aria-expanded="false" autocomplete="off" spellcheck="false" placeholder="Ketik nama bahan">
                    <ul class="daftar-bahan" role="listbox" aria-label="Daftar bahan baku" hidden></ul>
                </div>
                {{-- Penyimpan nilai yang dikirim ke server (item[i][bahan_baku_id]). Disembunyikan:
                     tidak terlihat, tidak bisa difokus dengan Tab, dan tidak dibaca pembaca layar,
                     karena yang dipakai pengguna adalah kolom pencarian di atas. --}}
                <select class="pilih-bahan visually-hidden" tabindex="-1" aria-hidden="true"></select>
                <div class="info-bahan small"></div>
                <div class="invalid-feedback d-block galat" data-kolom="bahan_baku_id"></div>
            </div>
            <div class="kol-jumlah">
                <label class="label-baris">Jumlah</label>
                <div class="input-group">
                    <input type="text" class="form-control isi-jumlah" inputmode="decimal" autocomplete="off" placeholder="contoh: 1,5">
                    {{-- Kosong sampai bahan dipilih; diisi satuan bahan oleh JavaScript --}}
                    <span class="input-group-text satuan-baris"></span>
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
                <span class="label-baris">Harga beli / satuan</span>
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
                    <div class="alert alert-warning small d-none" id="ringkasan-peringatan-tanggal"></div>
                    {{-- 6 kolom: di layar HP tabel digeser ke samping di dalam pembungkus ini, halaman tidak ikut melebar --}}
                    <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle tabel-ringkasan mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Bahan</th>
                                <th scope="col" class="text-end">Jumlah</th>
                                <th scope="col" class="text-end">Total</th>
                                <th scope="col" class="text-end">Harga beli / satuan</th>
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
                    <div class="alert alert-warning d-none" id="ringkasan-peringatan"></div>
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
            const semuaBaris = () => [...wadah.querySelectorAll('.baris-belanja')];
            let nomorBaris = 0; // untuk id unik setiap baris (tidak dipakai ulang)

            // Baris "kosong" = bahan, jumlah, dan total harga semuanya belum diisi.
            // Selalu ada tepat satu baris kosong di akhir daftar; baris kosong tidak ikut dikirim.
            const kosong = (b) => !b.querySelector('.pilih-bahan').value
                && !b.querySelector('.isi-jumlah').value.trim() && !b.querySelector('.isi-total').value;
            const barisBerisi = () => semuaBaris().filter((b) => !kosong(b));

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

                // id unik + label yang terhubung ke isiannya. Label "Bahan baku" menunjuk kolom pencarian.
                [['.cari-bahan', '.kol-bahan label', 'bahan'], ['.isi-jumlah', '.kol-jumlah label', 'jumlah'], ['.isi-total', '.kol-total label', 'total']]
                    .forEach(([isian, label, awalan]) => {
                        baris.querySelector(isian).id = awalan + '-' + no;
                        baris.querySelector(label).htmlFor = awalan + '-' + no;
                    });

                // Hubungan ARIA kolom pencarian: daftar yang dikendalikannya dan pesan galatnya.
                const cari = baris.querySelector('.cari-bahan');
                baris.querySelector('.daftar-bahan').id = 'daftar-bahan-' + no;
                cari.setAttribute('aria-controls', 'daftar-bahan-' + no);
                baris.querySelector('.galat[data-kolom="bahan_baku_id"]').id = 'galat-bahan-' + no;
                cari.setAttribute('aria-describedby', 'galat-bahan-' + no);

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
                // Kolom pencarian menampilkan nama bahan terpilih (misalnya setelah "Pakai sebagai isian"),
                // kecuali sedang diketik pengguna supaya ketikannya tidak tertimpa.
                const cari = baris.querySelector('.cari-bahan');
                if (cari !== document.activeElement) cari.value = bahan ? bahan.nama : '';
                // Belum memilih bahan: kotak satuan dibiarkan kosong.
                const satuan = bahan ? bahan.satuan : '';
                baris.querySelector('.satuan-baris').textContent = satuan;
                baris.querySelector('.bantuan-satuan').textContent = bahan ? `Dalam ${satuan}, sesuai satuan resep (bukan berat timbangan)` : '';
                baris.querySelector('.info-bahan').textContent = bahan
                    ? `Stok sekarang ${angkaID(bahan.stok)} ${satuan}, ` + (bahan.harga_terakhir !== null
                        ? `beli terakhir ${formatRupiah(bahan.harga_terakhir)} / ${satuan}`
                        : 'belum pernah dibeli')
                    : '';

                // Harga per satuan = total / jumlah (hanya tampilan; server menghitung ulang saat menyimpan).
                const jumlah = bacaJumlah(baris.querySelector('.isi-jumlah').value);
                const total = bacaTotal(baris.querySelector('.isi-total').value);
                const harga = jumlah > 0 && total > 0 ? total / jumlah : null;
                baris.querySelector('.harga-satuan').textContent = harga !== null ? formatRupiah(harga) + (bahan ? ` / ${satuan}` : '') : '-';

                // Peringatan (tidak memblokir) jika jauh dari harga beli terakhir: di atas 1,5x atau di bawah 0,5x.
                const peringatan = baris.querySelector('.peringatan-harga');
                const terakhir = bahan ? bahan.harga_terakhir : null;
                const jauh = harga !== null && terakhir && (harga > terakhir * batas.atas || harga < terakhir * batas.bawah);
                peringatan.textContent = jauh
                    ? `Harga per ${satuan} jauh berbeda dari pembelian terakhir (${formatRupiah(terakhir)}). Periksa jumlah dan total.`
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

            // Menjaga tepat satu baris kosong di akhir daftar:
            // 1. baris kosong lain dibuang, kecuali baris yang sedang dipakai (fokus ada di dalamnya);
            // 2. jika baris terakhir sudah berisi, tambahkan satu baris kosong baru (fokus tidak dipindah).
            function pastikanBarisKosong() {
                const fokus = document.activeElement;
                semuaBaris().forEach((b, i, semua) => {
                    if (i < semua.length - 1 && kosong(b) && !b.contains(fokus)) b.remove();
                });
                const terakhir = semuaBaris().at(-1);
                if (!terakhir || !kosong(terakhir)) tambahBaris();
            }

            function perbaruiSemua() {
                pastikanBarisKosong();
                semuaBaris().forEach(perbaruiBaris);
                kunciPilihan();
                perbaruiTotal();
                // Nama isian selalu disusun ulang setiap baris bertambah atau berkurang.
                susunNama();
                // Baris kosong tidak bisa dihapus (itu tempat mengisi bahan berikutnya).
                semuaBaris().forEach((b) => {
                    const tombol = b.querySelector('.tombol-hapus-baris');
                    tombol.disabled = kosong(b);
                    tombol.setAttribute('aria-label', 'Hapus baris ' + (b.querySelector('.pilih-bahan').selectedOptions[0].value ? b.querySelector('.pilih-bahan').selectedOptions[0].text : 'kosong'));
                });
            }

            // Nama isian disusun ulang sebelum dikirim. Hanya baris berisi yang diberi nama
            // (item[0], item[1], ... dihitung dari baris berisi saja), jadi baris kosong tidak ikut terkirim,
            // baik saat pratinjau maupun saat "Ya, Simpan Semua".
            function susunNama() {
                const isian = ['.pilih-bahan', '.isi-jumlah', '.isi-total'];
                semuaBaris().forEach((baris) => isian.forEach((sel) => baris.querySelector(sel).removeAttribute('name')));
                barisBerisi().forEach((baris, i) => {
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
                    // item.i = baris BERISI ke-i (baris kosong tidak dikirim, jadi tidak ikut dihitung).
                    const cocok = /^item\.(\d+)\.(\w+)$/.exec(nama);
                    if (cocok && barisBerisi()[cocok[1]]) {
                        const baris = barisBerisi()[cocok[1]];
                        baris.querySelector(`.galat[data-kolom="${cocok[2]}"]`).textContent = pesan;
                        // Galat bahan ditandai pada kolom pencarian (select penyimpan nilai tersembunyi).
                        const isian = { bahan_baku_id: '.cari-bahan', jumlah: '.isi-jumlah', total_harga: '.isi-total' }[cocok[2]];
                        if (isian) baris.querySelector(isian).classList.add('is-invalid');
                        return;
                    }
                    // Galat lain (misalnya belum ada baris sama sekali) tampil di kotak atas.
                    ambil('galat-umum').textContent = pesan;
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

            // ===== Kejadian =====
            ambil('tanggal').addEventListener('change', perbaruiPeringatanTanggal);
            ambil('tanggal').addEventListener('input', perbaruiPeringatanTanggal);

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
                const baris = isian.closest('.baris-belanja');
                perbaruiBaris(baris);
                perbaruiTotal();
                // Baris kosong terakhir mulai diisi (jumlah atau total lebih dulu): siapkan baris kosong baru.
                if (baris === semuaBaris().at(-1) && !kosong(baris)) perbaruiSemua();
            });
            wadah.addEventListener('click', (event) => {
                const tombol = event.target.closest('.tombol-hapus-baris');
                if (!tombol) return;
                const baris = tombol.closest('.baris-belanja');
                const tetangga = baris.previousElementSibling || baris.nextElementSibling;
                baris.remove();
                perbaruiSemua();
                // Fokus pindah ke baris tetangga supaya pengguna keyboard tidak kehilangan posisi.
                if (tetangga && tetangga.isConnected) fokusTanpaDaftar(tetangga.querySelector('.cari-bahan'));
            });

            // ===== Kolom pencarian bahan (combobox) =====
            // Kolom pencarian hanya mengisi <select class="pilih-bahan"> yang tersembunyi lalu memicu 'change',
            // sehingga kunciPilihan(), perbaruiBaris(), susunNama(), dan tampilkanGalat() bekerja seperti biasa.
            const bagian = (baris) => ({
                cari: baris.querySelector('.cari-bahan'),
                daftar: baris.querySelector('.daftar-bahan'),
                pilih: baris.querySelector('.pilih-bahan'),
            });
            let tanpaDaftar = false; // true sesaat: fokus dipindah skrip (galat, hapus baris) tanpa membuka daftar

            // Memfokuskan sebuah isian tanpa membuka daftar bahan (dipakai saat menunjuk galat atau setelah hapus baris).
            function fokusTanpaDaftar(isian) {
                tanpaDaftar = true;
                isian.focus();
                tanpaDaftar = false;
            }

            // Menampilkan daftar bahan di bawah kolom. Penyaringan tidak peka huruf besar/kecil dan
            // mencocokkan bagian nama ("ay" -> Ayam Potong, Sayuran). Kolom kosong, atau kolom yang masih
            // berisi nama bahan terpilih, menampilkan semua bahan.
            // sorotTerpilih: bahan yang sedang terpilih langsung disorot (saat daftar dibuka, bukan saat mengetik).
            function bukaDaftar(baris, sorotTerpilih) {
                const { cari, daftar, pilih } = bagian(baris);
                const terpilih = petaBahan.get(pilih.value);
                const kata = terpilih && cari.value === terpilih.nama ? '' : cari.value.trim().toLowerCase();

                daftar.replaceChildren();
                // Opsi diambil dari select, jadi bahan yang dikunci kunciPilihan() ikut tampil sebagai disabled.
                const cocok = [...pilih.options].filter((opsi) => opsi.value && opsi.text.toLowerCase().includes(kata));
                cocok.forEach((opsi) => {
                    const li = document.createElement('li');
                    li.id = daftar.id + '-' + opsi.value;
                    li.setAttribute('role', 'option');
                    li.dataset.id = opsi.value;
                    li.setAttribute('aria-selected', opsi.value === pilih.value ? 'true' : 'false');
                    li.append(opsi.text);
                    if (opsi.disabled) {
                        // Sudah dipakai di baris lain: tampil abu-abu dengan keterangan, tidak bisa dipilih.
                        li.setAttribute('aria-disabled', 'true');
                        li.setAttribute('aria-label', opsi.text + ', sudah di daftar'); // dibaca dengan jeda yang benar
                        const ket = document.createElement('span');
                        ket.className = 'keterangan-opsi';
                        ket.textContent = 'sudah di daftar';
                        li.append(ket);
                    }
                    daftar.append(li);
                });
                if (!cocok.length) {
                    const li = document.createElement('li');
                    li.id = daftar.id + '-kosong';
                    li.className = 'bahan-tidak-ada';
                    li.setAttribute('role', 'option');
                    li.setAttribute('aria-disabled', 'true');
                    li.textContent = 'Bahan tidak ditemukan';
                    daftar.append(li);
                }

                daftar.hidden = false;
                cari.setAttribute('aria-expanded', 'true');
                cari.removeAttribute('aria-activedescendant');
                const liTerpilih = sorotTerpilih ? daftar.querySelector('[aria-selected="true"]') : null;
                if (liTerpilih) sorot(baris, liTerpilih);
            }

            function tutupDaftar(baris) {
                const { cari, daftar } = bagian(baris);
                daftar.hidden = true;
                cari.setAttribute('aria-expanded', 'false');
                cari.removeAttribute('aria-activedescendant');
            }

            // Menyorot satu pilihan: ditandai visual, diumumkan lewat aria-activedescendant, dan (untuk keyboard)
            // digulir agar terlihat. Sorotan dari gerakan mouse tidak menggulir supaya daftar tidak melompat.
            function sorot(baris, li, gulir = true) {
                const { cari, daftar } = bagian(baris);
                daftar.querySelectorAll('.disorot').forEach((e) => e.classList.remove('disorot'));
                li.classList.add('disorot');
                cari.setAttribute('aria-activedescendant', li.id);
                if (gulir) li.scrollIntoView({ block: 'nearest' });
            }

            // Panah bawah (+1) atau atas (-1): pindah ke pilihan yang bisa dipilih berikutnya (yang abu-abu dilewati).
            function geserSorotan(baris, arah) {
                const { daftar } = bagian(baris);
                const bisa = [...daftar.querySelectorAll('[role="option"]:not([aria-disabled="true"])')];
                if (!bisa.length) return;
                const posisi = bisa.indexOf(daftar.querySelector('.disorot'));
                const tujuan = posisi === -1
                    ? (arah > 0 ? 0 : bisa.length - 1)
                    : Math.min(Math.max(posisi + arah, 0), bisa.length - 1);
                sorot(baris, bisa[tujuan]);
            }

            // Memilih bahan: isi select, tampilkan namanya, tutup daftar, lalu picu 'change' pada select.
            // pindahFokus: fokus ke kolom Jumlah di baris yang sama (setelah klik atau Enter).
            function pilihBahan(baris, id, pindahFokus) {
                const { cari, pilih } = bagian(baris);
                pilih.value = id;
                cari.value = petaBahan.get(id).nama;
                tutupDaftar(baris);
                pilih.dispatchEvent(new Event('change', { bubbles: true }));
                if (pindahFokus) baris.querySelector('.isi-jumlah').focus();
            }

            // Kolom ditinggalkan: teks yang sama persis dengan nama bahan (yang belum dipakai) dianggap memilih
            // bahan itu; selain itu tampilan dikembalikan ke bahan terpilih, atau kosong jika belum ada.
            function selesaiMencari(baris) {
                const { cari, pilih } = bagian(baris);
                const teks = cari.value.trim().toLowerCase();
                const sama = [...pilih.options].find((opsi) => opsi.value && !opsi.disabled && opsi.text.toLowerCase() === teks);
                tutupDaftar(baris);
                if (sama && sama.value !== pilih.value) {
                    pilihBahan(baris, sama.value, false);
                    return;
                }
                const terpilih = petaBahan.get(pilih.value);
                cari.value = terpilih ? terpilih.nama : '';
            }

            const barisCari = (event) => event.target.classList && event.target.classList.contains('cari-bahan')
                ? event.target.closest('.baris-belanja') : null;

            // Difokus (Tab atau klik): daftar muncul. Diklik saat sudah fokus tetapi daftar tertutup: muncul lagi.
            wadah.addEventListener('focusin', (event) => {
                const baris = barisCari(event);
                if (baris && !tanpaDaftar) bukaDaftar(baris, true);
            });
            wadah.addEventListener('click', (event) => {
                const baris = barisCari(event);
                if (baris && bagian(baris).daftar.hidden) bukaDaftar(baris, true);
            });
            // Diketik: daftar disaring.
            wadah.addEventListener('input', (event) => {
                const baris = barisCari(event);
                if (baris) bukaDaftar(baris, false);
            });
            // Ditinggalkan (Tab, klik di luar): daftar tertutup dan teks dirapikan.
            wadah.addEventListener('focusout', (event) => {
                const baris = barisCari(event);
                if (baris) selesaiMencari(baris);
            });

            // Keyboard: panah memindah sorotan, Enter memilih, Escape menutup. Tab berjalan seperti biasa.
            wadah.addEventListener('keydown', (event) => {
                const baris = barisCari(event);
                if (!baris) return;
                const { daftar } = bagian(baris);
                const terbuka = !daftar.hidden;

                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    if (!terbuka) bukaDaftar(baris, true);
                    geserSorotan(baris, event.key === 'ArrowDown' ? 1 : -1);
                } else if (event.key === 'Enter') {
                    event.preventDefault(); // Enter di kolom ini tidak memicu "Periksa dan Simpan"
                    if (!terbuka) { bukaDaftar(baris, true); return; }
                    let li = daftar.querySelector('.disorot');
                    // Tanpa sorotan tetapi hanya satu bahan yang bisa dipilih: Enter langsung memilihnya.
                    const bisa = daftar.querySelectorAll('[role="option"]:not([aria-disabled="true"])');
                    if (!li && bisa.length === 1) li = bisa[0];
                    if (li && li.getAttribute('aria-disabled') !== 'true') pilihBahan(baris, li.dataset.id, true);
                } else if (event.key === 'Escape') {
                    if (terbuka) event.preventDefault();
                    selesaiMencari(baris);
                } else if (event.key === 'Tab') {
                    tutupDaftar(baris);
                }
            });

            // Mouse/sentuh pada daftar: mousedown dicegah supaya fokus tetap di kolom (daftar tidak tertutup
            // sebelum klik selesai), lalu klik memilih bahan yang tidak abu-abu.
            wadah.addEventListener('mousedown', (event) => {
                if (event.target.closest('.daftar-bahan')) event.preventDefault();
            });
            wadah.addEventListener('click', (event) => {
                const li = event.target.closest('.daftar-bahan [role="option"]');
                if (!li || li.getAttribute('aria-disabled') === 'true' || !li.dataset.id) return;
                pilihBahan(li.closest('.baris-belanja'), li.dataset.id, true);
            });
            // Mouse di atas pilihan ikut memindah sorotan, supaya sorotan dan penunjuk tidak berbeda.
            wadah.addEventListener('mousemove', (event) => {
                const li = event.target.closest('.daftar-bahan [role="option"]:not([aria-disabled="true"])');
                if (li && !li.classList.contains('disorot')) sorot(li.closest('.baris-belanja'), li, false);
            });

            // ===== Panel rekomendasi belanja =====
            // Tulisan tombol mengikuti keadaan panel (aria-expanded diatur Bootstrap).
            const isiRekomendasi = ambil('isi-rekomendasi');
            isiRekomendasi.addEventListener('shown.bs.collapse', () => { ambil('tombol-ciutkan').textContent = 'Ciutkan'; });
            isiRekomendasi.addEventListener('hidden.bs.collapse', () => { ambil('tombol-ciutkan').textContent = 'Tampilkan'; });

            // "Pakai sebagai isian": menambah satu baris per bahan yang disarankan, berisi bahan dan jumlahnya
            // (sudah dibulatkan ke atas 1 desimal oleh server). Total harga dibiarkan kosong untuk diisi dari nota.
            // Baris yang masih kosong sama sekali diganti; baris yang sudah berisi bahan itu tidak diubah.
            const isianRekomendasi = @json($isianRekomendasi);
            const tombolPakai = ambil('tombol-pakai-rekomendasi');
            if (tombolPakai) {
                tombolPakai.addEventListener('click', () => {
                    semuaBaris().filter(kosong).forEach((b) => b.remove());

                    const sudahAda = semuaBaris().map((b) => b.querySelector('.pilih-bahan').value);
                    const barisBaru = isianRekomendasi
                        .filter((r) => !sudahAda.includes(String(r.bahan_baku_id)))
                        .map((r) => tambahBaris({ bahan_baku_id: r.bahan_baku_id, jumlah: r.jumlah }));
                    perbaruiSemua(); // menambahkan satu baris kosong di akhir

                    const dilewati = isianRekomendasi.length - barisBaru.length;
                    let pesan = barisBaru.length
                        ? `${barisBaru.length} bahan ditambahkan ke daftar belanja. Isi total harga dari nota.`
                        : 'Semua bahan rekomendasi sudah ada di daftar belanja.';
                    if (barisBaru.length && dilewati) pesan += ` ${dilewati} bahan sudah ada di daftar, jumlahnya tidak diubah.`;
                    ambil('status-rekomendasi').textContent = pesan;

                    // Fokus ke kolom total harga baris baru pertama, karena itu yang perlu diisi berikutnya.
                    if (barisBaru.length) barisBaru[0].querySelector('.isi-total').focus();
                });
            }

            // ===== Periksa dan Simpan: minta pratinjau ke server, lalu tampilkan modal ringkasan =====
            const modal = () => bootstrap.Modal.getOrCreateInstance(ambil('modal-ringkasan'));

            ambil('tombol-periksa').addEventListener('click', async () => {
                susunNama();
                // Semua baris kosong: tidak ada yang bisa diperiksa, jadi permintaan tidak dikirim.
                if (!barisBerisi().length) {
                    tampilkanGalat({});
                    const pertama = semuaBaris()[0];
                    pertama.querySelector('.galat[data-kolom="bahan_baku_id"]').textContent = 'Pilih minimal satu bahan baku.';
                    pertama.querySelector('.cari-bahan').classList.add('is-invalid');
                    ambil('galat-umum').textContent = 'Belum tersimpan. Periksa kembali isian yang ditandai merah.';
                    ambil('galat-umum').classList.remove('d-none');
                    fokusTanpaDaftar(pertama.querySelector('.cari-bahan'));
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
                        if (pertama) fokusTanpaDaftar(pertama); // tanpa membuka daftar bahan yang menutupi pesan galat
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
                        sel(b.harga_per_satuan, 'Harga beli / satuan', 'text-end'),
                        // Modal per satuan sebelum dan sesudah belanja ini, masing-masing dengan satuan bahan.
                        sel(`${b.rata_lama} / ${b.satuan}`, 'Modal lama', 'text-end'),
                        sel(`${b.rata_baru} / ${b.satuan}`, 'Modal baru', 'text-end'));
                    isi.append(tr);
                });
                ambil('ringkasan-total').textContent = hasil.total;
                const kotak = ambil('ringkasan-peringatan');
                kotak.textContent = jumlahPeringatan ? `${jumlahPeringatan} baris punya harga yang jauh berbeda dari pembelian terakhir (ditandai kuning). Periksa sebelum menyimpan.` : '';
                kotak.classList.toggle('d-none', !jumlahPeringatan);
            }

            // Modal ditutup (Kembali, X, atau Escape): fokus kembali ke tombol Periksa dan Simpan.
            let sedangMenyimpan = false;

            // Modal terbuka: jika ada baris bertanda harga tidak wajar, fokus awal di tombol Kembali,
            // supaya Enter yang tidak sengaja ditekan tidak langsung menyimpan harga yang mungkin salah ketik.
            ambil('modal-ringkasan').addEventListener('shown.bs.modal', () => {
                if (ambil('ringkasan-isi').querySelector('.baris-peringatan')) ambil('tombol-kembali-ringkasan').focus();
            });

            ambil('modal-ringkasan').addEventListener('hidden.bs.modal', () => {
                if (!sedangMenyimpan) ambil('tombol-periksa').focus();
            });

            // Enter di kolom isian tidak langsung menyimpan (yang akan melewati ringkasan),
            // tetapi sama dengan menekan "Periksa dan Simpan".
            // Enter di kolom pencarian bahan hanya memilih bahan (ditangani kolom itu sendiri), tidak membuka ringkasan.
            form.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' && event.target.matches('input, select')) {
                    event.preventDefault();
                    if (event.target.classList.contains('cari-bahan')) return;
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
            perbaruiPeringatanTanggal(); // tanggal lama yang terbawa setelah validasi gagal
        })();
    </script>
@endsection
