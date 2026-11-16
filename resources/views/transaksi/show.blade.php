@extends('layouts.app')

@section('judul', 'Detail Transaksi')

@section('konten')
    {{-- Tanggal dan kasir ditampilkan sebagai keterangan di bawah judul --}}
    <x-kepala-halaman :judul="'Detail Transaksi #' . $transaksi->id"
                      :keterangan="'Tanggal ' . $transaksi->tanggal->format('d/m/Y') . ' · Dicatat ' . $transaksi->created_at->locale('id')->translatedFormat('l, j F Y') . ' pukul ' . $transaksi->created_at->format('H:i:s') . ' WITA oleh ' . $transaksi->user->name">
        <a href="/transaksi" class="btn btn-outline-secondary">Kembali</a>
    </x-kepala-halaman>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Menu</th>
                        <th class="text-end">Jumlah Porsi</th>
                        <th class="text-end">Harga Jual</th>
                        <th class="text-end">Subtotal</th>
                        {{-- Hanya owner. @if dijalankan di server, jadi untuk kasir kolom ini tidak ada di HTML --}}
                        @if ($tampilkanLaba)
                            <th class="text-end">HPP / Porsi</th>
                            <th class="text-end">Laba Kotor</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transaksi->detailTransaksi as $detail)
                        <tr>
                            <td>{{ $detail->menu->nama }}</td>
                            <td class="text-end">{{ $detail->jumlah }}</td>
                            <td class="text-end">{{ Number::currency($detail->harga_jual, in: 'IDR', locale: 'id') }}</td>
                            {{-- Subtotal = harga jual x jumlah porsi --}}
                            <td class="text-end">{{ Number::currency($detail->harga_jual * $detail->jumlah, in: 'IDR', locale: 'id') }}</td>
                            @if ($tampilkanLaba)
                                <td class="text-end">{{ Number::currency($detail->hpp, in: 'IDR', locale: 'id') }}</td>
                                <td class="text-end">{{ Number::currency($detail->laba_kotor, in: 'IDR', locale: 'id') }}</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light fw-semibold">
                    <tr>
                        <td>Total</td>
                        <td class="text-end">{{ $transaksi->detailTransaksi->sum('jumlah') }}</td>
                        <td></td>
                        <td class="text-end">{{ Number::currency($transaksi->total, in: 'IDR', locale: 'id') }}</td>
                        @if ($tampilkanLaba)
                            <td></td>
                            <td class="text-end">{{ Number::currency($transaksi->detailTransaksi->sum('laba_kotor'), in: 'IDR', locale: 'id') }}</td>
                        @endif
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Pembayaran. Uang diterima dan kembalian hanya ada untuk tunai.
         Kembalian tidak disimpan di basis data, tetapi dihitung dari uang diterima - total. --}}
    <div class="card mt-3" style="max-width: 420px;">
        <div class="card-header fw-semibold">Pembayaran</div>
        <div class="card-body">
            <div class="d-flex justify-content-between py-1">
                <span>Cara Bayar</span>
                @if ($transaksi->metode_pembayaran === 'qris')
                    <span class="badge lencana-qris">QRIS</span>
                @else
                    <span class="badge lencana-tunai">Tunai</span>
                @endif
            </div>
            @if ($transaksi->metode_pembayaran === 'tunai')
                <div class="d-flex justify-content-between py-1">
                    <span>Uang Diterima</span>
                    {{-- Transaksi lama (sebelum ada pencatatan pembayaran) tidak punya data uang diterima --}}
                    <span>{{ $transaksi->uang_diterima === null ? 'Tidak dicatat' : Number::currency($transaksi->uang_diterima, in: 'IDR', locale: 'id') }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 fw-semibold">
                    <span>Kembalian</span>
                    <span>{{ $transaksi->hitungKembalian() === null ? 'Tidak dicatat' : Number::currency($transaksi->hitungKembalian(), in: 'IDR', locale: 'id') }}</span>
                </div>
            @else
                <p class="small mb-0 mt-1" style="color: var(--teks-muted);">Dibayar lewat QRIS statis di meja. Sistem hanya mencatat cara bayar.</p>
            @endif
        </div>
    </div>
@endsection
