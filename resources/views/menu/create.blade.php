@extends('layouts.app')

@section('judul', 'Tambah Menu')

@section('konten')
    <x-kepala-halaman judul="Tambah Menu" keterangan="Isi harga jual dan komposisi bahan baku untuk satu porsi" />

    {{-- Tombol Simpan dan Batal ada di kartu Ringkasan per porsi (kolom kanan) di dalam _form --}}
    <form method="POST" action="/menu">
        @csrf
        @include('menu._form', ['labelSimpan' => 'Simpan'])
    </form>
@endsection
