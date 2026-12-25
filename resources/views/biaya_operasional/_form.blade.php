{{--
    Isian formulir UBAH biaya operasional. Isian menyesuaikan jenis biaya (jenis tidak bisa diganti):
    - gas         : nama tetap "Gas LPG" (hanya ditampilkan), jumlah tabung, jumlah, tanggal
    - bumbu       : yang dibeli, jumlah, tanggal
    - bulanan     : nama (dengan saran nama yang pernah dicatat), jumlah, tanggal
    - tak_terduga : nama barang/keperluan, jumlah, tanggal
    Variabel: $biaya, $daftarNamaBulanan (saran nama biaya bulanan), $periodeLalu (tanggal di bulan yang sudah lewat).
--}}
@php
    $jenis = $biaya->jenis;
    // Label dan contoh kolom nama, sama dengan formulir Tambah Biaya.
    [$labelNama, $contohNama] = match ($jenis) {
        'bumbu' => ['Yang dibeli', 'contoh: Bumbu sambal lalapan'],
        'tak_terduga' => ['Nama barang/keperluan', 'contoh: Sapu, Perbaikan kompor'],
        default => ['Nama biaya', 'contoh: Listrik, Gaji Karyawan 1'],
    };
    // Jumlah awal: isian sebelumnya (teks asli, contoh "2.500.000") atau dari basis data dengan titik ribuan.
    $jumlahAwal = old('jumlah', number_format((float) $biaya->jumlah, 0, ',', '.'));
@endphp

{{-- Biaya bulan yang sudah lewat: laba bersih bulan itu di Laporan Laba Rugi ikut berubah --}}
@if (! empty($periodeLalu))
    @php $namaPeriode = \App\Models\BiayaOperasional::namaBulan($biaya->tanggal); @endphp
    <div class="alert alert-warning">
        Mengubah biaya {{ $namaPeriode }} akan mengubah laba bersih {{ $namaPeriode }} di Laporan Laba Rugi.
    </div>
@endif

<div class="mb-3">
    <span class="form-label d-block">Jenis biaya</span>
    <div class="form-control-plaintext py-0">{{ \App\Models\BiayaOperasional::JENIS[$jenis] }}</div>
    <div class="form-text mt-0">Jenis tidak bisa diganti. Jika jenisnya salah, hapus biaya ini lalu catat ulang.</div>
</div>

@if ($jenis === 'gas')
    <div class="mb-3">
        <span class="form-label d-block">Nama biaya</span>
        <div class="form-control-plaintext py-0">{{ \App\Models\BiayaOperasional::NAMA_GAS }}</div>
    </div>

    <div class="mb-3">
        <label for="jumlah_tabung" class="form-label">Jumlah tabung</label>
        <input type="number" id="jumlah_tabung" name="jumlah_tabung" min="1" max="20" step="1" inputmode="numeric"
               value="{{ old('jumlah_tabung', $biaya->jumlah_tabung) }}" style="max-width: 160px;" placeholder="1 sampai 20"
               class="form-control @error('jumlah_tabung') is-invalid @enderror" autofocus>
        @error('jumlah_tabung')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        @if (! $biaya->jumlah_tabung && ! old('jumlah_tabung'))
            <div class="form-text">Pembelian lama ini belum punya jumlah tabung. Isi sesuai nota jika diketahui.</div>
        @endif
    </div>
@else
    <div class="mb-3">
        <label for="nama" class="form-label">{{ $labelNama }}</label>
        <input type="text" id="nama" name="nama" value="{{ old('nama', $biaya->nama) }}" autocomplete="off"
               @if ($jenis === 'bulanan') list="daftar-nama-bulanan" @endif
               class="form-control @error('nama') is-invalid @enderror"
               placeholder="{{ $contohNama }}" autofocus>
        @if ($jenis === 'bulanan')
            {{-- Saran nama biaya bulanan yang pernah dicatat, tetap bisa mengetik nama baru --}}
            <datalist id="daftar-nama-bulanan">
                @foreach ($daftarNamaBulanan as $nama)
                    <option value="{{ $nama }}"></option>
                @endforeach
            </datalist>
        @endif
        @error('nama')
            <div class="invalid-feedback">
                {{ $message }}
                {{-- Nama bulanan sudah dicatat di bulan yang sama: tautan ke halaman ubah biaya itu --}}
                @if (session('biayaGanda'))
                    <a href="/biaya-operasional/{{ session('biayaGanda')['id'] }}/edit">{{ session('biayaGanda')['teks'] }}</a>
                @endif
            </div>
        @enderror
    </div>
@endif

<div class="mb-3">
    <label for="jumlah" class="form-label">Jumlah</label>
    {{-- Teks biasa tanpa panah: titik ribuan muncul saat diketik (2500000 -> 2.500.000).
         Titiknya dibuang lagi di BiayaOperasionalRequest, jadi yang tersimpan angka murni. --}}
    <div class="input-group has-validation" style="max-width: 280px;">
        <span class="input-group-text">Rp</span>
        <input type="text" id="jumlah" name="jumlah" value="{{ $jumlahAwal }}" inputmode="numeric" autocomplete="off"
               placeholder="contoh: 450.000" class="form-control @error('jumlah') is-invalid @enderror">
        @error('jumlah')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mb-4" style="max-width: 260px;">
    <label for="tanggal-tombol" class="form-label">Tanggal bayar</label>
    <x-input-tanggal name="tanggal" label="Tanggal bayar" :value="old('tanggal', $biaya->tanggal->toDateString())"
                     :max="hariUsaha()->toDateString()" :invalid="$errors->has('tanggal')" />
    <div class="invalid-feedback d-block">{{ $errors->first('tanggal') }}</div>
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
