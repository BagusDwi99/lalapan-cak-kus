@extends('layouts.app')

@section('judul', 'Ubah Bahan Baku')

@section('konten')
    <x-kepala-halaman judul="Ubah Bahan Baku" keterangan="Stok dan modal per satuan tidak bisa diubah langsung" />

    <div class="card kartu-form">
        <div class="card-body">
            <form method="POST" action="/bahan-baku/{{ $bahanBaku->id }}">
                @csrf
                {{-- Formulir HTML hanya mengenal GET dan POST. @method('PUT') memberi tahu
                     Laravel bahwa ini sebenarnya permintaan ubah data (PUT). --}}
                @method('PUT')
                @include('bahan_baku._form')

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="/bahan-baku" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
