@extends('layouts.app')

@section('judul', 'Laporan')

@section('konten')
    @php
        // Format tampilan gaya Indonesia (bukan rumus).
        $angka = fn ($nilai) => Number::format($nilai, maxPrecision: 2, locale: 'id');

        // Data tab Laba Rugi: bulan terpilih dan bulan sebelumnya (pembanding).
        $lr = $labaRugi['terpilih'];
        $lrLalu = $labaRugi['pembanding'];
        $adaPembanding = $labaRugi['adaPembanding'];

        // Pengurang ditulis dengan tanda minus, contoh -Rp1.200.000 (nol tetap Rp0, tanpa minus).
        $minus = fn ($nilai) => $nilai > 0 ? rupiah(-$nilai) : rupiah(0);
        $rugi = $lr['labaBersih'] < 0;
    @endphp

    <style>
        /* Tab bergaris bawah: aktif teks --primary dan garis bawah 3px --primary. Target sentuh minimal 44px. */
        .tab-laporan { display: flex; gap: 4px; margin-bottom: 20px; border-bottom: 1px solid var(--card-border); }
        .tab-laporan .nav-link {
            min-height: 44px; display: flex; align-items: center; padding: 0 14px; margin-bottom: -1px;
            border: 0; border-bottom: 3px solid transparent; border-radius: 0; background: none;
            color: var(--teks-muted); font-weight: 600;
        }
        .tab-laporan .nav-link:hover { color: var(--primary); }
        .tab-laporan .nav-link.active { color: var(--primary); border-bottom-color: var(--primary); }
        .tab-laporan .nav-link:focus-visible { outline: 2px solid var(--primary); outline-offset: -2px; box-shadow: none; }

        /* Angka di kartu ringkasan */
        .angka-ringkasan { font-size: 24px; font-weight: 800; line-height: 1.2; letter-spacing: -.01em; }
        .angka-ringkasan.utama { font-size: 30px; }
        .angka-laba { color: var(--hijau); }

        /* Baris judul kelompok dan subtotal di tabel penjualan */
        .baris-kelompok > th { background: var(--page-bg); font-size: 13px; font-weight: 700; color: var(--teks); }
        .baris-subtotal > * { font-weight: 700; border-top: 1px solid var(--garis-isian); }
        /* Menu yang tidak terjual pada periode ini: abu-abu (selektor lebih kuat dari warna sel bawaan Bootstrap) */
        .table > tbody > tr.baris-tidak-terjual > td { color: var(--teks-muted); }

        /* Laporan laba rugi bertingkat, lebar maksimal sekitar 680px supaya mudah dibaca */
        .laporan-laba-rugi { max-width: 680px; }
        .tabel-laba-rugi .sel-rincian { padding-left: 36px !important; }
        /* Judul kelompok biaya (Bulanan, Gas, Tak terduga): kecil dan redup; rinciannya menjorok lebih dalam */
        .tabel-laba-rugi .judul-kelompok-biaya { font-size: 13px; font-weight: 700; color: var(--teks-muted); padding-top: 6px; padding-bottom: 4px; }
        .tabel-laba-rugi .sel-rincian-2 { padding-left: 52px !important; }
        .tabel-laba-rugi td.text-end, .tabel-laba-rugi th.text-end { white-space: nowrap; }
        .tabel-laba-rugi .kolom-pembanding { color: var(--teks-muted); }
        .tabel-laba-rugi .judul-biaya > td { font-weight: 700; padding-top: 14px; }
        /* Laba kotor dan total biaya: garis tebal di atas */
        .tabel-laba-rugi .baris-laba-kotor > *, .tabel-laba-rugi .baris-total-biaya > * { border-top: 2px solid var(--garis-input); font-weight: 700; }
        /* Kotak laba bersih: hijau jika untung; jika rugi warna teks biasa (lencana kuning "Rugi" di sampingnya) */
        .baris-hasil > * { font-size: 18px; font-weight: 800; border-bottom: 0 !important; }
        .baris-hasil.laba > * { background: var(--hijau-tipis) !important; color: var(--hijau) !important; }
        .baris-hasil.rugi > * { background: var(--page-bg) !important; color: var(--teks) !important; }
        .baris-hasil .kolom-pembanding { font-size: 15px; font-weight: 700; color: var(--teks-muted) !important; }

        @media (max-width: 991.98px) {
            /* Tabel penjualan dan persediaan di bawah 992px: setiap baris ditumpuk supaya tidak perlu digeser ke samping
               (angka uang tidak dipatah, jadi 5 sampai 8 kolom tidak muat di layar sempit dan tablet).
               Nama (sel pertama) di atas selebar baris, angka di bawahnya dua kolom, masing-masing dengan
               label kecil dari atribut data-label. Judul kolom tetap ada untuk pembaca layar, tetapi tidak tampil. */
            .tabel-tumpuk, .tabel-tumpuk > thead, .tabel-tumpuk > tbody, .tabel-tumpuk > tfoot { display: block; }
            .tabel-tumpuk > thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
            .tabel-tumpuk tr { display: grid; grid-template-columns: 1fr 1fr; border-bottom: 1px solid var(--card-border); }
            .tabel-tumpuk > tfoot > tr { border-top: 2px solid var(--garis-isian); border-bottom: 0; }
            /* Baris merah (stok menipis): latar di seluruh baris, termasuk sisa sel kosong di kanan bawah */
            .tabel-tumpuk tr.table-danger { background-color: var(--bs-table-bg); }
            .tabel-tumpuk tr > * { border: 0 !important; padding: 2px 16px 8px !important; text-align: left !important; }
            .tabel-tumpuk tr > :first-child { grid-column: 1 / -1; padding-top: 10px !important; padding-bottom: 4px !important; font-weight: 600; }
            .tabel-tumpuk td.sel-kosong { text-align: center !important; font-weight: 400; }
            .tabel-tumpuk td[data-label]::before {
                content: attr(data-label); display: block; font-size: 11px; font-weight: 600;
                letter-spacing: 0; text-transform: none; color: var(--teks-muted);
            }
            .table-responsive:has(> .tabel-tumpuk) { overflow-x: visible; }
        }

        @media (max-width: 575.98px) {
            .tab-laporan .nav-link { flex: 1 1 0; justify-content: center; padding: 0 6px; }
            .tabel-laba-rugi .sel-rincian { padding-left: 28px !important; }
            .tabel-laba-rugi .sel-rincian-2 { padding-left: 40px !important; }
            .baris-hasil > * { font-size: 16px; }
            .baris-hasil .kolom-pembanding { font-size: 14px; }


            /* Dengan kolom pembanding, tiga kolom tidak muat di layar HP. Setiap baris menjadi:
               keterangan di atas (selebar baris), dua angka di bawahnya (bulan terpilih | bulan lalu). */
            .tabel-laba-rugi.ada-pembanding, .tabel-laba-rugi.ada-pembanding > thead, .tabel-laba-rugi.ada-pembanding > tbody { display: block; }
            .tabel-laba-rugi.ada-pembanding tr { display: grid; grid-template-columns: 1fr 1fr; border-bottom: 1px solid var(--card-border); }
            .tabel-laba-rugi.ada-pembanding tr:last-child { border-bottom: 0; }
            .tabel-laba-rugi.ada-pembanding tr > * { border-bottom: 0 !important; }
            .tabel-laba-rugi.ada-pembanding tr > :first-child { grid-column: 1 / -1; padding-bottom: 0 !important; }
            .tabel-laba-rugi.ada-pembanding tr > :not(:first-child) { padding-top: 2px !important; }
            .tabel-laba-rugi.ada-pembanding tbody tr > :first-child[colspan] { padding-bottom: 10px !important; }
            /* Judul "Keterangan" tidak perlu; judul kedua bulan tetap tampil di atas angkanya */
            .tabel-laba-rugi.ada-pembanding thead tr > :first-child { display: none; }
            .tabel-laba-rugi.ada-pembanding thead tr > * { padding-top: 10px !important; }
        }

        /* Saat dicetak: hanya tab yang terbuka; sidebar, tombol, tab, dan penyaring disembunyikan;
           teks hitam di latar putih (warna latar dan lencana tidak ikut, supaya hemat tinta dan tetap terbaca).
           Judul laporan dan periodenya (h2 tiap tab) ada di atas, di bawah kop warung. */
        @media print {
            @page { margin: 14mm; }
            body, body * { background-color: #fff !important; color: #000 !important; box-shadow: none !important; }
            /* Aturan di atas kalah spesifik dari warna baris laba bersih, jadi ditulis ulang khusus */
            .baris-hasil.laba > *, .baris-hasil.rugi > *, .baris-hasil .kolom-pembanding, .tabel-laba-rugi .kolom-pembanding,
            .table > tbody > tr.baris-tidak-terjual > td, .text-body-secondary, .text-muted, .text-danger {
                background-color: #fff !important; color: #000 !important;
            }
            .btn, .tab-laporan, .form-saring-otomatis, .d-print-none { display: none !important; }
            .tab-pane:not(.active) { display: none !important; }
            main { padding: 0 !important; }
            .card { border: 0 !important; }
            .alert { border: 1px solid #000 !important; }
            .badge { border: 1px solid #000 !important; }
            .table { font-size: 11pt; }
            .table > :not(caption) > * > * { border-color: #999 !important; }
            .laporan-laba-rugi, .card[style] { max-width: none !important; }
        }
    </style>

    {{-- Kop yang hanya muncul saat dicetak. Judul laporan dan periodenya ada di judul tiap tab (h2). --}}
    <div class="d-none d-print-block mb-3">
        <div class="fs-4 fw-bold">Warung Lalapan Cak Kus</div>
        <div class="small">Ketewel, Sukawati, Gianyar &middot; Dicetak {{ now()->format('d/m/Y H:i') }}</div>
        <hr>
    </div>

    {{-- Tombol Cetak mencetak tab yang sedang terbuka saja. --}}
    <x-kepala-halaman class="d-print-none" judul="Laporan" keterangan="Penjualan, persediaan bahan baku, dan laba rugi per periode">
        <button type="button" class="btn btn-outline-primary" id="tombol-cetak" onclick="window.print()">Cetak</button>
    </x-kepala-halaman>

    {{-- Tab Bootstrap. Tab awal ditentukan server dari ?tab=..., lalu setiap ganti tab alamatnya
         diperbarui (lihat skrip di bawah) supaya muat ulang dan tombol kembali tetap di tab yang sama. --}}
    <ul class="nav tab-laporan d-print-none" role="tablist">
        @foreach (['penjualan' => 'Penjualan', 'persediaan' => 'Persediaan', 'laba-rugi' => 'Laba Rugi'] as $kunci => $namaTab)
            <li class="nav-item" role="presentation">
                <button class="nav-link @if ($tab === $kunci) active @endif" id="tab-{{ $kunci }}" data-bs-toggle="tab"
                        data-bs-target="#isi-{{ $kunci }}" data-tab="{{ $kunci }}" type="button" role="tab"
                        aria-controls="isi-{{ $kunci }}" aria-selected="{{ $tab === $kunci ? 'true' : 'false' }}">{{ $namaTab }}</button>
            </li>
        @endforeach
    </ul>

    <div class="tab-content">
        {{-- ======================= Tab 1: Penjualan ======================= --}}
        <div class="tab-pane fade @if ($tab === 'penjualan') show active @endif" id="isi-penjualan" role="tabpanel" aria-labelledby="tab-penjualan" tabindex="0">
            {{-- Penyaring langsung berjalan saat tanggal diubah (tanpa tombol Tampilkan) --}}
            <form method="GET" action="/laporan" class="form-saring-otomatis row g-2 align-items-end jarak-bagian d-print-none">
                <input type="hidden" name="tab" value="penjualan">
                {{-- Penyaring tab lain ikut dikirim supaya tidak kembali ke bawaan --}}
                <input type="hidden" name="stok_dari" value="{{ $stokDari->toDateString() }}">
                <input type="hidden" name="stok_sampai" value="{{ $stokSampai->toDateString() }}">
                <input type="hidden" name="bulan" value="{{ $bulan }}">
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <div class="col-6 col-sm-auto">
                    <label for="jual_dari-tombol" class="form-label small mb-1">Dari tanggal</label>
                    <x-input-tanggal name="jual_dari" label="Dari tanggal" :value="$jualDari->toDateString()" />
                </div>
                <div class="col-6 col-sm-auto">
                    <label for="jual_sampai-tombol" class="form-label small mb-1">Sampai tanggal</label>
                    <x-input-tanggal name="jual_sampai" label="Sampai tanggal" :value="$jualSampai->toDateString()" />
                </div>
                <div class="col-12 col-sm-auto small status-memuat" role="status" hidden>Memuat laporan...</div>
            </form>

            <h2 class="h5 mb-3">
                Laporan penjualan per menu
                <span class="fw-normal fs-6" style="color: var(--teks-muted);">Periode {{ $jualDari->format('d/m/Y') }} s.d. {{ $jualSampai->format('d/m/Y') }}</span>
            </h2>

            {{-- Tiga kartu ringkasan. Tunai dan QRIS ditulis kecil di kartu total penjualan. --}}
            <div class="row g-3 jarak-bagian">
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="card h-100" id="kartu-total-penjualan"><div class="card-body">
                        <div class="label-kartu">Total penjualan</div>
                        <div class="angka-ringkasan utama">{{ rupiah($penjualan['totalPenjualan']) }}</div>
                        <div class="small mt-1" style="color: var(--teks-muted);">Tunai {{ rupiah($penjualan['totalTunai']) }}, QRIS {{ rupiah($penjualan['totalQris']) }}</div>
                    </div></div>
                </div>
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="card h-100"><div class="card-body">
                        <div class="label-kartu">Total laba kotor</div>
                        <div class="angka-ringkasan {{ $penjualan['total']['laba'] < 0 ? '' : 'angka-laba' }}">{{ rupiah($penjualan['total']['laba']) }}</div>
                    </div></div>
                </div>
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="card h-100"><div class="card-body">
                        <div class="label-kartu">Porsi terjual</div>
                        <div class="angka-ringkasan">{{ $angka($penjualan['total']['porsi']) }} <span class="fs-6 fw-normal">porsi</span></div>
                    </div></div>
                </div>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 tabel-tumpuk">
                        <thead>
                            <tr>
                                <th scope="col">Nama menu</th>
                                <th scope="col" class="text-end">Porsi terjual</th>
                                <th scope="col" class="text-end">Total penjualan</th>
                                <th scope="col" class="text-end">Total HPP</th>
                                <th scope="col" class="text-end">Total laba kotor</th>
                            </tr>
                        </thead>
                        @if ($penjualan['total']['porsi'] === 0)
                            {{-- Keadaan kosong: tidak ada transaksi di rentang ini --}}
                            <tbody>
                                <tr><td colspan="5" class="sel-kosong">
                                    Belum ada penjualan pada periode {{ $jualDari->format('d/m/Y') }} s.d. {{ $jualSampai->format('d/m/Y') }}.
                                    Pilih rentang tanggal lain, atau catat transaksi di halaman Kasir.
                                </td></tr>
                            </tbody>
                        @else
                            {{-- Menu utama dulu, lalu menu tambahan. Masing-masing dengan subtotal. --}}
                            @foreach (['utama' => 'Menu Utama', 'tambahan' => 'Tambahan'] as $kategori => $namaKelompok)
                                @php $kelompok = $penjualan['kelompok'][$kategori]; @endphp
                                @continue(count($kelompok['baris']) === 0)
                                <tbody>
                                    <tr class="baris-kelompok"><th colspan="5" scope="colgroup">{{ $namaKelompok }}</th></tr>
                                    @foreach ($kelompok['baris'] as $baris)
                                        <tr class="{{ $baris['porsi'] === 0 ? 'baris-tidak-terjual' : '' }}">
                                            <td>{{ $baris['nama'] }}</td>
                                            <td class="text-end" data-label="Porsi">{{ $angka($baris['porsi']) }}</td>
                                            <td class="text-end" data-label="Penjualan">{{ rupiah($baris['penjualan']) }}</td>
                                            <td class="text-end" data-label="HPP">{{ rupiah($baris['hpp']) }}</td>
                                            <td class="text-end" data-label="Laba kotor">{{ rupiah($baris['laba']) }}</td>
                                        </tr>
                                    @endforeach
                                    <tr class="baris-subtotal">
                                        <td>Subtotal {{ $namaKelompok }}</td>
                                        <td class="text-end" data-label="Porsi">{{ $angka($kelompok['subtotal']['porsi']) }}</td>
                                        <td class="text-end" data-label="Penjualan">{{ rupiah($kelompok['subtotal']['penjualan']) }}</td>
                                        <td class="text-end" data-label="HPP">{{ rupiah($kelompok['subtotal']['hpp']) }}</td>
                                        <td class="text-end" data-label="Laba kotor">{{ rupiah($kelompok['subtotal']['laba']) }}</td>
                                    </tr>
                                </tbody>
                            @endforeach
                            <tfoot>
                                <tr>
                                    <td>Total Keseluruhan</td>
                                    <td class="text-end" data-label="Porsi">{{ $angka($penjualan['total']['porsi']) }}</td>
                                    <td class="text-end" data-label="Penjualan">{{ rupiah($penjualan['total']['penjualan']) }}</td>
                                    <td class="text-end" data-label="HPP">{{ rupiah($penjualan['total']['hpp']) }}</td>
                                    <td class="text-end" data-label="Laba kotor">{{ rupiah($penjualan['total']['laba']) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
            <p class="small mt-2" style="color: var(--teks-muted);">
                Total penjualan memakai harga saat transaksi terjadi, sehingga bisa berbeda dari porsi x harga sekarang.
                Setiap kelompok diurutkan dari total penjualan terbesar. Menu yang tidak terjual pada periode ini ditampilkan abu-abu.
            </p>
        </div>

        {{-- ======================= Tab 2: Persediaan ======================= --}}
        <div class="tab-pane fade @if ($tab === 'persediaan') show active @endif" id="isi-persediaan" role="tabpanel" aria-labelledby="tab-persediaan" tabindex="0">
            <form method="GET" action="/laporan" class="form-saring-otomatis row g-2 align-items-end jarak-bagian d-print-none">
                <input type="hidden" name="tab" value="persediaan">
                <input type="hidden" name="jual_dari" value="{{ $jualDari->toDateString() }}">
                <input type="hidden" name="jual_sampai" value="{{ $jualSampai->toDateString() }}">
                <input type="hidden" name="bulan" value="{{ $bulan }}">
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <div class="col-6 col-sm-auto">
                    <label for="stok_dari-tombol" class="form-label small mb-1">Dari tanggal</label>
                    <x-input-tanggal name="stok_dari" label="Dari tanggal" :value="$stokDari->toDateString()" />
                </div>
                <div class="col-6 col-sm-auto">
                    <label for="stok_sampai-tombol" class="form-label small mb-1">Sampai tanggal</label>
                    <x-input-tanggal name="stok_sampai" label="Sampai tanggal" :value="$stokSampai->toDateString()" />
                </div>
                <div class="col-12 col-sm-auto small status-memuat" role="status" hidden>Memuat laporan...</div>
            </form>

            <h2 class="h5 mb-3">
                Laporan persediaan bahan baku
                <span class="fw-normal fs-6" style="color: var(--teks-muted);">Periode {{ $stokDari->format('d/m/Y') }} s.d. {{ $stokSampai->format('d/m/Y') }}</span>
            </h2>

            <div class="card">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 tabel-tumpuk">
                        <thead>
                            <tr>
                                <th scope="col">Bahan baku</th>
                                <th scope="col">Satuan</th>
                                <th scope="col" class="text-end">Stok awal</th>
                                <th scope="col" class="text-end">Masuk</th>
                                <th scope="col" class="text-end">Terpakai</th>
                                <th scope="col" class="text-end">Stok akhir</th>
                                <th scope="col" class="text-end">Modal per satuan</th>
                                <th scope="col" class="text-end">Nilai persediaan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($persediaan['baris'] as $baris)
                                <tr class="{{ $baris['menipis'] ? 'table-danger' : '' }}">
                                    <td>
                                        {{ $baris['nama'] }}
                                        @if ($baris['menipis'])
                                            <span class="badge lencana-menipis ms-1">Menipis</span>
                                        @endif
                                    </td>
                                    <td data-label="Satuan">{{ $baris['satuan'] }}</td>
                                    <td class="text-end" data-label="Stok awal">{{ $angka($baris['stokAwal']) }}</td>
                                    <td class="text-end" data-label="Masuk">{{ $angka($baris['masuk']) }}</td>
                                    <td class="text-end" data-label="Terpakai">{{ $angka($baris['terpakai']) }}</td>
                                    <td class="text-end fw-semibold" data-label="Stok akhir">{{ $angka($baris['stokAkhir']) }}</td>
                                    <td class="text-end" data-label="Modal per satuan">{{ rupiah($baris['hargaRataRata']) }}</td>
                                    <td class="text-end" data-label="Nilai persediaan">{{ rupiah($baris['nilai']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="sel-kosong">Belum ada data bahan baku. Tambahkan bahan di halaman Bahan Baku.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="7">Total nilai persediaan</td>
                                <td class="text-end" data-label="Nilai">{{ rupiah($persediaan['totalNilai']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <p class="small mt-2" style="color: var(--teks-muted);">
                Stok akhir = stok awal + masuk &minus; terpakai. Nilai persediaan = stok akhir &times; modal per satuan saat ini.
                Baris merah: stok akhir periode kurang dari atau sama dengan stok minimum.
            </p>
        </div>

        {{-- ======================= Tab 3: Laba Rugi ======================= --}}
        <div class="tab-pane fade @if ($tab === 'laba-rugi') show active @endif" id="isi-laba-rugi" role="tabpanel" aria-labelledby="tab-laba-rugi" tabindex="0">
            <form method="GET" action="/laporan" class="form-saring-otomatis row g-2 align-items-end jarak-bagian d-print-none">
                <input type="hidden" name="tab" value="laba-rugi">
                <input type="hidden" name="jual_dari" value="{{ $jualDari->toDateString() }}">
                <input type="hidden" name="jual_sampai" value="{{ $jualSampai->toDateString() }}">
                <input type="hidden" name="stok_dari" value="{{ $stokDari->toDateString() }}">
                <input type="hidden" name="stok_sampai" value="{{ $stokSampai->toDateString() }}">
                @include('partials.pilih_periode', ['bulanTerpilih' => $bulan, 'tahunTerpilih' => $tahun])
                <div class="col-12 col-sm-auto small status-memuat" role="status" hidden>Memuat laporan...</div>
            </form>

            <h2 class="h5 mb-3">
                Laporan laba rugi
                <span class="fw-normal fs-6" style="color: var(--teks-muted);">Periode {{ $labaRugi['namaBulan'] }}</span>
            </h2>

            {{-- Bulan berjalan: angkanya masih bisa bertambah --}}
            @if ($labaRugi['bulanBerjalan'])
                <div class="alert alert-info">
                    @if ($lr['transaksiTerakhir'])
                        Bulan berjalan. Penjualan tercatat sampai {{ $lr['transaksiTerakhir']->format('d/m/Y') }}, biaya sampai hari ini.
                    @else
                        Bulan berjalan. Belum ada penjualan tercatat, biaya sampai hari ini.
                    @endif
                </div>
            @elseif (! $lr['transaksiTerakhir'])
                {{-- Keadaan kosong untuk penjualan --}}
                <div class="alert alert-secondary">Belum ada penjualan tercatat pada {{ $labaRugi['namaBulan'] }}. Pilih bulan lain untuk melihat laba rugi.</div>
            @endif

            {{-- Peringatan: tanpa biaya operasional, laba bersih terlihat lebih besar dari kenyataan --}}
            @if ($lr['daftarBiaya']->isEmpty())
                <div class="alert alert-warning">
                    Biaya operasional {{ $labaRugi['namaBulan'] }} belum dicatat, sehingga laba bersih belum mencerminkan keadaan sebenarnya.
                    <a href="{{ $labaRugi['tautanBiaya'] }}" class="alert-link">Buka Biaya Operasional</a>
                </div>
            @endif

            {{-- Tiga kartu: penjualan, laba kotor, laba bersih dengan lencana Untung (hijau) atau Rugi (kuning) --}}
            <div class="row g-3 jarak-bagian">
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="card h-100"><div class="card-body">
                        <div class="label-kartu">Penjualan</div>
                        <div class="angka-ringkasan">{{ rupiah($lr['totalPenjualan']) }}</div>
                    </div></div>
                </div>
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="card h-100"><div class="card-body">
                        <div class="label-kartu">Laba kotor</div>
                        <div class="angka-ringkasan">{{ rupiah($lr['labaKotor']) }}</div>
                    </div></div>
                </div>
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="card h-100" id="kartu-laba-bersih"><div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-1">
                            <span class="label-kartu">Laba bersih</span>
                            @if ($rugi)
                                <span class="badge lencana-rugi">Rugi</span>
                            @else
                                <span class="badge lencana-hijau">Untung</span>
                            @endif
                        </div>
                        <div class="angka-ringkasan {{ $rugi ? '' : 'angka-laba' }}">{{ rupiah($lr['labaBersih']) }}</div>
                    </div></div>
                </div>
            </div>

            {{-- Laporan bertingkat --}}
            <div class="card laporan-laba-rugi">
                <table class="table tabel-laba-rugi mb-0 {{ $adaPembanding ? 'ada-pembanding' : '' }}">
                    <thead>
                        <tr>
                            <th scope="col">Keterangan</th>
                            <th scope="col" class="text-end">{{ $labaRugi['namaBulan'] }}</th>
                            {{-- Kolom pembanding hanya ada jika bulan sebelumnya punya data --}}
                            @if ($adaPembanding)
                                <th scope="col" class="text-end">{{ $labaRugi['namaBulanLalu'] }}</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Penjualan</td>
                            <td class="text-end">{{ rupiah($lr['totalPenjualan']) }}</td>
                            @if ($adaPembanding)
                                <td class="text-end kolom-pembanding">{{ rupiah($lrLalu['totalPenjualan']) }}</td>
                            @endif
                        </tr>
                        <tr>
                            <td>HPP</td>
                            <td class="text-end">{{ $minus($lr['totalHpp']) }}</td>
                            @if ($adaPembanding)
                                <td class="text-end kolom-pembanding">{{ $minus($lrLalu['totalHpp']) }}</td>
                            @endif
                        </tr>
                        <tr class="baris-laba-kotor">
                            <td>Laba kotor</td>
                            <td class="text-end">{{ rupiah($lr['labaKotor']) }}</td>
                            @if ($adaPembanding)
                                <td class="text-end kolom-pembanding">{{ rupiah($lrLalu['labaKotor']) }}</td>
                            @endif
                        </tr>

                        <tr class="judul-biaya">
                            <td colspan="{{ $adaPembanding ? 3 : 2 }}">Biaya operasional</td>
                        </tr>
                        {{-- Per kelompok: Bulanan (per nama), Gas (satu baris), Tak terduga (per nama) --}}
                        @forelse ($labaRugi['barisBiaya'] as $kelompokBiaya)
                            <tr>
                                <td colspan="{{ $adaPembanding ? 3 : 2 }}" class="sel-rincian judul-kelompok-biaya">{{ $kelompokBiaya['judul'] }}</td>
                            </tr>
                            @foreach ($kelompokBiaya['baris'] as $biaya)
                                <tr>
                                    <td class="sel-rincian sel-rincian-2">{{ $biaya['nama'] }}</td>
                                    {{-- "-" berarti biaya ini tidak dicatat di bulan tersebut --}}
                                    <td class="text-end">
                                        @if ($biaya['terpilih'] !== null) {{ $minus($biaya['terpilih']) }} @else - <span class="visually-hidden">tidak dicatat</span> @endif
                                    </td>
                                    @if ($adaPembanding)
                                        <td class="text-end kolom-pembanding">
                                            @if ($biaya['pembanding'] !== null) {{ $minus($biaya['pembanding']) }} @else - <span class="visually-hidden">tidak dicatat</span> @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="{{ $adaPembanding ? 3 : 2 }}" class="sel-rincian" style="color: var(--teks-muted);">Belum ada biaya operasional.</td>
                            </tr>
                        @endforelse
                        <tr class="baris-total-biaya">
                            <td>Total biaya operasional</td>
                            <td class="text-end">{{ $minus($lr['totalBiaya']) }}</td>
                            @if ($adaPembanding)
                                <td class="text-end kolom-pembanding">{{ $minus($lrLalu['totalBiaya']) }}</td>
                            @endif
                        </tr>

                        {{-- Kotak laba bersih: hijau jika untung. Jika rugi: angka warna teks biasa dengan tanda minus
                             dan lencana kuning "Rugi" (bukan merah). Kolom pembanding ditulis dengan tandanya sendiri. --}}
                        <tr class="baris-hasil {{ $rugi ? 'rugi' : 'laba' }}">
                            <td>
                                Laba bersih
                                @if ($rugi)
                                    <span class="badge lencana-rugi ms-1">Rugi</span>
                                @endif
                            </td>
                            <td class="text-end">{{ rupiah($lr['labaBersih']) }}</td>
                            @if ($adaPembanding)
                                <td class="text-end kolom-pembanding">{{ rupiah($lrLalu['labaBersih']) }}</td>
                            @endif
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="small mt-2" style="color: var(--teks-muted); max-width: 680px;">
                Laba kotor = penjualan &minus; HPP. Laba bersih = laba kotor &minus; total biaya operasional.
                Angka bertanda minus adalah pengurang.
                @if ($adaPembanding)
                    Kolom {{ $labaRugi['namaBulanLalu'] }} sebagai pembanding.
                @endif
            </p>
        </div>
    </div>

    <script>
        // 1. Ganti tab -> perbarui ?tab=... di alamat tanpa memuat ulang halaman.
        //    replaceState (bukan pushState): riwayat browser tidak bertambah, tetapi muat ulang
        //    dan tombol kembali dari halaman lain membuka tab yang sama.
        document.querySelectorAll('.tab-laporan [data-tab]').forEach((tombol) => {
            tombol.addEventListener('shown.bs.tab', () => {
                const alamat = new URL(window.location.href);
                alamat.searchParams.set('tab', tombol.dataset.tab);
                history.replaceState(null, '', alamat);
            });
        });

        // 2. Penyaring langsung berjalan saat tanggal, bulan, atau tahun diubah.
        //    Elemen yang diubah diingat supaya fokus keyboard kembali ke sana setelah halaman dimuat ulang.
        document.querySelectorAll('.form-saring-otomatis').forEach((form) => {
            form.addEventListener('change', (event) => {
                // Kolom tanggal: yang difokuskan tombolnya, bukan input asli yang tersembunyi.
                const idFokus = event.target.classList.contains('input-tanggal-asli') ? event.target.id + '-tombol' : event.target.id;
                try { sessionStorage.setItem('fokusLaporan', idFokus); } catch (galat) { /* penyimpanan diblokir: abaikan */ }
                form.querySelector('.status-memuat').hidden = false;
                form.submit();
            });
        });

        // Kembalikan fokus ke penyaring yang terakhir diubah (jika ada).
        try {
            const idFokus = sessionStorage.getItem('fokusLaporan');
            sessionStorage.removeItem('fokusLaporan');
            if (idFokus && document.getElementById(idFokus)) document.getElementById(idFokus).focus();
        } catch (galat) { /* penyimpanan diblokir: abaikan */ }
    </script>
@endsection
