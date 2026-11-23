@extends('layouts.app')

@section('judul', 'Bahan Baku')

@section('konten')
    @php
        // Angka gaya Indonesia tanpa nol di belakang koma, diikuti satuan: 16.500 -> "16,5 potong".
        $denganSatuan = fn ($nilai, $satuan) => Number::format((float) $nilai, maxPrecision: 3, locale: 'id') . ' ' . $satuan;

        // Subjudul berisi ringkasan nyata dari data, contoh "8 bahan baku: 2 perlu segera dibeli".
        // "Perlu segera dibeli" = stok di bawah atau sama dengan stok minimum, termasuk yang habis.
        $perluDibeli = $ringkasan['habis'] + $ringkasan['menipis'];
        if ($ringkasan['jumlah'] === 0) {
            $subjudul = 'Belum ada bahan baku.';
        } elseif ($perluDibeli === 0) {
            $subjudul = "{$ringkasan['jumlah']} bahan baku: semua stok aman";
        } else {
            $subjudul = "{$ringkasan['jumlah']} bahan baku: {$perluDibeli} perlu segera dibeli";
        }

        // Nama bahan yang stoknya menipis atau habis (urutan sama dengan tabel: habis dulu), untuk kartu ringkasan.
        $namaMenipis = $daftarBahanBaku->filter(fn ($bahan) => $bahan->statusStok() !== null)->pluck('nama');
        $teksNamaMenipis = $namaMenipis->count() > 3
            ? $namaMenipis->take(3)->join(', ') . ' dan ' . ($namaMenipis->count() - 3) . ' lainnya'
            : $namaMenipis->join(', ', ' dan ');

        // Lencana status per bahan: teks dan kelas
        $lencanaStatus = [
            'habis' => ['Habis', 'lencana-habis'],
            'menipis' => ['Menipis', 'lencana-menipis'],
            null => ['Aman', 'lencana-hijau'],
        ];
    @endphp

    {{-- Gaya khusus halaman bahan baku --}}
    <style>
        .tabel-bahan .sel-nama { font-weight: 600; }
        .tabel-bahan .sel-kelola { white-space: nowrap; }
        .tabel-bahan .belum-ada { color: var(--teks-muted); }
        /* Lencana status: Aman hijau, Menipis merah, Habis merah tua (lebih tegas).
           Latar baris habis merah muda lebih pekat daripada baris stok menipis. */
        .lencana-menipis { background: var(--danger); color: #fff; }
        .lencana-habis { background: var(--danger-gelap); color: #fff; }
        .angka-menipis { color: var(--danger); }
        .tabel-bahan tr.baris-habis { --bs-table-bg: #FBE1DD; --bs-table-hover-bg: #F8D7D2; }
        .kolom-cari { max-width: 420px; }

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

        {{-- Dua kartu ringkasan kecil --}}
        <div class="row g-3 jarak-bagian">
            <div class="col-sm-6 col-lg-4">
                <div class="card h-100" id="kartu-jumlah-bahan"><div class="card-body">
                    <div class="label-kartu">Jumlah bahan</div>
                    <div class="angka-besar">{{ $ringkasan['jumlah'] }}</div>
                </div></div>
            </div>
            <div class="col-sm-6 col-lg-4">
                <div class="card h-100" id="kartu-stok-menipis"><div class="card-body">
                    <div class="label-kartu">Stok menipis</div>
                    @if ($perluDibeli > 0)
                        <div class="angka-besar angka-menipis">{{ $perluDibeli }}</div>
                        <div class="small" style="color: var(--teks-muted);">{{ $teksNamaMenipis }}</div>
                    @else
                        <div class="angka-besar">0</div>
                        <div class="small" style="color: var(--teks-muted);">Semua stok aman</div>
                    @endif
                </div></div>
            </div>
        </div>

        {{-- Pencarian langsung di browser saat diketik (tanpa memuat ulang), jadi bukan formulir dan tanpa tombol Cari.
             type="search": Escape mengosongkan kolom. Hasilnya diumumkan ke pembaca layar lewat #status-cari. --}}
        @if ($daftarBahanBaku->isNotEmpty())
            <div class="kolom-cari jarak-bagian" role="search">
                <label for="cari" class="visually-hidden">Cari nama bahan baku</label>
                <input type="search" id="cari" class="form-control" placeholder="Cari nama bahan baku" autocomplete="off" aria-describedby="status-cari">
                <div id="status-cari" class="visually-hidden" role="status" aria-live="polite"></div>
            </div>
        @endif

        <div class="card">
            {{-- Tabel langsung di dalam kartu, tanpa pembungkus yang bisa digulir: tinggi mengikuti jumlah bahan. --}}
                <table class="table table-hover align-middle mb-0 tabel-bahan">
                    <caption class="visually-hidden">Daftar bahan baku: yang habis paling atas, lalu yang stoknya menipis</caption>
                    <thead>
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col" class="text-end">Stok</th>
                            <th scope="col" class="text-end">Stok minimum</th>
                            <th scope="col" class="text-end">Modal per satuan</th>
                            <th scope="col" class="text-end">Harga beli terakhir</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-center">Kelola</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($daftarBahanBaku as $bahanBaku)
                            {{-- Status di kolom sendiri: Habis (stok 0), Menipis (0 < stok <= minimum), Aman.
                                 Latar baris merah tetap untuk menipis dan habis. data-nama dipakai pencarian di browser. --}}
                            @php
                                $status = $bahanBaku->statusStok();
                                $terakhir = $bahanBaku->barangMasukTerakhir;
                            @endphp

                            <tr class="baris-data {{ $status ? 'table-danger' : '' }} {{ $status === 'habis' ? 'baris-habis' : '' }}" data-nama="{{ $bahanBaku->nama }}">
                                <td class="sel-nama">{{ $bahanBaku->nama }}</td>
                                <td class="text-end" data-label="Stok">{{ $denganSatuan($bahanBaku->stok, $bahanBaku->satuan) }}</td>
                                <td class="text-end" data-label="Stok minimum">{{ $denganSatuan($bahanBaku->stok_minimum, $bahanBaku->satuan) }}</td>
                                {{-- rupiah() dari app/helpers.php, contoh Rp8.798 / potong --}}
                                <td class="text-end" data-label="Modal per satuan">{{ rupiah($bahanBaku->harga_rata_rata) }} / {{ $bahanBaku->satuan }}</td>
                                <td class="text-end" data-label="Harga beli terakhir">
                                    @if ($terakhir)
                                        {{ rupiah($terakhir->harga_beli) }} / {{ $bahanBaku->satuan }}
                                    @else
                                        <span class="belum-ada">Belum ada pembelian</span>
                                    @endif
                                </td>
                                <td data-label="Status" class="sel-status">
                                    <span class="badge {{ $lencanaStatus[$status][1] }}">{{ $lencanaStatus[$status][0] }}</span>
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
                                <td colspan="7" class="sel-kosong">Belum ada bahan baku. Tambahkan lewat tombol Tambah Bahan Baku.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    {{-- Tampil (hidden dilepas) jika kata pencarian tidak cocok dengan bahan mana pun.
                         tbody terpisah supaya baris data terakhir tetap baris terakhir di tbody pertama. --}}
                    <tbody>
                        <tr id="baris-tidak-cocok" hidden>
                            <td colspan="7" class="sel-kosong"></td>
                        </tr>
                    </tbody>
                </table>
        </div>

        <p class="small mt-2" style="color: var(--teks-muted);">
            Modal per satuan adalah rata-rata harga beli stok yang ada sekarang, dipakai untuk menghitung modal per porsi.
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

        // Pencarian langsung: setiap kali kolom cari berubah, baris yang namanya tidak mengandung
        // kata itu disembunyikan. Tidak peka huruf besar/kecil ("AYAM" = "ayam").
        const kolomCari = document.getElementById('cari');
        if (kolomCari) {
            kolomCari.addEventListener('input', () => {
                const kata = kolomCari.value.trim();
                const kataKecil = kata.toLocaleLowerCase('id');
                let jumlahCocok = 0;
                document.querySelectorAll('.tabel-bahan tr.baris-data').forEach((baris) => {
                    const cocok = baris.dataset.nama.toLocaleLowerCase('id').includes(kataKecil);
                    baris.hidden = !cocok;
                    if (cocok) jumlahCocok++;
                });

                // Baris pesan jika tidak ada yang cocok. Kata diisi lewat textContent supaya aman.
                const barisKosong = document.getElementById('baris-tidak-cocok');
                barisKosong.hidden = jumlahCocok > 0;
                barisKosong.querySelector('td').textContent = `Tidak ada bahan baku bernama "${kata}".`;

                // Diumumkan pembaca layar (tidak terlihat di layar).
                document.getElementById('status-cari').textContent = kata === ''
                    ? ''
                    : (jumlahCocok ? `${jumlahCocok} bahan baku cocok.` : `Tidak ada bahan baku bernama "${kata}".`);
            });
        }
    </script>
@endsection
