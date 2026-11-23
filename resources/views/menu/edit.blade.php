@extends('layouts.app')

@section('judul', 'Ubah Menu')

@section('konten')
    <x-kepala-halaman judul="Ubah Menu" keterangan="Isi harga jual dan komposisi bahan baku untuk satu porsi" />

    {{-- Tombol Simpan dan Batal ada di kartu Ringkasan per porsi (kolom kanan) di dalam _form --}}
    <form method="POST" action="/menu/{{ $menu->id }}">
        @csrf
        @method('PUT')
        @include('menu._form', ['labelSimpan' => 'Simpan'])
    </form>
@endsection
