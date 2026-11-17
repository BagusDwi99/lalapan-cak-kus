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
        .tabel-belanja .kepala-tanggal > th {
            background: var(--primary-tipis); color: var(--teks); font-size: 14px; font-weight: 600;
            text-transform: none; letter-spacing: 0; border-top: 1px solid var(--card-border);
        }
        .tabel-belanja tbody:first-of-type .kepala-tanggal > th { border-top: 0; }
        .kepala-tanggal .waktu-dicatat { font-weight: 400; font-size: 12px; color: var(--teks-muted); margin-left: 8px; }
        .kepala-tanggal .total-hari { float: right; }

        /* Di bawah 992px setiap bahan menjadi kartu bertumpuk (pasangan label dan nilai), tanpa geser ke samping */
        @media (max-width: 991.98px) {
            .tabel-belanja thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
            .tabel-belanja, .tabel-belanja tbody, .tabel-belanja tr { display: block; }
            .tabel-belanja .kepala-tanggal > th { display: block; padding: 12px 16px !important; }
            .kepala-tanggal .total-hari { float: none; display: block; }
            .kepala-tanggal .waktu-dicatat { display: block; margin-left: 0; }
            .tabel-belanja .baris-bahan { padding: 10px 0; border-bottom: 1px solid var(--card-border); }
            .tabel-belanja td { display: flex; justify-content: space-between; gap: 12px; padding: 2px 16px !important; border: 0 !important; text-align: right !important; }
            .tabel-belanja td::before { content: attr(data-label); color: var(--teks-muted); text-align: left; }
            .tabel-belanja td:first-child { display: block; text-align: left !important; font-weight: 600; }
            .tabel-belanja td:first-child::before { content: none; }
        }
    </style>

    <x-kepala-halaman judul="Barang Masuk" keterangan="Pembelian bahan baku per tanggal belanja. Barang masuk tidak dapat diubah atau dihapus.">
        <a href="/barang-masuk/create" class="btn btn-primary">Catat Barang Masuk</a>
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
                <a href="/barang-masuk/create" class="btn btn-saring">Catat Barang Masuk</a>
            </div>
        @else
            {{-- Tabel langsung di dalam kartu (tanpa wadah gulir). Satu tbody per tanggal belanja. --}}
            <table class="table align-middle mb-0 tabel-belanja">
                <caption class="visually-hidden">Barang masuk {{ $namaBulan }}, dikelompokkan per tanggal belanja, terbaru di atas</caption>
                <thead class="table-light">
                    <tr>
                        <th scope="col">Bahan Baku</th>
                        <th scope="col" class="text-end">Jumlah</th>
                        <th scope="col" class="text-end">Total Harga</th>
                        <th scope="col" class="text-end">Harga per Satuan</th>
                        <th scope="col" class="text-end">Rata-rata Baru</th>
                    </tr>
                </thead>
                @foreach ($hariBelanja as $hari)
                    @php
                        $kunci = $hari->tanggal->toDateString();
                        // Waktu dicatat: satu jam jika semua baris dicatat pada menit yang sama, jika tidak rentangnya.
                        $awal = \Illuminate\Support\Carbon::parse($hari->dicatat_awal)->format('H:i');
                        $akhir = \Illuminate\Support\Carbon::parse($hari->dicatat_akhir)->format('H:i');
                    @endphp
                    <tbody>
                        <tr class="kepala-tanggal">
                            <th colspan="5" scope="rowgroup">
                                {{ $hari->tanggal->locale('id')->translatedFormat('l, j F Y') }}
                                <span class="waktu-dicatat">dicatat pukul {{ $awal === $akhir ? $awal : $awal . ' s.d. ' . $akhir }}</span>
                                <span class="total-hari">{{ rupiah($hari->total) }}</span>
                            </th>
                        </tr>
                        @foreach ($barisPerTanggal[$kunci] ?? [] as $barangMasuk)
                            @php $satuan = $barangMasuk->bahanBaku->satuan; @endphp
                            <tr class="baris-bahan">
                                <td>{{ $barangMasuk->bahanBaku->nama }}</td>
                                <td class="text-end" data-label="Jumlah">{{ $denganSatuan($barangMasuk->jumlah, $satuan) }}</td>
                                <td class="text-end" data-label="Total harga">{{ rupiah($barangMasuk->total_harga) }}</td>
                                {{-- Harga per satuan bisa berpecahan (contoh Rp33.333,33 / liter) --}}
                                <td class="text-end" data-label="Harga per satuan">{{ rupiah($barangMasuk->harga_beli, desimal: true) }} / {{ $satuan }}</td>
                                <td class="text-end" data-label="Rata-rata baru">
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
        Rata-rata Baru adalah harga rata-rata bahan setelah pembelian ini, dipakai untuk menghitung modal per porsi.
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
    </script>
@endsection
