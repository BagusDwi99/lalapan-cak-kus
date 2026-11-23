@extends('layouts.app')

@section('judul', 'Rincian Transaksi')

@section('konten')
    <style>
        /* Keterangan transaksi di kepala kartu: label kecil di atas, nilai di bawah */
        .info-transaksi { display: flex; flex-wrap: wrap; gap: 12px 32px; margin: 0; }
        .info-transaksi dt { font-size: 13px; font-weight: 600; color: var(--teks-muted); }
        .info-transaksi dd { margin: 2px 0 0; font-weight: 700; }
        /* Pembayaran di bawah tabel: rata kanan, sejajar kolom subtotal */
        .pembayaran { margin: 0 0 0 auto; max-width: 360px; }
        .pembayaran > div { display: flex; justify-content: space-between; gap: 16px; padding: 6px 0; }
        .pembayaran dt { font-weight: 400; color: var(--teks-muted); }
        .pembayaran dd { margin: 0; font-weight: 600; white-space: nowrap; }
        .pembayaran .baris-total { border-bottom: 1px solid var(--garis-pemisah); padding-bottom: 10px; margin-bottom: 4px; }
        .pembayaran .baris-total dt, .pembayaran .baris-total dd { font-size: 20px; font-weight: 800; color: var(--teks); }
    </style>

    <x-kepala-halaman :judul="'Rincian Transaksi #' . $transaksi->id"
                      :keterangan="'Dicatat oleh ' . $transaksi->user->name">
        {{-- Kembali ke Transaksi Harian dengan tanggal, filter, dan halaman yang sama seperti sebelumnya --}}
        <a href="{{ $urlKembali }}" class="btn btn-outline-secondary">Kembali ke Transaksi Harian</a>
    </x-kepala-halaman>

    <div class="card">
        <div class="card-body border-bottom">
            <dl class="info-transaksi">
                <div><dt>Tanggal</dt><dd>{{ $transaksi->tanggal->locale('id')->translatedFormat('l, j F Y') }}</dd></div>
                <div><dt>Waktu</dt><dd>{{ $transaksi->created_at->format('H:i:s') }} WITA</dd></div>
                <div>
                    <dt>Metode</dt>
                    <dd>
                        @if ($transaksi->metode_pembayaran === 'qris')
                            <span class="badge lencana-qris">QRIS</span>
                        @else
                            <span class="badge lencana-tunai">Tunai</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Menu</th>
                        <th scope="col" class="text-end">Porsi</th>
                        <th scope="col" class="text-end">Harga</th>
                        <th scope="col" class="text-end">Subtotal</th>
                        {{-- Hanya owner. @if dijalankan di server, jadi untuk kasir kolom ini tidak ada di HTML --}}
                        @if ($tampilkanLaba)
                            <th scope="col" class="text-end">HPP / porsi</th>
                            <th scope="col" class="text-end">Laba kotor</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transaksi->detailTransaksi as $detail)
                        <tr>
                            <td>{{ $detail->menu->nama }}</td>
                            <td class="text-end">{{ $detail->jumlah }}</td>
                            <td class="text-end text-nowrap">{{ rupiah($detail->harga_jual) }}</td>
                            {{-- Subtotal = harga jual x jumlah porsi --}}
                            <td class="text-end text-nowrap fw-semibold">{{ rupiah($detail->harga_jual * $detail->jumlah) }}</td>
                            @if ($tampilkanLaba)
                                <td class="text-end text-nowrap">{{ rupiah($detail->hpp) }}</td>
                                <td class="text-end text-nowrap">{{ rupiah($detail->laba_kotor) }}</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td>Jumlah</td>
                        <td class="text-end">{{ $transaksi->detailTransaksi->sum('jumlah') }}</td>
                        <td></td>
                        <td class="text-end text-nowrap">{{ rupiah($transaksi->total) }}</td>
                        @if ($tampilkanLaba)
                            <td></td>
                            <td class="text-end text-nowrap">{{ rupiah($transaksi->detailTransaksi->sum('laba_kotor')) }}</td>
                        @endif
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Pembayaran. Uang diterima dan kembalian hanya ada untuk tunai.
             Kembalian tidak disimpan di basis data, tetapi dihitung dari uang diterima - total. --}}
        <div class="card-body border-top">
            <dl class="pembayaran">
                <div class="baris-total"><dt>Total</dt><dd>{{ rupiah($transaksi->total) }}</dd></div>
                @if ($transaksi->metode_pembayaran === 'tunai')
                    {{-- Transaksi lama (sebelum ada pencatatan pembayaran) tidak punya data uang diterima --}}
                    <div><dt>Uang diterima</dt><dd>{{ $transaksi->uang_diterima === null ? 'Tidak dicatat' : rupiah($transaksi->uang_diterima) }}</dd></div>
                    <div><dt>Kembalian</dt><dd>{{ $transaksi->hitungKembalian() === null ? 'Tidak dicatat' : rupiah($transaksi->hitungKembalian()) }}</dd></div>
                @else
                    <div><dt>Dibayar lewat QRIS statis di meja. Sistem hanya mencatat cara bayar.</dt></div>
                @endif
            </dl>
        </div>
    </div>
@endsection
