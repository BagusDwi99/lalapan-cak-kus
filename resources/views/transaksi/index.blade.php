@extends('layouts.app')

@section('judul', 'Riwayat Transaksi')

@section('konten')
    @php
        $namaTanggal = $tanggal->locale('id')->translatedFormat('l, j F Y');
        $namaMetode = ['tunai' => 'Tunai', 'qris' => 'QRIS'];
    @endphp

    {{-- Gaya khusus halaman riwayat --}}
    <style>
        /* Baris alat (navigasi tanggal, filter): tombol berjajar dan turun ke baris baru jika sempit */
        .baris-alat { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .pilih-tanggal, .cari-total { display: flex; gap: 8px; }
        .pilih-tanggal .form-control { width: 170px; }
        .cari-total .input-group { width: 220px; }

        /* Status tutup buku hari itu */
        .lencana-sudah { background: #EAF5EE; color: #1E5B35; font-weight: 600; }
        .lencana-belum { background: #F4F6F9; color: var(--teks-muted); font-weight: 600; border: 1px solid var(--card-border); }

        /* Angka ringkasan. Total penjualan paling besar karena itu angka utama hari itu (motif DESIGN.md). */
        .angka-ringkasan { font-size: 22px; font-weight: 700; line-height: 1.2; overflow-wrap: anywhere; }
        .angka-ringkasan.utama { font-size: 30px; }

        /* Keadaan kosong di dalam kartu tabel */
        .keadaan-kosong { padding: 40px 20px; text-align: center; color: var(--teks-muted); }
        .keadaan-kosong p { margin-bottom: 12px; }

        .sel-no { font-weight: 600; white-space: nowrap; }
        .sel-waktu { white-space: nowrap; }

        /* ===== Layar sempit (HP): setiap transaksi menjadi baris bertumpuk, tanpa geser ke samping =====
           Susunan:  No.      Waktu
                     Pesanan
                     Metode   Total
                     [   Lihat (44px)   ] */
        @media (max-width: 767.98px) {
            .pilih-tanggal, .cari-total { flex: 1 1 100%; }
            .pilih-tanggal .form-control, .cari-total .input-group { width: auto; flex: 1; }
            /* Tombol navigasi tanggal memenuhi barisnya (urutan tetap sama dengan urutan Tab) */
            .navigasi-tanggal > .btn { flex: 1 1 auto; }
            .baris-alat .btn-group { flex: 1 1 100%; }
            .baris-alat .btn-group .btn { flex: 1; }
            /* Target sentuh minimal 44px untuk semua tombol dan isian di halaman ini */
            .halaman-riwayat .btn, .halaman-riwayat .form-control, .halaman-riwayat .input-group-text { min-height: 44px; }
            .halaman-riwayat .btn { display: inline-flex; align-items: center; justify-content: center; }
            .halaman-riwayat .page-link { min-height: 44px; display: flex; align-items: center; }
            .angka-ringkasan { font-size: 18px; }
            .angka-ringkasan.utama { font-size: 22px; }

            /* Judul kolom tetap ada untuk pembaca layar, tetapi tidak tampil */
            .tabel-riwayat thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
            .tabel-riwayat, .tabel-riwayat tbody { display: block; }
            .tabel-riwayat tr {
                display: grid; grid-template-columns: 1fr auto; gap: 6px 12px;
                grid-template-areas: "no waktu" "pesanan pesanan" "metode total" "lihat lihat";
                padding: 14px 16px; border-bottom: 1px solid var(--card-border);
            }
            .tabel-riwayat tbody tr:last-child { border-bottom: 0; }
            /* !important: menimpa padding dan garis sel tabel dari gaya bersama */
            .tabel-riwayat td { display: block; padding: 0 !important; border: 0 !important; text-align: left; }
            .tabel-riwayat .sel-no { grid-area: no; }
            .tabel-riwayat .sel-waktu { grid-area: waktu; text-align: right; color: var(--teks-muted); }
            .tabel-riwayat .sel-pesanan { grid-area: pesanan; }
            .tabel-riwayat .sel-metode { grid-area: metode; }
            .tabel-riwayat .sel-total { grid-area: total; text-align: right; }
            .tabel-riwayat .sel-lihat { grid-area: lihat; margin-top: 4px; }
            .tabel-riwayat .sel-lihat .btn { width: 100%; }
        }
    </style>

    <div class="halaman-riwayat">
        <x-kepala-halaman judul="Riwayat Transaksi" keterangan="Transaksi per hari. Transaksi tidak dapat diubah atau dihapus.">
            {{-- Transaksi baru dicatat di halaman Kasir --}}
            <a href="/kasir" class="btn btn-primary">Transaksi Baru</a>
        </x-kepala-halaman>

        @if ($tanggalTidakSah)
            <div class="alert alert-info">
                Tanggal yang diminta tidak valid atau masih di masa depan, jadi yang ditampilkan transaksi hari ini.
            </div>
        @endif

        {{-- Satu formulir GET untuk tanggal dan cari total. Metode dipilih lewat tautan di bawah.
             Semua nilai masuk ke query string, jadi tetap terpasang saat pindah halaman. --}}
        <form method="GET" action="/transaksi" class="jarak-bagian" role="search" aria-label="Pilih tanggal dan filter transaksi">
            {{-- Navigasi tanggal --}}
            <div class="baris-alat navigasi-tanggal">
                <a href="{{ $urlSebelumnya }}" class="btn btn-saring">Hari sebelumnya</a>
                <div class="pilih-tanggal">
                    <label for="tanggal" class="visually-hidden">Tanggal transaksi</label>
                    {{-- Memilih tanggal langsung membuka tanggal itu (diatur JavaScript di bawah).
                         min = tanggal transaksi paling awal, max = hari ini.
                         data-url-dasar = alamat riwayat dengan filter lain, tanpa tanggal. --}}
                    <input type="date" id="tanggal" name="tanggal" class="form-control"
                           value="{{ $tanggal->toDateString() }}"
                           min="{{ $tanggalPalingAwal }}" max="{{ today()->toDateString() }}"
                           data-tampil="{{ $tanggal->toDateString() }}" data-url-dasar="{{ $urlHariIni }}"
                           aria-describedby="pesan-tanggal">
                </div>
                {{-- Nonaktif jika yang dibuka hari ini (tidak ada hari berikutnya yang punya transaksi) --}}
                @if ($urlBerikutnya)
                    <a href="{{ $urlBerikutnya }}" class="btn btn-saring">Hari berikutnya</a>
                @else
                    <span class="btn btn-saring disabled" aria-disabled="true">Hari berikutnya</span>
                @endif
                <a href="{{ $urlHariIni }}" class="btn btn-saring">Hari ini</a>
            </div>
            {{-- Pesan jika tanggal yang diketik di luar rentang data. aria-live: dibacakan pembaca layar. --}}
            <div id="pesan-tanggal" class="small mt-1" style="color: var(--danger);" aria-live="polite"></div>

            {{-- Filter --}}
            <div class="baris-alat mt-2">
                <div class="btn-group" role="group" aria-label="Metode pembayaran">
                    @foreach (['semua' => 'Semua', 'tunai' => 'Tunai', 'qris' => 'QRIS'] as $kunci => $label)
                        @php $aktif = ($metode ?? 'semua') === $kunci; @endphp
                        <a href="{{ $urlMetode[$kunci] }}" class="btn btn-saring {{ $aktif ? 'active' : '' }}"
                           @if ($aktif) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </div>
                {{-- Metode yang sedang aktif ikut terkirim saat menekan Cari --}}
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
                </div>

                {{-- Hanya muncul jika ada filter metode atau total yang aktif. Tanggal tetap. --}}
                @if ($filterAktif)
                    <a href="{{ $urlHapusFilter }}" class="btn btn-outline-secondary">Hapus filter</a>
                @endif
            </div>
        </form>

        {{-- Ringkasan hari terpilih, mengikuti filter metode. Tanpa HPP dan laba. --}}
        <section class="jarak-bagian" aria-labelledby="judul-ringkasan">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <h2 class="h6 mb-0" id="judul-ringkasan">{{ $namaTanggal }}{{ $tanggal->isToday() ? ' (hari ini)' : '' }}</h2>
                @if ($ringkasan['sudahTutupBuku'])
                    <span class="badge lencana-sudah">Sudah tutup buku</span>
                @else
                    <span class="badge lencana-belum">Belum tutup buku</span>
                @endif
                @if ($metode)
                    <span class="small" style="color: var(--teks-muted);">Ringkasan hanya transaksi {{ $namaMetode[$metode] }}</span>
                @endif
            </div>
            <div class="row g-3">
                <div class="col-6 col-lg-3">
                    <div class="card h-100"><div class="card-body">
                        <div class="label-kartu">Jumlah transaksi</div>
                        <div class="angka-ringkasan">{{ $ringkasan['jumlah'] }}</div>
                    </div></div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card h-100"><div class="card-body">
                        <div class="label-kartu">Total penjualan</div>
                        <div class="angka-ringkasan utama">{{ rupiah($ringkasan['penjualan']) }}</div>
                    </div></div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card h-100"><div class="card-body">
                        <div class="label-kartu">Total tunai</div>
                        <div class="angka-ringkasan">{{ rupiah($ringkasan['tunai']) }}</div>
                    </div></div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card h-100"><div class="card-body">
                        <div class="label-kartu">Total QRIS</div>
                        <div class="angka-ringkasan">{{ rupiah($ringkasan['qris']) }}</div>
                    </div></div>
                </div>
            </div>
        </section>

        <div class="card">
            @if ($daftarTransaksi->isEmpty())
                {{-- Tiga keadaan kosong: penyebab dan langkah berikutnya --}}
                <div class="keadaan-kosong">
                    @if ($adaTransaksiHariItu)
                        <p>Tidak ada transaksi yang cocok dengan filter ini.</p>
                        <a href="{{ $urlHapusFilter }}" class="btn btn-outline-secondary">Hapus filter</a>
                    @elseif ($tanggal->isToday())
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
                        <thead class="table-light">
                            <tr>
                                <th scope="col">No.</th>
                                <th scope="col">Waktu</th>
                                <th scope="col">Pesanan</th>
                                <th scope="col">Metode</th>
                                <th scope="col" class="text-end">Total</th>
                                <th scope="col" class="text-center">Rincian</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($daftarTransaksi as $transaksi)
                                <tr>
                                    <td class="sel-no">#{{ $transaksi->id }}</td>
                                    {{-- Jam pencatatan (WITA). Tanggal tidak perlu, sudah ada di navigasi. --}}
                                    <td class="sel-waktu">{{ $transaksi->created_at->format('H:i:s') }}</td>
                                    <td class="sel-pesanan">{{ $transaksi->ringkasanPesanan() }}</td>
                                    <td class="sel-metode">
                                        @if ($transaksi->metode_pembayaran === 'qris')
                                            <span class="badge lencana-qris">QRIS</span>
                                        @else
                                            <span class="badge lencana-tunai">Tunai</span>
                                        @endif
                                    </td>
                                    <td class="sel-total text-end fw-semibold">{{ rupiah($transaksi->total) }}</td>
                                    <td class="sel-lihat text-center">
                                        {{-- Tanggal, filter, dan halaman ikut dibawa supaya tombol Kembali di rincian kembali ke sini --}}
                                        <a href="/transaksi/{{ $transaksi->id }}{{ $queryKembali ? '?' . $queryKembali : '' }}"
                                           class="btn btn-sm btn-outline-primary" aria-label="Lihat rincian transaksi #{{ $transaksi->id }}">Lihat</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
            @endif
        </div>

        <div class="mt-3">
            {{ $daftarTransaksi->links() }}
        </div>
    </div>

    <script>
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

        // Pemilih tanggal: memilih tanggal langsung membuka tanggal itu, filter lain tetap terpasang.
        // Supaya tidak pindah ke tanggal yang salah saat tanggal diketik dengan keyboard:
        // - hanya pindah jika nilainya tanggal lengkap dan berada di antara min dan max;
        // - menunggu 600 ms setelah perubahan terakhir (ketikan yang belum selesai tidak memicu pindah);
        // - Enter langsung pindah tanpa menunggu;
        // - kolom kosong (tombol Clear di kalender) tidak memicu pindah, isinya dikembalikan.
        (function () {
            const kolom = document.getElementById('tanggal');
            const pesan = document.getElementById('pesan-tanggal');
            const tanggalTampil = kolom.dataset.tampil;   // tanggal yang sedang ditampilkan
            const urlDasar = kolom.dataset.urlDasar;      // alamat riwayat dengan filter lain, tanpa tanggal
            const JEDA = 600;
            let penghitung = null;

            // Format tanggal untuk pesan, contoh "2026-10-06" -> "6 Oktober 2026".
            const namaTanggal = (teks) => new Date(teks + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });

            // Tanggal lengkap? Kolom date mengembalikan "" selama tanggalnya belum lengkap atau tidak ada,
            // dan selalu berbentuk YYYY-MM-DD jika lengkap, jadi bisa dibandingkan sebagai teks.
            const lengkap = (nilai) => /^\d{4}-\d{2}-\d{2}$/.test(nilai);
            const dalamRentang = (nilai) => nilai >= kolom.min && nilai <= kolom.max;

            function kembalikan() {
                kolom.value = tanggalTampil;
                pesan.textContent = '';
            }

            // Mencoba pindah ke tanggal di kolom. Hasil: pindah, diam (belum lengkap), atau beri pesan.
            function cobaPindah() {
                clearTimeout(penghitung);
                const nilai = kolom.value;
                if (nilai === '') {
                    // Dikosongkan (Clear) atau ketikan ditinggal belum lengkap: jangan pindah.
                    kembalikan();
                    return;
                }
                if (!lengkap(nilai)) return;
                if (!dalamRentang(nilai)) {
                    pesan.textContent = 'Pilih tanggal antara ' + namaTanggal(kolom.min) + ' dan hari ini.';
                    return;
                }
                pesan.textContent = '';
                if (nilai === tanggalTampil) return; // sudah di tanggal ini
                window.location.href = urlDasar + (urlDasar.includes('?') ? '&' : '?') + 'tanggal=' + nilai;
            }

            // Setiap perubahan (dari kalender atau ketikan) menunda perpindahan 600 ms.
            kolom.addEventListener('input', () => {
                clearTimeout(penghitung);
                penghitung = setTimeout(cobaPindah, JEDA);
            });

            // Enter: langsung pindah. preventDefault supaya formulir Cari tidak ikut terkirim.
            kolom.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    cobaPindah();
                }
            });

            // Kolom ditinggalkan dalam keadaan kosong: kembalikan ke tanggal yang sedang ditampilkan.
            kolom.addEventListener('blur', () => {
                if (kolom.value === '') kembalikan();
            });
        })();
    </script>
@endsection
