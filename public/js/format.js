// Fungsi format tampilan yang dipakai bersama oleh semua halaman.
// Dimuat di layouts/app.blade.php sebelum isi halaman, jadi bisa dipanggil dari skrip halaman mana pun.

// Format ribuan tanpa "Rp", untuk kolom isian nominal: 46000 -> "46.000".
function formatRibuan(angka) {
    return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(angka);
}

// Format rupiah: Rp15.000 (titik ribuan, tanpa desimal, tanpa spasi).
// Sama persis dengan helper PHP rupiah() di app/helpers.php.
// Contoh: 15000 -> "Rp15.000", 8797.59 -> "Rp8.798", -2656.96 -> "-Rp2.657".
function formatRupiah(nilai) {
    const bulat = Math.round(nilai);
    const teks = 'Rp' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.abs(bulat));
    return bulat < 0 ? '-' + teks : teks;
}
