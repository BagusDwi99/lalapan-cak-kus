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
     *
     * $desimal = true: sen ditampilkan hanya jika ada, untuk harga per satuan dari nota.
     * Contoh: 33333.333 -> "Rp33.333,33", 18900 -> "Rp18.900".
     *
     * Pasangan JavaScript-nya: formatRupiah() di public/js/format.js.
     */
    function rupiah($nilai, bool $desimal = false): string
    {
        if ($desimal) {
            $angka = round((float) $nilai, 2);
            // number_format dengan 2 desimal, lalu ",00" dibuang jika sen-nya nol.
            $teks = 'Rp' . preg_replace('/,00$/', '', number_format(abs($angka), 2, ',', '.'));

            return $angka < 0 ? '-' . $teks : $teks;
        }

        $bulat = round((float) $nilai);
        $teks = 'Rp' . number_format(abs($bulat), 0, ',', '.');

        return $bulat < 0 ? '-' . $teks : $teks;
    }
}
