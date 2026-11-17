@extends('layouts.app')

@section('judul', 'Menu')

@section('konten')
    {{-- Gaya khusus halaman menu --}}
    <style>
        .tabel-menu .sel-nama { font-weight: 600; }
        .tabel-menu .sel-kelola { white-space: nowrap; }
        /* Menu tidak dijual: teks abu-abu (--teks-muted, kontras 6:1 di latar putih) dan lencana abu-abu */
        .tabel-menu tr.tidak-dijual > td { color: var(--teks-muted); }
        .lencana-tidak-dijual { background: #E9EDF2; color: #3D4A5C; font-weight: 600; }

        /* Di bawah 992px setiap menu menjadi kartu bertumpuk (pasangan label dan nilai), tanpa geser ke samping */
        @media (max-width: 991.98px) {
            .tabel-menu thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
            .tabel-menu, .tabel-menu tbody { display: block; }
            .tabel-menu tr { display: block; border-bottom: 1px solid var(--card-border); }
            .tabel-menu tbody tr:last-child { border-bottom: 0; }
            .tabel-menu td { display: flex; justify-content: space-between; gap: 12px; padding: 3px 16px !important; border: 0 !important; text-align: right !important; }
            .tabel-menu td::before { content: attr(data-label); color: var(--teks-muted); text-align: left; }
            .tabel-menu td.sel-nama { display: block; text-align: left !important; padding: 14px 16px 6px !important; }
            .tabel-menu td.sel-nama::before, .tabel-menu td.sel-kelola::before { content: none; }
            .tabel-menu td.sel-kelola { gap: 8px; padding: 10px 16px 14px !important; }
            .tabel-menu td.sel-kelola .btn { flex: 1; min-height: 44px; display: inline-flex; align-items: center; justify-content: center; }
            .tabel-menu td.sel-kosong { display: block; text-align: center !important; }
        }
    </style>

    <x-kepala-halaman judul="Menu" keterangan="Daftar menu beserta harga jual, modal, dan untung per porsi">
        <a href="/menu/create" class="btn btn-primary">Tambah</a>
    </x-kepala-halaman>

    <form method="GET" action="/menu" class="d-flex gap-2 jarak-bagian" style="max-width: 420px;" role="search">
        <label for="cari" class="visually-hidden">Cari nama menu</label>
        <input type="text" id="cari" name="cari" value="{{ $cari }}" class="form-control" placeholder="Cari nama menu">
        <button type="submit" class="btn btn-saring">Cari</button>
        @if ($cari)
            <a href="/menu" class="btn btn-saring">Reset</a>
        @endif
    </form>

    <div class="card">
        {{-- Tabel langsung di dalam kartu, tanpa pembungkus yang bisa digulir --}}
        <table class="table table-hover align-middle mb-0 tabel-menu">
            <caption class="visually-hidden">Daftar menu: yang masih dijual di atas, yang tidak dijual paling bawah</caption>
            <thead class="table-light">
                <tr>
                    <th scope="col">Nama Menu</th>
                    <th scope="col">Kategori</th>
                    <th scope="col" class="text-end">Harga Jual</th>
                    <th scope="col" class="text-end">Jumlah Bahan</th>
                    {{-- Hanya owner. @if dijalankan di server, jadi untuk kasir kolom ini tidak ada di HTML --}}
                    @if ($tampilkanLaba)
                        <th scope="col" class="text-end">Modal per Porsi</th>
                        <th scope="col" class="text-end">Untung per Porsi</th>
                    @endif
                    <th scope="col" class="text-center">Kelola</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftarMenu as $menu)
                    <tr class="{{ $menu->dijual ? '' : 'tidak-dijual' }}">
                        <td class="sel-nama">
                            {{ $menu->nama }}
                            @unless ($menu->dijual)
                                <span class="badge lencana-tidak-dijual ms-1">Tidak dijual</span>
                            @endunless
                        </td>
                        <td data-label="Kategori">
                            {{-- Lencana kategori: Menu Utama atau Tambahan (topping) --}}
                            @if ($menu->kategori === 'tambahan')
                                <span class="badge lencana-tambahan">Tambahan</span>
                            @else
                                <span class="badge lencana-utama">Menu Utama</span>
                            @endif
                        </td>
                        <td class="text-end" data-label="Harga jual">{{ rupiah($menu->harga_jual) }}</td>
                        <td class="text-end" data-label="Jumlah bahan">{{ $menu->bahanBaku->count() }} bahan</td>
                        @if ($tampilkanLaba)
                            <td class="text-end" data-label="Modal per porsi">{{ rupiah($menu->perkiraan_hpp) }}</td>
                            {{-- Contoh "Rp2.821 (19%)". Rugi (untung negatif) ditampilkan merah. --}}
                            <td class="text-end {{ $menu->perkiraan_laba < 0 ? 'text-danger fw-semibold' : '' }}" data-label="Untung per porsi">
                                {{ rupiah($menu->perkiraan_laba) }} ({{ $menu->persen_untung }}%)
                            </td>
                        @endif
                        <td class="text-center sel-kelola">
                            <a href="/menu/{{ $menu->id }}/edit" class="btn btn-sm btn-outline-primary" aria-label="Ubah {{ $menu->nama }}">Ubah</a>
                            {{-- Membuka modal konfirmasi. Nama dan alamat hapus dibawa lewat data-* --}}
                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modal-hapus"
                                    data-nama="{{ $menu->nama }}" data-url="/menu/{{ $menu->id }}"
                                    aria-label="Hapus {{ $menu->nama }}">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $tampilkanLaba ? 7 : 5 }}" class="sel-kosong">
                            @if ($cari)
                                Menu dengan nama "{{ $cari }}" tidak ditemukan. Periksa ejaannya atau tekan Reset.
                            @else
                                Belum ada menu. Tambahkan lewat tombol Tambah.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($tampilkanLaba)
        <p class="small mt-2 mb-0" style="color: var(--teks-muted);">
            Modal per porsi (HPP) dihitung dari takaran resep x harga rata-rata bahan saat ini.
            Modal setiap transaksi dicatat saat penjualan terjadi.
        </p>
    @endif

    <div class="mt-3">
        {{ $daftarMenu->links() }}
    </div>

    {{-- Modal konfirmasi hapus (satu untuk semua baris). Bisa ditutup dengan Batal, tombol X, atau Escape. --}}
    <div class="modal fade" id="modal-hapus" tabindex="-1" aria-labelledby="judul-modal-hapus" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="judul-modal-hapus">Hapus menu?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    Menu yang sudah pernah terjual tidak bisa dihapus. Untuk berhenti menjualnya, ubah statusnya menjadi Tidak dijual.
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
            document.getElementById('judul-modal-hapus').textContent = 'Hapus menu ' + tombol.dataset.nama + '?';
            document.getElementById('form-hapus').action = tombol.dataset.url;
        });
    </script>
@endsection
