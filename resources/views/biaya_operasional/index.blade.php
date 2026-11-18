@extends('layouts.app')

@section('judul', 'Biaya Operasional')

@section('konten')
    {{-- Untuk BiayaOperasional::namaBulan() (nama bulan bahasa Indonesia, contoh "November 2026") --}}
    @use('App\Models\BiayaOperasional')

    {{-- Gaya khusus halaman biaya operasional --}}
    <style>
        /* Judul bulan: sama dengan judul kelompok di Barang Masuk dan Menu */
        .tabel-biaya .kepala-bulan > th {
            background: var(--primary-tipis); color: var(--teks); font-size: 14px; font-weight: 600;
            text-transform: none; letter-spacing: 0; border-top: 1px solid var(--card-border);
        }
        .tabel-biaya tbody:first-of-type .kepala-bulan > th { border-top: 0; }
        .tabel-biaya .baris-subtotal > td { font-weight: 600; }
        .tabel-biaya .perbandingan { display: block; font-size: 12px; font-weight: 400; color: var(--teks-muted); }
        .tabel-biaya .sel-kelola { white-space: nowrap; width: 1%; }

        /* HP: setiap biaya menjadi kartu bertumpuk (nama di atas, jumlah, lalu tombol 44px) */
        @media (max-width: 575.98px) {
            .tabel-biaya thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
            .tabel-biaya, .tabel-biaya tbody, .tabel-biaya tr, .tabel-biaya th, .tabel-biaya td { display: block; width: auto !important; }
            .tabel-biaya tr { border-bottom: 1px solid var(--card-border); }
            .tabel-biaya td { border: 0 !important; padding: 2px 16px !important; }
            .tabel-biaya .kepala-bulan > th { padding: 10px 16px !important; }
            .tabel-biaya .baris-biaya td:first-child { padding-top: 12px !important; font-weight: 600; }
            .tabel-biaya .baris-biaya .sel-jumlah { text-align: left !important; }
            .tabel-biaya .sel-kelola { display: flex !important; gap: 8px; padding: 8px 16px 12px !important; }
            .tabel-biaya .sel-kelola .btn { flex: 1; min-height: 44px; display: inline-flex; align-items: center; justify-content: center; }
            .tabel-biaya .baris-subtotal td { text-align: left !important; padding-top: 10px !important; padding-bottom: 10px !important; }
            .tabel-biaya .baris-subtotal td:first-child { padding-bottom: 0 !important; }
            .tabel-biaya .baris-subtotal .sel-kelola { display: none !important; } /* sel kosong, tidak perlu ruang */
        }
    </style>

    <x-kepala-halaman judul="Biaya Operasional" keterangan="Beban bulanan warung, dikelompokkan per bulan.">
        {{-- Tampil jika bulan berjalan belum memuat semua nama biaya bulan lalu --}}
        @if ($bulanLalu)
            <a href="/biaya-operasional/salin?dari={{ $bulanLalu->format('Y-m') }}" class="btn btn-saring">Salin dari {{ BiayaOperasional::namaBulan($bulanLalu) }}</a>
        @endif
        <a href="/biaya-operasional/create" class="btn btn-primary">Tambah Biaya</a>
    </x-kepala-halaman>

    {{-- Penyaring langsung berjalan saat diubah (tanpa tombol Saring). Bawaan: tahun berjalan. --}}
    <form method="GET" action="/biaya-operasional" class="row g-2 align-items-end jarak-bagian" id="form-filter" aria-label="Penyaring biaya operasional">
        @include('partials.pilih_periode', [
            'bulanTerpilih' => $bulan,
            'tahunTerpilih' => $tahun,
            'pilihanSemua' => true,
        ])
    </form>

    <div class="card">
        @if ($kelompokBiaya->isEmpty())
            {{-- Keadaan kosong: penyebab dan langkah berikutnya --}}
            <div class="text-center p-4" style="color: var(--teks-muted);">
                @if ($periodeKosong)
                    <p class="mb-3">Belum ada biaya untuk {{ BiayaOperasional::namaBulan($periodeKosong) }}.</p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a href="/biaya-operasional/create?bulan={{ $periodeKosong->month }}&tahun={{ $periodeKosong->year }}" class="btn btn-primary">Tambah Biaya</a>
                        @if ($salinKosong)
                            <a href="/biaya-operasional/salin?dari={{ $salinKosong->format('Y-m') }}&bulan={{ $periodeKosong->month }}&tahun={{ $periodeKosong->year }}"
                               class="btn btn-saring">Salin dari {{ BiayaOperasional::namaBulan($salinKosong) }}</a>
                        @endif
                    </div>
                @else
                    <p class="mb-3">
                        @if ($tahun)
                            Belum ada biaya untuk tahun {{ $tahun }}.
                        @elseif ($bulan)
                            Belum ada biaya untuk bulan {{ \Illuminate\Support\Carbon::create(2000, $bulan, 1)->locale('id')->translatedFormat('F') }}.
                        @else
                            Belum ada biaya operasional.
                        @endif
                    </p>
                    <a href="/biaya-operasional/create" class="btn btn-primary">Tambah Biaya</a>
                @endif
            </div>
        @else
            {{-- Tabel langsung di dalam kartu (tanpa wadah gulir). Satu tbody per bulan. --}}
            <table class="table align-middle mb-0 tabel-biaya">
                <caption class="visually-hidden">Biaya operasional per bulan, terbaru di atas</caption>
                <thead class="table-light">
                    <tr>
                        <th scope="col">Nama Biaya</th>
                        <th scope="col" class="text-end">Jumlah</th>
                        <th scope="col" class="text-center">Kelola</th>
                    </tr>
                </thead>
                @foreach ($kelompokBiaya as $kunci => $daftarBiaya)
                    @php $namaPeriode = BiayaOperasional::namaBulan($daftarBiaya->first()->periode); @endphp
                    <tbody>
                        <tr class="kepala-bulan">
                            <th colspan="3" scope="rowgroup">{{ $namaPeriode }}</th>
                        </tr>
                        @foreach ($daftarBiaya as $biaya)
                            <tr class="baris-biaya">
                                <td>{{ $biaya->nama }}</td>
                                <td class="text-end sel-jumlah">{{ rupiah($biaya->jumlah) }}</td>
                                <td class="text-center sel-kelola">
                                    <a href="/biaya-operasional/{{ $biaya->id }}/edit" class="btn btn-sm btn-outline-primary"
                                       aria-label="Ubah {{ $biaya->nama }} {{ $namaPeriode }}">Ubah</a>
                                    {{-- Membuka modal konfirmasi. Nama, bulan, jumlah, dan alamat hapus dibawa lewat data-* --}}
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modal-hapus"
                                            data-nama="{{ $biaya->nama }}" data-periode="{{ $namaPeriode }}" data-jumlah="{{ rupiah($biaya->jumlah) }}"
                                            data-url="/biaya-operasional/{{ $biaya->id }}"
                                            aria-label="Hapus {{ $biaya->nama }} {{ $namaPeriode }}">Hapus</button>
                                </td>
                            </tr>
                        @endforeach
                        {{-- Subtotal bulan ini, dengan perbandingan kecil terhadap bulan sebelumnya jika ada --}}
                        <tr class="baris-subtotal">
                            <td class="text-end">Subtotal {{ $namaPeriode }}</td>
                            <td class="text-end">
                                {{ rupiah($daftarBiaya->sum('jumlah')) }}
                                @isset($perbandingan[$kunci])
                                    @php $banding = $perbandingan[$kunci]; @endphp
                                    <span class="perbandingan">
                                        @if ($banding['selisih'] > 0)
                                            naik {{ rupiah($banding['selisih']) }} dari {{ $banding['bulan'] }}
                                        @elseif ($banding['selisih'] < 0)
                                            turun {{ rupiah(abs($banding['selisih'])) }} dari {{ $banding['bulan'] }}
                                        @else
                                            sama dengan {{ $banding['bulan'] }}
                                        @endif
                                    </span>
                                @endisset
                            </td>
                            <td class="sel-kelola"></td>
                        </tr>
                    </tbody>
                @endforeach
            </table>
        @endif
    </div>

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
        // Penyaring langsung berjalan: setiap pilihan bulan atau tahun berubah, formulir dikirim.
        document.getElementById('form-filter').addEventListener('change', (event) => event.currentTarget.submit());

        // Saat modal hapus akan tampil, isi judul, keterangan, dan alamat hapus dari tombol yang diklik.
        // Teks diisi lewat textContent supaya aman walaupun nama mengandung tanda khusus.
        document.getElementById('modal-hapus').addEventListener('show.bs.modal', (event) => {
            const data = event.relatedTarget.dataset;
            document.getElementById('judul-modal-hapus').textContent = `Hapus biaya ${data.nama} ${data.periode}?`;
            document.getElementById('isi-modal-hapus').textContent =
                `Jumlah ${data.jumlah}. Laba bersih ${data.periode} di Laporan Laba Rugi ikut berubah.`;
            document.getElementById('form-hapus').action = data.url;
        });
    </script>
@endsection
