<?php

// Pengaturan khusus warung.

return [

    /*
    | Jam ganti hari usaha (0 sampai 23).
    |
    | Warung tutup sekitar pukul 01.00 sampai 02.00 dini hari. Transaksi dan kegiatan sebelum jam ini
    | dihitung sebagai hari usaha SEBELUMNYA. Contoh dengan nilai 3: pukul 00.30 tanggal 11 masih
    | hari usaha tanggal 10, pukul 03.00 tanggal 11 sudah hari usaha tanggal 11.
    |
    | Nilai di luar 0 sampai 23 dipaksa masuk ke rentang itu. 0 berarti hari usaha sama dengan tanggal kalender.
    | Dipakai oleh hariUsaha() di app/helpers.php.
    */
    'jam_ganti_hari' => max(0, min(23, (int) env('JAM_GANTI_HARI', 3))),

];
