{{--
    Isian formulir yang dipakai bersama oleh halaman tambah dan ubah biaya operasional.
    Variabel: $biaya, $daftarNama (nama biaya yang pernah dicatat), $periodeLalu (hanya di form ubah).
--}}
@php
    // Jumlah awal: isian sebelumnya (teks asli, contoh "2.500.000") atau dari basis data dengan titik ribuan.
    $jumlahAwal = old('jumlah', $biaya->exists ? number_format((float) $biaya->jumlah, 0, ',', '.') : '');
@endphp

{{-- Biaya bulan yang sudah lewat: laba bersih bulan itu di Laporan Laba Rugi ikut berubah --}}
@if (! empty($periodeLalu))
    @php $namaPeriode = \App\Models\BiayaOperasional::namaBulan($biaya->periode); @endphp
    <div class="alert alert-warning">
        Mengubah biaya {{ $namaPeriode }} akan mengubah laba bersih {{ $namaPeriode }} di Laporan Laba Rugi.
    </div>
@endif

<div class="mb-3">
    <label for="nama" class="form-label">Nama Biaya</label>
    {{-- list="..." menghubungkan ke <datalist>: saran nama yang pernah dicatat, tetap bisa mengetik nama baru --}}
    <input type="text" id="nama" name="nama" value="{{ old('nama', $biaya->nama) }}" list="daftar-nama-biaya" autocomplete="off"
           class="form-control @error('nama') is-invalid @enderror" placeholder="contoh: Listrik, Gas LPG, Gaji Karyawan" autofocus>
    <datalist id="daftar-nama-biaya">
        @foreach ($daftarNama as $nama)
            <option value="{{ $nama }}"></option>
        @endforeach
    </datalist>
    @error('nama')
        <div class="invalid-feedback">
            {{ $message }}
            {{-- Nama sudah dicatat di periode yang sama: tautan ke halaman ubah biaya itu --}}
            @if (session('biayaGanda'))
                <a href="/biaya-operasional/{{ session('biayaGanda')['id'] }}/edit">{{ session('biayaGanda')['teks'] }}</a>
            @endif
        </div>
    @enderror
</div>

<div class="mb-3">
    <label for="jumlah" class="form-label">Jumlah</label>
    {{-- Teks biasa tanpa panah: titik ribuan muncul saat diketik (2500000 -> 2.500.000).
         Titiknya dibuang lagi di BiayaOperasionalRequest, jadi yang tersimpan angka murni. --}}
    <div class="input-group has-validation" style="max-width: 280px;">
        <span class="input-group-text">Rp</span>
        <input type="text" id="jumlah" name="jumlah" value="{{ $jumlahAwal }}" inputmode="numeric" autocomplete="off"
               placeholder="contoh: 450.000" aria-describedby="bantuan-jumlah"
               class="form-control @error('jumlah') is-invalid @enderror">
        @error('jumlah')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="form-text" id="bantuan-jumlah">
        Listrik, air, sewa: isi tagihan sebulan. Gaji karyawan: total gaji semua karyawan bulan itu.
        Gas atau biaya yang dibayar berkali-kali: catat setiap pembelian, sistem akan menjumlahkannya.
    </div>
</div>

<div class="row g-2 mb-4">
    @include('partials.pilih_periode', [
        'bulanTerpilih' => old('bulan', $biaya->periode?->month),
        'tahunTerpilih' => old('tahun', $biaya->periode?->year),
    ])
</div>

<script>
    // Jumlah: hanya angka, tampil dengan titik ribuan saat diketik. formatRibuan() dari public/js/format.js.
    (function () {
        const kolom = document.getElementById('jumlah');
        const rapikan = () => {
            const angka = kolom.value.replace(/\D/g, '').slice(0, 12);
            kolom.value = angka === '' ? '' : formatRibuan(Number(angka));
        };
        kolom.addEventListener('input', rapikan);
        rapikan(); // isian sebelumnya ("2500000" atau "2.500.000") dirapikan saat halaman dibuka
    })();
</script>
