@extends('layouts.app')

@section('judul', 'Tambah Biaya Operasional')

@section('konten')
    <x-kepala-halaman judul="Tambah Biaya Operasional" keterangan="Catat beban bulanan warung seperti sewa, listrik, gas, air, dan gaji." />

    <div class="card kartu-form">
        <div class="card-body">
            <form method="POST" action="/biaya-operasional" id="form-biaya">
                @csrf
                @include('biaya_operasional._form')

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="/biaya-operasional" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Mencegah formulir terkirim dua kali (misalnya Tambahkan diklik berulang, yang akan menambah jumlah dua kali).
        // Tombol tidak dinonaktifkan karena tombol nonaktif tidak ikut mengirim tambahkan=1.
        (function () {
            let sedangMenyimpan = false;
            document.getElementById('form-biaya').addEventListener('submit', (event) => {
                if (sedangMenyimpan) { event.preventDefault(); return; }
                sedangMenyimpan = true;
            });
        })();
    </script>

    {{-- Konfirmasi tambah jumlah: tampil jika nama biaya ini sudah ada di bulan yang sama.
         Teksnya dari server (session konfirmasiTambah). Isian formulir di atas masih berisi isian tadi,
         jadi tombol Tambahkan cukup mengirim ulang formulir itu dengan tambahkan=1.
         Batal hanya menutup modal: tidak ada yang berubah. Bisa ditutup dengan Escape. --}}
    @if (session('konfirmasiTambah'))
        <div class="modal fade" id="modal-tambah" tabindex="-1" aria-labelledby="judul-modal-tambah" aria-describedby="isi-modal-tambah" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="judul-modal-tambah">Biaya ini sudah tercatat</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Batal"></button>
                    </div>
                    <div class="modal-body" id="isi-modal-tambah">{{ session('konfirmasiTambah')['teks'] }}</div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" id="tombol-batal-tambah">Batal</button>
                        {{-- form="form-biaya": mengirim formulir di atas; name/value ikut terkirim sebagai tambahkan=1 --}}
                        <button type="submit" form="form-biaya" name="tambahkan" value="1" class="btn btn-primary" id="tombol-tambahkan">Tambahkan</button>
                    </div>
                </div>
            </div>
        </div>

        <script>
            // Modal langsung dibuka saat halaman dimuat. Fokus awal pada Batal (pilihan aman, tidak mengubah apa pun).
            document.addEventListener('DOMContentLoaded', () => {
                const elemen = document.getElementById('modal-tambah');
                elemen.addEventListener('shown.bs.modal', () => document.getElementById('tombol-batal-tambah').focus());
                // Setelah ditutup, fokus kembali ke kolom Nama Biaya supaya bisa langsung diperbaiki.
                elemen.addEventListener('hidden.bs.modal', () => document.getElementById('nama').focus());
                bootstrap.Modal.getOrCreateInstance(elemen).show();
            });
        </script>
    @endif
@endsection
