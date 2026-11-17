@extends('layouts.app')

@section('judul', 'Bahan Baku')

@section('konten')
    @php
        // Angka gaya Indonesia tanpa nol di belakang koma, diikuti satuan: 16.500 -> "16,5 potong".
        $denganSatuan = fn ($nilai, $satuan) => Number::format((float) $nilai, maxPrecision: 3, locale: 'id') . ' ' . $satuan;

        // Subjudul berisi ringkasan nyata dari data, bukan daftar nama kolom.
        if ($ringkasan['jumlah'] === 0) {
            $subjudul = 'Belum ada bahan baku.';
        } elseif ($ringkasan['menipis'] === 0) {
            $subjudul = "{$ringkasan['jumlah']} bahan baku, semua stok masih di atas stok minimum.";
        } else {
            $subjudul = "{$ringkasan['jumlah']} bahan baku, {$ringkasan['menipis']} perlu segera dibeli.";
        }
    @endphp

    {{-- Gaya khusus halaman bahan baku --}}
    <style>
        .tabel-bahan .sel-nama { font-weight: 600; }
        .tabel-bahan .sel-kelola { white-space: nowrap; }
        .tabel-bahan .belum-ada { color: var(--teks-muted); }

        /* ===== Layar sempit (HP dan tablet, di bawah 992px): setiap bahan menjadi kartu bertumpuk =====
           Batasnya 992px, bukan 768px: di 768-991px sidebar masih tampil dan tabel 6 kolom (sekitar 600px)
           lebih lebar dari kartu, padahal tabel tidak lagi dibungkus wadah yang bisa digulir.
           Nama dan lencana di atas, lalu pasangan "label  nilai", lalu tombol Ubah dan Hapus (44px). */
        @media (max-width: 991.98px) {
            .tabel-bahan thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
            .tabel-bahan, .tabel-bahan tbody { display: block; }
            .tabel-bahan tr { display: block; border-bottom: 1px solid var(--card-border); }
            .tabel-bahan tbody tr:last-child { border-bottom: 0; }
            /* Jarak tepi ada di sel (bukan di baris), supaya latar merah baris menipis penuh selebar kartu.
               !important: menimpa padding dan garis sel tabel dari gaya bersama. */
            .tabel-bahan td { display: flex; justify-content: space-between; gap: 12px; padding: 3px 16px !important; border: 0 !important; text-align: right !important; }
            .tabel-bahan td::before { content: attr(data-label); color: var(--teks-muted); text-align: left; }
            .tabel-bahan td.sel-nama { display: block; text-align: left !important; padding: 14px 16px 6px !important; }
            .tabel-bahan td.sel-nama::before, .tabel-bahan td.sel-kelola::before { content: none; }
            .tabel-bahan td.sel-kelola { gap: 8px; padding: 10px 16px 14px !important; }
            .tabel-bahan td.sel-kelola .btn { flex: 1; min-height: 44px; display: inline-flex; align-items: center; justify-content: center; }
            .tabel-bahan td.sel-kosong { display: block; text-align: center !important; }
            .halaman-bahan .btn, .halaman-bahan .form-control { min-height: 44px; }
        }
    </style>

    <div class="halaman-bahan">
        {{-- Judul dan ringkasan di kiri, tombol Tambah di kanan --}}
        <x-kepala-halaman judul="Bahan Baku" :keterangan="$subjudul">
            <a href="/bahan-baku/create" class="btn btn-primary">Tambah Bahan Baku</a>
        </x-kepala-halaman>

        {{-- Pencarian memakai GET supaya kata pencarian tampil di alamat URL --}}
        <form method="GET" action="/bahan-baku" class="d-flex gap-2 jarak-bagian" style="max-width: 420px;" role="search">
            <label for="cari" class="visually-hidden">Cari nama bahan baku</label>
            <input type="text" id="cari" name="cari" value="{{ $cari }}" class="form-control" placeholder="Cari nama bahan baku">
            <button type="submit" class="btn btn-saring">Cari</button>
            @if ($cari)
                <a href="/bahan-baku" class="btn btn-saring">Reset</a>
            @endif
        </form>

        <div class="card">
            {{-- Tabel langsung di dalam kartu, tanpa pembungkus yang bisa digulir: tinggi mengikuti jumlah bahan. --}}
                <table class="table table-hover align-middle mb-0 tabel-bahan">
                    <caption class="visually-hidden">Daftar bahan baku, yang perlu segera dibeli di paling atas</caption>
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Bahan Baku</th>
                            <th scope="col" class="text-end">Stok</th>
                            <th scope="col" class="text-end">Stok Minimum</th>
                            <th scope="col" class="text-end">Harga Rata-rata</th>
                            <th scope="col" class="text-end">Harga Beli Terakhir</th>
                            <th scope="col" class="text-center">Kelola</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($daftarBahanBaku as $bahanBaku)
                            {{-- Stok di bawah atau sama dengan stok minimum: baris merah dan lencana "Stok menipis" --}}
                            @php
                                $stokMenipis = (float) $bahanBaku->stok <= (float) $bahanBaku->stok_minimum;
                                $terakhir = $bahanBaku->barangMasukTerakhir;
                            @endphp

                            <tr class="{{ $stokMenipis ? 'table-danger' : '' }}">
                                <td class="sel-nama">
                                    {{ $bahanBaku->nama }}
                                    @if ($stokMenipis)
                                        <span class="badge bg-danger ms-1">Stok menipis</span>
                                    @endif
                                </td>
                                <td class="text-end" data-label="Stok">{{ $denganSatuan($bahanBaku->stok, $bahanBaku->satuan) }}</td>
                                <td class="text-end" data-label="Stok minimum">{{ $denganSatuan($bahanBaku->stok_minimum, $bahanBaku->satuan) }}</td>
                                {{-- rupiah() dari app/helpers.php, contoh Rp8.798 / potong --}}
                                <td class="text-end" data-label="Harga rata-rata">{{ rupiah($bahanBaku->harga_rata_rata) }} / {{ $bahanBaku->satuan }}</td>
                                <td class="text-end" data-label="Harga beli terakhir">
                                    @if ($terakhir)
                                        {{ rupiah($terakhir->harga_beli) }} / {{ $bahanBaku->satuan }}
                                    @else
                                        <span class="belum-ada">Belum ada pembelian</span>
                                    @endif
                                </td>
                                <td class="text-center sel-kelola">
                                    <a href="/bahan-baku/{{ $bahanBaku->id }}/edit" class="btn btn-sm btn-outline-primary"
                                       aria-label="Ubah {{ $bahanBaku->nama }}">Ubah</a>
                                    {{-- Membuka modal konfirmasi. Nama dan alamat hapus dibawa lewat data-* --}}
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modal-hapus"
                                            data-nama="{{ $bahanBaku->nama }}" data-url="/bahan-baku/{{ $bahanBaku->id }}"
                                            aria-label="Hapus {{ $bahanBaku->nama }}">Hapus</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="sel-kosong">
                                    @if ($cari)
                                        Bahan baku dengan nama "{{ $cari }}" tidak ditemukan. Periksa ejaannya atau tekan Reset.
                                    @else
                                        Belum ada bahan baku. Tambahkan lewat tombol Tambah Bahan Baku.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
        </div>

        <p class="small mt-2" style="color: var(--teks-muted);">
            Harga rata-rata adalah rata-rata harga beli stok yang ada sekarang, dipakai untuk menghitung modal per porsi.
        </p>
    </div>

    {{-- Modal konfirmasi hapus (satu untuk semua baris). Bisa ditutup dengan Batal, tombol X, atau Escape. --}}
    <div class="modal fade" id="modal-hapus" tabindex="-1" aria-labelledby="judul-modal-hapus" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="judul-modal-hapus">Hapus bahan baku?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    Bahan baku yang masih dipakai di resep menu atau sudah punya riwayat barang masuk tidak bisa dihapus.
                </div>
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
        // Saat modal hapus akan tampil, isi judul dan alamat hapus dari tombol yang diklik.
        // Nama diisi lewat textContent supaya aman walaupun mengandung tanda khusus.
        document.getElementById('modal-hapus').addEventListener('show.bs.modal', (event) => {
            const tombol = event.relatedTarget;
            document.getElementById('judul-modal-hapus').textContent = 'Hapus bahan baku ' + tombol.dataset.nama + '?';
            document.getElementById('form-hapus').action = tombol.dataset.url;
        });
    </script>
@endsection
