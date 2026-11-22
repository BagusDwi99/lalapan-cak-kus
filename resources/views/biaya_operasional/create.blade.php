@extends('layouts.app')

@section('judul', 'Tambah Biaya Operasional')

@section('konten')
    @use('App\Models\BiayaOperasional')

    @php
        $namaBulan = BiayaOperasional::namaBulan($bulanTerpilih);
        $halaman = $bulanTerpilih->format('Y-m'); // dikirim ulang supaya setelah simpan kembali ke bulan ini
        $hariIni = today()->toDateString();
        $tanggalAwal = $tanggalBawaan->toDateString();

        // Setiap formulir di halaman ini punya penanda "bagian". Jika simpan gagal divalidasi,
        // pesan galat dan isian sebelumnya hanya ditampilkan di formulir yang tadi dikirim.
        $bagianGagal = old('bagian');
        $galatDi = fn (string $bagian, string $kolom) => $bagianGagal === $bagian ? $errors->first($kolom) : null;
        $lama = fn (string $bagian, string $kolom, $bawaan) => $bagianGagal === $bagian ? old($kolom, $bawaan) : $bawaan;
        // Rupiah untuk isian: 2500000 -> "2.500.000".
        $ribuan = fn ($nilai) => $nilai === null || $nilai === '' ? '' : number_format((float) $nilai, 0, ',', '.');
    @endphp

    <style>
        /* Daftar periksa biaya bulanan: Nama | Status atau isian | Tombol */
        .baris-periksa {
            display: grid; gap: 12px; align-items: start; padding: 12px 20px; border-bottom: 1px solid var(--card-border);
            grid-template-columns: minmax(160px, 1.2fr) minmax(0, 3fr);
        }
        .baris-periksa:last-child { border-bottom: 0; }
        .nama-periksa { font-weight: 600; padding-top: 7px; }
        .status-sudah { color: #1E5B35; padding-top: 7px; }
        .status-belum { font-size: 12px; font-weight: 600; color: #7A5C18; }
        /* Isian satu baris: Jumlah | Tanggal | Tombol */
        .isian-baris { display: grid; gap: 8px; grid-template-columns: minmax(150px, 1fr) minmax(150px, 1fr) auto; align-items: start; }
        .judul-bagian-kecil { font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--teks-muted); }
        .tabel-ringkas :is(th, td):first-child { padding-left: 20px; }
        .tabel-ringkas :is(th, td):last-child { padding-right: 20px; }
        /* Layar lebar: tombol sejajar dengan isian yang berlabel (jarak atas setinggi label) */
        @media (min-width: 768px) { .tombol-sejajar { margin-top: 32px; } }

        /* HP: semua isian bertumpuk, tombol selebar baris dan minimal 44px */
        @media (max-width: 767.98px) {
            .baris-periksa { grid-template-columns: minmax(0, 1fr); padding: 14px 16px; }
            .nama-periksa, .status-sudah { padding-top: 0; }
            .isian-baris { grid-template-columns: minmax(0, 1fr); }
            .isian-baris .btn, .form-bagian .btn { width: 100%; min-height: 44px; }
        }
    </style>

    <x-kepala-halaman judul="Tambah Biaya Operasional" keterangan="Catat setiap biaya pada tanggal dibayar. Pilih bulan, lalu isi bagian yang sesuai.">
        <a href="/biaya-operasional?bulan={{ $bulanTerpilih->month }}&tahun={{ $bulanTerpilih->year }}" class="btn btn-outline-secondary">Lihat Daftar Biaya</a>
    </x-kepala-halaman>

    {{-- Pilihan bulan: langsung berpindah saat diubah. Paling lambat bulan berjalan. --}}
    <form method="GET" action="/biaya-operasional/create" class="row g-2 align-items-end jarak-bagian" id="form-bulan" aria-label="Pilih bulan biaya">
        @include('partials.pilih_periode', ['bulanTerpilih' => $bulanTerpilih->month, 'tahunTerpilih' => $bulanTerpilih->year])
        <div class="col-12 small" style="color: var(--teks-muted);">
            Bulan depan belum bisa dipilih karena tanggal bayar tidak boleh melewati hari ini.
        </div>
    </form>

    {{-- Galat yang tidak terkait formulir mana pun (misalnya jenis biaya tidak valid) --}}
    @if ($errors->any() && ! $bagianGagal)
        <div class="alert alert-danger" role="alert">Belum tersimpan: {{ $errors->first() }}</div>
    @endif

    {{-- ===================== a. Biaya bulanan ===================== --}}
    <section class="card jarak-bagian" aria-labelledby="judul-bulanan">
        <div class="card-header">
            <h2 class="fs-6 fw-semibold mb-0" id="judul-bulanan">Biaya bulanan {{ $namaBulan }}</h2>
            <div class="small" style="color: var(--teks-muted);">
                @if ($bulanSumber)
                    Daftar diambil dari biaya bulanan {{ BiayaOperasional::namaBulan($bulanSumber) }}. Satu nama hanya dicatat sekali dalam sebulan.
                @else
                    Sewa, listrik, air, gaji. Satu nama hanya dicatat sekali dalam sebulan.
                @endif
            </div>
        </div>

        @if ($daftarPeriksa->isEmpty())
            <div class="card-body" style="color: var(--teks-muted);">
                Belum ada biaya bulanan sebelum {{ $namaBulan }} yang bisa dijadikan daftar periksa.
                Catat lewat isian "Biaya bulanan baru" di bawah.
            </div>
        @else
            <div>
                @foreach ($daftarPeriksa as $baris)
                    @php
                        $bagian = 'periksa-' . md5(mb_strtolower($baris['nama']));
                        $idTanggal = 'tanggal-' . $bagian;
                        $idJumlah = 'jumlah-' . $bagian;
                    @endphp
                    <div class="baris-periksa">
                        <div class="nama-periksa">{{ $baris['nama'] }}</div>
                        @if ($baris['tercatat'])
                            <div class="status-sudah">
                                <strong>Sudah dicatat</strong>, tanggal {{ $baris['tercatat']->tanggal->format('d/m/Y') }},
                                {{ rupiah($baris['tercatat']->jumlah) }}.
                                <a href="/biaya-operasional/{{ $baris['tercatat']->id }}/edit">Ubah</a>
                            </div>
                        @else
                            <form method="POST" action="/biaya-operasional" class="form-bagian">
                                @csrf
                                <input type="hidden" name="jenis" value="bulanan">
                                <input type="hidden" name="nama" value="{{ $baris['nama'] }}">
                                <input type="hidden" name="bagian" value="{{ $bagian }}">
                                <input type="hidden" name="halaman" value="{{ $halaman }}">
                                <div class="status-belum mb-1">Belum</div>
                                <div class="isian-baris">
                                    <div>
                                        <label for="{{ $idJumlah }}" class="visually-hidden">Jumlah {{ $baris['nama'] }}</label>
                                        <div class="input-group has-validation">
                                            <span class="input-group-text">Rp</span>
                                            <input type="text" id="{{ $idJumlah }}" name="jumlah" inputmode="numeric" autocomplete="off"
                                                   class="form-control isian-rupiah @if ($galatDi($bagian, 'jumlah')) is-invalid @endif"
                                                   value="{{ $lama($bagian, 'jumlah', $ribuan($baris['jumlahLalu'])) }}" placeholder="jumlah">
                                            @if ($galatDi($bagian, 'jumlah'))
                                                <div class="invalid-feedback">{{ $galatDi($bagian, 'jumlah') }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    <div>
                                        <label for="{{ $idTanggal }}-tombol" class="visually-hidden">Tanggal bayar {{ $baris['nama'] }}</label>
                                        <x-input-tanggal name="tanggal" :id="$idTanggal" :label="'Tanggal bayar ' . $baris['nama']"
                                                         :value="$lama($bagian, 'tanggal', $tanggalAwal)" :max="$hariIni"
                                                         :invalid="(bool) $galatDi($bagian, 'tanggal')" />
                                        @if ($galatDi($bagian, 'tanggal'))
                                            <div class="invalid-feedback d-block">{{ $galatDi($bagian, 'tanggal') }}</div>
                                        @endif
                                    </div>
                                    <button type="submit" class="btn btn-primary" aria-label="Catat {{ $baris['nama'] }}">Catat</button>
                                </div>
                                @if ($galatDi($bagian, 'nama'))
                                    <div class="invalid-feedback d-block">
                                        {{ $galatDi($bagian, 'nama') }}
                                        @if (session('biayaGanda'))
                                            <a href="/biaya-operasional/{{ session('biayaGanda')['id'] }}/edit">{{ session('biayaGanda')['teks'] }}</a>
                                        @endif
                                    </div>
                                @endif
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Biaya bulanan yang belum pernah ada, misalnya karyawan baru --}}
        @php $bagian = 'bulanan-baru'; @endphp
        <div class="card-body border-top">
            <h3 class="judul-bagian-kecil mb-2">Biaya bulanan baru</h3>
            <form method="POST" action="/biaya-operasional" class="form-bagian">
                @csrf
                <input type="hidden" name="jenis" value="bulanan">
                <input type="hidden" name="bagian" value="{{ $bagian }}">
                <input type="hidden" name="halaman" value="{{ $halaman }}">
                <div class="row g-2 align-items-start">
                    <div class="col-md-4">
                        <label for="nama-bulanan-baru" class="form-label">Nama biaya</label>
                        <input type="text" id="nama-bulanan-baru" name="nama" list="daftar-nama-bulanan" autocomplete="off"
                               class="form-control @if ($galatDi($bagian, 'nama')) is-invalid @endif"
                               value="{{ $lama($bagian, 'nama', '') }}" placeholder="contoh: Gaji Karyawan 2">
                        <datalist id="daftar-nama-bulanan">
                            @foreach ($daftarNamaBulanan as $nama)
                                <option value="{{ $nama }}"></option>
                            @endforeach
                        </datalist>
                        @if ($galatDi($bagian, 'nama'))
                            <div class="invalid-feedback">
                                {{ $galatDi($bagian, 'nama') }}
                                @if (session('biayaGanda'))
                                    <a href="/biaya-operasional/{{ session('biayaGanda')['id'] }}/edit">{{ session('biayaGanda')['teks'] }}</a>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="col-md-3">
                        <label for="jumlah-bulanan-baru" class="form-label">Jumlah</label>
                        <div class="input-group has-validation">
                            <span class="input-group-text">Rp</span>
                            <input type="text" id="jumlah-bulanan-baru" name="jumlah" inputmode="numeric" autocomplete="off"
                                   class="form-control isian-rupiah @if ($galatDi($bagian, 'jumlah')) is-invalid @endif"
                                   value="{{ $lama($bagian, 'jumlah', '') }}" placeholder="contoh: 450.000">
                            @if ($galatDi($bagian, 'jumlah'))
                                <div class="invalid-feedback">{{ $galatDi($bagian, 'jumlah') }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="tanggal-bulanan-baru-tombol" class="form-label">Tanggal bayar</label>
                        <x-input-tanggal name="tanggal" id="tanggal-bulanan-baru" label="Tanggal bayar biaya bulanan baru"
                                         :value="$lama($bagian, 'tanggal', $tanggalAwal)" :max="$hariIni" :invalid="(bool) $galatDi($bagian, 'tanggal')" />
                        @if ($galatDi($bagian, 'tanggal'))
                            <div class="invalid-feedback d-block">{{ $galatDi($bagian, 'tanggal') }}</div>
                        @endif
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100 tombol-sejajar">Catat</button>
                    </div>
                </div>
            </form>
        </div>
    </section>

    {{-- ===================== b. Gas ===================== --}}
    @php $bagian = 'gas'; @endphp
    <section class="card jarak-bagian" aria-labelledby="judul-gas">
        <div class="card-header">
            <h2 class="fs-6 fw-semibold mb-0" id="judul-gas">Gas LPG {{ $namaBulan }}</h2>
            <div class="small" style="color: var(--teks-muted);">Catat setiap pembelian gas. Boleh berkali-kali dalam sehari.</div>
        </div>
        <div class="card-body">
            <form method="POST" action="/biaya-operasional" class="form-bagian">
                @csrf
                <input type="hidden" name="jenis" value="gas">
                <input type="hidden" name="bagian" value="{{ $bagian }}">
                <input type="hidden" name="halaman" value="{{ $halaman }}">
                <div class="row g-2 align-items-start">
                    <div class="col-md-3">
                        <label for="tanggal-gas-tombol" class="form-label">Tanggal beli</label>
                        <x-input-tanggal name="tanggal" id="tanggal-gas" label="Tanggal beli gas"
                                         :value="$lama($bagian, 'tanggal', $tanggalAwal)" :max="$hariIni" :invalid="(bool) $galatDi($bagian, 'tanggal')" />
                        @if ($galatDi($bagian, 'tanggal'))
                            <div class="invalid-feedback d-block">{{ $galatDi($bagian, 'tanggal') }}</div>
                        @endif
                    </div>
                    <div class="col-md-2">
                        <label for="tabung-gas" class="form-label">Jumlah tabung</label>
                        <input type="number" id="tabung-gas" name="jumlah_tabung" min="1" max="20" step="1" inputmode="numeric"
                               class="form-control @if ($galatDi($bagian, 'jumlah_tabung')) is-invalid @endif"
                               value="{{ $lama($bagian, 'jumlah_tabung', '') }}" placeholder="1 sampai 20">
                        @if ($galatDi($bagian, 'jumlah_tabung'))
                            <div class="invalid-feedback">{{ $galatDi($bagian, 'jumlah_tabung') }}</div>
                        @endif
                    </div>
                    <div class="col-md-4">
                        <label for="jumlah-gas" class="form-label">Jumlah</label>
                        <div class="input-group has-validation">
                            <span class="input-group-text">Rp</span>
                            <input type="text" id="jumlah-gas" name="jumlah" inputmode="numeric" autocomplete="off"
                                   class="form-control isian-rupiah @if ($galatDi($bagian, 'jumlah')) is-invalid @endif"
                                   value="{{ $lama($bagian, 'jumlah', '') }}" placeholder="total harga semua tabung">
                            @if ($galatDi($bagian, 'jumlah'))
                                <div class="invalid-feedback">{{ $galatDi($bagian, 'jumlah') }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100 tombol-sejajar">Catat gas</button>
                    </div>
                </div>
            </form>
        </div>

        {{-- Gas yang sudah dicatat bulan ini, untuk dicek --}}
        @if ($gas->isEmpty())
            <div class="card-body border-top pt-3" style="color: var(--teks-muted);">Belum ada pembelian gas pada {{ $namaBulan }}.</div>
        @else
            <table class="table align-middle mb-0 tabel-ringkas border-top">
                <caption class="visually-hidden">Pembelian gas {{ $namaBulan }}</caption>
                <thead class="table-light">
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col" class="text-end">Tabung</th>
                        <th scope="col" class="text-end">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($gas as $g)
                        <tr>
                            <td>{{ $g->tanggal->format('d/m/Y') }}</td>
                            <td class="text-end">{!! $g->jumlah_tabung ? e($g->jumlah_tabung) : '<span style="color: var(--teks-muted);">belum dicatat</span>' !!}</td>
                            <td class="text-end">{{ rupiah($g->jumlah) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td>Total</td>
                        {{-- "N tabung", "N tabung + M pembelian belum dicatat", atau "belum dicatat" --}}
                        <td class="text-end">{{ BiayaOperasional::teksTabung($gas) }}</td>
                        <td class="text-end">{{ rupiah($gas->sum('jumlah')) }}</td>
                    </tr>
                </tfoot>
            </table>
        @endif
    </section>

    {{-- ===================== c. Biaya tak terduga ===================== --}}
    @php $bagian = 'tak-terduga'; @endphp
    <section class="card jarak-bagian" aria-labelledby="judul-tak-terduga">
        <div class="card-header">
            <h2 class="fs-6 fw-semibold mb-0" id="judul-tak-terduga">Biaya tak terduga {{ $namaBulan }}</h2>
            <div class="small" style="color: var(--teks-muted);">Keperluan yang tidak rutin, misalnya sapu atau perbaikan kompor.</div>
        </div>
        <div class="card-body">
            <form method="POST" action="/biaya-operasional" class="form-bagian">
                @csrf
                <input type="hidden" name="jenis" value="tak_terduga">
                <input type="hidden" name="bagian" value="{{ $bagian }}">
                <input type="hidden" name="halaman" value="{{ $halaman }}">
                <div class="row g-2 align-items-start">
                    <div class="col-md-4">
                        <label for="nama-tak-terduga" class="form-label">Nama barang/keperluan</label>
                        <input type="text" id="nama-tak-terduga" name="nama" autocomplete="off"
                               class="form-control @if ($galatDi($bagian, 'nama')) is-invalid @endif"
                               value="{{ $lama($bagian, 'nama', '') }}" placeholder="contoh: Sapu, Perbaikan kompor">
                        @if ($galatDi($bagian, 'nama'))
                            <div class="invalid-feedback">{{ $galatDi($bagian, 'nama') }}</div>
                        @endif
                    </div>
                    <div class="col-md-3">
                        <label for="jumlah-tak-terduga" class="form-label">Jumlah</label>
                        <div class="input-group has-validation">
                            <span class="input-group-text">Rp</span>
                            <input type="text" id="jumlah-tak-terduga" name="jumlah" inputmode="numeric" autocomplete="off"
                                   class="form-control isian-rupiah @if ($galatDi($bagian, 'jumlah')) is-invalid @endif"
                                   value="{{ $lama($bagian, 'jumlah', '') }}" placeholder="contoh: 25.000">
                            @if ($galatDi($bagian, 'jumlah'))
                                <div class="invalid-feedback">{{ $galatDi($bagian, 'jumlah') }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="tanggal-tak-terduga-tombol" class="form-label">Tanggal bayar</label>
                        <x-input-tanggal name="tanggal" id="tanggal-tak-terduga" label="Tanggal bayar biaya tak terduga"
                                         :value="$lama($bagian, 'tanggal', $tanggalAwal)" :max="$hariIni" :invalid="(bool) $galatDi($bagian, 'tanggal')" />
                        @if ($galatDi($bagian, 'tanggal'))
                            <div class="invalid-feedback d-block">{{ $galatDi($bagian, 'tanggal') }}</div>
                        @endif
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100 tombol-sejajar">Catat biaya</button>
                    </div>
                </div>
            </form>
        </div>

        @if ($takTerduga->isEmpty())
            <div class="card-body border-top pt-3" style="color: var(--teks-muted);">Belum ada biaya tak terduga pada {{ $namaBulan }}.</div>
        @else
            <table class="table align-middle mb-0 tabel-ringkas border-top">
                <caption class="visually-hidden">Biaya tak terduga {{ $namaBulan }}</caption>
                <thead class="table-light">
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Nama</th>
                        <th scope="col" class="text-end">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($takTerduga as $biaya)
                        <tr>
                            <td>{{ $biaya->tanggal->format('d/m/Y') }}</td>
                            <td>{{ $biaya->nama }}</td>
                            <td class="text-end">{{ rupiah($biaya->jumlah) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2">Total</td>
                        <td class="text-end">{{ rupiah($takTerduga->sum('jumlah')) }}</td>
                    </tr>
                </tfoot>
            </table>
        @endif
    </section>

    <script>
        (function () {
            // Pilihan bulan langsung berpindah saat diubah.
            document.getElementById('form-bulan').addEventListener('change', (event) => event.currentTarget.submit());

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

            // Setelah tombol ditekan, tombol nonaktif bertuliskan "Menyimpan..." supaya biaya tidak tercatat dua kali.
            document.querySelectorAll('.form-bagian').forEach((form) => {
                form.addEventListener('submit', (event) => {
                    if (form.dataset.terkirim) { event.preventDefault(); return; }
                    form.dataset.terkirim = '1';
                    const tombol = form.querySelector('button[type="submit"]');
                    tombol.disabled = true;
                    tombol.textContent = 'Menyimpan...';
                });
            });
            // Kembali lewat tombol Back browser (halaman dari cache): formulir bisa dipakai lagi.
            window.addEventListener('pageshow', (event) => {
                if (event.persisted) window.location.reload();
            });

            // Setelah simpan gagal, fokus ke isian pertama yang ditandai merah.
            const pertama = document.querySelector('.form-bagian .is-invalid');
            if (pertama) pertama.focus();
        })();
    </script>
@endsection
