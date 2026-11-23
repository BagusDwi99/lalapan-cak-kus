@extends('layouts.app')

@section('judul', 'Tambah Bahan Baku')

@section('konten')
    <x-kepala-halaman judul="Tambah Bahan Baku" keterangan="Bahan baru mulai dari stok 0. Stok bertambah lewat Barang Masuk dan berkurang lewat penjualan." />

    <div class="card kartu-form">
        <div class="card-body">
            <form method="POST" action="/bahan-baku">
                @csrf
                @include('bahan_baku._form')

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="/bahan-baku" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
