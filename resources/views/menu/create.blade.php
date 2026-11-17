@extends('layouts.app')

@section('judul', 'Tambah Menu')

@section('konten')
    <x-kepala-halaman judul="Tambah Menu" keterangan="Isi harga jual dan komposisi bahan baku untuk satu porsi" />

    <div class="card kartu-form kartu-form-menu">
        <div class="card-body">
            <form method="POST" action="/menu">
                @csrf
                {{-- Tombol Simpan dan Batal ada di dalam _form (kolom kiri tata letak dua kolom) --}}
                @include('menu._form', ['labelSimpan' => 'Simpan'])
            </form>
        </div>
    </div>
@endsection
