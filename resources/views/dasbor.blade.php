{{-- Halaman dasbor memakai kerangka layouts/app.blade.php --}}
@extends('layouts.app')

@section('judul', 'Dashboard')

@section('konten')
    @php
        // Format tampilan gaya Indonesia (bukan rumus).
        $angka = fn ($nilai) => Number::format($nilai, maxPrecision: 2, locale: 'id');
        $namaBulan = today()->locale('id')->translatedFormat('F Y');
    @endphp

    {{-- Tabel bahan menipis bertumpuk di layar HP (4 kolom tidak muat di 375px):
         nama bahan selebar baris, angka di bawahnya sebagai pasangan label dan nilai. --}}
    <style>
        @media (max-width: 575.98px) {
            .tabel-menipis thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
            .tabel-menipis, .tabel-menipis tbody, .tabel-menipis tr { display: block; }
            .tabel-menipis tr { padding: 8px 0; border-bottom: 1px solid var(--card-border); }
            .tabel-menipis tr:last-child { border-bottom: 0; }
            .tabel-menipis td { display: flex; justify-content: space-between; gap: 12px; border: 0 !important; padding: 2px 16px !important; text-align: right !important; }
            .tabel-menipis td::before { content: attr(data-label); color: var(--teks-muted); text-align: left; font-weight: 400; }
            .tabel-menipis td:first-child { display: block; text-align: left !important; font-weight: 600; }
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

    {{-- Status tutup buku hari ini, dengan tombol ke halaman Transaksi Harian (tempat tutup buku). --}}
    @if ($tutupBukuHariIni)
        <div class="alert alert-success d-flex align-items-center justify-content-between">
            <span><strong>Sudah tutup buku.</strong> Hari ini ditutup pada pukul {{ $tutupBukuHariIni->created_at->format('H:i') }}.</span>
            <a href="/transaksi-harian" class="btn btn-sm btn-outline-primary bg-white">Lihat Transaksi Harian</a>
        </div>
    @else
        {{-- Warna kalem alert-warning diatur di partials/gaya (sama di seluruh halaman) --}}
        <div class="alert alert-warning d-flex align-items-center justify-content-between">
            <span><strong>Belum tutup buku.</strong> Lakukan tutup buku di akhir hari operasional.</span>
            <a href="/transaksi-harian" class="btn btn-sm btn-outline-primary bg-white">Ke Transaksi Harian</a>
        </div>
    @endif

    {{-- Empat kartu ringkasan hari ini.
         Label dan angka rata kiri. Angka tepat di bawah label (mt-2), sehingga posisinya
         sejajar di semua kartu. h-100: semua kartu sama tinggi. --}}
    @php $kolomKartu = 'col-sm-6 col-xl-3'; @endphp
    <div class="row g-bagian jarak-bagian">
        <div class="{{ $kolomKartu }}">
            <div class="card h-100"><div class="card-body">
                <div class="label-kartu">Penjualan Hari Ini</div>
                <div class="angka-besar mt-2">{{ rupiah($penjualanHariIni) }}</div>
            </div></div>
        </div>
        <div class="{{ $kolomKartu }}">
            <div class="card h-100"><div class="card-body">
                <div class="label-kartu">Laba Kotor Hari Ini</div>
                <div class="angka-besar mt-2">{{ rupiah($labaHariIni) }}</div>
            </div></div>
        </div>
        <div class="{{ $kolomKartu }}">
            <div class="card h-100"><div class="card-body">
                <div class="label-kartu">Transaksi Hari Ini</div>
                <div class="angka-besar mt-2">{{ $jumlahTransaksiHariIni }} <span class="fs-6 fw-normal">nota</span></div>
            </div></div>
        </div>

        {{-- Kartu bahan menipis. Daftarnya tampil di kartu bawah, jadi tanpa tautan. --}}
        <div class="{{ $kolomKartu }}">
            <div class="card h-100 {{ $jumlahMenipis > 0 ? 'border-danger' : '' }}"><div class="card-body">
                <div class="label-kartu">Bahan Baku Menipis</div>
                <div class="angka-besar mt-2 {{ $jumlahMenipis > 0 ? 'text-danger' : '' }}">
                    {{ $jumlahMenipis }} <span class="fs-6 fw-normal">bahan</span>
                </div>
            </div></div>
        </div>
    </div>

    <div class="row g-bagian jarak-bagian">
        {{-- Grafik penjualan 14 hari terakhir --}}
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header fw-semibold">Penjualan Harian 14 Hari Terakhir</div>
                <div class="card-body">
                    <div style="position: relative; height: 260px;">
                        <canvas id="grafik-penjualan" role="img"
                                aria-label="Grafik garis total penjualan per hari selama 14 hari terakhir"></canvas>
                    </div>
                    <div class="small text-body-secondary mt-2">Titik terakhir adalah hari ini, yang masih berjalan.</div>
                </div>
            </div>
        </div>

        {{-- Ringkasan bulan berjalan. Angka rata kanan supaya digitnya sejajar. --}}
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Ringkasan {{ $namaBulan }}</span>
                    <a href="/laporan?tab=laba-rugi" class="small tautan-laba-rugi">Lihat Laba Rugi</a>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr>
                                <td class="ps-0 text-body-secondary">Penjualan</td>
                                <td class="pe-0 text-end fw-semibold">{{ rupiah($bulanIni['totalPenjualan']) }}</td>
                            </tr>
                            <tr>
                                <td class="ps-0 text-body-secondary">Laba Kotor</td>
                                <td class="pe-0 text-end fw-semibold">{{ rupiah($bulanIni['labaKotor']) }}</td>
                            </tr>
                            <tr>
                                <td class="ps-0 text-body-secondary">Biaya Operasional</td>
                                <td class="pe-0 text-end fw-semibold">{{ rupiah($bulanIni['totalBiaya']) }}</td>
                            </tr>
                            {{-- Sama dengan tab Laba Rugi: jika rugi, label "Rugi Bersih" dan angka merah tanpa tanda minus.
                                 Laba bersih sudah dihitung dari angka bulat (LaporanService::labaRugi), jadi
                                 Laba Kotor - Biaya Operasional di atas sama persis dengan angka ini. --}}
                            {{-- pb-0: tanpa padding bawah, supaya jarak ke keterangan tepat 16px --}}
                            @php $rugiBulanIni = $bulanIni['labaBersih'] < 0; @endphp
                            <tr class="border-top">
                                <td class="ps-0 pt-3 pb-0 fw-semibold {{ $rugiBulanIni ? 'text-danger' : '' }}">{{ $rugiBulanIni ? 'Rugi Bersih' : 'Laba Bersih' }}</td>
                                <td class="pe-0 pt-3 pb-0 text-end fs-5 fw-bold {{ $rugiBulanIni ? 'text-danger' : '' }}">
                                    {{ rupiah(abs($bulanIni['labaBersih'])) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    {{-- mt-3 = 16px tepat di bawah baris laba/rugi bersih; sisa ruang kartu dibiarkan kosong --}}
                    <div class="small text-body-secondary mt-3">
                        Laba bersih bulan ini dihitung dari penjualan sampai hari ini dikurangi biaya yang sudah dicatat.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-bagian jarak-bagian">
        {{-- Lima menu terlaris bulan ini --}}
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Menu Terlaris {{ $namaBulan }}</div>
                @if (count($menuTerlaris) > 0)
                    <table class="table tabel-kartu align-middle">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Menu</th>
                                <th class="text-end">Porsi</th>
                                <th class="text-end">Penjualan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($menuTerlaris as $urutan => $menu)
                                <tr>
                                    <td class="text-body-secondary">{{ $urutan + 1 }}</td>
                                    <td>{{ $menu['nama'] }}</td>
                                    <td class="text-end">{{ $angka($menu['porsi']) }}</td>
                                    <td class="text-end">{{ rupiah($menu['penjualan']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="card-body text-body-secondary">Belum ada menu terjual bulan ini.</div>
                @endif
            </div>
        </div>

        {{-- Daftar bahan baku menipis --}}
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Bahan Baku Menipis</span>
                    <a href="/barang-masuk/create" class="btn btn-sm btn-primary">Tambah Barang Masuk</a>
                </div>
                @if ($bahanMenipis->isNotEmpty())
                    <table class="table tabel-kartu align-middle tabel-menipis">
                        <thead>
                            <tr>
                                <th scope="col">Bahan Baku</th>
                                <th scope="col" class="text-end">Stok Saat Ini</th>
                                <th scope="col" class="text-end">Stok Minimum</th>
                                <th scope="col" class="text-end">Disarankan Beli</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bahanMenipis as $bahan)
                                @php $saran = $saranBeli[$bahan->id] ?? null; @endphp
                                <tr>
                                    <td>{{ $bahan->nama }}</td>
                                    <td class="text-end text-danger fw-semibold" data-label="Stok saat ini">{{ $angka($bahan->stok) }} {{ $bahan->satuan }}</td>
                                    <td class="text-end" data-label="Stok minimum">{{ $angka($bahan->stok_minimum) }} {{ $bahan->satuan }}</td>
                                    {{-- Dari prediksi kebutuhan (PrediksiService), dibulatkan ke atas sesuai satuan --}}
                                    <td class="text-end" data-label="Disarankan beli">
                                        @if ($saranBeli === null)
                                            <span class="text-body-secondary">Gagal dihitung</span>
                                        @elseif (! $saran['cukup'])
                                            <span class="text-body-secondary">Data belum cukup</span>
                                        @elseif ($saran['perluDibeli'] > 0)
                                            <span class="fw-semibold">{{ $angka($saran['perluDibeli']) }} {{ $bahan->satuan }}</span>
                                        @else
                                            <span class="text-body-secondary">Tidak perlu</span>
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
                    <div class="card-body text-body-secondary">Seluruh stok bahan baku masih aman.</div>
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

        // Warna diambil dari variabel CSS di layout, supaya sama dengan palet aplikasi.
        const gaya = getComputedStyle(document.documentElement);
        const warnaPrimary = gaya.getPropertyValue('--primary').trim();
        const warnaTeksMuted = gaya.getPropertyValue('--teks-muted').trim();

        // Gambar grafik setelah huruf Inter selesai dimuat, supaya teks sumbu memakai Inter.
        document.fonts.ready.then(function () {
            Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
            Chart.defaults.font.size = 12;
            Chart.defaults.color = warnaTeksMuted;

            new Chart(document.getElementById('grafik-penjualan'), {
                type: 'line',
                data: {
                    labels: dataGrafik.label,
                    datasets: [{
                        label: 'Penjualan',
                        data: dataGrafik.nilai,
                        borderColor: warnaPrimary,
                        backgroundColor: warnaPrimary,
                        borderWidth: 2,
                        pointRadius: 2.5,
                        pointHoverRadius: 5,
                        pointHitRadius: 12,
                        tension: 0,
                    }],
                },
                options: {
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        // Satu seri saja: judul kartu sudah menjelaskan, jadi legenda tidak perlu.
                        legend: { display: false },
                        tooltip: { callbacks: { label: (konteks) => formatRupiah(konteks.parsed.y) } },
                    },
                    scales: {
                        // Tanpa garis bantu vertikal.
                        x: { grid: { display: false }, border: { color: '#E7E3D9' }, ticks: { maxRotation: 0 } },
                        // Garis bantu horizontal tipis.
                        y: {
                            beginAtZero: true,
                            grid: { color: '#F0EDE5' },
                            border: { display: false },
                            ticks: { callback: (nilai) => formatSingkat(nilai) },
                        },
                    },
                },
            });
        });
    </script>
@endsection
