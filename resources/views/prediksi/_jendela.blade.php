{{--
    Kalimat jendela data prediksi, dipakai halaman Prediksi dan Barang Masuk supaya bunyinya sama.
    Contoh: "... dari pemakaian 30 hari penjualan terakhir (07/10/2026 s.d. 05/11/2026)."

    Variabel:
        $jendela  array berisi tanggalAwal, tanggalAkhir, tanggalPenjualanTerakhir,
                  jumlahHariPenjualan (dari PrediksiService)
        $awalan   teks sebelum "N hari penjualan terakhir"

    Jumlah hari ditulis apa adanya: 30 jika sudah ada 30 tanggal bertransaksi, kurang jika belum.
    Rentang ditulis dari tanggal penjualan pertama sampai tanggal penjualan TERAKHIR di jendela
    (bukan sampai tanggal akhir jendela), supaya tidak mencakup hari-hari tanpa penjualan di ujungnya.
--}}
@if ($jendela['jumlahHariPenjualan'] > 0)
    {{-- Satu baris supaya "terakhir (" tidak terpisah baris baru di HTML --}}
    {{ $awalan }} {{ $jendela['jumlahHariPenjualan'] }} hari penjualan terakhir ({{ $jendela['tanggalAwal']->format('d/m/Y') }} s.d. {{ $jendela['tanggalPenjualanTerakhir']->format('d/m/Y') }}).
@else
    Belum ada penjualan sampai {{ $jendela['tanggalAkhir']->format('d/m/Y') }}, jadi belum ada data pemakaian untuk prediksi.
@endif
