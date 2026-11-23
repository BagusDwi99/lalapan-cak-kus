@extends('layouts.app')

@section('judul', 'Biaya Operasional')

@section('konten')
    {{-- BiayaOperasional::namaBulan(), JENIS, teksTabung(); BiayaOperasionalRequest::NAMA_BARU --}}
    @use('App\Models\BiayaOperasional')
    @use('App\Http\Requests\BiayaOperasionalRequest')

    @php
        $namaBulan = BiayaOperasional::namaBulan($bulanTerpilih);
        $halaman = $bulanTerpilih->format('Y-m'); // dikirim ulang supaya setelah simpan kembali ke bulan ini
        $hariIni = today()->toDateString();
        $tanggalAwal = $tanggalBawaan->toDateString();

        // Isian lama dan pesan galat hanya untuk jenis yang tadi dikirim dan gagal divalidasi.
        // Setelah berhasil disimpan, isian kosong lagi (tidak ada old input).
        $jenisGagal = $errors->any() ? old('jenis') : null;
        $lama = fn (string $jenis, string $kolom, $bawaan) => $jenisGagal === $jenis ? old("{$jenis}.{$kolom}", $bawaan) : $bawaan;
        $galat = fn (string $jenis, string $kolom) => $jenisGagal === $jenis ? $errors->first($kolom) : null;
        // Rupiah untuk isian: 2500000 -> "2.500.000".
        $ribuan = fn ($nilai) => $nilai === null || $nilai === '' ? '' : number_format((float) $nilai, 0, ',', '.');

        // Bulanan: nama yang terpilih di daftar. Bawaan: dari tautan pengingat, atau nama pertama yang belum dicatat.
        // Jika semua sudah dicatat (atau belum ada riwayat), yang dipakai kolom "Biaya bulanan baru".
        $pilihanBawaan = $namaDariTautan ?? ($belumDicatat->first()['nama'] ?? BiayaOperasionalRequest::NAMA_BARU);
        $pilihanBulanan = $lama('bulanan', 'nama_pilihan', $pilihanBawaan);
        $jumlahLaluTerpilih = $belumDicatat->firstWhere('nama', $pilihanBulanan)['jumlahLalu'] ?? null;
        $jumlahBulanan = $lama('bulanan', 'jumlah', $ribuan($jumlahLaluTerpilih));

        $kelompokJenis = [
            'bulanan' => ['judul' => 'Bulanan', 'kosong' => 'Belum ada biaya bulanan.'],
            'gas' => ['judul' => 'Gas', 'kosong' => 'Belum ada pembelian gas.'],
            'tak_terduga' => ['judul' => 'Tak terduga', 'kosong' => 'Belum ada biaya tak terduga.'],
        ];
    @endphp

    <style>
        /* Pilihan jenis: tiga tombol besar 48px dalam bingkai bersegmen (tombol asli dengan aria-pressed).
           Terpilih: latar --primary-tipis dan garis --primary di dalam. Tanpa JavaScript yang tampil radio biasa (noscript). */
        .pilih-jenis { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 4px; padding: 4px; background: var(--latar-segmen); border-radius: 12px; }
        .tombol-jenis {
            min-height: 48px; padding: 8px 12px; border: 0; border-radius: 10px; background: transparent;
            color: var(--teks); font-size: 16px; font-weight: 700;
        }
        .tombol-jenis:hover { color: var(--primary); }
        .tombol-jenis:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
        .tombol-jenis[aria-pressed="true"] { color: var(--primary); background: var(--primary-tipis); box-shadow: inset 0 0 0 2px var(--primary); }
        .pilih-jenis-radio { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; margin: 0; padding: 0; border: 0; }
        .pilih-jenis-radio > legend { font-size: inherit; float: none; }
        /* Kelompok isian per jenis. Tanpa JavaScript ketiganya tampil dengan judul kecil; dengan JavaScript hanya satu. */
        .kelompok-isian { margin-top: 16px; }
        .judul-kelompok { font-size: 12px; font-weight: 700; text-transform: none; letter-spacing: 0; color: var(--teks-muted); margin-bottom: 8px; }
        .form-catat.js-aktif .judul-kelompok { display: none; }

        /* Pengingat "Belum dicatat": nama-nama sebagai tombol garis kecil */
        .pengingat-bulanan .alert { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .pengingat-bulanan .btn { background: #fff; }

        /* Daftar biaya per kelompok: judul + subtotal di kanan, lalu baris biaya */
        .kelompok-biaya { padding: 16px 20px 4px; border-top: 1px solid var(--garis-pemisah); }
        .kelompok-biaya:first-of-type { border-top: 0; }
        .kepala-kelompok-biaya { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; }
        .kepala-kelompok-biaya h3 { font-size: 15px; font-weight: 700; margin: 0; }
        .kepala-kelompok-biaya .subtotal { font-weight: 700; white-space: nowrap; }
        .kepala-kelompok-biaya .subtotal .label { font-size: 13px; font-weight: 400; color: var(--teks-muted); margin-right: 6px; }
        .keterangan-kelompok { font-size: 13px; color: var(--teks-muted); }
        .daftar-biaya { list-style: none; margin: 8px 0 0; padding: 0; }
        .daftar-biaya li { display: flex; align-items: center; gap: 12px; padding: 10px 0; border-top: 1px solid var(--garis-pemisah); }
        .daftar-biaya .isi { flex: 1 1 auto; min-width: 0; }
        .daftar-biaya .nama-biaya { font-weight: 600; }
        .daftar-biaya .rincian-biaya { font-size: 13px; color: var(--teks-muted); }
        .daftar-biaya .jumlah-biaya { font-weight: 700; white-space: nowrap; }
        .daftar-biaya .kelola { display: flex; gap: 6px; white-space: nowrap; }
        .teks-redup { color: var(--teks-muted); }
        .kelompok-kosong { padding: 8px 0 12px; font-size: 14px; color: var(--teks-muted); }
        /* Kotak total bulan: latar warna halaman, pembanding bulan lalu di bawah angka */
        .kotak-total { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 4px 12px;
            margin: 12px 20px 20px; padding: 14px 16px; background: var(--page-bg); border-radius: 10px; }
        .kotak-total .label { font-weight: 700; }
        .kotak-total .angka { font-size: 22px; font-weight: 800; text-align: right; }
        .kotak-total .perbandingan { display: block; font-size: 13px; font-weight: 400; color: var(--teks-muted); text-align: right; }

        /* Layar lebar: tombol Simpan sejajar dengan isian yang berlabel */
        @media (min-width: 768px) { .tombol-sejajar { margin-top: 32px; } }

        /* Layar sempit: tombol jenis bertumpuk, baris biaya bertumpuk dengan tombol 44px */
        @media (max-width: 575.98px) {
            .pilih-jenis, .pilih-jenis-radio { grid-template-columns: minmax(0, 1fr); }
            .form-catat .btn-simpan { width: 100%; min-height: 44px; }
            .kelompok-biaya { padding: 14px 16px 4px; }
            .daftar-biaya li { flex-wrap: wrap; }
            .daftar-biaya .kelola { flex: 1 1 100%; }
            .daftar-biaya .kelola .btn { flex: 1; }
            .kotak-total { margin: 12px 16px 16px; }
        }
    </style>

    <x-kepala-halaman judul="Biaya Operasional" keterangan="Pilih bulan, catat biaya lewat formulir, dan lihat daftarnya di bawah." />

    {{-- 1a. Pilihan bulan: langsung berpindah saat diubah. Selalu satu bulan, paling lambat bulan berjalan. --}}
    <form method="GET" action="/biaya-operasional" class="row g-2 align-items-end jarak-bagian" id="form-bulan" aria-label="Pilih bulan biaya">
        @include('partials.pilih_periode', ['bulanTerpilih' => $bulanTerpilih->month, 'tahunTerpilih' => $bulanTerpilih->year])
        <div class="col-auto">
            {{-- Untuk peramban tanpa JavaScript (pilihan bulan tidak terkirim otomatis) --}}
            <noscript><button type="submit" class="btn btn-saring">Tampilkan</button></noscript>
        </div>
        <div class="col-12 small" style="color: var(--teks-muted);">
            Bulan depan belum bisa dipilih karena tanggal bayar tidak boleh melewati hari ini.
        </div>
    </form>

    {{-- 1b. Formulir Tambah Biaya --}}
    <section class="card jarak-bagian" id="catat-biaya" aria-labelledby="judul-catat">
        <div class="card-header">
            <h2 class="fs-6 fw-semibold mb-0" id="judul-catat">Tambah Biaya {{ $namaBulan }}</h2>
        </div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">Belum tersimpan. Periksa isian yang ditandai merah.</div>
            @endif

            <form method="POST" action="/biaya-operasional" class="form-catat" id="form-catat">
                @csrf
                <input type="hidden" name="halaman" value="{{ $halaman }}">

                {{-- Langkah pertama: jenis biaya. Tiga tombol asli (Tab untuk pindah, Enter/Spasi untuk memilih)
                     dengan aria-pressed. Tombolnya disembunyikan sampai JavaScript aktif; nilai terpilih dikirim lewat
                     isian tersembunyi "jenis". Tanpa JavaScript yang dipakai tiga radio di dalam noscript. --}}
                <span class="form-label d-block mb-2" id="label-jenis">Jenis biaya</span>
                <div class="pilih-jenis" role="group" aria-labelledby="label-jenis" aria-describedby="bantuan-jenis" id="tombol-jenis" hidden>
                    @foreach (['gas' => 'Gas', 'bulanan' => 'Bulanan', 'tak_terduga' => 'Tak terduga'] as $nilai => $label)
                        <button type="button" class="tombol-jenis" data-jenis="{{ $nilai }}" id="tombol-jenis-{{ $nilai }}"
                                aria-pressed="{{ $jenisTerpilih === $nilai ? 'true' : 'false' }}">{{ $label }}</button>
                    @endforeach
                </div>
                <input type="hidden" name="jenis" id="isian-jenis" value="{{ $jenisTerpilih }}" disabled>
                <noscript>
                    <fieldset class="pilih-jenis-radio">
                        <legend class="visually-hidden">Jenis biaya</legend>
                        @foreach (['gas' => 'Gas', 'bulanan' => 'Bulanan', 'tak_terduga' => 'Tak terduga'] as $nilai => $label)
                            <input type="radio" class="btn-check" name="jenis" id="jenis-{{ $nilai }}" value="{{ $nilai }}" autocomplete="off"
                                   @checked($jenisTerpilih === $nilai)>
                            <label class="btn btn-outline-primary" for="jenis-{{ $nilai }}">{{ $label }}</label>
                        @endforeach
                    </fieldset>
                </noscript>
                <div class="form-text" id="bantuan-jenis">Gas: setiap pembelian gas. Bulanan: sewa, listrik, air, gaji. Tak terduga: keperluan yang tidak rutin.</div>

                {{-- ===== Gas ===== --}}
                <div class="kelompok-isian" data-jenis="gas">
                    <div class="judul-kelompok">Diisi jika memilih Gas</div>
                    <div class="row g-2 align-items-start">
                        <div class="col-md-4">
                            <label for="gas-tanggal-tombol" class="form-label">Tanggal beli</label>
                            <x-input-tanggal name="gas[tanggal]" id="gas-tanggal" label="Tanggal beli gas"
                                             :value="$lama('gas', 'tanggal', $tanggalAwal)" :max="$hariIni" :invalid="(bool) $galat('gas', 'tanggal')" />
                            @if ($galat('gas', 'tanggal'))
                                <div class="invalid-feedback d-block">{{ $galat('gas', 'tanggal') }}</div>
                            @endif
                        </div>
                        <div class="col-md-3">
                            <label for="gas-tabung" class="form-label">Jumlah tabung</label>
                            <input type="number" id="gas-tabung" name="gas[jumlah_tabung]" min="1" max="20" step="1" inputmode="numeric"
                                   class="form-control @if ($galat('gas', 'jumlah_tabung')) is-invalid @endif"
                                   value="{{ $lama('gas', 'jumlah_tabung', '') }}" placeholder="1 sampai 20">
                            @if ($galat('gas', 'jumlah_tabung'))
                                <div class="invalid-feedback">{{ $galat('gas', 'jumlah_tabung') }}</div>
                            @endif
                        </div>
                        <div class="col-md-5">
                            <label for="gas-jumlah" class="form-label">Total harga</label>
                            <div class="input-group has-validation">
                                <span class="input-group-text">Rp</span>
                                <input type="text" id="gas-jumlah" name="gas[jumlah]" inputmode="numeric" autocomplete="off"
                                       class="form-control isian-rupiah @if ($galat('gas', 'jumlah')) is-invalid @endif"
                                       value="{{ $lama('gas', 'jumlah', '') }}" placeholder="total harga semua tabung">
                                @if ($galat('gas', 'jumlah'))
                                    <div class="invalid-feedback">{{ $galat('gas', 'jumlah') }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ===== Bulanan ===== --}}
                <div class="kelompok-isian" data-jenis="bulanan">
                    <div class="judul-kelompok">Diisi jika memilih Bulanan</div>
                    @if ($bulanSumber && $belumDicatat->isEmpty())
                        <p class="mb-2" style="color: var(--teks-muted);">Semua biaya bulanan {{ $namaBulan }} sudah dicatat.</p>
                    @endif
                    <div class="row g-2 align-items-start">
                        @if ($belumDicatat->isNotEmpty())
                            <div class="col-md-4">
                                <label for="bulanan-pilihan" class="form-label">Nama biaya</label>
                                {{-- Hanya biaya bulanan yang BELUM dicatat bulan ini. data-jumlah = jumlah di bulan sumber. --}}
                                <select id="bulanan-pilihan" name="bulanan[nama_pilihan]" class="form-select @if ($galat('bulanan', 'nama')) is-invalid @endif">
                                    @foreach ($belumDicatat as $baris)
                                        <option value="{{ $baris['nama'] }}" data-jumlah="{{ $ribuan($baris['jumlahLalu']) }}" @selected($pilihanBulanan === $baris['nama'])>{{ $baris['nama'] }}</option>
                                    @endforeach
                                    <option value="{{ BiayaOperasionalRequest::NAMA_BARU }}" data-jumlah="" @selected($pilihanBulanan === BiayaOperasionalRequest::NAMA_BARU)>Biaya bulanan baru...</option>
                                </select>
                                @if ($bulanSumber)
                                    <div class="form-text">Jumlah terisi dari {{ BiayaOperasional::namaBulan($bulanSumber) }}, boleh diganti.</div>
                                @endif
                            </div>
                        @endif
                        <div class="col-md-4" id="kolom-nama-baru">
                            <label for="bulanan-nama" class="form-label">
                                {{ $belumDicatat->isNotEmpty() ? 'Nama biaya bulanan baru' : 'Nama biaya' }}
                            </label>
                            <input type="text" id="bulanan-nama" name="bulanan[nama]" list="daftar-nama-bulanan" autocomplete="off"
                                   class="form-control @if ($galat('bulanan', 'nama')) is-invalid @endif"
                                   value="{{ $lama('bulanan', 'nama', '') }}" placeholder="contoh: Gaji Karyawan 2">
                            <datalist id="daftar-nama-bulanan">
                                @foreach ($daftarNamaBulanan as $nama)
                                    <option value="{{ $nama }}"></option>
                                @endforeach
                            </datalist>
                            @if ($belumDicatat->isNotEmpty())
                                <div class="form-text tanpa-js">Isi jika memilih "Biaya bulanan baru..." di daftar.</div>
                            @endif
                        </div>
                        <div class="col-md-4">
                            <label for="bulanan-jumlah" class="form-label">Jumlah</label>
                            <div class="input-group has-validation">
                                <span class="input-group-text">Rp</span>
                                <input type="text" id="bulanan-jumlah" name="bulanan[jumlah]" inputmode="numeric" autocomplete="off"
                                       class="form-control isian-rupiah @if ($galat('bulanan', 'jumlah')) is-invalid @endif"
                                       value="{{ $jumlahBulanan }}" placeholder="contoh: 450.000">
                                @if ($galat('bulanan', 'jumlah'))
                                    <div class="invalid-feedback">{{ $galat('bulanan', 'jumlah') }}</div>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="bulanan-tanggal-tombol" class="form-label">Tanggal bayar</label>
                            <x-input-tanggal name="bulanan[tanggal]" id="bulanan-tanggal" label="Tanggal bayar biaya bulanan"
                                             :value="$lama('bulanan', 'tanggal', $tanggalAwal)" :max="$hariIni" :invalid="(bool) $galat('bulanan', 'tanggal')" />
                            @if ($galat('bulanan', 'tanggal'))
                                <div class="invalid-feedback d-block">{{ $galat('bulanan', 'tanggal') }}</div>
                            @endif
                        </div>
                    </div>
                    @if ($galat('bulanan', 'nama'))
                        <div class="invalid-feedback d-block">
                            {{ $galat('bulanan', 'nama') }}
                            {{-- Nama bulanan sudah dicatat bulan ini: tautan ke halaman ubah biaya itu --}}
                            @if (session('biayaGanda'))
                                <a href="/biaya-operasional/{{ session('biayaGanda')['id'] }}/edit">{{ session('biayaGanda')['teks'] }}</a>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- ===== Tak terduga ===== --}}
                <div class="kelompok-isian" data-jenis="tak_terduga">
                    <div class="judul-kelompok">Diisi jika memilih Tak terduga</div>
                    <div class="row g-2 align-items-start">
                        <div class="col-md-4">
                            <label for="tt-nama" class="form-label">Nama barang/keperluan</label>
                            <input type="text" id="tt-nama" name="tak_terduga[nama]" autocomplete="off"
                                   class="form-control @if ($galat('tak_terduga', 'nama')) is-invalid @endif"
                                   value="{{ $lama('tak_terduga', 'nama', '') }}" placeholder="contoh: Sapu, Perbaikan kompor">
                            @if ($galat('tak_terduga', 'nama'))
                                <div class="invalid-feedback">{{ $galat('tak_terduga', 'nama') }}</div>
                            @endif
                        </div>
                        <div class="col-md-4">
                            <label for="tt-jumlah" class="form-label">Jumlah</label>
                            <div class="input-group has-validation">
                                <span class="input-group-text">Rp</span>
                                <input type="text" id="tt-jumlah" name="tak_terduga[jumlah]" inputmode="numeric" autocomplete="off"
                                       class="form-control isian-rupiah @if ($galat('tak_terduga', 'jumlah')) is-invalid @endif"
                                       value="{{ $lama('tak_terduga', 'jumlah', '') }}" placeholder="contoh: 25.000">
                                @if ($galat('tak_terduga', 'jumlah'))
                                    <div class="invalid-feedback">{{ $galat('tak_terduga', 'jumlah') }}</div>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="tt-tanggal-tombol" class="form-label">Tanggal bayar</label>
                            <x-input-tanggal name="tak_terduga[tanggal]" id="tt-tanggal" label="Tanggal bayar biaya tak terduga"
                                             :value="$lama('tak_terduga', 'tanggal', $tanggalAwal)" :max="$hariIni" :invalid="(bool) $galat('tak_terduga', 'tanggal')" />
                            @if ($galat('tak_terduga', 'tanggal'))
                                <div class="invalid-feedback d-block">{{ $galat('tak_terduga', 'tanggal') }}</div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary btn-simpan" id="tombol-simpan">Simpan</button>
                </div>
            </form>
        </div>
    </section>

    {{-- 1c. Daftar biaya bulan terpilih --}}
    <section class="card" aria-labelledby="judul-daftar">
        <div class="card-header">
            <h2 class="fs-6 fw-semibold mb-0" id="judul-daftar">Daftar Biaya {{ $namaBulan }}</h2>
        </div>

        {{-- Pengingat biaya bulanan yang belum dicatat: nama sebagai tombol garis kecil.
             Klik nama: formulir memilih Bulanan dengan nama itu (tanpa JavaScript lewat ?jenis=bulanan&nama=...). --}}
        @if ($belumDicatat->isNotEmpty())
            <div class="card-body pb-0 pengingat-bulanan">
                <div class="alert alert-warning mb-0">
                    <span>Belum dicatat:</span>
                    @foreach ($belumDicatat as $baris)
                        <a href="/biaya-operasional?bulan={{ $bulanTerpilih->month }}&tahun={{ $bulanTerpilih->year }}&jenis=bulanan&nama={{ urlencode($baris['nama']) }}#catat-biaya"
                           class="btn btn-sm btn-outline-primary tautan-belum" data-nama="{{ $baris['nama'] }}"
                           aria-label="Catat {{ $baris['nama'] }}">{{ $baris['nama'] }}</a>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($totalBulanIni == 0 && collect($kelompok)->every->isEmpty())
            {{-- Keadaan kosong: penyebab dan langkah berikutnya --}}
            <div class="card-body" style="color: var(--teks-muted);">
                Belum ada biaya untuk {{ $namaBulan }}. Catat lewat formulir di atas.
            </div>
        @else
            <div class="mt-3">
                @foreach ($kelompokJenis as $jenis => $info)
                    @php $daftar = $kelompok[$jenis]; @endphp
                    <section class="kelompok-biaya" aria-labelledby="judul-kelompok-{{ $jenis }}">
                        <div class="kepala-kelompok-biaya">
                            <h3 id="judul-kelompok-{{ $jenis }}">{{ $info['judul'] }}</h3>
                            @if ($daftar->isNotEmpty())
                                <span class="subtotal"><span class="label">Subtotal {{ strtolower($info['judul']) }}</span> {{ rupiah($daftar->sum('jumlah')) }}</span>
                            @endif
                        </div>
                        @if ($jenis === 'gas' && $daftar->isNotEmpty())
                            {{-- "N tabung", "N tabung + M pembelian belum dicatat", atau "belum dicatat" --}}
                            <div class="keterangan-kelompok">Jumlah tabung: {{ BiayaOperasional::teksTabung($daftar) }}</div>
                        @endif

                        @if ($daftar->isEmpty())
                            <div class="kelompok-kosong">{{ $info['kosong'] }}</div>
                        @else
                            <ul class="daftar-biaya">
                                @foreach ($daftar as $biaya)
                                    @php
                                        $tanggal = $biaya->tanggal->format('d/m/Y');
                                        $labelAria = $biaya->nama . ($biaya->jumlah_tabung ? ' ' . $biaya->jumlah_tabung . ' tabung' : '') . ' tanggal ' . $tanggal;
                                    @endphp
                                    <li class="baris-biaya">
                                        <div class="isi">
                                            <div class="nama-biaya">{{ $biaya->nama }}</div>
                                            {{-- Gas: ditambah keterangan tabung. Data lama tanpa jumlah tabung ditulis apa adanya. --}}
                                            <div class="rincian-biaya">{{ $tanggal . ($jenis === 'gas' ? ', ' . ($biaya->jumlah_tabung ? $biaya->jumlah_tabung . ' tabung' : 'jumlah tabung belum dicatat') : '') }}</div>
                                        </div>
                                        <div class="jumlah-biaya">{{ rupiah($biaya->jumlah) }}</div>
                                        <div class="kelola">
                                            <a href="/biaya-operasional/{{ $biaya->id }}/edit" class="btn btn-sm btn-outline-primary"
                                               aria-label="Ubah {{ $labelAria }}">Ubah</a>
                                            {{-- Membuka modal konfirmasi. Keterangan, bulan, jumlah, dan alamat hapus dibawa lewat data-* --}}
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modal-hapus"
                                                    data-nama="{{ $labelAria }}" data-periode="{{ $namaBulan }}" data-jumlah="{{ rupiah($biaya->jumlah) }}"
                                                    data-url="/biaya-operasional/{{ $biaya->id }}"
                                                    aria-label="Hapus {{ $labelAria }}">Hapus</button>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endforeach

                {{-- Total bulan ini, dengan pembanding terhadap bulan sebelumnya jika ada --}}
                <div class="kotak-total" id="total-bulan">
                    <span class="label">Total {{ $namaBulan }}</span>
                    <span class="angka">
                        {{ rupiah($totalBulanIni) }}
                        @if ($perbandingan)
                            <span class="perbandingan">
                                @if ($perbandingan['selisih'] > 0)
                                    naik {{ rupiah($perbandingan['selisih']) }} dari {{ $perbandingan['bulan'] }}
                                @elseif ($perbandingan['selisih'] < 0)
                                    turun {{ rupiah(abs($perbandingan['selisih'])) }} dari {{ $perbandingan['bulan'] }}
                                @else
                                    sama dengan {{ $perbandingan['bulan'] }}
                                @endif
                            </span>
                        @endif
                    </span>
                </div>
            </div>
        @endif
    </section>

    {{-- Modal konfirmasi hapus (satu untuk semua baris). Bisa ditutup dengan Batal, tombol X, atau Escape. --}}
    <div class="modal fade" id="modal-hapus" tabindex="-1" aria-labelledby="judul-modal-hapus" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="judul-modal-hapus">Hapus biaya?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body" id="isi-modal-hapus"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    {{-- Alamat (action) diisi JavaScript sesuai baris yang dipilih --}}
                    <form method="POST" id="form-hapus" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Hapus</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const ambil = (id) => document.getElementById(id);
            const NAMA_BARU = @json(BiayaOperasionalRequest::NAMA_BARU);

            // Pilihan bulan langsung berpindah saat diubah.
            ambil('form-bulan').addEventListener('change', (event) => event.currentTarget.submit());

            // ===== Formulir Tambah Biaya =====
            // Dengan JavaScript hanya kelompok isian jenis terpilih yang tampil. Tanpa JavaScript ketiganya tampil,
            // dan server hanya memakai kelompok jenis yang dipilih (lihat BiayaOperasionalRequest).
            const form = ambil('form-catat');
            form.classList.add('js-aktif');
            document.querySelectorAll('.tanpa-js').forEach((e) => e.classList.add('d-none'));

            // Tombol jenis tampil dan isian tersembunyi "jenis" ikut terkirim (radio noscript tidak dipakai).
            ambil('tombol-jenis').hidden = false;
            ambil('isian-jenis').disabled = false;
            function pilihJenis(jenis) {
                ambil('isian-jenis').value = jenis;
                form.querySelectorAll('.tombol-jenis').forEach((tombol) => {
                    tombol.setAttribute('aria-pressed', tombol.dataset.jenis === jenis ? 'true' : 'false');
                });
                form.querySelectorAll('.kelompok-isian').forEach((kelompok) => { kelompok.hidden = kelompok.dataset.jenis !== jenis; });
            }
            form.querySelectorAll('.tombol-jenis').forEach((tombol) => tombol.addEventListener('click', () => pilihJenis(tombol.dataset.jenis)));
            pilihJenis(ambil('isian-jenis').value);

            // Bulanan: kolom nama baru hanya tampil jika memilih "Biaya bulanan baru...".
            // Memilih nama dari daftar langsung mengisi Jumlah dengan jumlah bulan sumber (tetap bisa diganti).
            const pilihan = ambil('bulanan-pilihan');
            function aturNamaBaru() {
                if (!pilihan) return; // semua sudah dicatat: hanya kolom nama baru
                ambil('kolom-nama-baru').hidden = pilihan.value !== NAMA_BARU;
            }
            if (pilihan) {
                pilihan.addEventListener('change', () => {
                    ambil('bulanan-jumlah').value = pilihan.selectedOptions[0].dataset.jumlah || '';
                    aturNamaBaru();
                    if (pilihan.value === NAMA_BARU) ambil('bulanan-nama').focus();
                });
            }
            aturNamaBaru();

            // Pengingat "Belum dicatat": klik nama memilih Bulanan dengan nama itu, lalu menggulir ke formulir.
            // Tanpa JavaScript tautannya tetap bekerja (server memilihkan lewat ?jenis=bulanan&nama=...).
            document.querySelectorAll('.tautan-belum').forEach((tautan) => {
                tautan.addEventListener('click', (event) => {
                    if (!pilihan) return;
                    event.preventDefault();
                    pilihJenis('bulanan');
                    pilihan.value = tautan.dataset.nama;
                    pilihan.dispatchEvent(new Event('change'));
                    ambil('catat-biaya').scrollIntoView({ behavior: 'smooth', block: 'start' });
                    ambil('bulanan-jumlah').focus({ preventScroll: true });
                });
            });

            // Isian rupiah: hanya angka, tampil dengan titik ribuan saat diketik (2500000 -> 2.500.000).
            // formatRibuan() dari public/js/format.js. Titiknya dibuang lagi di BiayaOperasionalRequest.
            document.querySelectorAll('.isian-rupiah').forEach((kolom) => {
                const rapikan = () => {
                    const angka = kolom.value.replace(/\D/g, '').slice(0, 12);
                    kolom.value = angka === '' ? '' : formatRibuan(Number(angka));
                };
                kolom.addEventListener('input', rapikan);
                rapikan();
            });

            // Setelah Simpan ditekan, tombol nonaktif bertuliskan "Menyimpan..." supaya biaya tidak tercatat dua kali.
            form.addEventListener('submit', (event) => {
                if (form.dataset.terkirim) { event.preventDefault(); return; }
                form.dataset.terkirim = '1';
                ambil('tombol-simpan').disabled = true;
                ambil('tombol-simpan').textContent = 'Menyimpan...';
            });
            // Kembali lewat tombol Back browser (halaman dari cache): muat ulang supaya formulir bisa dipakai lagi.
            window.addEventListener('pageshow', (event) => { if (event.persisted) window.location.reload(); });

            // Setelah simpan gagal, fokus ke isian pertama yang ditandai merah (di kelompok yang terbuka).
            const pertama = form.querySelector('.kelompok-isian:not([hidden]) .is-invalid');
            if (pertama) pertama.focus();

            // ===== Modal hapus =====
            // Saat modal akan tampil, isi judul, keterangan, dan alamat hapus dari tombol yang diklik.
            // Teks diisi lewat textContent supaya aman walaupun nama mengandung tanda khusus.
            ambil('modal-hapus').addEventListener('show.bs.modal', (event) => {
                const data = event.relatedTarget.dataset;
                ambil('judul-modal-hapus').textContent = `Hapus biaya ${data.nama}?`;
                ambil('isi-modal-hapus').textContent = `Jumlah ${data.jumlah}. Laba bersih ${data.periode} di Laporan Laba Rugi ikut berubah.`;
                ambil('form-hapus').action = data.url;
            });
        })();
    </script>
@endsection
