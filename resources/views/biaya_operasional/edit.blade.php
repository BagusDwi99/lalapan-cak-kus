@extends('layouts.app')

@section('judul', 'Ubah Biaya Operasional')

@section('konten')
    <x-kepala-halaman judul="Ubah Biaya Operasional" keterangan="Perbaiki jumlah, tanggal bayar, atau nama biaya yang sudah dicatat." />

    <div class="card kartu-form">
        <div class="card-body">
            <form method="POST" action="/biaya-operasional/{{ $biaya->id }}" id="form-ubah">
                @csrf
                @method('PUT')
                @include('biaya_operasional._form')

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary" id="tombol-simpan">Simpan Perubahan</button>
                    <a href="/biaya-operasional?bulan={{ $biaya->tanggal->month }}&tahun={{ $biaya->tanggal->year }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Setelah ditekan, tombol nonaktif bertuliskan "Menyimpan..." supaya tidak terkirim dua kali.
        document.getElementById('form-ubah').addEventListener('submit', () => {
            const tombol = document.getElementById('tombol-simpan');
            tombol.disabled = true;
            tombol.textContent = 'Menyimpan...';
        });
    </script>
@endsection
