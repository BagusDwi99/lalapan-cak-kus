@extends('layouts.app')

@section('judul', 'Barang Masuk')

@section('konten')
    @php
        // Angka gaya Indonesia tanpa nol di belakang koma, diikuti satuan: 10.000 -> "10 ekor".
        $denganSatuan = fn ($nilai, $satuan) => Number::format((float) $nilai, maxPrecision: 3, locale: 'id') . ' ' . $satuan;
        $namaBahanTerpilih = $bahanId ? optional($daftarBahan->firstWhere('id', $bahanId))->nama : null;
    @endphp

    {{-- Gaya khusus halaman barang masuk --}}
    <style>
        /* Baris judul hari: tanggal (tombol), jumlah bahan, dan total sejajar kolom Total */
        .tabel-belanja .kepala-tanggal > * {
            background: var(--primary-tipis); color: var(--teks); font-size: 14px; font-weight: 600;
            text-transform: none; letter-spacing: 0; border-top: 1px solid var(--card-border);
        }
        .tabel-belanja tbody:first-of-type .kepala-tanggal > * { border-top: 0; }
        .kepala-tanggal .waktu-dicatat { font-weight: 400; font-size: 12px; color: var(--teks-muted); margin-left: 8px; }
        .kepala-tanggal .total-hari { white-space: nowrap; }

        /* Tombol ciutkan/buka satu hari: tampil seperti teks judul, dengan panah yang berputar saat terbuka */
        .tombol-hari {
            display: inline-flex; align-items: baseline; gap: 8px; padding: 0; border: 0; background: none;
            color: inherit; font: inherit; text-align: left;
        }
        .tombol-hari:hover { text-decoration: underline; text-underline-offset: 3px; }
        .tombol-hari:focus-visible { outline: 2px solid var(--primary); outline-offset: 3px; border-radius: 2px; }
        .panah-hari { flex-shrink: 0; align-self: center; }
        .tombol-hari[aria-expanded="true"] .panah-hari { transform: rotate(90deg); }
        /* Layar sentuh: target sentuh minimal 44px */
        @media (pointer: coarse) {
            .tombol-hari { min-height: 44px; align-items: center; }
        }

        /* Di bawah 992px setiap bahan menjadi kartu bertumpuk (pasangan label dan nilai), tanpa geser ke samping */
        @media (max-width: 991.98px) {
            .tabel-belanja thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
            .tabel-belanja, .tabel-belanja tbody, .tabel-belanja tr { display: block; }
            .tabel-belanja .kepala-tanggal > th { display: block; padding: 12px 16px 2px !important; }
            /* Total di bawah tanggal, rata kiri, sejajar dengan teks tanggal (lewat lebar panah + jarak) */
            .tabel-belanja .kepala-tanggal > td.total-hari { display: block; text-align: left !important; padding: 0 16px 12px 36px !important; border-top: 0 !important; }
            .tabel-belanja .kepala-tanggal > td.total-hari::before { content: none; }
            .tabel-belanja .kepala-tanggal > td.sel-kosong-kepala { display: none; }
            .kepala-tanggal .waktu-dicatat { display: block; margin-left: 0; }
            .tabel-belanja .baris-bahan { padding: 10px 0; border-bottom: 1px solid var(--card-border); }
            .tabel-belanja td { display: flex; justify-content: space-between; gap: 12px; padding: 2px 16px !important; border: 0 !important; text-align: right !important; }
            .tabel-belanja td::before { content: attr(data-label); color: var(--teks-muted); text-align: left; }
            .tabel-belanja td:first-child { display: block; text-align: left !important; font-weight: 600; }
            .tabel-belanja td:first-child::before { content: none; }
        }
    </style>

    <x-kepala-halaman judul="Barang Masuk" keterangan="Barang masuk tidak bisa diubah atau dihapus karena sudah mengubah stok dan modal.">
        <a href="/barang-masuk/create" class="btn btn-primary">Tambah Barang Masuk</a>
    </x-kepala-halaman>

    {{-- Filter langsung berlaku saat diubah (tanpa tombol Saring). Nilainya masuk ke query string. --}}
    <form method="GET" action="/barang-masuk" class="row g-2 align-items-end jarak-bagian" id="form-filter" aria-label="Filter barang masuk">
        @include('partials.pilih_periode', ['bulanTerpilih' => $bulan, 'tahunTerpilih' => $tahun])
        <div class="col-12 col-sm-auto">
            <label for="bahan_baku_id" class="form-label small mb-1">Bahan Baku</label>
            <select id="bahan_baku_id" name="bahan_baku_id" class="form-select">
                <option value="">Semua bahan</option>
                @foreach ($daftarBahan as $bahan)
                    <option value="{{ $bahan->id }}" @selected($bahanId == $bahan->id)>{{ $bahan->nama }}</option>
                @endforeach
            </select>
        </div>
    </form>

    {{-- Ringkasan bulan terpilih (mengikuti filter bahan) --}}
    <div class="row g-3 jarak-bagian">
        <div class="col-sm-6 col-lg-4">
            <div class="card h-100"><div class="card-body">
                <div class="label-kartu">Total belanja {{ $namaBulan }}{{ $namaBahanTerpilih ? ' (' . $namaBahanTerpilih . ')' : '' }}</div>
                <div class="angka-besar">{{ rupiah($totalBulan) }}</div>
            </div></div>
        </div>
        <div class="col-sm-6 col-lg-4">
            <div class="card h-100"><div class="card-body">
                <div class="label-kartu">Hari belanja</div>
                <div class="angka-besar">{{ $jumlahHari }} <span class="fs-6 fw-normal">hari</span></div>
            </div></div>
        </div>
    </div>

    <div class="card">
        @if ($hariBelanja->isEmpty())
            <div class="text-center p-4" style="color: var(--teks-muted);">
                <p class="mb-3">Belum ada barang masuk pada {{ $namaBulan }}{{ $namaBahanTerpilih ? ' untuk ' . $namaBahanTerpilih : '' }}.</p>
                <a href="/barang-masuk/create" class="btn btn-saring">Tambah Barang Masuk</a>
            </div>
        @else
            {{-- Tabel langsung di dalam kartu (tanpa wadah gulir). Satu tbody per tanggal belanja:
                 baris judul berisi tanggal (bisa diciutkan) dan total hari itu, lalu baris per bahan. --}}
            <table class="table align-middle mb-0 tabel-belanja">
                <caption class="visually-hidden">Barang masuk {{ $namaBulan }}, dikelompokkan per tanggal belanja, terbaru di atas</caption>
                <thead>
                    <tr>
                        <th scope="col">Tanggal dan bahan</th>
                        <th scope="col" class="text-end">Jumlah</th>
                        <th scope="col" class="text-end">Harga per satuan</th>
                        <th scope="col" class="text-end">Total</th>
                        <th scope="col" class="text-end">Modal per satuan baru</th>
                    </tr>
                </thead>
                @foreach ($hariBelanja as $hari)
                    @php
                        $kunci = $hari->tanggal->toDateString();
                        $barisHari = $barisPerTanggal[$kunci] ?? collect();
                        // Waktu dicatat: satu jam jika semua baris dicatat pada menit yang sama, jika tidak rentangnya.
                        $awal = \Illuminate\Support\Carbon::parse($hari->dicatat_awal)->format('H:i');
                        $akhir = \Illuminate\Support\Carbon::parse($hari->dicatat_akhir)->format('H:i');
                        // Bawaan: hari teratas (terbaru) terbuka, hari lain tertutup.
                        // Saat filter bahan dipilih, semua hari terbuka.
                        $terbuka = $bahanId || $loop->first;
                        // id setiap baris bahan, untuk aria-controls tombol (memberi tahu baris mana yang dibuka/ditutup)
                        $idBaris = $barisHari->map(fn ($barangMasuk) => 'barang-masuk-' . $barangMasuk->id)->join(' ');
                    @endphp
                    <tbody>
                        <tr class="kepala-tanggal">
                            {{-- Tombol ciutkan/buka: tombol asli, jadi bisa dengan Tab lalu Enter atau Spasi --}}
                            <th colspan="3" scope="rowgroup">
                                <button type="button" class="tombol-hari" aria-expanded="{{ $terbuka ? 'true' : 'false' }}" aria-controls="{{ $idBaris }}">
                                    {{-- Ikon panah (SVG biasa), selalu bersama teks tanggal --}}
                                    <svg class="panah-hari" width="12" height="12" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" focusable="false">
                                        <path d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708"/>
                                    </svg>
                                    <span>
                                        {{ $hari->tanggal->locale('id')->translatedFormat('l, j F Y') }}
                                        <span class="waktu-dicatat">{{ $barisHari->count() }} bahan, dicatat pukul {{ $awal === $akhir ? $awal : $awal . ' s.d. ' . $akhir }}</span>
                                    </span>
                                </button>
                            </th>
                            {{-- Sejajar kolom Total --}}
                            <td class="text-end total-hari">Total {{ rupiah($hari->total) }}</td>
                            <td class="sel-kosong-kepala"></td>
                        </tr>
                        @foreach ($barisHari as $barangMasuk)
                            @php $satuan = $barangMasuk->bahanBaku->satuan; @endphp
                            <tr class="baris-bahan" id="barang-masuk-{{ $barangMasuk->id }}" @if (! $terbuka) hidden @endif>
                                <td>{{ $barangMasuk->bahanBaku->nama }}</td>
                                <td class="text-end" data-label="Jumlah">{{ $denganSatuan($barangMasuk->jumlah, $satuan) }}</td>
                                {{-- Ditampilkan rupiah bulat; nilai tersimpan tetap presisi penuh --}}
                                <td class="text-end" data-label="Harga per satuan">{{ rupiah($barangMasuk->harga_beli) }} / {{ $satuan }}</td>
                                <td class="text-end fw-bold" data-label="Total">{{ rupiah($barangMasuk->total_harga) }}</td>
                                <td class="text-end" data-label="Modal per satuan baru">
                                    {{ $barangMasuk->harga_rata_rata_setelah !== null ? rupiah($barangMasuk->harga_rata_rata_setelah) . ' / ' . $satuan : 'Tidak dicatat' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        @endif
    </div>

    <p class="small mt-2" style="color: var(--teks-muted);">
        Modal per satuan baru adalah modal per satuan bahan setelah pembelian ini, dipakai untuk menghitung modal per porsi.
    </p>

    {{-- Pagination per tanggal belanja (10 hari per halaman) --}}
    <div class="mt-3">
        {{ $hariBelanja->links() }}
    </div>

    <script>
        // Filter langsung berlaku: setiap pilihan bulan, tahun, atau bahan berubah, formulir dikirim.
        document.getElementById('form-filter').addEventListener('change', (event) => {
            event.currentTarget.submit();
        });

        // Ciutkan/buka satu hari belanja: baris bahan hari itu disembunyikan atau ditampilkan (atribut hidden).
        // Baris judul (tanggal, jumlah bahan, total) selalu tampil. Keadaan awal sudah diatur server.
        document.querySelectorAll('.tombol-hari').forEach((tombol) => {
            tombol.addEventListener('click', () => {
                const buka = tombol.getAttribute('aria-expanded') !== 'true';
                tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
                tombol.closest('tbody').querySelectorAll('.baris-bahan').forEach((baris) => { baris.hidden = !buka; });
            });
        });
    </script>
@endsection
