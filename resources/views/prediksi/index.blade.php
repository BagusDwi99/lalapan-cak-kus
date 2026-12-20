@extends('layouts.app')

@section('judul', 'Prediksi Kebutuhan Stok')

@section('konten')
    @php
        // Format angka gaya Indonesia (hanya tampilan, bukan rumus).
        // angka: maksimal 2 angka di belakang koma, contoh 33,92 atau 37.
        // persen: tepat 2 angka di belakang koma, contoh 9,37%. Nilai kosong tampil sebagai tanda pisah.
        $angka = fn ($nilai) => Number::format($nilai, maxPrecision: 2, locale: 'id');
        $persen = fn ($nilai) => $nilai === null ? '–' : Number::format($nilai, precision: 2, locale: 'id') . '%';
        // angka3: maksimal 3 angka di belakang koma (sama dengan kolom stok), untuk data masukan rincian hitung.
        $angka3 = fn ($nilai) => Number::format($nilai, maxPrecision: 3, locale: 'id');
        $tanggal = fn ($nilai) => \Illuminate\Support\Carbon::parse($nilai)->format('d/m/Y');

        // Rentang tiap kategori kriteria Lewis, untuk keterangan di kartu akurasi (hanya teks).
        $rentangLewis = [
            'Sangat akurat' => 'MAPE < 10%',
            'Akurat' => '10% ≤ MAPE < 20%',
            'Wajar' => '20% ≤ MAPE < 50%',
            'Tidak akurat' => 'MAPE ≥ 50%',
        ];
    @endphp

    {{-- Warna khusus halaman ini: satu warna untuk tiap varian peramalan --}}
    <style>
        :root {
            /* Warna garis grafik, dipakai juga oleh keterangan garis supaya selalu sama */
            --garis-aktual: #14212B;
            --garis-sma: #0E5E8C;
            --garis-wma: #C2410C;

            /* Warna tabel per varian */
            --sma: #0E5E8C;  --sma-bg: #E3F1FA;  --sma-bg-lembut: #F5FAFD;
            --wma: #8A4B10;  --wma-bg: #FBF0E6;  --wma-bg-lembut: #FEFCF9;
        }

        /* n dikunci 3: ditulis sebagai teks biasa, bukan kotak yang tampak bisa diisi */
        .teks-periode { align-self: center; color: var(--teks-muted); }

        /* Tabel ringkasan dan tabel perbandingan: seluruh baris bisa diklik.
           Untuk keyboard, setiap baris punya tautan (ringkasan) atau tombol (perbandingan) di sel pertama. */
        .baris-klik { cursor: pointer; }
        .tautan-baris { font-weight: 600; text-underline-offset: 3px; }
        .btn-rincian {
            background: none; border: 0; padding: 0; color: var(--primary);
            text-decoration: underline; text-underline-offset: 3px;
        }
        .btn-rincian:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; border-radius: 2px; }
        .label-dilihat { font-size: 12px; font-weight: 400; color: var(--teks-muted); margin-left: 6px; }
        /* Layar sentuh: target sentuh minimal 44px */
        @media (pointer: coarse) {
            .tautan-baris, .btn-rincian { display: inline-flex; align-items: center; min-height: 44px; }
        }

        /* Isi pop up rincian hitung */
        .daftar-jendela { display: grid; grid-template-columns: auto 1fr; gap: 2px 12px; margin-bottom: 16px; }
        .daftar-jendela dt { font-weight: 600; }
        .daftar-jendela dd { margin: 0; }
        .rumus { padding: 10px 14px; border-radius: 6px; margin-bottom: 12px; overflow-wrap: anywhere; }
        .rumus.sma { background: var(--sma-bg); }
        .rumus.wma { background: var(--wma-bg); }
        .rumus .judul-rumus { font-weight: 600; }
        .rumus .lanjutan { padding-left: 1.25em; }

        /* Layar HP: kedua tabel ditumpuk per baris supaya tidak perlu digeser ke samping.
           Sel pertama (nama bahan atau tanggal) selebar baris, angka di bawahnya dua kolom,
           masing-masing dengan label kecil dari atribut data-label. */
        @media (max-width: 767.98px) {
            .tabel-tumpuk, .tabel-tumpuk > thead, .tabel-tumpuk > tbody, .tabel-tumpuk > tfoot { display: block; }
            .tabel-tumpuk > thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
            .tabel-tumpuk tr { display: grid; grid-template-columns: 1fr 1fr; border-bottom: 1px solid var(--card-border); }
            .tabel-tumpuk > tfoot > tr { border-top: 2px solid var(--garis-isian); border-bottom: 0; }
            .tabel-tumpuk tr > * { border: 0 !important; padding: 2px 16px 8px !important; text-align: left !important; }
            .tabel-tumpuk tr > :first-child { grid-column: 1 / -1; padding-top: 10px !important; padding-bottom: 4px !important; font-weight: 600; }
            .tabel-tumpuk td.sel-lebar { grid-column: 1 / -1; }
            .tabel-tumpuk td.sel-kosong-hp { display: none; }
            .tabel-tumpuk td[data-label]::before {
                content: attr(data-label); display: block; font-size: 11px; font-weight: 600;
                letter-spacing: 0; text-transform: none; color: var(--teks-muted);
            }
            .table-responsive:has(> .tabel-tumpuk) { overflow-x: visible; }
        }

        /* Pembungkus tabel ringkasan: tinggi mengikuti tabel, tanpa gulir di dalam, semua bahan tampil penuh.
           Jika tabel lebih lebar dari layar, yang bergeser ke samping hanya pembungkus ini, bukan halaman.
           Ditulis sesudah aturan HP di atas supaya berlaku di semua lebar layar. */
        .table-responsive.pembungkus-ringkasan { overflow-x: auto; overflow-y: hidden; }

        /* Tiga kotak ringkasan di atas tabel: merah (beli), kuning (hampir habis), hijau (aman) */
        .kotak-status { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin: 0; padding: 0; list-style: none; }
        .kotak-status li { padding: 14px 16px; border: 1px solid; border-radius: 14px; }
        .kotak-status .jumlah { display: block; font-size: 24px; font-weight: 800; line-height: 1.2; }
        .kotak-status .judul { display: block; font-weight: 700; }
        .kotak-status .keterangan { display: block; font-size: 13px; color: var(--teks); }
        .status-beli   { color: var(--danger-gelap); background: var(--danger-tipis); border-color: var(--danger-garis) !important; }
        .status-hampir { color: var(--kuning); background: var(--kuning-tipis); border-color: var(--kuning-garis) !important; }
        .status-aman   { color: var(--hijau); background: var(--hijau-tipis); border-color: var(--hijau-garis) !important; }
        @media (max-width: 767.98px) { .kotak-status { grid-template-columns: minmax(0, 1fr); gap: 8px; } }

        /* Baris yang harus dibeli: latar merah sangat muda (setengah --danger-tipis) */
        .tabel-ringkasan .baris-beli { --bs-table-bg: color-mix(in srgb, var(--danger-tipis) 50%, #fff); background: var(--bs-table-bg); }
        /* Lencana "Cukup untuk" boleh pindah baris di layar sempit */
        .tabel-ringkasan .badge { white-space: normal; }

        /* Angka besar kartu kecil rincian, satuannya ukuran biasa */
        .angka-prediksi { font-size: 30px; font-weight: 800; line-height: 1.15; letter-spacing: -.02em; }
        .angka-prediksi .satuan { font-size: 14px; font-weight: 400; color: var(--teks-muted); margin-left: 4px; letter-spacing: 0; }

        /* Kolom tabel per varian: judul berlatar warna varian, sel data berlatar lembut */
        .tabel-kartu thead th.kolom-sma { background: var(--sma-bg); color: var(--sma); }
        .tabel-kartu thead th.kolom-wma { background: var(--wma-bg); color: var(--wma); }
        .tabel-kartu td.sel-sma { background-color: var(--sma-bg-lembut); }
        .tabel-kartu td.sel-wma { background-color: var(--wma-bg-lembut); }
        .tabel-kartu tfoot .baris-mape td { border-top: 2px solid var(--garis-isian); border-bottom: 0; font-weight: 700; }
        .teks-sma { color: var(--sma); }
        .teks-wma { color: var(--wma); }

        /* Label kecil "Terpilih" di samping MAPE varian pemenang */
        .label-terpilih {
            display: inline-block; margin-right: 8px; padding: 2px 8px; border-radius: 999px;
            font-size: 11px; font-weight: 600; letter-spacing: .02em; color: #fff; vertical-align: 1px;
        }
        .label-terpilih.sma { background: var(--sma); }
        .label-terpilih.wma { background: var(--wma); }

        /* Kalimat kesimpulan di bawah grafik dan kotak MAPE */
        .kotak-kesimpulan { background: var(--page-bg); border-radius: 10px; padding: 14px 16px; }

        /* Baris pilih bahan + Hitung Prediksi */
        .baris-hitung { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 8px 12px; }
        .baris-hitung .kolom-bahan { flex: 0 1 280px; min-width: 220px; }
        .baris-hitung .teks-periode { align-self: flex-end; }

        /* Kartu kecil di rincian */
        .kartu-kecil { border: 1px solid var(--card-border); border-radius: 14px; padding: 16px 18px; height: 100%; }
        .lencana-metode { background: var(--primary-tipis); color: var(--primary); }

        /* Kotak MAPE per varian. Metode terpilih: garis --primary tebal, latar --primary-tipis, lencana "Terpilih". */
        .kotak-mape { border: 1px solid var(--card-border); border-radius: 14px; padding: 14px 16px; background: #fff; }
        .kotak-mape + .kotak-mape { margin-top: 12px; }
        .kotak-mape.terpilih { border: 2px solid var(--primary); background: var(--primary-tipis); }
        .kotak-mape .angka-mape { font-size: 26px; font-weight: 800; letter-spacing: -.01em; }
        .lencana-terpilih { background: var(--primary); color: #fff; }

        /* Keterangan garis grafik (di bawah grafik) */
        .legenda-grafik { display: flex; flex-wrap: wrap; gap: 16px; font-size: 13px; color: var(--teks-muted); font-weight: 400; }
        .legenda-item { display: inline-flex; align-items: center; gap: 6px; }
    </style>

    @php
        // Subjudul: rentang jendela 30 hari penjualan dengan tanggal singkat, contoh
        // "Perkiraan pemakaian besok dari 30 hari penjualan terakhir (8 Okt sampai 21 Nov 2026)".
        // Angkanya dari PrediksiService::ringkasan() (jendela yang sama dengan semua bahan).
        $subjudul = 'Perbandingan Single Moving Average dan Weighted Moving Average dari data pemakaian.';
        $namaHariRingkasan = ($ringkasan['targetBesok'] ?? false) ? 'besok' : 'hari ini';
        if ($ringkasan && $ringkasan['jumlahHariPenjualan'] > 0) {
            $tglAwal = $ringkasan['tanggalAwal']->locale('id');
            $tglAkhir = $ringkasan['tanggalPenjualanTerakhir']->locale('id');
            $teksAwal = $tglAwal->translatedFormat($tglAwal->year === $tglAkhir->year ? 'j M' : 'j M Y');
            $subjudul = "Perkiraan pemakaian {$namaHariRingkasan} dari {$ringkasan['jumlahHariPenjualan']} hari penjualan terakhir"
                . " ({$teksAwal} sampai {$tglAkhir->translatedFormat('j M Y')})";
        } elseif ($ringkasan) {
            $subjudul = 'Belum ada penjualan, jadi belum ada data pemakaian untuk prediksi.';
        }
    @endphp

    {{-- 1. Kepala halaman --}}
    <x-kepala-halaman judul="Prediksi Kebutuhan Stok" :keterangan="$subjudul" />

    {{-- 2. Tabel ringkasan semua bahan. Dihitung langsung (PrediksiService::ringkasan), tidak disimpan. --}}
    @if ($ringkasan === null)
        {{-- Galat: apa yang gagal dan apa yang harus dilakukan --}}
        <div class="alert alert-danger jarak-bagian" role="alert">
            Ringkasan kebutuhan semua bahan gagal dihitung. Muat ulang halaman ini. Rincian per bahan tetap bisa
            dibuka dengan memilih bahan baku di kartu Rincian per bahan.
        </div>
    @elseif (empty($ringkasan['baris']))
        {{-- Keadaan kosong: penyebab dan langkah berikutnya --}}
        <div class="alert alert-info jarak-bagian">
            Belum ada bahan baku, jadi belum ada yang bisa diprediksi.
            Tambahkan bahan baku di halaman <a href="/bahan-baku">Bahan Baku</a>, lalu catat penjualan di Kasir.
        </div>
    @else
        {{-- 2a. Tiga kotak jumlah bahan per status (PrediksiService::ringkasan). Bahan yang tidak terpakai
             belakangan ini dan yang datanya belum cukup tidak masuk kotak, ditulis terpisah di bawahnya. --}}
        @php $jumlahStatus = $ringkasan['jumlahStatus']; @endphp
        <section class="jarak-bagian" aria-label="Ringkasan stok semua bahan">
            <ul class="kotak-status">
                <li class="status-beli">
                    <span class="jumlah">{{ $jumlahStatus['beli'] }} bahan</span>
                    <span class="judul">Harus dibeli hari ini</span>
                    <span class="keterangan">Stok tidak cukup untuk {{ $namaHariRingkasan }}.</span>
                </li>
                <li class="status-hampir">
                    <span class="jumlah">{{ $jumlahStatus['hampir'] }} bahan</span>
                    <span class="judul">Hampir habis</span>
                    <span class="keterangan">Cukup untuk {{ $namaHariRingkasan }}, tapi tidak lebih dari 2 hari.</span>
                </li>
                <li class="status-aman">
                    <span class="jumlah">{{ $jumlahStatus['aman'] }} bahan</span>
                    <span class="judul">Aman</span>
                    <span class="keterangan">Cukup untuk 2 hari atau lebih.</span>
                </li>
            </ul>
            @if ($jumlahStatus['tidak_terpakai'] > 0)
                <p class="small mt-2 mb-0" style="color: var(--teks-muted);">{{ $jumlahStatus['tidak_terpakai'] }} bahan tidak terpakai belakangan ini.</p>
            @endif
            @if ($jumlahStatus['belumCukup'] > 0)
                <p class="small mt-2 mb-0" style="color: var(--teks-muted);">{{ $jumlahStatus['belumCukup'] }} bahan belum punya cukup data.</p>
            @endif
        </section>

        {{-- 2b. Tabel semua bahan --}}
        <section class="card jarak-bagian" aria-labelledby="judul-ringkasan">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="fs-6 mb-0" id="judul-ringkasan">Kebutuhan semua bahan untuk {{ $namaHariRingkasan }}</h2>
                <span class="small fw-normal" style="color: var(--teks-muted);">{{ $ringkasan['tanggalTarget']->format('d/m/Y') }}</span>
            </div>
            {{-- Nama tabel untuk pembaca layar diambil dari judul kartu (aria-labelledby), bukan <caption>:
                 caption tersembunyi Bootstrap menambah 1px di bawah tabel sehingga muncul gulir di dalam pembungkus. --}}
            <div class="table-responsive pembungkus-ringkasan">
                <table class="table table-hover tabel-kartu align-middle tabel-tumpuk tabel-ringkasan"
                       aria-labelledby="judul-ringkasan" aria-describedby="urutan-ringkasan">
                    <thead>
                        <tr>
                            <th scope="col">Bahan baku</th>
                            <th scope="col" class="text-end">Stok sekarang</th>
                            <th scope="col" class="text-end">Prediksi {{ $namaHariRingkasan }}</th>
                            <th scope="col">Metode</th>
                            <th scope="col">Cukup untuk</th>
                            <th scope="col" class="text-end">Perlu dibeli</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ringkasan['baris'] as $baris)
                            @php
                                $bahan = $baris['bahan'];
                                $dilihat = $bahanTerpilih?->id === $bahan->id;
                            @endphp
                            <tr @class(['baris-klik', 'table-active' => $dilihat, 'baris-beli' => ($baris['status'] ?? null) === 'beli'])>
                                <td>
                                    {{-- Tautan untuk keyboard; klik di bagian baris mana pun juga membuka tautan ini --}}
                                    <a href="/prediksi?bahan_baku_id={{ $bahan->id }}#rincian" class="tautan-baris"
                                       @if ($dilihat) aria-current="true" @endif>{{ $bahan->nama }}</a>
                                    @if ($dilihat)
                                        <span class="label-dilihat">(sedang dilihat)</span>
                                    @endif
                                </td>
                                @if ($baris['cukup'])
                                    <td class="text-end" data-label="Stok sekarang">{{ $angka($baris['stok']) }} {{ $bahan->satuan }}</td>
                                    <td class="text-end" data-label="Prediksi {{ $namaHariRingkasan }}">{{ $angka($baris['prediksi']) }} {{ $bahan->satuan }}</td>
                                    <td data-label="Metode">{{ $baris['metode'] }}</td>
                                    <td data-label="Cukup untuk">
                                        @if ($baris['status'] === 'beli')
                                            <span class="badge lencana-merah">Kurang dari 1 hari</span>
                                        @elseif ($baris['status'] === 'tidak_terpakai')
                                            <span class="badge lencana-netral">{{ $baris['stok'] > 0 ? 'Tidak terpakai belakangan ini' : 'Stok habis, tidak terpakai belakangan ini' }}</span>
                                        @else
                                            <span @class(['badge', 'lencana-kuning' => $baris['status'] === 'hampir', 'lencana-hijau' => $baris['status'] === 'aman'])>±{{ $angka($baris['cukupHari']) }} hari</span>
                                        @endif
                                    </td>
                                    <td class="text-end" data-label="Perlu dibeli">
                                        @if ($baris['perluDibeli'] > 0)
                                            <strong>{{ $angka($baris['perluDibeli']) }} {{ $bahan->satuan }}</strong>
                                        @else
                                            <span class="badge lencana-hijau">Belum perlu</span>
                                        @endif
                                    </td>
                                @else
                                    {{-- Tanpa angka sama sekali --}}
                                    <td colspan="5" class="sel-lebar" style="color: var(--teks-muted);">
                                        Data belum cukup (baru {{ $baris['jumlahHari'] }} hari, minimal {{ $ringkasan['minimalHari'] }} hari)
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer small" style="color: var(--teks-muted);">
                <span id="urutan-ringkasan">Diurutkan dari bahan yang paling cepat habis.</span>
                Cukup untuk = stok sekarang dibagi prediksi pemakaian per hari, dibulatkan ke bawah.<br>
                @include('prediksi._jendela', ['jendela' => $ringkasan, 'awalan' => 'Prediksi memakai metode dengan MAPE terkecil untuk tiap bahan, dari pemakaian'])
                Dihitung langsung, tidak disimpan ke tabel prediksi.<br>
                Perlu dibeli = prediksi &minus; stok sekarang (minimal 0), dibulatkan ke atas ke bilangan bulat untuk semua satuan.
                Ini kebutuhan minimal, bukan jumlah belanja untuk beberapa hari.<br>
                Klik baris untuk melihat rincian bahan itu.
                <div id="status-ringkasan" role="status" aria-live="polite" class="mt-1"></div>
            </div>
        </section>
    @endif

    {{-- 3. Kartu "Rincian per bahan". id="rincian" menjadi tujuan tautan dari tabel ringkasan. --}}
    <section class="card jarak-bagian" id="rincian" tabindex="-1" aria-labelledby="judul-rincian">
        <div class="card-header"><h2 class="fs-6 mb-0" id="judul-rincian">Rincian per bahan{{ $bahanTerpilih ? ': ' . $bahanTerpilih->nama : '' }}</h2></div>
        <div class="card-body">
            {{-- Hitung Prediksi = hitung lalu SIMPAN ke tabel prediksi (satu-satunya tombol utama di halaman ini) --}}
            <form method="POST" action="/prediksi" class="baris-hitung">
                @csrf
                <div class="kolom-bahan">
                    <label for="bahan_baku_id" class="form-label">Bahan baku</label>
                    <select id="bahan_baku_id" name="bahan_baku_id" class="form-select @error('bahan_baku_id') is-invalid @enderror">
                        <option value="">Pilih bahan baku</option>
                        @foreach ($daftarBahan as $bahan)
                            <option value="{{ $bahan->id }}" @selected(old('bahan_baku_id', $bahanTerpilih?->id) == $bahan->id)>
                                {{ $bahan->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('bahan_baku_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                {{-- Bukan pilihan: n dikunci 3 untuk SMA dan WMA, jadi ditulis sebagai teks biasa --}}
                <span class="teks-periode" style="min-height: 44px; display: inline-flex; align-items: center;">n = {{ $periodeN }} hari</span>
                <button type="submit" class="btn btn-primary">Hitung Prediksi</button>
            </form>
            <p class="small mt-2 mb-0" style="color: var(--teks-muted);">
                Hitung Prediksi menghitung lalu menyimpan hasilnya ke tabel prediksi. Untuk melihat rincian tanpa menyimpan,
                klik baris di tabel kebutuhan di atas.
            </p>

    @if ($hasil)
        <hr class="my-4" style="border-color: var(--garis-pemisah); opacity: 1;">

    @if (! $hasil['cukup'])
        {{-- Data kurang: kotak informasi (bukan galat), tanpa tabel kosong --}}
        <div class="alert alert-info mb-0">
            <strong>Data belum mencukupi.</strong>
            Pemakaian {{ $bahanTerpilih->nama }} baru tercatat {{ $hasil['jumlahHari'] }} hari,
            sedangkan prediksi membutuhkan minimal {{ $hasil['minimalHari'] }} hari
            ({{ $periodeN }} hari untuk jendela perhitungan dan 1 hari sebagai pembanding akurasi).
            Lanjutkan pencatatan transaksi penjualan, lalu hitung kembali.
        </div>
        </div></section>

    @else
        @php
            $satuan = $bahanTerpilih->satuan;
            $metode = $hasil['metodeDipakai'];
            $namaTarget = $hasil['targetBesok'] ? 'besok' : 'hari ini';
        @endphp

        @if (! $hasil['targetBesok'])
            <p class="small" style="color: var(--teks-muted);">
                Tutup buku hari ini belum dilakukan, jadi data hari ini belum dipakai dan prediksi dibuat untuk hari ini.
                Setelah tutup buku, prediksi akan dibuat untuk besok.
            </p>
        @endif

        {{-- Tiga kartu kecil: prediksi (dengan metode terpilih), stok sekarang, perlu dibeli --}}
        <div class="row g-3 jarak-bagian">
            <div class="col-sm-6 col-lg-4">
                <div class="kartu-kecil">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="label-kartu">Prediksi {{ $namaTarget }}</span>
                        <span class="badge lencana-metode">{{ $metode }}</span>
                    </div>
                    <div class="angka-prediksi mt-2">{{ $angka($hasil['prediksiTerpilih']) }}<span class="satuan">{{ $satuan }}</span></div>
                    <div class="small mt-1" style="color: var(--teks-muted);">
                        {{ $hasil['metodeTerpilih'] ? 'MAPE terkecil' : 'MAPE tidak dapat dihitung, memakai SMA' }},
                        untuk {{ $hasil['tanggalTarget']->format('d/m/Y') }}
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-4">
                <div class="kartu-kecil">
                    <span class="label-kartu">Stok sekarang</span>
                    <div class="angka-prediksi mt-2">{{ $angka($hasil['stok']) }}<span class="satuan">{{ $satuan }}</span></div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-4">
                <div class="kartu-kecil">
                    <span class="label-kartu">Perlu dibeli</span>
                    @if ($hasil['perluDibeli'] > 0)
                        <div class="angka-prediksi mt-2">{{ $angka($hasil['perluDibeli']) }}<span class="satuan">{{ $satuan }}</span></div>
                        <div class="small mt-1" style="color: var(--teks-muted);">
                            Prediksi {{ $angka($hasil['prediksiTerpilih']) }} &minus; stok {{ $angka($hasil['stok']) }} {{ $satuan }}
                            = {{ $angka3($hasil['rekomendasi']) }}, dibulatkan ke atas ke bilangan bulat.
                        </div>
                    @else
                        <div class="mt-2"><span class="badge lencana-hijau lencana-status">Belum perlu</span></div>
                        <div class="small mt-2" style="color: var(--teks-muted);">Stok masih mencukupi prediksi {{ $namaTarget }}.</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Grafik (kiri) dan dua kotak MAPE (kanan) --}}
        <div class="row g-3 jarak-bagian">
            <div class="col-lg-8">
                <div class="kartu-kecil">
                    <div class="fw-bold mb-2">Pemakaian aktual dan prediksi ({{ $satuan }})</div>
                    <div style="position: relative; height: 300px;">
                        <canvas id="grafik-prediksi" aria-label="Grafik garis pemakaian aktual, prediksi SMA, dan prediksi WMA {{ $bahanTerpilih->nama }} per hari" role="img"></canvas>
                    </div>
                    {{-- Keterangan garis di bawah grafik. Warna dan pola sama persis dengan garis (variabel --garis-*),
                         pola berbeda supaya terbaca saat dicetak hitam putih. --}}
                    <div class="legenda-grafik mt-2">
                        <span class="legenda-item">
                            <svg width="28" height="10" aria-hidden="true">
                                <line x1="0" y1="5" x2="28" y2="5" style="stroke: var(--garis-aktual); stroke-width: 2.5;"/>
                                <circle cx="14" cy="5" r="2.5" style="fill: var(--garis-aktual);"/>
                            </svg>
                            Pemakaian aktual
                        </span>
                        <span class="legenda-item">
                            <svg width="28" height="10" aria-hidden="true"><line x1="0" y1="5" x2="28" y2="5" style="stroke: var(--garis-sma); stroke-width: 2.5; stroke-dasharray: 8 4;"/></svg>
                            Prediksi SMA
                        </span>
                        <span class="legenda-item">
                            <svg width="28" height="10" aria-hidden="true"><line x1="0" y1="5" x2="28" y2="5" style="stroke: var(--garis-wma); stroke-width: 2.5; stroke-dasharray: 2 4;"/></svg>
                            Prediksi WMA
                        </span>
                    </div>
                    <div class="small mt-2" style="color: var(--teks-muted);">
                        Titik terakhir ({{ $hasil['tanggalTarget']->format('d/m') }}) adalah prediksi {{ $namaTarget }},
                        belum ada pemakaian aktualnya.
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                @foreach (['SMA' => $hasil['mapeSma'], 'WMA' => $hasil['mapeWma']] as $varian => $mape)
                    @php $terpilih = $hasil['metodeTerpilih'] === $varian; @endphp
                    <div @class(['kotak-mape', 'terpilih' => $terpilih]) id="kotak-mape-{{ strtolower($varian) }}">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <span class="label-kartu">MAPE {{ $varian }}</span>
                            @if ($terpilih)
                                <span class="badge lencana-terpilih">Terpilih</span>
                            @endif
                        </div>
                        <div class="angka-mape">{{ $persen($mape) }}</div>
                        <div class="small" style="color: var(--teks-muted);">
                            @if ($mape === null)
                                Tidak dapat dihitung (pemakaian aktual nol)
                            @elseif ($terpilih)
                                {{ $hasil['kategori'] }} ({{ $rentangLewis[$hasil['kategori']] }})
                            @else
                                Rata-rata APE {{ count($hasil['baris']) }} periode pengujian
                            @endif
                        </div>
                    </div>
                @endforeach
                <p class="small mt-2 mb-0" style="color: var(--teks-muted);">Metode dengan MAPE terkecil dipilih. Jika MAPE sama, dipilih SMA.</p>
            </div>
        </div>

        {{-- Satu kalimat kesimpulan dengan kategori akurasi (kriteria Lewis) --}}
        <p class="kotak-kesimpulan mb-0" id="kesimpulan">
            <strong>Kesimpulan:</strong>
            @if ($hasil['metodeTerpilih'] && $hasil['mapeSma'] == $hasil['mapeWma'])
                MAPE SMA dan WMA sama besar ({{ $persen($hasil['mapeSma']) }}), jadi sesuai aturan seri {{ $bahanTerpilih->nama }}
                memakai <strong>SMA</strong> dengan kategori akurasi <strong>{{ $hasil['kategori'] }}</strong> menurut kriteria Lewis.
            @elseif ($hasil['metodeTerpilih'])
                MAPE SMA {{ $persen($hasil['mapeSma']) }} dan MAPE WMA {{ $persen($hasil['mapeWma']) }}, jadi {{ $bahanTerpilih->nama }}
                memakai <strong>{{ $hasil['metodeTerpilih'] }}</strong> karena MAPE-nya lebih kecil, dengan kategori akurasi
                <strong>{{ $hasil['kategori'] }}</strong> menurut kriteria Lewis.
            @else
                MAPE tidak dapat dihitung karena seluruh pemakaian aktual {{ $bahanTerpilih->nama }} pada periode
                evaluasi bernilai nol, jadi prediksi sementara memakai SMA.
            @endif
        </p>
        </div>{{-- akhir card-body rincian --}}
    </section>

        {{-- 3. Tabel perbandingan. Kolom SMA dan WMA masing-masing memakai warna variannya. --}}
        <div class="card jarak-bagian">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="fs-6 mb-0">Perbandingan SMA dan WMA</h2>
                <span class="small" style="color: var(--teks-muted);">
                    {{ $bahanTerpilih->nama }} ({{ $satuan }}) &middot; n = {{ $periodeN }} &middot; {{ count($hasil['baris']) }} periode pengujian
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover tabel-kartu align-middle tabel-tumpuk tabel-perbandingan">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th class="text-end">Pemakaian aktual</th>
                            <th class="text-end kolom-sma">Prediksi SMA</th>
                            <th class="text-end kolom-sma" title="Absolute Percentage Error: kesalahan prediksi hari itu dalam persen">APE SMA</th>
                            <th class="text-end kolom-wma">Prediksi WMA</th>
                            <th class="text-end kolom-wma" title="Absolute Percentage Error: kesalahan prediksi hari itu dalam persen">APE WMA</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            // Bobot WMA [0,5; 0,3; 0,2] untuk c (paling baru), b, a. Hanya untuk teks rumus.
                            [$bobotC, $bobotB, $bobotA] = array_map($angka, \App\Services\PrediksiService::BOBOT_WMA);
                        @endphp
                        @foreach ($hasil['baris'] as $baris)
                            @php
                                // a, b, c = pemakaian tiga hari sebelumnya (a paling lama, c paling baru).
                                $jendela = array_map(fn ($hari) => ['tanggal' => $tanggal($hari['tanggal']), 'nilai' => $angka3($hari['nilai'])], $baris['jendela']);
                                [$a, $b, $c] = array_column($jendela, 'nilai');
                                $aktual = $angka3($baris['aktual']);
                            @endphp
                            <tr class="baris-klik">
                                <td>
                                    {{-- Tombol untuk keyboard (Enter/Spasi); klik di bagian baris mana pun juga membukanya --}}
                                    <button type="button" class="btn-rincian" data-bs-toggle="modal" data-bs-target="#modal-rincian"
                                            data-judul="{{ $tanggal($baris['tanggal']) }}" data-isi="isi-rincian-{{ $loop->index }}">
                                        {{ $tanggal($baris['tanggal']) }}<span class="visually-hidden">, lihat rincian hitung</span>
                                    </button>
                                    {{-- Isi pop up rincian hitung. Semua angka hasil dari PrediksiService; di sini hanya ditulis ulang. --}}
                                    <template id="isi-rincian-{{ $loop->index }}">
                                        <p class="mb-1">Pemakaian tiga hari sebelumnya ({{ $satuan }}):</p>
                                        <dl class="daftar-jendela">
                                            @foreach (['a', 'b', 'c'] as $urutan => $huruf)
                                                <dt>{{ $huruf }}</dt>
                                                <dd>{{ $jendela[$urutan]['tanggal'] }}: {{ $jendela[$urutan]['nilai'] }}</dd>
                                            @endforeach
                                        </dl>
                                        <div class="rumus sma">
                                            <div class="judul-rumus teks-sma">SMA = (a + b + c) / {{ $periodeN }}</div>
                                            <div class="lanjutan">= ({{ $a }} + {{ $b }} + {{ $c }}) / {{ $periodeN }}</div>
                                            <div class="lanjutan">= <strong>{{ $angka($baris['sma']) }}</strong></div>
                                        </div>
                                        <div class="rumus wma">
                                            <div class="judul-rumus teks-wma">WMA = {{ $bobotC }} x c + {{ $bobotB }} x b + {{ $bobotA }} x a</div>
                                            <div class="lanjutan">= {{ $bobotC }} x {{ $c }} + {{ $bobotB }} x {{ $b }} + {{ $bobotA }} x {{ $a }}</div>
                                            <div class="lanjutan">= <strong>{{ $angka($baris['wma']) }}</strong></div>
                                        </div>
                                        <p class="mb-2">Pemakaian aktual {{ $tanggal($baris['tanggal']) }}: <strong>{{ $aktual }} {{ $satuan }}</strong></p>
                                        @if ($baris['apeSma'] === null)
                                            <p class="mb-0">APE tidak dihitung karena pemakaian aktual hari itu nol (tidak bisa dibagi nol).</p>
                                        @else
                                            <div class="rumus sma">
                                                <div class="judul-rumus teks-sma">APE SMA = |aktual &minus; prediksi| / aktual x 100%</div>
                                                <div class="lanjutan">= |{{ $aktual }} &minus; {{ $angka($baris['sma']) }}| / {{ $aktual }} x 100%</div>
                                                <div class="lanjutan">= <strong>{{ $persen($baris['apeSma']) }}</strong></div>
                                            </div>
                                            <div class="rumus wma">
                                                <div class="judul-rumus teks-wma">APE WMA = |aktual &minus; prediksi| / aktual x 100%</div>
                                                <div class="lanjutan">= |{{ $aktual }} &minus; {{ $angka($baris['wma']) }}| / {{ $aktual }} x 100%</div>
                                                <div class="lanjutan">= <strong>{{ $persen($baris['apeWma']) }}</strong></div>
                                            </div>
                                            <p class="small mb-0" style="color: var(--teks-muted);">
                                                Prediksi ditampilkan dua angka desimal; APE dihitung dari nilai prediksi lengkapnya.
                                            </p>
                                        @endif
                                    </template>
                                </td>
                                <td class="text-end" data-label="Aktual">{{ $angka($baris['aktual']) }}</td>
                                <td class="text-end sel-sma" data-label="Prediksi SMA">{{ $angka($baris['sma']) }}</td>
                                <td class="text-end sel-sma" data-label="APE SMA">{{ $persen($baris['apeSma']) }}</td>
                                <td class="text-end sel-wma" data-label="Prediksi WMA">{{ $angka($baris['wma']) }}</td>
                                <td class="text-end sel-wma" data-label="APE WMA">{{ $persen($baris['apeWma']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="baris-mape">
                            <td colspan="2">MAPE (rata-rata APE)</td>
                            <td class="sel-sma sel-kosong-hp"></td>
                            <td class="text-end sel-sma teks-sma" data-label="MAPE SMA">
                                {{-- Label "Terpilih" hanya pada varian dengan MAPE terkecil --}}
                                @if ($hasil['metodeTerpilih'] === 'SMA')
                                    <span class="label-terpilih sma">Terpilih</span>
                                @endif
                                {{ $persen($hasil['mapeSma']) }}
                            </td>
                            <td class="sel-wma sel-kosong-hp"></td>
                            <td class="text-end sel-wma teks-wma" data-label="MAPE WMA">
                                @if ($hasil['metodeTerpilih'] === 'WMA')
                                    <span class="label-terpilih wma">Terpilih</span>
                                @endif
                                {{ $persen($hasil['mapeWma']) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="card-footer small" style="color: var(--teks-muted);">
                APE = Absolute Percentage Error per periode. MAPE = rata-rata APE seluruh periode pengujian.<br>
                Bobot WMA: 0,5 untuk satu hari sebelumnya, 0,3 untuk dua hari sebelumnya, 0,2 untuk tiga hari sebelumnya.
                Tanda &ndash; pada APE berarti pemakaian aktual hari itu nol, sehingga tidak ikut dihitung dalam MAPE.<br>
                Klik tanggal untuk melihat rincian hitung SMA, WMA, dan APE hari itu.
            </div>
        </div>

        {{-- Pop up rincian hitung satu tanggal. Isinya disalin dari <template> baris yang diklik. --}}
        <div class="modal fade" id="modal-rincian" tabindex="-1" aria-labelledby="judul-modal-rincian" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="judul-modal-rincian">Rincian hitung</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body" id="isi-modal-rincian"></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>

        <script>
            // Sebelum pop up tampil: isi judul dan salin isi <template> milik tanggal yang diklik.
            document.getElementById('modal-rincian').addEventListener('show.bs.modal', function (event) {
                const tombol = event.relatedTarget;
                document.getElementById('judul-modal-rincian').textContent = 'Rincian hitung ' + tombol.dataset.judul;
                const isi = document.getElementById(tombol.dataset.isi).content.cloneNode(true);
                document.getElementById('isi-modal-rincian').replaceChildren(isi);
            });

            // Klik di bagian baris mana pun = klik tombol tanggal di baris itu.
            document.querySelectorAll('.tabel-perbandingan tbody tr').forEach(function (baris) {
                baris.addEventListener('click', function (event) {
                    if (event.target.closest('button, a')) return;
                    baris.querySelector('.btn-rincian').click();
                });
            });
        </script>

        {{-- Chart.js disimpan lokal di public/vendor/chartjs --}}
        <script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
        <script>
            // Data dari server (PrediksiService), diubah ke format JSON supaya bisa dibaca JavaScript.
            const dataGrafik = @json($hasil['grafik']);
            const satuan = @json($satuan);

            // Format angka gaya Indonesia untuk sumbu dan tooltip, contoh 33,92.
            const formatAngka = (nilai) => nilai.toLocaleString('id-ID', { maximumFractionDigits: 2 });

            // Warna diambil dari variabel CSS --garis-*, supaya sama dengan keterangan garis.
            const gaya = getComputedStyle(document.documentElement);
            const warna = {
                aktual: gaya.getPropertyValue('--garis-aktual').trim(),
                sma: gaya.getPropertyValue('--garis-sma').trim(),
                wma: gaya.getPropertyValue('--garis-wma').trim(),
                teksMuted: gaya.getPropertyValue('--teks-muted').trim(),
            };

            // Nilai terkecil dari ketiga seri (titik kosong diabaikan), untuk batas bawah sumbu.
            const nilaiTerkecil = Math.min(...[...dataGrafik.aktual, ...dataGrafik.sma, ...dataGrafik.wma].filter((v) => v !== null));

            // Pengaturan garis, semuanya tebal 2,5px:
            //   aktual: garis utuh dengan titik data bulat kecil,
            //   SMA: putus-putus panjang (garis 8, spasi 4), WMA: titik-titik (garis 2, spasi 4).
            // Garis prediksi tanpa titik data; titik muncul saat disorot.
            const garis = (label, data, warnaGaris, polaPutus, jariJariTitik) => ({
                label: label,
                data: data,
                borderColor: warnaGaris,
                backgroundColor: warnaGaris,
                borderWidth: 2.5,
                borderDash: polaPutus,
                pointRadius: jariJariTitik,
                pointStyle: 'circle',
                pointHoverRadius: 5,
                pointHitRadius: 12,
                tension: 0,
                spanGaps: false,
            });

            // Gambar grafik setelah huruf Plus Jakarta Sans selesai dimuat, supaya teks sumbu memakai huruf yang sama.
            document.fonts.ready.then(function () {
                Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
                Chart.defaults.font.size = 12;
                Chart.defaults.color = warna.teksMuted;

                new Chart(document.getElementById('grafik-prediksi'), {
                    type: 'line',
                    data: {
                        labels: dataGrafik.label,
                        datasets: [
                            garis('Pemakaian aktual', dataGrafik.aktual, warna.aktual, [], 2.5),
                            garis('Prediksi SMA', dataGrafik.sma, warna.sma, [8, 4], 0),
                            garis('Prediksi WMA', dataGrafik.wma, warna.wma, [2, 4], 0),
                        ],
                    },
                    options: {
                        maintainAspectRatio: false,
                        // Tanpa animasi: aturan tampilan hanya mengizinkan transisi bawaan Bootstrap.
                        animation: false,
                        // Sorot satu tanggal: tooltip memuat ketiga seri sekaligus.
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            // Keterangan garis ditampilkan di bawah grafik (HTML), bukan legenda Chart.js.
                            legend: { display: false },
                            tooltip: {
                                // Lewati seri yang kosong di tanggal itu (misalnya aktual pada titik prediksi terakhir).
                                filter: (item) => item.parsed.y !== null,
                                callbacks: {
                                    label: (konteks) => `${konteks.dataset.label}: ${formatAngka(konteks.parsed.y)} ${satuan}`,
                                },
                            },
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                border: { color: '#E7E3D9' },
                                ticks: { maxRotation: 0, autoSkipPadding: 12 },
                            },
                            y: {
                                grace: '5%',
                                // Pemakaian tidak mungkin negatif. Jika ada nilai 0, sumbu dimulai tepat dari 0
                                // (tanpa ini, ruang tambahan 5% membuat sumbu turun ke angka minus).
                                min: nilaiTerkecil <= 0 ? 0 : undefined,
                                grid: { color: '#F0EDE5' },
                                border: { display: false },
                                ticks: { callback: (nilai) => formatAngka(nilai) },
                                title: { display: true, text: `Pemakaian (${satuan})` },
                            },
                        },
                    },
                });
            });
        </script>
    @endif
    @else
        </div>{{-- akhir card-body rincian (belum ada bahan dipilih) --}}
    </section>
    @endif

    <script>
        // Tabel ringkasan: klik di bagian baris mana pun = klik tautan nama bahan di baris itu.
        // Selama halaman rincian dimuat, tampilkan keterangan memuat.
        document.querySelectorAll('.tabel-ringkasan tbody tr').forEach(function (baris) {
            const tautan = baris.querySelector('.tautan-baris');
            baris.addEventListener('click', function (event) {
                if (event.target.closest('a, button')) return;
                tautan.click();
            });
            tautan.addEventListener('click', function () {
                document.getElementById('status-ringkasan').textContent = 'Memuat rincian ' + tautan.textContent.trim() + '...';
            });
        });
        // Kembali ke halaman ini lewat tombol Back: hapus keterangan memuat yang tersisa.
        window.addEventListener('pageshow', function () {
            const status = document.getElementById('status-ringkasan');
            if (status) status.textContent = '';
        });
    </script>
@endsection
