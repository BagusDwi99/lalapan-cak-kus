{{--
    Isian formulir yang dipakai bersama oleh halaman tambah dan ubah.
    $bahanBaku->exists bernilai true jika data sudah ada di basis data (mode ubah).
    Stok dan harga rata-rata tidak pernah dikirim dari formulir ini.
--}}
@php
    $modeUbah = $bahanBaku->exists;
    // Satuan terkunci hanya ada di mode ubah (dikirim dari controller).
    $satuanTerkunci = $satuanTerkunci ?? false;
    $satuanSekarang = old('satuan', $bahanBaku->satuan);
    // Daftar pilihan satuan. Satuan lama yang tidak ada di daftar tetap ditampilkan sebagai pilihan.
    $pilihanSatuan = \App\Models\BahanBaku::DAFTAR_SATUAN;
    if ($bahanBaku->satuan && ! in_array($bahanBaku->satuan, $pilihanSatuan, true)) {
        $pilihanSatuan[] = $bahanBaku->satuan;
    }
    // Angka gaya Indonesia tanpa nol di belakang koma, contoh 4.300 -> "4,3".
    $angka = fn ($nilai) => Number::format((float) $nilai, maxPrecision: 3, locale: 'id');
@endphp

<style>
    /* Nilai yang tidak bisa diubah (satuan terkunci, stok, modal per satuan): kotak setinggi isian (44px)
       berlatar warna halaman, supaya sejajar dengan isian lain tetapi jelas bukan tempat mengetik. */
    .isian-terkunci {
        min-height: 44px; padding: 10px 12px; background: var(--page-bg);
        border: 1px solid var(--card-border); border-radius: 10px;
    }
</style>

<div class="mb-3">
    <label for="nama" class="form-label">Nama</label>
    {{-- old() mengisi ulang nilai yang tadi diketik jika validasi gagal --}}
    <input type="text" id="nama" name="nama" value="{{ old('nama', $bahanBaku->nama) }}"
           class="form-control @error('nama') is-invalid @enderror" autofocus maxlength="255">
    @error('nama')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="satuan" class="form-label">Satuan</label>
    @if ($satuanTerkunci)
        {{-- Terkunci: hanya teks, tidak ada isian yang dikirim. Server juga menolak jika dipaksa diubah. --}}
        <div id="satuan" class="form-control-plaintext fw-semibold isian-terkunci">{{ $bahanBaku->satuan }}</div>
        <div class="form-text">Satuan tidak bisa diubah karena sudah dipakai di resep atau pembelian.</div>
    @else
        <select id="satuan" name="satuan" class="form-select @error('satuan') is-invalid @enderror">
            <option value="" @selected(! $satuanSekarang) disabled>Pilih satuan</option>
            @foreach ($pilihanSatuan as $satuan)
                <option value="{{ $satuan }}" @selected($satuanSekarang === $satuan)>{{ $satuan }}</option>
            @endforeach
        </select>
    @endif
    @error('satuan')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

@if ($modeUbah)
    {{-- Mode ubah: stok hanya ditampilkan, beserta satuannya --}}
    <div class="mb-3">
        <span class="form-label d-block">Stok</span>
        <div class="form-control-plaintext isian-terkunci">{{ $angka($bahanBaku->stok) }} {{ $bahanBaku->satuan }}</div>
        <div class="form-text">Stok hanya berubah lewat Barang Masuk dan Transaksi Penjualan.</div>
    </div>
@endif

<div class="mb-3">
    <label for="stok_minimum" class="form-label">Stok minimum</label>
    {{-- Teks dengan inputmode="decimal" supaya koma desimal (4,3) bisa diketik dan tampil apa adanya.
         Server mengubah koma menjadi titik sebelum memvalidasi (BahanBakuRequest). --}}
    <input type="text" id="stok_minimum" name="stok_minimum" inputmode="decimal" autocomplete="off"
           value="{{ old('stok_minimum', $modeUbah ? $angka($bahanBaku->stok_minimum) : '') }}"
           placeholder="contoh: 4,5"
           class="form-control @error('stok_minimum') is-invalid @enderror" aria-describedby="panduan-stok-minimum">
    @error('stok_minimum')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
    <div class="form-text" id="panduan-stok-minimum">
        Isi dengan jumlah yang biasanya habis dalam satu hari, ditambah cadangan.
        Jika stok sama atau di bawah angka ini, bahan baku ditandai merah di daftar.
    </div>
</div>

@if ($modeUbah)
    {{-- Mode ubah: harga rata-rata hanya ditampilkan, per satuan --}}
    <div class="mb-4">
        <span class="form-label d-block">Modal per satuan</span>
        <div class="form-control-plaintext isian-terkunci">{{ rupiah($bahanBaku->harga_rata_rata) }} / {{ $bahanBaku->satuan }}</div>
        <div class="form-text">Dihitung otomatis setiap ada Barang Masuk.</div>
    </div>
@else
    {{-- Mode tambah: tidak ada stok awal dan harga rata-rata --}}
    <div class="alert alert-info mb-4">
        Stok pertama dicatat lewat Barang Masuk supaya harga belinya ikut tercatat.
    </div>
@endif
