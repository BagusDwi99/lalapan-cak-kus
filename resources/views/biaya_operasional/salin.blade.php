@extends('layouts.app')

@section('judul', 'Salin Biaya Operasional')

@section('konten')
    @use('App\Models\BiayaOperasional')
    @php
        $namaDari = BiayaOperasional::namaBulan($dari);
        $namaTujuan = BiayaOperasional::namaBulan($tujuan);
        // Isian sebelumnya ada (validasi gagal): status centang dan jumlah diambil dari isian itu.
        $adaIsianLama = old('item') !== null;
    @endphp

    {{-- Gaya khusus formulir salin --}}
    <style>
        .baris-salin { display: grid; grid-template-columns: minmax(0, 1fr) 220px; gap: 6px 16px; align-items: start; padding: 12px 0; border-bottom: 1px solid var(--card-border); }
        .baris-salin:last-of-type { border-bottom: 0; }
        .baris-salin .form-check { min-height: 38px; display: flex; align-items: center; gap: 8px; margin: 0; padding-left: 0; }
        .baris-salin .form-check-input { margin: 0; flex-shrink: 0; }
        .baris-salin .form-check-label { font-weight: 600; cursor: pointer; }
        .baris-salin .info-sumber { font-size: 13px; color: var(--teks-muted); }
        /* Baris tidak dicentang: diredupkan, jumlahnya tidak bisa diisi (tidak ikut disimpan) */
        .baris-salin.tidak-disalin .form-check-label, .baris-salin.tidak-disalin .info-sumber { color: var(--teks-muted); }
        @media (max-width: 575.98px) {
            .baris-salin { grid-template-columns: minmax(0, 1fr); }
            .baris-salin .form-check { min-height: 44px; }
        }
    </style>

    <x-kepala-halaman :judul="'Salin Biaya dari ' . $namaDari"
                      keterangan="Centang biaya yang ingin disalin, ubah jumlahnya jika berbeda, lalu simpan sekaligus." />

    {{-- Ringkasan galat: setiap pesan sudah menyebut nama biayanya --}}
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            Belum tersimpan.
            <ul class="mb-0">
                @foreach ($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card kartu-form">
        <div class="card-body">
            <form method="POST" action="/biaya-operasional/salin" id="form-salin">
                @csrf

                {{-- Bulan tujuan. Saat diganti, halaman dimuat ulang supaya biaya yang sudah ada di bulan itu tidak ditampilkan. --}}
                <p class="fw-semibold mb-1">Bulan tujuan</p>
                <div class="row g-2 mb-3">
                    @include('partials.pilih_periode', [
                        'bulanTerpilih' => old('bulan', $tujuan->month),
                        'tahunTerpilih' => old('tahun', $tujuan->year),
                    ])
                </div>

                @if ($tujuan->equalTo($dari))
                    <div class="alert alert-warning mb-0">Bulan tujuan sama dengan bulan sumber ({{ $namaDari }}). Pilih bulan tujuan lain.</div>
                @elseif (! $adaDiSumber)
                    <div class="alert alert-info mb-0">
                        Belum ada biaya di {{ $namaDari }} untuk disalin. <a href="/biaya-operasional/create">Tambah biaya</a> satu per satu.
                    </div>
                @elseif ($daftarBaris->isEmpty())
                    <div class="alert alert-info mb-0">
                        Semua biaya {{ $namaDari }} sudah ada di {{ $namaTujuan }}.
                        <a href="/biaya-operasional?bulan={{ $tujuan->month }}&tahun={{ $tujuan->year }}">Lihat biaya {{ $namaTujuan }}</a>
                    </div>
                @else
                    <p class="small mb-1" style="color: var(--teks-muted);">
                        Biaya yang sudah ada di {{ $namaTujuan }} tidak ditampilkan.
                    </p>

                    <div class="mb-3">
                        @foreach ($daftarBaris as $i => $biaya)
                            @php
                                $dicentang = $adaIsianLama ? (bool) old("item.$i.salin") : true;
                                $jumlahAwal = old("item.$i.jumlah", number_format((float) $biaya->jumlah, 0, ',', '.'));
                            @endphp
                            <div class="baris-salin {{ $dicentang ? '' : 'tidak-disalin' }}">
                                <div>
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input centang-salin" id="salin-{{ $i }}"
                                               name="item[{{ $i }}][salin]" value="1" @checked($dicentang)>
                                        <label class="form-check-label" for="salin-{{ $i }}">{{ $biaya->nama }}</label>
                                    </div>
                                    {{-- Nama hanya dibaca: dikirim lewat isian tersembunyi --}}
                                    <input type="hidden" name="item[{{ $i }}][nama]" value="{{ $biaya->nama }}">
                                    @error("item.$i.nama")
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div>
                                    <label class="visually-hidden" for="jumlah-{{ $i }}">Jumlah {{ $biaya->nama }}</label>
                                    <div class="input-group has-validation">
                                        <span class="input-group-text">Rp</span>
                                        <input type="text" id="jumlah-{{ $i }}" name="item[{{ $i }}][jumlah]" value="{{ $jumlahAwal }}"
                                               inputmode="numeric" autocomplete="off" @disabled(! $dicentang)
                                               aria-describedby="sumber-{{ $i }}"
                                               class="form-control isi-jumlah @error("item.$i.jumlah") is-invalid @enderror">
                                        @error("item.$i.jumlah")
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="info-sumber mt-1" id="sumber-{{ $i }}">{{ $labelSumber }}: {{ rupiah($biaya->jumlah) }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="d-flex flex-wrap gap-2 mt-3">
                    @if ($daftarBaris->isNotEmpty())
                        <button type="submit" class="btn btn-primary" id="tombol-simpan-semua">Simpan Semua</button>
                    @endif
                    <a href="/biaya-operasional" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const form = document.getElementById('form-salin');

            // Bulan tujuan diganti: muat ulang halaman dengan bulan tujuan baru (bulan sumber tetap).
            ['bulan', 'tahun'].forEach((id) => document.getElementById(id).addEventListener('change', () => {
                const alamat = new URLSearchParams({
                    dari: @json($dari->format('Y-m')),
                    bulan: document.getElementById('bulan').value,
                    tahun: document.getElementById('tahun').value,
                });
                window.location = '/biaya-operasional/salin?' + alamat.toString();
            }));

            // Jumlah: hanya angka, tampil dengan titik ribuan saat diketik. formatRibuan() dari public/js/format.js.
            form.querySelectorAll('.isi-jumlah').forEach((kolom) => {
                const rapikan = () => {
                    const angka = kolom.value.replace(/\D/g, '').slice(0, 12);
                    kolom.value = angka === '' ? '' : formatRibuan(Number(angka));
                };
                kolom.addEventListener('input', rapikan);
                rapikan();
            });

            // Centang dilepas: baris diredupkan dan jumlahnya tidak bisa diisi (tidak ikut disimpan).
            form.querySelectorAll('.centang-salin').forEach((centang) => centang.addEventListener('change', () => {
                const baris = centang.closest('.baris-salin');
                baris.classList.toggle('tidak-disalin', !centang.checked);
                baris.querySelector('.isi-jumlah').disabled = !centang.checked;
            }));

            // Mencegah tersimpan dua kali jika tombol diklik berulang.
            let sedangMenyimpan = false;
            form.addEventListener('submit', (event) => {
                if (sedangMenyimpan) { event.preventDefault(); return; }
                sedangMenyimpan = true;
                const tombol = document.getElementById('tombol-simpan-semua');
                if (tombol) { tombol.disabled = true; tombol.textContent = 'Menyimpan...'; }
            });
        })();
    </script>
@endsection
