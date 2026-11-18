@extends('layouts.app')

@section('judul', 'Ubah Biaya Operasional')

@section('konten')
    <x-kepala-halaman judul="Ubah Biaya Operasional" keterangan="Catat beban bulanan warung seperti sewa, listrik, gas, air, dan gaji." />

    <div class="card kartu-form">
        <div class="card-body">
            <form method="POST" action="/biaya-operasional/{{ $biaya->id }}">
                @csrf
                @method('PUT')
                @include('biaya_operasional._form')

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <a href="/biaya-operasional" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
