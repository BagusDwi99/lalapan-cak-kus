@extends('layouts.app')

@section('judul', 'Menu')

@section('konten')
    @php
        // Angka gaya Indonesia tanpa nol di belakang koma: 0.150 -> "0,15".
        $angka = fn ($nilai) => Number::format((float) $nilai, maxPrecision: 3, locale: 'id');

        // Ringkasan resep: 3 bahan pertama, sisanya "+N lainnya".
        // Contoh: "Ayam Potong 1 potong, Beras 0,15 kg, Minyak Goreng 0,05 liter, +1 lainnya".
        $ringkasResep = function ($menu) use ($angka) {
            $daftar = $menu->bahanBaku;
            if ($daftar->isEmpty()) {
                return 'Belum ada resep';
            }
            $teks = $daftar->take(3)->map(fn ($bahan) => $bahan->nama . ' ' . $angka($bahan->pivot->jumlah) . ' ' . $bahan->satuan)->implode(', ');

            // "\u{00A0}" = spasi yang tidak boleh dipotong, supaya "+1 lainnya" tidak terpisah di dua baris.
            return $daftar->count() > 3 ? $teks . ', +' . ($daftar->count() - 3) . "\u{00A0}lainnya" : $teks;
        };

        // Subjudul berisi ringkasan nyata dari data, contoh "7 menu dijual, 2 di antaranya rugi per porsi."
        if ($ringkasan['jumlah'] === 0) {
            $subjudul = 'Belum ada menu.';
        } else {
            if ($ringkasan['dijual'] === 0) {
                $subjudul = 'Belum ada menu yang dijual.';
            } elseif ($ringkasan['rugi'] === null) {
                $subjudul = "{$ringkasan['dijual']} menu dijual.";
            } elseif ($ringkasan['rugi'] === 0) {
                $subjudul = "{$ringkasan['dijual']} menu dijual, tidak ada yang rugi per porsi.";
            } else {
                $subjudul = "{$ringkasan['dijual']} menu dijual, {$ringkasan['rugi']} di antaranya rugi per porsi.";
            }
            if ($ringkasan['tidakDijual'] > 0) {
                $subjudul .= " {$ringkasan['tidakDijual']} menu tidak dijual.";
            }
        }

        $jumlahKolom = $tampilkanLaba ? 6 : 4;
    @endphp

    {{-- Gaya khusus halaman menu --}}
    <style>
        .tabel-menu .sel-nama { font-weight: 600; }
        .tabel-menu .sel-resep { font-size: 13px; color: var(--teks-muted); }
        .tabel-menu .sel-kelola { white-space: nowrap; }
        /* Judul kelompok (Menu Utama, Tambahan, Tidak dijual): sama dengan judul tanggal di Barang Masuk */
        .tabel-menu .kepala-kelompok > th {
            background: var(--primary-tipis); color: var(--teks); font-size: 14px; font-weight: 600;
            text-transform: none; letter-spacing: 0; border-top: 1px solid var(--card-border);
        }
        /* Menu tidak dijual: teks abu-abu (--teks-muted, kontras 6:1 di latar putih) dan lencana abu-abu */
        .tabel-menu tr.tidak-dijual > td { color: var(--teks-muted); }
        .lencana-tidak-dijual { background: var(--latar-segmen); color: #3E4A55; font-weight: 600; }
        .kolom-cari { max-width: 420px; }
        /* Layar 1200px ke atas: kolom angka tidak dipotong ke baris kedua; kolom Resep yang menyesuaikan lebar.
           Di 992-1199px aturan ini tidak dipakai, karena tabel akan lebih lebar dari kartu. */
        @media (min-width: 1200px) {
            .tabel-menu th.text-end, .tabel-menu td.text-end { white-space: nowrap; }
            .tabel-menu .sel-resep { min-width: 200px; }
        }

        /* Di bawah 992px setiap menu menjadi kartu bertumpuk (pasangan label dan nilai), tanpa geser ke samping */
        @media (max-width: 991.98px) {
            .tabel-menu thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
            .tabel-menu, .tabel-menu tbody { display: block; }
            .tabel-menu tr { display: block; border-bottom: 1px solid var(--card-border); }
            .tabel-menu .kepala-kelompok > th { display: block; padding: 10px 16px !important; }
            .tabel-menu td { display: flex; justify-content: space-between; gap: 12px; padding: 3px 16px !important; border: 0 !important; text-align: right !important; }
            .tabel-menu td::before { content: attr(data-label); color: var(--teks-muted); text-align: left; flex-shrink: 0; }
            .tabel-menu td.sel-nama { display: block; text-align: left !important; padding: 14px 16px 6px !important; }
            .tabel-menu td.sel-resep { display: block; text-align: left !important; padding-bottom: 6px !important; }
            .tabel-menu td.sel-nama::before, .tabel-menu td.sel-resep::before, .tabel-menu td.sel-kelola::before { content: none; }
            .tabel-menu td.sel-kelola { gap: 8px; padding: 10px 16px 14px !important; }
            .tabel-menu td.sel-kelola .btn { flex: 1; min-height: 44px; display: inline-flex; align-items: center; justify-content: center; }
            .tabel-menu td.sel-kosong { display: block; text-align: center !important; padding: 16px !important; }
            .kolom-cari .form-control { min-height: 44px; }
        }
    </style>

    <x-kepala-halaman judul="Menu" :keterangan="$subjudul">
        <a href="/menu/create" class="btn btn-primary">Tambah Menu</a>
    </x-kepala-halaman>

    {{-- Pencarian langsung di browser saat diketik (tanpa memuat ulang), jadi bukan formulir dan tanpa tombol Cari.
         type="search": Escape mengosongkan kolom. Hasilnya diumumkan ke pembaca layar lewat #status-cari. --}}
    @if ($ringkasan['jumlah'] > 0)
        <div class="kolom-cari jarak-bagian" role="search">
            <label for="cari" class="visually-hidden">Cari nama menu</label>
            <input type="search" id="cari" class="form-control" placeholder="Cari nama menu" autocomplete="off" aria-describedby="status-cari">
            <div id="status-cari" class="visually-hidden" role="status" aria-live="polite"></div>
        </div>
    @endif

    <div class="card">
        {{-- Tabel langsung di dalam kartu, tanpa pembungkus yang bisa digulir. Satu tbody per kelompok. --}}
        <table class="table table-hover align-middle mb-0 tabel-menu">
            <caption class="visually-hidden">Daftar menu dikelompokkan: Menu Utama, Tambahan, lalu Tidak dijual</caption>
            <thead class="table-light">
                <tr>
                    <th scope="col">Nama Menu</th>
                    <th scope="col">Resep</th>
                    <th scope="col" class="text-end">Harga Jual</th>
                    {{-- Hanya owner. @if dijalankan di server, jadi untuk kasir kolom ini tidak ada di HTML --}}
                    @if ($tampilkanLaba)
                        <th scope="col" class="text-end">Modal per Porsi</th>
                        <th scope="col" class="text-end">Untung per Porsi</th>
                    @endif
                    <th scope="col" class="text-center">Kelola</th>
                </tr>
            </thead>

            @if ($ringkasan['jumlah'] === 0)
                <tbody>
                    <tr>
                        <td colspan="{{ $jumlahKolom }}" class="sel-kosong">Belum ada menu. Tambahkan lewat tombol Tambah Menu.</td>
                    </tr>
                </tbody>
            @endif

            @foreach ($kelompok as $namaKelompok => $daftarMenu)
                @continue($daftarMenu->isEmpty())
                <tbody class="kelompok-menu">
                    <tr class="kepala-kelompok">
                        <th colspan="{{ $jumlahKolom }}" scope="rowgroup">{{ $namaKelompok }}</th>
                    </tr>
                    @foreach ($daftarMenu as $menu)
                        <tr class="baris-menu {{ $menu->dijual ? '' : 'tidak-dijual' }}" data-nama="{{ $menu->nama }}">
                            <td class="sel-nama">
                                {{ $menu->nama }}
                                @unless ($menu->dijual)
                                    <span class="badge lencana-tidak-dijual ms-1">Tidak dijual</span>
                                @endunless
                            </td>
                            <td class="sel-resep">{{ $ringkasResep($menu) }}</td>
                            <td class="text-end" data-label="Harga jual">{{ rupiah($menu->harga_jual) }}</td>
                            @if ($tampilkanLaba)
                                <td class="text-end" data-label="Modal per porsi">{{ rupiah($menu->perkiraan_hpp) }}</td>
                                {{-- Contoh "Rp2.821 (19%)". Rugi ditulis "Rugi Rp1.206 (10%)" berwarna merah, tanpa tanda minus
                                     (sama dengan label di formulir menu). --}}
                                <td class="text-end {{ $menu->perkiraan_laba < 0 ? 'text-danger fw-semibold' : '' }}" data-label="Untung per porsi">
                                    @if ($menu->perkiraan_laba < 0)
                                        Rugi {{ rupiah(abs($menu->perkiraan_laba)) }} ({{ abs($menu->persen_untung) }}%)
                                    @else
                                        {{ rupiah($menu->perkiraan_laba) }} ({{ $menu->persen_untung }}%)
                                    @endif
                                </td>
                            @endif
                            <td class="text-center sel-kelola">
                                <a href="/menu/{{ $menu->id }}/edit" class="btn btn-sm btn-outline-primary" aria-label="Ubah {{ $menu->nama }}">Ubah</a>
                                {{-- Tombol Hapus hanya untuk menu yang belum pernah terjual (riwayat penjualan harus utuh).
                                     Membuka modal konfirmasi; nama dan alamat hapus dibawa lewat data-* --}}
                                @unless ($menu->pernah_terjual)
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modal-hapus"
                                            data-nama="{{ $menu->nama }}" data-url="/menu/{{ $menu->id }}"
                                            aria-label="Hapus {{ $menu->nama }}">Hapus</button>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            @endforeach

            {{-- Tampil (hidden dilepas) jika kata pencarian tidak cocok dengan menu mana pun --}}
            <tbody>
                <tr id="baris-tidak-cocok" hidden>
                    <td colspan="{{ $jumlahKolom }}" class="sel-kosong"></td>
                </tr>
            </tbody>
        </table>
    </div>

    @if ($tampilkanLaba)
        <p class="small mt-2 mb-0" style="color: var(--teks-muted);">
            Modal per porsi (HPP) dihitung dari takaran resep &times; modal per satuan bahan saat ini.
            Modal setiap transaksi dicatat saat penjualan terjadi.
        </p>
    @endif
    <p class="small mt-1 mb-0" style="color: var(--teks-muted);">
        Menu yang sudah pernah terjual tidak bisa dihapus. Untuk berhenti menjualnya, ubah statusnya menjadi Tidak dijual.
    </p>

    {{-- Modal konfirmasi hapus (satu untuk semua baris). Bisa ditutup dengan Batal, tombol X, atau Escape. --}}
    <div class="modal fade" id="modal-hapus" tabindex="-1" aria-labelledby="judul-modal-hapus" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="judul-modal-hapus">Hapus menu?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    Menu ini belum pernah terjual, jadi bisa dihapus beserta resepnya. Menu yang sudah dihapus tidak bisa dikembalikan.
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

        // Pencarian langsung: setiap kali kolom cari berubah, baris yang namanya tidak mengandung
        // kata itu disembunyikan. Tidak peka huruf besar/kecil. Judul kelompok yang tidak punya
        // baris tersisa ikut disembunyikan.
        const kolomCari = document.getElementById('cari');
        if (kolomCari) {
            kolomCari.addEventListener('input', () => {
                const kata = kolomCari.value.trim();
                const kataKecil = kata.toLocaleLowerCase('id');
                let jumlahCocok = 0;
                document.querySelectorAll('.tabel-menu tbody.kelompok-menu').forEach((kelompok) => {
                    let cocokDiKelompok = 0;
                    kelompok.querySelectorAll('tr.baris-menu').forEach((baris) => {
                        const cocok = baris.dataset.nama.toLocaleLowerCase('id').includes(kataKecil);
                        baris.hidden = !cocok;
                        if (cocok) cocokDiKelompok++;
                    });
                    kelompok.hidden = cocokDiKelompok === 0;
                    jumlahCocok += cocokDiKelompok;
                });

                // Baris pesan jika tidak ada yang cocok. Kata diisi lewat textContent supaya aman.
                const barisKosong = document.getElementById('baris-tidak-cocok');
                barisKosong.hidden = jumlahCocok > 0;
                barisKosong.querySelector('td').textContent = `Tidak ada menu bernama "${kata}".`;

                // Diumumkan pembaca layar (tidak terlihat di layar).
                document.getElementById('status-cari').textContent = kata === ''
                    ? ''
                    : (jumlahCocok ? `${jumlahCocok} menu cocok.` : `Tidak ada menu bernama "${kata}".`);
            });
        }
    </script>
@endsection
