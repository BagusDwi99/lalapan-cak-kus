{{--
    Kolom tanggal yang selalu tampil dd/mm/yyyy (contoh 16/11/2026), apa pun bahasa browsernya.

    Cara pakai:
        <label for="tanggal-tombol">Tanggal</label>
        <x-input-tanggal name="tanggal" value="2026-11-16" max="2026-11-16" label="Tanggal" />

    Isinya dua bagian:
    1. Tombol yang terlihat, berisi tanggal terpilih (dd/mm/yyyy) dan ikon kalender.
       Klik, atau Enter/Spasi saat tombol terfokus, membuka kalender bawaan browser.
    2. <input type="date"> asli yang membawa nilai yyyy-mm-dd untuk dikirim ke server.
       Disembunyikan dengan opacity 0 (tetap dirender), karena kalender tidak bisa dibuka
       dari input yang display: none. Perilakunya diatur di public/js/input-tanggal.js.

    Properti:
        name     nama isian yang dikirim ke server (wajib)
        id       id input asli; bawaannya sama dengan name. Tombolnya ber-id "<id>-tombol".
        value    tanggal terpilih, format yyyy-mm-dd (boleh kosong)
        min, max batas tanggal, format yyyy-mm-dd, diteruskan ke input asli
        label    nama kolom untuk pembaca layar, contoh "Dari tanggal"
        kosong   teks tombol jika belum ada tanggal terpilih
        invalid  true jika ada pesan galat validasi (garis merah)
--}}
@props([
    'name',
    'id' => null,
    'value' => null,
    'min' => null,
    'max' => null,
    'label' => 'Tanggal',
    'kosong' => 'Pilih tanggal',
    'invalid' => false,
])

@php
    $id = $id ?? $name;
    // Teks tombol: dd/mm/yyyy dari nilai yyyy-mm-dd. Nilai yang tidak sah dianggap kosong.
    $teks = $kosong;
    if ($value && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $bagian)) {
        $teks = $bagian[3] . '/' . $bagian[2] . '/' . $bagian[1];
    }
@endphp

<div {{ $attributes->merge(['class' => 'input-tanggal']) }}>
    <button type="button" id="{{ $id }}-tombol" class="form-control input-tanggal-tombol @if ($invalid) is-invalid @endif"
            data-label="{{ $label }}" data-kosong="{{ $kosong }}" aria-label="{{ $label }}: {{ $teks }}. Tekan untuk memilih tanggal">
        <span class="input-tanggal-teks">{{ $teks }}</span>
        {{-- Ikon kalender (SVG biasa), selalu bersama teks tanggal --}}
        <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" focusable="false">
            <path d="M14 0H2a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2M1 3.857C1 3.384 1.448 3 2 3h12c.552 0 1 .384 1 .857v10.286c0 .473-.448.857-1 .857H2c-.552 0-1-.384-1-.857z"/>
            <path d="M6.5 7a1 1 0 1 0 0-2 1 1 0 0 0 0 2m3 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2m3 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2m-9 3a1 1 0 1 0 0-2 1 1 0 0 0 0 2m3 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2m3 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2m3 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2m-9 3a1 1 0 1 0 0-2 1 1 0 0 0 0 2m3 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2m3 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2"/>
        </svg>
    </button>
    {{-- Input asli: membawa nilai yyyy-mm-dd. tabindex -1 dan aria-hidden: pengguna keyboard dan
         pembaca layar memakai tombol di atas, bukan input ini. --}}
    <input type="date" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" class="input-tanggal-asli"
           @if ($min) min="{{ $min }}" @endif @if ($max) max="{{ $max }}" @endif
           tabindex="-1" aria-hidden="true">
</div>
