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

if (! function_exists('hariUsaha')) {
    /**
     * Tanggal HARI USAHA yang sedang berjalan (awal hari, zona waktu aplikasi).
     *
     * Warung buka sampai sekitar pukul 01.00 sampai 02.00 dini hari, jadi kegiatan sebelum jam ganti hari
     * (config('warung.jam_ganti_hari'), bawaan 3) masih dihitung sebagai hari sebelumnya.
     * Caranya: jam sekarang dikurangi jam ganti hari, lalu diambil tanggalnya.
     *
     * Contoh dengan jam ganti hari 3:
     *   18.00 tanggal 10 -> 10
     *   00.30 tanggal 11 -> 10
     *   02.59 tanggal 11 -> 10
     *   03.00 tanggal 11 -> 11
     *
     * Pakai fungsi ini, BUKAN today() atau now(), untuk semua urusan hari jualan: tanggal transaksi,
     * tutup buku, "hari ini", bulan berjalan, dan batas tanggal yang tidak boleh di masa depan.
     * Jam asli (created_at, waktu cetak, batas percobaan login) tetap memakai now().
     */
    function hariUsaha(): \Illuminate\Support\Carbon
    {
        return now()->subHours((int) config('warung.jam_ganti_hari'))->startOfDay();
    }
}

if (! function_exists('keteranganHariUsaha')) {
    /**
     * Keterangan kecil untuk halaman Kasir dan Transaksi Harian, hanya setelah tengah malam dan
     * sebelum jam ganti hari (saat hari usaha masih tanggal kemarin menurut kalender).
     * Contoh: "Hari usaha masih Kamis, 10 Desember 2026 sampai pukul 03.00."
     * Di luar jam itu hasilnya null (tidak ada yang ditampilkan).
     */
    function keteranganHariUsaha(): ?string
    {
        $hari = hariUsaha();
        if ($hari->isSameDay(now())) {
            return null;
        }

        return 'Hari usaha masih ' . $hari->locale('id')->translatedFormat('l, j F Y')
            . ' sampai pukul ' . sprintf('%02d.00', (int) config('warung.jam_ganti_hari')) . '.';
    }
}

if (! function_exists('teksWaktuCatat')) {
    /**
     * Jam pencatatan (jam asli, created_at) untuk tampilan, dibandingkan dengan tanggal hari usahanya.
     * Jika tanggal kalendernya berbeda (dicatat lewat tengah malam), tanggal kalender ikut ditulis.
     * Dipakai Transaksi::teksWaktu() dan TutupBuku::teksWaktu(), supaya formatnya hanya ada di satu tempat.
     *
     * Contoh untuk tanggal hari usaha 10/12:
     *   dicatat 23.45 tanggal 10 -> "23:45"       (dengan $pakaiPukul: "pukul 23:45")
     *   dicatat 00.30 tanggal 11 -> "11/12 00:30" (tanpa "pukul", karena ada tanggalnya)
     * $formatJam: 'H:i' untuk daftar, 'H:i:s' untuk halaman rincian.
     */
    function teksWaktuCatat(\DateTimeInterface $dicatat, \DateTimeInterface $tanggal, string $formatJam = 'H:i', bool $pakaiPukul = false): string
    {
        if ($dicatat->format('Y-m-d') !== $tanggal->format('Y-m-d')) {
            return $dicatat->format('d/m ' . $formatJam);
        }

        return ($pakaiPukul ? 'pukul ' : '') . $dicatat->format($formatJam);
    }
}
