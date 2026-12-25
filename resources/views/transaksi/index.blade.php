@extends('layouts.app')

@section('judul', 'Transaksi Harian')

@section('konten')
    @php
        $namaTanggal = $tanggal->locale('id')->translatedFormat('l, j F Y');
        $namaMetode = ['tunai' => 'Tunai', 'qris' => 'QRIS'];
        $teksTanggal = $tanggal->format('d/m/Y');
        $adalahOwner = auth()->user()->peran === 'owner';
        // Tombol Tutup Buku: owner, tanggal ini belum ditutup, dan ada transaksi (aturan yang sama dicek ulang
        // di TutupBukuController saat tombol ditekan).
        $bolehTutupBuku = $adalahOwner && ! $tutupBuku && $ringkasanHariItu['jumlah'] > 0;
        // Angka di panel Tutup Buku: yang dibekukan jika sudah ditutup, jika belum angka seluruh hari itu.
        $angkaTutup = $tutupBuku
            ? ['penjualan' => $tutupBuku->total_penjualan, 'tunai' => $tutupBuku->total_tunai, 'qris' => $tutupBuku->total_qris, 'laba' => $tutupBuku->total_laba]
            : $ringkasanHariItu;
    @endphp

    {{-- Gaya khusus halaman Transaksi Harian --}}
    <style>
        /* Baris kontrol: navigasi tanggal, penyaring cara bayar, cari total. Turun ke baris baru jika sempit. */
        .baris-kontrol { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
        .navigasi-tanggal, .cari-total { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .navigasi-tanggal .input-tanggal-tombol { width: 160px; }
        .cari-total .input-group { width: 200px; }

        /* Pemberitahuan tanggal yang belum tutup buku: tautan tanggal dipisah koma */
        .daftar-belum-tutup a { font-weight: 600; }

        /* Angka ringkasan. Total penjualan paling besar karena itu angka utama hari itu. */
        .angka-ringkasan { font-size: 22px; font-weight: 800; line-height: 1.2; letter-spacing: -.01em; }
        .angka-ringkasan.utama { font-size: 30px; }

        /* Panel Tutup Buku: daftar angka label kiri, nilai kanan */
        .angka-tutup { margin: 0 0 16px; }
        .angka-tutup > div { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; border-bottom: 1px solid var(--garis-pemisah); }
        .angka-tutup > div:last-child { border-bottom: 0; }
        .angka-tutup dt { font-weight: 400; color: var(--teks-muted); }
        .angka-tutup dd { margin: 0; font-weight: 700; white-space: nowrap; }

        /* Keadaan kosong di dalam kartu tabel */
        .keadaan-kosong { padding: 40px 20px; text-align: center; color: var(--teks-muted); }
        .keadaan-kosong p { margin-bottom: 12px; }

        .sel-waktu { white-space: nowrap; }
        .modal-title { font-weight: 700; }
        .ringkasan-pesanan { font-size: 13px; color: var(--teks-muted); }

        /* ===== Layar sempit (HP): setiap transaksi menjadi baris bertumpuk, tanpa geser ke samping =====
           Susunan:  Waktu      Total
                     Pesanan    Metode
                     [   Rincian (44px)   ] */
        @media (max-width: 767.98px) {
            .navigasi-tanggal, .cari-total, .baris-kontrol > .segmen { flex: 1 1 100%; }
            .navigasi-tanggal > .btn { flex: 1 1 auto; }
            .navigasi-tanggal .input-tanggal { flex: 1 1 100%; order: -1; }
            .navigasi-tanggal .input-tanggal-tombol { width: 100%; }
            .cari-total .input-group { width: auto; flex: 1; }
            .halaman-riwayat .input-group-text { min-height: 44px; }
            .halaman-riwayat .page-link { min-height: 44px; display: flex; align-items: center; }

            /* Judul kolom tetap ada untuk pembaca layar, tetapi tidak tampil */
            .tabel-riwayat thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
            .tabel-riwayat, .tabel-riwayat tbody, .tabel-riwayat tfoot { display: block; }
            .tabel-riwayat tbody tr {
                display: grid; grid-template-columns: 1fr auto; gap: 6px 12px;
                grid-template-areas: "waktu total" "pesanan metode" "lihat lihat";
                padding: 14px 16px; border-bottom: 1px solid var(--garis-pemisah);
            }
            /* !important: menimpa padding dan garis sel tabel dari gaya bersama */
            .tabel-riwayat td { display: block; padding: 0 !important; border: 0 !important; text-align: left; }
            .tabel-riwayat .sel-waktu { grid-area: waktu; font-weight: 600; }
            .tabel-riwayat .sel-pesanan { grid-area: pesanan; }
            .tabel-riwayat .sel-metode { grid-area: metode; text-align: right; }
            .tabel-riwayat .sel-total { grid-area: total; text-align: right; }
            .tabel-riwayat .sel-lihat { grid-area: lihat; margin-top: 4px; }
            .tabel-riwayat .sel-lihat .btn { width: 100%; }
            /* Baris total: label kiri, angka kanan */
            .tabel-riwayat tfoot tr { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 4px 12px; padding: 14px 16px; border-top: 2px solid var(--garis-isian); }
            .tabel-riwayat tfoot td:empty { display: none; }
        }
    </style>

    <div class="halaman-riwayat">
        {{-- Hari ini = hari usaha yang sedang berjalan (sebelum pukul 03.00 masih tanggal kemarin), plus catatan kecil pada jam itu --}}
        <x-kepala-halaman judul="Transaksi Harian"
                          :keterangan="'Hari ini ' . hariUsaha()->locale('id')->translatedFormat('l, j F Y') . '. Transaksi tidak dapat diubah atau dihapus.'"
                          :catatan="keteranganHariUsaha()">
            {{-- Transaksi baru dicatat di halaman Kasir. Tombol garis: tombol utama halaman ini hanya Tutup Buku. --}}
            <a href="/kasir" class="btn btn-outline-primary">Transaksi Baru</a>
        </x-kepala-halaman>

        {{-- Khusus owner: tanggal sebelumnya yang punya transaksi tetapi belum tutup buku.
             Lima tanggal terbaru ditampilkan (urut tanggal), setiap tanggal membuka hari itu. --}}
        @if ($belumDitutup->isNotEmpty())
            @php
                $ditampilkan = $belumDitutup->take(5)->sort()->values();
                $sisa = $belumDitutup->count() - $ditampilkan->count();
            @endphp
            <div class="alert alert-warning daftar-belum-tutup" role="status">
                <strong>Belum tutup buku:</strong>
                @foreach ($ditampilkan as $tgl)
                    <a href="/transaksi-harian?tanggal={{ $tgl }}" class="alert-link"
                       aria-label="Buka transaksi {{ \Illuminate\Support\Carbon::parse($tgl)->format('d/m/Y') }}">{{ \Illuminate\Support\Carbon::parse($tgl)->format('d/m') }}</a>{{ $loop->last ? '' : ',' }}
                @endforeach
                @if ($sisa > 0)
                    <span>dan {{ $sisa }} tanggal sebelumnya.</span>
                @endif
            </div>
        @endif

        @if ($tanggalTidakSah)
            <div class="alert alert-info">
                Tanggal yang diminta tidak valid atau masih di masa depan, jadi yang ditampilkan transaksi hari ini.
            </div>
        @endif

        {{-- Satu formulir GET untuk tanggal dan cari total. Cara bayar dipilih lewat tautan bersegmen.
             Semua nilai masuk ke query string, jadi tetap terpasang saat pindah halaman. --}}
        <form method="GET" action="/transaksi-harian" class="jarak-bagian" role="search" aria-label="Pilih tanggal dan filter transaksi">
            <div class="baris-kontrol">
                {{-- Navigasi tanggal: hari sebelumnya, tanggal (klik untuk memilih dari kalender), hari berikutnya --}}
                <div class="navigasi-tanggal">
                    <a href="{{ $urlSebelumnya }}" class="btn btn-saring" aria-label="Hari sebelumnya">&lsaquo; Sebelumnya</a>
                    {{-- Memilih tanggal dari kalender langsung membuka tanggal itu (diatur JavaScript di bawah).
                         min = tanggal transaksi paling awal, max = hari ini.
                         data-tampil   = tanggal yang sedang dibuka,
                         data-url-dasar = alamat riwayat dengan filter lain, tanpa tanggal. --}}
                    <x-input-tanggal name="tanggal" label="Pilih tanggal transaksi" id="tanggal"
                                     :value="$tanggal->toDateString()" :min="$tanggalPalingAwal" :max="hariUsaha()->toDateString()"
                                     :data-tampil="$tanggal->toDateString()" :data-url-dasar="$urlHariIni" />
                    {{-- Nonaktif jika yang dibuka hari ini (tidak ada hari berikutnya) --}}
                    @if ($urlBerikutnya)
                        <a href="{{ $urlBerikutnya }}" class="btn btn-saring" aria-label="Hari berikutnya">Berikutnya &rsaquo;</a>
                    @else
                        <span class="btn btn-saring disabled" aria-disabled="true" aria-label="Hari berikutnya">Berikutnya &rsaquo;</span>
                    @endif
                    @unless ($tanggal->isSameDay(hariUsaha()))
                        <a href="{{ $urlHariIni }}" class="btn btn-saring">Hari ini</a>
                    @endunless
                </div>

                {{-- Penyaring cara bayar: tautan bersegmen, yang aktif ditandai aria-current --}}
                <div class="segmen" role="group" aria-label="Cara bayar">
                    @foreach (['semua' => 'Semua', 'tunai' => 'Tunai', 'qris' => 'QRIS'] as $kunci => $label)
                        <a href="{{ $urlMetode[$kunci] }}" class="segmen-pilihan"
                           @if (($metode ?? 'semua') === $kunci) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </div>
                {{-- Cara bayar yang sedang aktif ikut terkirim saat menekan Cari --}}
                @if ($metode)
                    <input type="hidden" name="metode" value="{{ $metode }}">
                @endif

                <div class="cari-total">
                    <label for="total" class="visually-hidden">Cari total transaksi</label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        {{-- Teks dengan pemisah ribuan seperti di pop up pembayaran; server hanya memakai angkanya --}}
                        <input type="text" id="total" name="total" class="form-control" inputmode="numeric" autocomplete="off"
                               placeholder="Cari total" value="{{ $total !== null ? number_format($total, 0, ',', '.') : '' }}">
                    </div>
                    <button type="submit" class="btn btn-saring">Cari</button>
                    {{-- Hanya muncul jika ada filter cara bayar atau total yang aktif. Tanggal tetap. --}}
                    @if ($filterAktif)
                        <a href="{{ $urlHapusFilter }}" class="btn btn-outline-secondary">Hapus filter</a>
                    @endif
                </div>
            </div>
            {{-- Pesan jika tanggal yang dipilih di luar rentang data. aria-live: dibacakan pembaca layar. --}}
            <div id="pesan-tanggal" class="small mt-1" style="color: var(--danger);" aria-live="polite"></div>
        </form>

        {{-- Ringkasan hari terpilih, mengikuti filter cara bayar. Laba kotor hanya untuk owner (diperiksa di server). --}}
        <section class="jarak-bagian" aria-labelledby="judul-ringkasan">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <h2 class="h6 mb-0" id="judul-ringkasan">{{ $namaTanggal }}{{ $tanggal->isSameDay(hariUsaha()) ? ' (hari ini)' : '' }}</h2>
                {{-- Kasir: status tutup buku cukup lencana (owner melihatnya di panel Tutup Buku) --}}
                @unless ($adalahOwner)
                    @if ($tutupBuku)
                        <span class="badge lencana-hijau" id="status-tutup-buku">Sudah tutup buku {{ $tutupBuku->teksWaktu(true) }}</span>
                    @elseif ($ringkasanHariItu['jumlah'] > 0)
                        <span class="badge lencana-kuning" id="status-tutup-buku">Belum tutup buku</span>
                    @endif
                @endunless
                @if ($metode)
                    <span class="small" style="color: var(--teks-muted);">Ringkasan hanya transaksi {{ $namaMetode[$metode] }}</span>
                @endif
            </div>
            {{-- Owner 5 kartu (dengan laba kotor), kasir 4 kartu. Satu kolom di HP, dua kolom di tablet,
                 sejajar sama lebar mulai 1200px (di bawahnya kartu terlalu sempit untuk angka uang satu baris). --}}
            <div class="row g-3">
                <div class="col-12 col-sm-6 col-xl">
                    <div class="card h-100"><div class="card-body">
                        <div class="label-kartu">Total penjualan</div>
                        <div class="angka-ringkasan utama">{{ rupiah($ringkasan['penjualan']) }}</div>
                    </div></div>
                </div>
                <div class="col-12 col-sm-6 col-xl">
                    <div class="card h-100"><div class="card-body">
                        <div class="label-kartu">Total tunai</div>
                        <div class="angka-ringkasan">{{ rupiah($ringkasan['tunai']) }}</div>
                    </div></div>
                </div>
                <div class="col-12 col-sm-6 col-xl">
                    <div class="card h-100"><div class="card-body">
                        <div class="label-kartu">Total QRIS</div>
                        <div class="angka-ringkasan">{{ rupiah($ringkasan['qris']) }}</div>
                    </div></div>
                </div>
                <div class="col-12 col-sm-6 col-xl">
                    <div class="card h-100"><div class="card-body">
                        <div class="label-kartu">Jumlah transaksi</div>
                        <div class="angka-ringkasan">{{ $ringkasan['jumlah'] }}</div>
                    </div></div>
                </div>
                {{-- @if dijalankan di server: untuk kasir kartu ini tidak ada di HTML sama sekali --}}
                @if ($tampilkanLaba)
                    <div class="col-12 col-sm-6 col-xl">
                        <div class="card h-100"><div class="card-body">
                            <div class="label-kartu">Total laba kotor</div>
                            <div class="angka-ringkasan">{{ rupiah($ringkasan['laba']) }}</div>
                        </div></div>
                    </div>
                @endif
            </div>
        </section>

        <div class="row g-bagian">
            {{-- ===== Tabel transaksi ===== --}}
            <div class="{{ $adalahOwner ? 'col-xl-8' : 'col-12' }}">
                <div class="card">
                    @if ($daftarTransaksi->isEmpty())
                        {{-- Tiga keadaan kosong: penyebab dan langkah berikutnya --}}
                        <div class="keadaan-kosong">
                            @if ($adaTransaksiHariItu)
                                <p>Tidak ada transaksi yang cocok dengan filter ini.</p>
                                <a href="{{ $urlHapusFilter }}" class="btn btn-outline-secondary">Hapus filter</a>
                            @elseif ($tanggal->isSameDay(hariUsaha()))
                                <p>Belum ada transaksi hari ini. Transaksi yang disimpan di halaman Kasir akan muncul di sini.</p>
                                <a href="/kasir" class="btn btn-saring">Buka halaman Kasir</a>
                            @else
                                <p class="mb-0">Tidak ada transaksi pada {{ $namaTanggal }}.</p>
                            @endif
                        </div>
                    @else
                        {{-- Tabel langsung di dalam kartu, tanpa pembungkus yang bisa digulir: tinggi mengikuti jumlah baris
                             (paling banyak 20 per halaman). Kolom Pesanan membungkus teksnya, jadi lebar tabel tetap muat. --}}
                        <table class="table table-hover align-middle mb-0 tabel-riwayat">
                            <caption class="visually-hidden">Daftar transaksi {{ $namaTanggal }}, terbaru di atas</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Waktu</th>
                                    <th scope="col">Pesanan</th>
                                    <th scope="col">Metode</th>
                                    <th scope="col" class="text-end">Total</th>
                                    <th scope="col" class="text-end"><span class="visually-hidden">Rincian</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($daftarTransaksi as $transaksi)
                                    <tr>
                                        {{-- Jam pencatatan (WITA). Tanggal kalender hanya ditulis jika dicatat lewat tengah malam (Transaksi::teksWaktu). --}}
                                        <td class="sel-waktu">{{ $transaksi->teksWaktu() }}</td>
                                        <td class="sel-pesanan">
                                            <div class="fw-semibold">{{ $transaksi->detailTransaksi->sum('jumlah') }} porsi</div>
                                            <div class="ringkasan-pesanan">{{ $transaksi->ringkasanPesanan() }}</div>
                                        </td>
                                        <td class="sel-metode">
                                            @if ($transaksi->metode_pembayaran === 'qris')
                                                <span class="badge lencana-qris">QRIS</span>
                                            @else
                                                <span class="badge lencana-tunai">Tunai</span>
                                            @endif
                                        </td>
                                        <td class="sel-total text-end fw-bold text-nowrap">{{ rupiah($transaksi->total) }}</td>
                                        <td class="sel-lihat text-end">
                                            {{-- Tanggal, filter, dan halaman ikut dibawa supaya tombol Kembali di rincian kembali ke sini --}}
                                            <a href="/transaksi/{{ $transaksi->id }}{{ $queryKembali ? '?' . $queryKembali : '' }}"
                                               class="btn btn-sm btn-outline-primary"
                                               aria-label="Rincian transaksi #{{ $transaksi->id }} {{ $transaksi->teksWaktu('H:i', true) }}">Rincian</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            {{-- Baris total: semua transaksi yang cocok dengan filter, termasuk di halaman lain --}}
                            <tfoot>
                                <tr>
                                    <td>Total, {{ $totalTabel['jumlah'] }} transaksi</td>
                                    <td>{{ $totalTabel['porsi'] }} porsi</td>
                                    <td></td>
                                    <td class="text-end text-nowrap">{{ rupiah($totalTabel['nilai']) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    @endif
                </div>

                <div class="mt-3">
                    {{ $daftarTransaksi->links() }}
                </div>
            </div>

            {{-- ===== Panel Tutup Buku, khusus owner. Layar lebar di samping tabel, layar sempit di atas tabel. ===== --}}
            @if ($adalahOwner)
                <div class="col-xl-4 order-first order-xl-last">
                    <div class="card" id="panel-tutup-buku">
                        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <h2 class="fs-6 mb-0">Tutup buku {{ $teksTanggal }}</h2>
                            @if ($tutupBuku)
                                <span class="badge lencana-hijau" id="status-tutup-buku">Sudah tutup buku</span>
                            @else
                                <span class="badge lencana-kuning" id="status-tutup-buku">Belum tutup buku</span>
                            @endif
                        </div>
                        <div class="card-body">
                            @if ($tutupBuku || $ringkasanHariItu['jumlah'] > 0)
                                @if ($tutupBuku)
                                    <p class="small mb-2" style="color: var(--teks-muted);">Ditutup {{ $tutupBuku->teksWaktu(true) }}. Angka di bawah dibekukan.</p>
                                @endif
                                {{-- Seluruh transaksi hari itu, tanpa filter cara bayar --}}
                                <dl class="angka-tutup">
                                    <div><dt>Total penjualan</dt><dd>{{ rupiah($angkaTutup['penjualan']) }}</dd></div>
                                    <div><dt>Tunai di laci</dt><dd>{{ rupiah($angkaTutup['tunai']) }}</dd></div>
                                    <div><dt>QRIS</dt><dd>{{ rupiah($angkaTutup['qris']) }}</dd></div>
                                    @if ($tampilkanLaba)
                                        <div><dt>Laba kotor</dt><dd>{{ rupiah($angkaTutup['laba']) }}</dd></div>
                                    @endif
                                </dl>
                            @endif

                            @if ($bolehTutupBuku)
                                <p class="small mb-3" style="color: var(--teks-muted);">Cocokkan tunai di laci dengan angka di atas sebelum menutup.</p>
                                {{-- Satu-satunya tombol utama di halaman ini --}}
                                <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#modal-tutup-buku">
                                    Tutup Buku
                                </button>
                            @elseif (! $tutupBuku)
                                <p class="small mb-0" style="color: var(--teks-muted);">Belum ada transaksi pada tanggal ini, jadi belum ada yang perlu ditutup.</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Modal konfirmasi tutup buku. Ringkasan memakai SELURUH transaksi hari itu (tanpa filter cara bayar).
         Fokus awal pada Kembali; bisa ditutup dengan Kembali, tombol X, atau Escape. --}}
    @if ($bolehTutupBuku)
        <div class="modal fade" id="modal-tutup-buku" tabindex="-1" aria-labelledby="judul-modal-tutup-buku" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="judul-modal-tutup-buku">Tutup buku {{ $teksTanggal }}?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kembali"></button>
                    </div>
                    <div class="modal-body">
                        <dl class="angka-tutup">
                            <div><dt>Jumlah transaksi</dt><dd>{{ $ringkasanHariItu['jumlah'] }}</dd></div>
                            <div><dt>Total penjualan</dt><dd>{{ rupiah($ringkasanHariItu['penjualan']) }}</dd></div>
                            <div><dt>Tunai di laci</dt><dd>{{ rupiah($ringkasanHariItu['tunai']) }}</dd></div>
                            <div><dt>QRIS</dt><dd>{{ rupiah($ringkasanHariItu['qris']) }}</dd></div>
                        </dl>
                        <div class="alert alert-warning mb-0">Setelah ditutup, transaksi untuk tanggal ini tidak bisa ditambahkan.</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" id="tombol-kembali-tutup">Kembali</button>
                        <form method="POST" action="/transaksi-harian/tutup-buku" class="d-inline" id="form-tutup-buku">
                            @csrf
                            <input type="hidden" name="tanggal" value="{{ $tanggal->toDateString() }}">
                            <button type="submit" class="btn btn-primary" id="tombol-tutup-buku">Tutup Buku</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Pop up stok minimum, tepat setelah tutup buku berhasil --}}
    @include('tutup_buku._modal_stok')

    <script>
        // Modal tutup buku: fokus awal pada Kembali (pilihan aman), dan tombol Tutup Buku tidak bisa terkirim dua kali.
        (function () {
            const modal = document.getElementById('modal-tutup-buku');
            if (!modal) return;
            modal.addEventListener('shown.bs.modal', () => document.getElementById('tombol-kembali-tutup').focus());
            let sedangMenyimpan = false;
            document.getElementById('form-tutup-buku').addEventListener('submit', (event) => {
                if (sedangMenyimpan) { event.preventDefault(); return; }
                sedangMenyimpan = true;
                const tombol = document.getElementById('tombol-tutup-buku');
                tombol.disabled = true;
                tombol.textContent = 'Menutup...';
            });
        })();

        // Kolom Cari total: hanya angka, tampil dengan pemisah ribuan saat diketik (46000 -> 46.000).
        // formatRibuan() berasal dari public/js/format.js. Server membuang titiknya sebelum mencari.
        (function () {
            const kolom = document.getElementById('total');
            kolom.addEventListener('input', () => {
                const angka = kolom.value.replace(/\D/g, '').slice(0, 10);
                kolom.value = angka === '' ? '' : formatRibuan(Number(angka));
            });
            // Kolom total yang kosong tidak ikut dikirim, supaya alamat tidak berisi "&total=" kosong.
            kolom.form.addEventListener('submit', () => {
                kolom.name = kolom.value.trim() === '' ? '' : 'total';
            });
        })();

        // Pemilih tanggal (komponen x-input-tanggal): memilih tanggal dari kalender langsung membuka tanggal itu,
        // dengan filter lain tetap terpasang. Tanggal tidak diketik, jadi tidak perlu jeda.
        // Kalender sudah membatasi min dan max; pemeriksaan di bawah hanya pengaman tambahan.
        (function () {
            const kolom = document.getElementById('tanggal');            // input date asli (yyyy-mm-dd)
            const wadah = kolom.closest('.input-tanggal');
            const pesan = document.getElementById('pesan-tanggal');
            const tanggalTampil = wadah.dataset.tampil;                  // tanggal yang sedang dibuka
            const urlDasar = wadah.dataset.urlDasar;                     // alamat riwayat tanpa tanggal

            // Kembalikan kolom dan teks tombol ke tanggal yang sedang dibuka.
            function kembalikan() {
                kolom.value = tanggalTampil;
                perbaruiTombolTanggal(kolom); // dari public/js/input-tanggal.js
            }

            kolom.addEventListener('change', () => {
                const nilai = kolom.value;
                pesan.textContent = '';
                // Dikosongkan lewat tombol Clear di kalender: jangan pindah.
                if (nilai === '') {
                    kembalikan();
                    return;
                }
                // Format yyyy-mm-dd bisa dibandingkan sebagai teks.
                if (nilai < kolom.min || nilai > kolom.max) {
                    pesan.textContent = 'Pilih tanggal antara ' + formatTanggal(kolom.min) + ' dan hari ini.';
                    kembalikan();
                    return;
                }
                if (nilai === tanggalTampil) return;
                window.location.href = urlDasar + (urlDasar.includes('?') ? '&' : '?') + 'tanggal=' + nilai;
            });
        })();
    </script>
@endsection
