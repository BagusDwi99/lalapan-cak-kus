{{--
    Pop up stok minimum, ditampilkan tepat setelah tutup buku berhasil (dipakai di halaman Transaksi Harian).
    Variabel: $tampilkanModalStok (true sekali setelah tutup buku), $bahanMenipis (stok <= stok minimum).
    Peringatan ini untuk BELANJA, memakai stok <= stok_minimum per bahan (lihat CLAUDE.md).
--}}
    {{-- Modal notifikasi stok minimum, hanya dibuat tepat setelah tutup buku berhasil --}}
    @if ($tampilkanModalStok)
        <div class="modal fade" id="modal-stok" tabindex="-1" aria-labelledby="judul-modal-stok" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header {{ $bahanMenipis->isNotEmpty() ? 'kepala-peringatan' : 'kepala-aman' }}">
                        <h2 class="modal-title fs-5" id="judul-modal-stok">
                            {{ $bahanMenipis->isNotEmpty() ? 'Peringatan Stok Menipis' : 'Stok Aman' }}
                        </h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        @if ($bahanMenipis->isNotEmpty())
                            <p>Bahan baku berikut stoknya sudah kurang dari atau sama dengan stok minimum:</p>
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Bahan baku</th>
                                        <th scope="col" class="text-end">Stok saat ini</th>
                                        <th scope="col" class="text-end">Stok minimum</th>
                                        <th scope="col" class="text-end">Selisih (stok &minus; minimum)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($bahanMenipis as $bahan)
                                        <tr>
                                            <td>{{ $bahan->nama }}</td>
                                            <td class="text-end">{{ Number::format($bahan->stok, maxPrecision: 3, locale: 'id') }} {{ $bahan->satuan }}</td>
                                            <td class="text-end">{{ Number::format($bahan->stok_minimum, maxPrecision: 3, locale: 'id') }} {{ $bahan->satuan }}</td>
                                            {{-- Selisih nol atau negatif: stok sudah di batas atau di bawah minimum --}}
                                            <td class="text-end text-danger fw-semibold">
                                                {{ Number::format($bahan->stok - $bahan->stok_minimum, maxPrecision: 3, locale: 'id') }} {{ $bahan->satuan }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <p class="mb-0">Seluruh stok bahan baku masih aman, tidak ada yang berada di bawah atau sama dengan stok minimum.</p>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <a href="/barang-masuk/create" class="btn btn-primary">Ke Halaman Barang Masuk</a>
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>

        <script>
            // Tampilkan modal otomatis setelah halaman selesai dimuat.
            // DOMContentLoaded menunggu sampai JavaScript Bootstrap (dimuat di akhir layout) siap.
            document.addEventListener('DOMContentLoaded', function () {
                new bootstrap.Modal(document.getElementById('modal-stok')).show();
            });
        </script>
    @endif
