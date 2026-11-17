// Fungsi format tampilan yang dipakai bersama oleh semua halaman.
// Dimuat di layouts/app.blade.php sebelum isi halaman, jadi bisa dipanggil dari skrip halaman mana pun.

// Format ribuan tanpa "Rp", untuk kolom isian nominal: 46000 -> "46.000".
function formatRibuan(angka) {
    return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(angka);
}

// Format rupiah: Rp15.000 (titik ribuan, tanpa desimal, tanpa spasi).
// Sama persis dengan helper PHP rupiah() di app/helpers.php.
// Contoh: 15000 -> "Rp15.000", 8797.59 -> "Rp8.798", -2656.96 -> "-Rp2.657".
// desimal = true: sen ditampilkan hanya jika ada (33333.333 -> "Rp33.333,33", 18900 -> "Rp18.900").
function formatRupiah(nilai, desimal = false) {
    const angka = desimal ? Math.round(nilai * 100) / 100 : Math.round(nilai);
    const teks = 'Rp' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: desimal ? 2 : 0, minimumFractionDigits: desimal && angka % 1 !== 0 ? 2 : 0 }).format(Math.abs(angka));
    return angka < 0 ? '-' + teks : teks;
}
