{{-- Halaman Dashboard (alamat /dasbor) memakai kerangka layouts/app.blade.php. Angka dihitung di DasborService. --}}
@extends('layouts.app')

@section('judul', 'Dashboard')

@section('konten')
    @php
        // Format tampilan gaya Indonesia (bukan rumus).
        $angka = fn ($nilai) => Number::format($nilai, maxPrecision: 2, locale: 'id');
        $namaBulan = today()->locale('id')->translatedFormat('F Y');
        $tertinggi = $grafik['tertinggi'];
    @endphp

    <style>
        /* Lencana pembanding penjualan dengan kemarin. Turun memakai warna netral, bukan merah:
           merah hanya untuk stok, galat, dan hapus. */
        .lencana-naik  { background: var(--hijau-tipis); color: var(--hijau); }
        .lencana-turun { background: var(--latar-segmen); color: #36434F; }
        .kartu-menipis-ada { --bs-card-border-color: #F4C7C1; }
        /* Ringkasan bulan: jarak dalam sel 4px (bawaan 8px), supaya label dan angka uang muat satu baris di kartu 1/3 (1200px) */
        #kartu-ringkasan-bulan .table > :not(caption) > * > * { padding-left: 4px; padding-right: 4px; }
        #kartu-ringkasan-bulan .table > :not(caption) > * > .ps-0 { padding-left: 0; }
        #kartu-ringkasan-bulan .table > :not(caption) > * > .pe-0 { padding-right: 0; }

        /* Menu terlaris: nomor dalam lingkaran 28px, nama tebal, porsi di kanan */
        .daftar-terlaris { list-style: none; margin: 0; padding: 0; }
        .daftar-terlaris li { display: flex; align-items: center; gap: 12px; padding: 12px 20px; border-bottom: 1px solid var(--garis-pemisah); }
        .daftar-terlaris li:last-child { border-bottom: 0; }
        .nomor-peringkat {
            flex-shrink: 0; width: 28px; height: 28px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;
            font-size: 13px; font-weight: 700; background: #EEF3F6; color: #0A4870;
        }
        .daftar-terlaris li:first-child .nomor-peringkat { background: var(--primary); color: #fff; }
        .nama-terlaris { flex: 1; font-weight: 700; min-width: 0; }
        .porsi-terlaris { color: var(--teks-muted); white-space: nowrap; }

        /* Ringkasan bulan: laba bersih hijau; rugi memakai warna teks biasa dengan lencana kuning "Rugi" */
        .angka-laba { color: var(--hijau); }

        /* Bilah sisa stok terhadap minimum: latar merah sangat tipis, isi merah sesuai persen */
        .sisa-minimum { display: inline-flex; align-items: center; gap: 8px; justify-content: flex-end; }
        .bilah-sisa { width: 90px; height: 6px; border-radius: 999px; background: var(--danger-tipis); overflow: hidden; }
        .bilah-sisa > span { display: block; height: 100%; border-radius: 999px; background: var(--danger); }
        .persen-sisa { min-width: 38px; text-align: right; }

        /* Tabel bahan menipis bertumpuk di layar HP (5 kolom tidak muat di 375px):
           nama bahan selebar baris, angka di bawahnya sebagai pasangan label dan nilai, bilah sisa ikut tampil. */
        @media (max-width: 575.98px) {
            .tabel-menipis thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
            .tabel-menipis, .tabel-menipis tbody, .tabel-menipis tr { display: block; }
            .tabel-menipis tr { padding: 8px 0; border-bottom: 1px solid var(--card-border); }
            .tabel-menipis tr:last-child { border-bottom: 0; }
            .tabel-menipis td { display: flex; justify-content: space-between; align-items: center; gap: 12px; border: 0 !important; padding: 3px 16px !important; text-align: right !important; }
            .tabel-menipis td::before { content: attr(data-label); color: var(--teks-muted); text-align: left; font-weight: 400; }
            .tabel-menipis td:first-child { display: block; text-align: left !important; font-weight: 700; }
            .tabel-menipis td:first-child::before { content: none; }
        }
        /* Layar sentuh: tautan Lihat Laba Rugi setinggi minimal 44px */
        @media (pointer: coarse) {
            .tautan-laba-rugi { display: inline-flex; align-items: center; min-height: 44px; }
        }
    </style>

    <div class="jarak-bagian">
        <h1 class="h3 mb-1">Dashboard</h1>
        <div class="text-body-secondary">
            Selamat datang, {{ auth()->user()->name }}.
            Hari ini {{ today()->locale('id')->translatedFormat('l, j F Y') }}.
        </div>
    </div>

    {{-- Pita status tutup buku hari ini (dipertahankan), dengan tombol garis ke Transaksi Harian (tempat tutup buku). --}}
    @if ($tutupBukuHariIni)
        <div class="alert alert-success d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span><strong>Sudah tutup buku.</strong> Hari ini ditutup pada pukul {{ $tutupBukuHariIni->created_at->format('H:i') }}.</span>
            <a href="/transaksi-harian" class="btn btn-sm btn-outline-primary">Lihat Transaksi Harian</a>
        </div>
    @else
        <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span><strong>Belum tutup buku.</strong> Lakukan tutup buku di akhir hari operasional.</span>
            <a href="/transaksi-harian" class="btn btn-sm btn-outline-primary">Ke Transaksi Harian</a>
        </div>
    @endif

    {{-- Tiga kartu ringkasan hari ini. h-100: semua kartu sama tinggi. --}}
    <div class="row g-bagian jarak-bagian">
        {{-- a. Penjualan hari ini, dibandingkan dengan kemarin --}}
        <div class="col-md-4">
            <div class="card h-100" id="kartu-penjualan"><div class="card-body">
                <div class="label-kartu">Penjualan hari ini</div>
                <div class="angka-besar mt-2">{{ rupiah($penjualanHariIni) }}</div>
                <div class="mt-2">
                    @switch($pembandingKemarin['jenis'])
                        @case('naik')
                            <span class="badge lencana-naik">Naik {{ $pembandingKemarin['persen'] }}% dari kemarin</span>
                            @break
                        @case('turun')
                            <span class="badge lencana-turun">Turun {{ $pembandingKemarin['persen'] }}% dari kemarin</span>
                            @break
                        @case('sama')
                            <span class="small text-body-secondary">Sama dengan kemarin</span>
                            @break
                        @default
                            <span class="small text-body-secondary">Kemarin belum ada penjualan</span>
                    @endswitch
                </div>
            </div></div>
        </div>

        {{-- b. Transaksi hari ini --}}
        <div class="col-md-4">
            <div class="card h-100"><div class="card-body">
                <div class="label-kartu">Transaksi hari ini</div>
                <div class="angka-besar mt-2">{{ $jumlahTransaksiHariIni }} <span class="fs-6 fw-normal">nota</span></div>
                <div class="small text-body-secondary mt-2">{{ $porsiHariIni }} porsi terjual</div>
            </div></div>
        </div>

        {{-- c. Bahan baku menipis: merah hanya jika ada yang menipis. Rinciannya di tabel bawah. --}}
        <div class="col-md-4">
            <div class="card h-100 {{ $jumlahMenipis > 0 ? 'kartu-menipis-ada' : '' }}" id="kartu-menipis"><div class="card-body">
                <div class="label-kartu">Bahan baku menipis</div>
                <div class="angka-besar mt-2 {{ $jumlahMenipis > 0 ? 'text-danger' : '' }}">
                    {{ $jumlahMenipis }} <span class="fs-6 fw-normal">bahan</span>
                </div>
                <div class="small text-body-secondary mt-2">
                    @if ($jumlahMenipis > 0)
                        {{ $bahanMenipis->take(2)->pluck('nama')->join(', ') }}@if ($jumlahMenipis > 2) dan {{ $jumlahMenipis - 2 }} lainnya @endif
                    @else
                        Semua stok aman
                    @endif
                </div>
            </div></div>
        </div>
    </div>

    {{-- Baris 1: grafik (2/3) dan menu terlaris (1/3). Di layar sempit menumpuk ke bawah. --}}
    <div class="row g-bagian jarak-bagian">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="fw-semibold">Penjualan harian, 14 hari terakhir</span>
                    <span class="small text-body-secondary fw-normal">
                        @if ($tertinggi['nilai'] > 0)
                            Tertinggi {{ rupiah($tertinggi['nilai']) }} ({{ $tertinggi['singkat'] }})
                        @else
                            Belum ada penjualan
                        @endif
                    </span>
                </div>
                <div class="card-body">
                    <div style="position: relative; height: 260px;">
                        <canvas id="grafik-penjualan" role="img"
                                aria-label="Grafik batang penjualan harian {{ $grafik['awal'] }} sampai {{ $grafik['akhir'] }}, terendah {{ rupiah($grafik['terendah']) }}, tertinggi {{ rupiah($tertinggi['nilai']) }}@if ($tertinggi['nilai'] > 0) pada {{ $tertinggi['tanggal'] }}@endif."></canvas>
                    </div>
                    <div class="small text-body-secondary mt-2">Batang paling kanan adalah hari ini, yang masih berjalan.</div>
                </div>
            </div>
        </div>

        {{-- Lima menu terlaris bulan ini (menu utama), berdasarkan porsi --}}
        <div class="col-lg-4">
            <div class="card h-100" id="kartu-terlaris">
                <div class="card-header">Menu terlaris {{ $namaBulan }}</div>
                @if (count($menuTerlaris) > 0)
                    <ol class="daftar-terlaris">
                        @foreach ($menuTerlaris as $urutan => $menu)
                            <li>
                                <span class="nomor-peringkat" aria-hidden="true">{{ $urutan + 1 }}</span>
                                <span class="nama-terlaris">{{ $menu['nama'] }}</span>
                                <span class="porsi-terlaris">{{ $angka($menu['porsi']) }} porsi</span>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <div class="card-body text-body-secondary">Belum ada penjualan bulan ini.</div>
                @endif
            </div>
        </div>
    </div>

    {{-- Baris 2: ringkasan bulan (1/3) dan bahan baku menipis (2/3), mulai layar 1200px.
         Di bawah 1200px keduanya bertumpuk penuh, karena label ringkasan tidak boleh pindah baris
         dan sepertiga lebar tidak cukup untuk "Biaya operasional" beserta angkanya. --}}
    <div class="row g-bagian jarak-bagian">
        {{-- Ringkasan bulan berjalan (dipertahankan). Angka rata kanan supaya digitnya sejajar. --}}
        <div class="col-xl-4">
            <div class="card h-100" id="kartu-ringkasan-bulan">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <span class="fw-semibold">Ringkasan {{ $namaBulan }}</span>
                    <a href="/laporan?tab=laba-rugi" class="small fw-normal tautan-laba-rugi">Lihat Laba Rugi</a>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr>
                                <td class="ps-0 text-body-secondary text-nowrap">Penjualan</td>
                                <td class="pe-0 text-end fw-semibold text-nowrap">{{ rupiah($bulanIni['totalPenjualan']) }}</td>
                            </tr>
                            <tr>
                                <td class="ps-0 text-body-secondary text-nowrap">Laba kotor</td>
                                <td class="pe-0 text-end fw-semibold text-nowrap">{{ rupiah($bulanIni['labaKotor']) }}</td>
                            </tr>
                            <tr>
                                <td class="ps-0 text-body-secondary text-nowrap">Biaya operasional</td>
                                <td class="pe-0 text-end fw-semibold text-nowrap">{{ rupiah($bulanIni['totalBiaya']) }}</td>
                            </tr>
                            {{-- Laba bersih: angka hijau. Rugi: warna teks biasa dengan tanda minus dan lencana kuning "Rugi"
                                 (bukan merah, karena merah hanya untuk stok, galat, dan hapus).
                                 Laba bersih sudah dihitung dari angka bulat (LaporanService::labaRugi), jadi
                                 Laba Kotor - Biaya Operasional di atas sama persis dengan angka ini. --}}
                            @php $rugiBulanIni = $bulanIni['labaBersih'] < 0; @endphp
                            <tr class="border-top">
                                <td class="ps-0 pt-3 pb-0 fw-semibold text-nowrap">Laba bersih</td>
                                <td class="pe-0 pt-3 pb-0 text-end text-nowrap">
                                    @if ($rugiBulanIni)
                                        {{-- Lencana di atas angka supaya baris tidak melebar keluar kartu --}}
                                        <span class="badge lencana-rugi d-inline-block mb-1">Rugi</span><br>
                                        <span class="fs-5 fw-bold text-nowrap">{{ rupiah($bulanIni['labaBersih']) }}</span>
                                    @else
                                        <span class="fs-5 fw-bold text-nowrap angka-laba">{{ rupiah($bulanIni['labaBersih']) }}</span>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="small text-body-secondary mt-3">
                        Laba bersih bulan ini dihitung dari penjualan sampai hari ini dikurangi biaya yang sudah dicatat.
                    </div>
                </div>
            </div>
        </div>

        {{-- Daftar bahan baku menipis, dengan bilah sisa stok terhadap minimum --}}
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="fw-semibold">Bahan baku menipis</span>
                    {{-- Satu-satunya tombol utama di layar ini --}}
                    <a href="/barang-masuk/create" class="btn btn-primary">Tambah Barang Masuk</a>
                </div>
                @if ($bahanMenipis->isNotEmpty())
                    <table class="table tabel-kartu align-middle tabel-menipis">
                        <thead>
                            <tr>
                                <th scope="col">Bahan</th>
                                <th scope="col" class="text-end">Stok saat ini</th>
                                <th scope="col" class="text-end">Stok minimum</th>
                                <th scope="col" class="text-end">Sisa terhadap minimum</th>
                                <th scope="col" class="text-end">Disarankan beli</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bahanMenipis as $bahan)
                                @php
                                    $saran = $saranBeli[$bahan->id] ?? null;
                                    $persen = $persenSisa[$bahan->id];
                                @endphp
                                <tr>
                                    <td>{{ $bahan->nama }}</td>
                                    <td class="text-end text-danger fw-bold" data-label="Stok saat ini">{{ $angka($bahan->stok) }} {{ $bahan->satuan }}</td>
                                    <td class="text-end" data-label="Stok minimum">{{ $angka($bahan->stok_minimum) }} {{ $bahan->satuan }}</td>
                                    <td class="text-end" data-label="Sisa terhadap minimum">
                                        <span class="sisa-minimum">
                                            {{-- Bilah hanya penanda visual; angkanya tertulis di sebelahnya --}}
                                            <span class="bilah-sisa" aria-hidden="true"><span style="width: {{ $persen }}%;"></span></span>
                                            <span class="persen-sisa">{{ $persen }}%</span>
                                        </span>
                                    </td>
                                    {{-- Dari prediksi kebutuhan (PrediksiService), dibulatkan ke atas ke bilangan bulat --}}
                                    <td class="text-end" data-label="Disarankan beli">
                                        @if ($saranBeli === null)
                                            <span class="text-body-secondary">Gagal dihitung</span>
                                        @elseif (! $saran['cukup'])
                                            <span class="text-body-secondary">Data belum cukup</span>
                                        @elseif ($saran['perluDibeli'] > 0)
                                            <span class="fw-semibold">{{ $angka($saran['perluDibeli']) }} {{ $bahan->satuan }}</span>
                                        @else
                                            <span class="badge lencana-naik">Tidak perlu</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="card-body small text-body-secondary border-top">
                        Stok minimum adalah batas waspada. Jumlah yang disarankan dibeli berasal dari prediksi kebutuhan.
                        @if ($saranBeli === null)
                            Prediksi gagal dihitung; muat ulang halaman ini atau buka halaman <a href="/prediksi">Prediksi</a>.
                        @endif
                    </div>
                @else
                    <div class="card-body text-body-secondary">Semua stok di atas batas minimum.</div>
                @endif
            </div>
        </div>
    </div>

    {{-- Chart.js lokal di public/vendor/chartjs --}}
    <script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
    <script>
        // Data dari DasborService, diubah ke format JSON supaya bisa dibaca JavaScript.
        const dataGrafik = @json($grafik);

        // formatRupiah() (hasil "Rp15.000") berasal dari public/js/format.js yang dimuat di layout.
        // Format singkat untuk sumbu, contoh 2.100.000 -> "2,1 jt".
        const formatSingkat = (nilai) => new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(nilai);
        // Label nilai di atas batang hari ini, contoh 1.925.000 -> "1,93 jt", 56.000 -> "56 rb".
        function formatLabelBatang(nilai) {
            const angka = (n, d) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: d }).format(n);
            if (nilai >= 1000000) return angka(nilai / 1000000, 2) + ' jt';
            if (nilai >= 1000) return angka(nilai / 1000, 1) + ' rb';
            return angka(nilai, 0);
        }

        // Warna diambil dari variabel CSS di layout, supaya sama dengan palet aplikasi.
        const gaya = getComputedStyle(document.documentElement);
        const warnaPrimary = gaya.getPropertyValue('--primary').trim();     // batang hari ini
        const warnaBatang = gaya.getPropertyValue('--batang-grafik').trim(); // batang hari lain
        const warnaTeks = gaya.getPropertyValue('--teks').trim();
        const warnaTeksMuted = gaya.getPropertyValue('--teks-muted').trim();
        const indeksHariIni = dataGrafik.nilai.length - 1;

        // Plugin kecil: menulis nilai ringkas di atas batang hari ini (batang paling kanan).
        const labelHariIni = {
            id: 'labelHariIni',
            afterDatasetsDraw(chart) {
                const batang = chart.getDatasetMeta(0).data[indeksHariIni];
                if (!batang) return;
                const ctx = chart.ctx;
                ctx.save();
                ctx.font = '700 12px ' + Chart.defaults.font.family;
                ctx.fillStyle = warnaTeks;
                ctx.textAlign = 'center';
                ctx.textBaseline = 'bottom';
                ctx.fillText(formatLabelBatang(dataGrafik.nilai[indeksHariIni]), batang.x, batang.y - 4);
                ctx.restore();
            },
        };

        // Gambar grafik setelah huruf selesai dimuat, supaya teks sumbu memakai Plus Jakarta Sans.
        document.fonts.ready.then(function () {
            Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
            Chart.defaults.font.size = 12;
            Chart.defaults.color = warnaTeksMuted;

            new Chart(document.getElementById('grafik-penjualan'), {
                type: 'bar',
                data: {
                    labels: dataGrafik.label,
                    datasets: [{
                        label: 'Penjualan',
                        data: dataGrafik.nilai,
                        backgroundColor: dataGrafik.nilai.map((_, i) => i === indeksHariIni ? warnaPrimary : warnaBatang),
                        hoverBackgroundColor: warnaPrimary, // batang yang disorot ikut biru tua
                        // Sudut atas batang membulat, bawah tetap rata di sumbu
                        borderRadius: { topLeft: 6, topRight: 6, bottomLeft: 0, bottomRight: 0 },
                        borderSkipped: 'bottom',
                        maxBarThickness: 32,
                    }],
                },
                plugins: [labelHariIni],
                options: {
                    maintainAspectRatio: false,
                    // Tanpa animasi: aturan tampilan hanya mengizinkan transisi bawaan Bootstrap.
                    animation: false,
                    layout: { padding: { top: 22 } }, // ruang untuk label nilai di atas batang hari ini
                    plugins: {
                        // Satu seri saja: judul kartu sudah menjelaskan, jadi legenda tidak perlu.
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: (item) => dataGrafik.tanggal[item[0].dataIndex],
                                label: (konteks) => formatRupiah(konteks.parsed.y),
                            },
                        },
                    },
                    scales: {
                        // Label tanggal di sumbu x, tanpa garis bantu vertikal.
                        x: { grid: { display: false }, border: { color: '#E7E3D9' }, ticks: { maxRotation: 0, autoSkipPadding: 8 } },
                        // Garis bantu horizontal tipis.
                        y: {
                            beginAtZero: true,
                            grid: { color: '#EDE9E0' },
                            border: { display: false },
                            ticks: { callback: (nilai) => formatSingkat(nilai) },
                        },
                    },
                },
            });
        });
    </script>
@endsection
