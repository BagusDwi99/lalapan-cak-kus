<?php

// Fungsi bantu global yang bisa dipanggil dari mana saja (controller, Blade).
// Didaftarkan di composer.json bagian "autoload" -> "files", jadi otomatis dimuat.

if (! function_exists('rupiah')) {
    /**
     * Format rupiah untuk TAMPILAN: Rp15.000 (titik ribuan, tanpa desimal, tanpa spasi).
     *
     * Dibulatkan ke rupiah terdekat hanya saat ditampilkan; nilai di basis data tetap
     * lengkap dengan dua angka di belakang koma (pembulatan di akhir, sesuai CLAUDE.md).
     *
     * Contoh: 15000 -> "Rp15.000", 8797.59 -> "Rp8.798", -2656.96 -> "-Rp2.657".
     * Pasangan JavaScript-nya: formatRupiah() di public/js/format.js.
     */
    function rupiah($nilai): string
    {
        $bulat = round((float) $nilai);
        $teks = 'Rp' . number_format(abs($bulat), 0, ',', '.');

        return $bulat < 0 ? '-' . $teks : $teks;
    }
}
