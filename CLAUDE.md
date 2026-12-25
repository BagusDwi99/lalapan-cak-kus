# Sistem Informasi Pencatatan Stok dan Laba — Warung Lalapan Cak Kus

Skripsi S1 Sistem Informasi, ITB STIKOM Bali.
Objek penelitian: Warung Lalapan Cak Kus, Ketewel, Sukawati, Gianyar.

## Teknologi
- PHP 8.4, Laravel, MySQL. Basis data bernama lalapan_cak_kus.
- Arsitektur MVC. Tampilan memakai Blade.
- TANPA Vue, React, Livewire, atau Inertia.
- Tampilan memakai Bootstrap 5 dari file lokal di public/vendor/bootstrap,
  BUKAN dari CDN. TANPA npm, Vite, atau Tailwind.
- Grafik memakai Chart.js lokal di public/vendor/chartjs.
- Autentikasi ditulis manual memakai Auth facade, bukan Breeze atau Jetstream.
- Nama tabel, kolom, rute, dan teks antarmuka dalam bahasa Indonesia.
- Komentar kode dalam bahasa Indonesia.

## Aturan yang tidak boleh dilanggar
- Peramalan (SMA, WMA, MAPE) WAJIB berada di
  app/Services/MovingAverageService.php. Moving average cost berada di
  BahanBaku::hitungHargaRataRataBaru(), dan HPP per porsi di
  Menu::hitungHppPerPorsi(). Jangan menaruh rumus di controller atau Blade.
- Jangan menambah tabel di luar sebelas tabel di bawah.
- Jangan menambah fitur yang tidak diminta.
- Buat kode sesederhana mungkin. Ini skripsi S1, bukan aplikasi produksi.
- Jelaskan setiap kode yang dibuat dengan bahasa yang mudah dipahami.

## Sebelas tabel
1. users — owner dan admin/kasir, ada kolom peran
2. bahan_baku — nama, satuan, stok, stok_minimum, harga_rata_rata
3. menu — nama, kategori, harga_jual, dijual (boolean, default true)
   Kategori: utama atau tambahan. Menu berkategori tambahan adalah topping yang dijual
   sebagai baris menu tersendiri supaya stok, HPP, dan data prediksi tetap terhitung otomatis.
   SEMUA harga menu belum termasuk nasi. Nasi Putih dijual terpisah sebagai menu tambahan,
   jadi resep lauk dan soto TIDAK memakai Beras (Nasi Goreng tetap memakai Beras).
   Menu tambahan:
   - Nasi Putih Rp5.000 = Beras 0,15 kg (sudah ada di basis data; takaran DATA SEMENTARA)
   - Telur Rebus Rp4.000 (untuk bakso dan soto) = Telur Ayam 1 butir (di seeder, belum di basis data)
   - Bakso Sapi Tulang Rp5.000 = Tulang Sapi 1 potong (di seeder, belum di basis data)
   Bahan Telur Ayam (butir) dan Tulang Sapi (potong) belum ada di basis data. Takaran dan stok
   minimum di seeder masih perkiraan sampai ada data asli dari pemilik warung.
   Di halaman Kasir harga kartu tambahan ditulis "+Rp5.000"; di keranjang dan ringkasan
   menu utama tampil lebih dulu, menu tambahan di bawahnya dengan label "Tambahan".
   Menu terlaris di Dashboard hanya menghitung menu utama (lima teratas, ditampilkan dengan porsi, tanpa rupiah).
4. menu_bahan_baku — pivot menu dan bahan baku, jumlah pemakaian per porsi
5. barang_masuk — bahan_baku_id, tanggal, jumlah, total_harga (harga total dari nota),
   harga_beli (= total_harga / jumlah, untuk tampilan), harga_rata_rata_setelah
6. transaksi — tanggal, total, metode_pembayaran (tunai/qris, default tunai),
   uang_diterima (hanya tunai, null untuk QRIS), user_id
7. detail_transaksi — transaksi_id, menu_id, jumlah, harga_jual, hpp, laba_kotor
8. biaya_operasional — nama, jenis (bulanan/gas/tak_terduga/bumbu, default bulanan), jumlah,
   jumlah_tabung (hanya gas, nullable), tanggal (tanggal bayar sebenarnya; dulu kolom periode)
9. prediksi — bahan_baku_id, tanggal, periode_n, metode (SMA/WMA),
   nilai_prediksi, nilai_aktual, ape
10. tutup_buku — tanggal, total_penjualan, total_tunai, total_qris, total_laba
    (total_tunai + total_qris = total_penjualan)
11. pemakaian_bahan — detail_transaksi_id, bahan_baku_id, jumlah (decimal 10,3, sama dengan stok)
    Jumlah bahan yang BENAR-BENAR dipotong dari stok untuk satu baris detail_transaksi,
    disimpan saat transaksi terjadi (prinsipnya sama dengan hpp di detail_transaksi).

## Metode Moving Average punya dua peran
1. Peramalan kebutuhan bahan baku.
   Dua varian dihitung bersamaan dari data masukan yang sama:
   - SMA: rata-rata n periode terakhir, semua periode berbobot sama
   - WMA: bobot 0,5 / 0,3 / 0,2, terbesar pada data paling baru
   Akurasi diukur dengan MAPE. Varian dengan MAPE terkecil direkomendasikan,
   dan penetapannya dilakukan per bahan baku.
2. Moving average cost method untuk harga pokok penjualan.
   Harga rata-rata dihitung ulang SAAT PENCATATAN BARANG MASUK bila harga
   belinya berbeda, bukan saat penjualan terjadi. Rumusnya memakai total harga
   dari nota langsung:
   ((stok lama x harga rata-rata lama) + total_harga) / (stok lama + jumlah).
   Setara dengan rumus per satuan, tetapi tanpa selisih pembulatan.
   Satu kali belanja (banyak bahan) disimpan dalam SATU transaksi basis data.

## Alur laba
laba kotor = harga jual - HPP, dihitung per item pada detail_transaksi
laba bersih = laba kotor - biaya operasional, dihitung per periode bulanan

## Pembayaran
- Cara bayar hanya dua: tunai atau QRIS. QRIS di warung ini statis (akrilik di meja,
  pembeli scan dan mengetik nominal sendiri). Sistem hanya MENCATAT cara bayar,
  TIDAK terhubung ke layanan pembayaran apa pun.
- Kembalian TIDAK disimpan karena selalu bisa dihitung dari uang_diterima - total
  (Transaksi::hitungKembalian()). Menyimpan nilai turunan berisiko tidak cocok.
- Total dihitung ulang di server (TransaksiService). Pembayaran tunai ditolak jika
  uang_diterima kurang dari total. Untuk QRIS uang_diterima disimpan null.
- Alur di halaman kasir: tombol Bayar di panel pesanan -> pop up Cara Pembayaran -> Ringkasan Pesanan
  -> simpan -> pop up Transaksi Berhasil. Tombol cepat Uang Pas, 50.000, 100.000 mengganti isi Uang Diterima;
  50.000 dan 100.000 hanya muncul jika nominalnya >= total.
- Layar sempit (< 768px): bilah Bayar tetap di bawah layar ("N porsi · RpX" + tombol Bayar, perilaku sama dengan
  tombol panel), hanya jika pesanan tidak kosong dan hari belum ditutup buku. Menekan teks porsi menggulir ke panel.

## Dua jenis peringatan stok (jangan dicampur)
- Kartu menu di halaman Kasir (untuk MENJUAL): memakai sisa porsi menu, yaitu
  stok dikurangi isi keranjang, dibagi pemakaian per porsi, diambil bahan yang
  paling cepat habis (bahan pembatas, Menu::bahanPembatas() untuk keadaan awal). Sisa porsi SELALU tampil:
  lebih dari 5 "Sisa N porsi" (redup); 1 sampai 5 kartu bergaris merah dengan "Sisa N porsi, hampir habis"
  (merah tebal) dan "<bahan pembatas> tersisa <stok> <satuan>" ($BATAS_PORSI_MENIPIS di kasir/index.blade.php,
  dipakai Blade dan JavaScript); 0 kartu Habis; menu tanpa resep "Resep belum diisi". Hanya bahan
  pembatas yang boleh disebut.
- Pop up saat tutup buku dan penanda bahan baku lainnya (untuk BELANJA):
  memakai stok <= stok_minimum per bahan.

## Sumber data prediksi
Pemakaian bahan baku harian TIDAK diinput manual. Diambil dari
transaksi -> detail_transaksi -> pemakaian_bahan (SUM pemakaian_bahan.jumlah per tanggal
transaksi, di BahanBaku::getPemakaianHarian), BUKAN dari resep menu_bahan_baku yang berlaku
sekarang. Akibatnya mengubah resep tidak mengubah riwayat pemakaian, MAPE, maupun prediksi.

Semua perhitungan pemakaian MASA LALU membaca pemakaian_bahan: peramalan
(BahanBaku::getPemakaianHarian) dan laporan persediaan (LaporanService::persediaan).
Resep menu_bahan_baku hanya untuk perhitungan KE DEPAN: pemotongan stok dan pencatatan
pemakaian saat transaksi, sisa porsi di Kasir, modal per porsi di daftar dan form menu.

Aturan pemakaian_bahan:
- TransaksiService menyimpan satu baris per (detail x bahan) dengan jumlah = porsi x resep saat itu,
  dibulatkan 3 desimal, di dalam DB::transaction yang sama dengan pemotongan stok.
  Total pemakaian per bahan dalam satu transaksi SAMA PERSIS dengan pengurangan stoknya.
- Baris pemakaian tidak diubah walaupun resep berubah. Ikut terhapus jika detailnya terhapus.
- Bahan baku yang punya riwayat pemakaian tidak boleh dihapus.
- Pemakaian transaksi sebelum 18 November 2026 dibentuk dari resep yang BERLAKU SAAT TRANSAKSI
  (rekonstruksi, migration 2026_11_18_000018). Resep awal = MenuBahanBakuSeeder commit 2d79fa2
  (lauk dan soto masih memakai Beras 0,15 kg, Nasi Goreng Beras 0,2 kg), berlaku sampai
  17/11/2026 21:57:01. Semua transaksi yang tersisa sebelum tabel pemakaian_bahan dibuat
  (18/11/2026 12:00:50) dicatat sebelum batas itu. Hasilnya cocok persis dengan stok:
  stok awal seeder (0) + total barang_masuk - total pemakaian_bahan = stok sekarang, untuk semua bahan.

## Data uji bersih dan cara memulihkannya
- Data uji transaksi 30 hari berakhir 05/11/2026. Transaksi uji manual sesudahnya (id 617, 618,
  620, 624, 625, 636, 637) dan tutup buku 15/11/2026 sudah dihapus lewat command sekali jalan
  `php artisan data:bersihkan-transaksi-uji` (stok dikembalikan sebesar pemakaiannya).
  Cadangan sebelum pembersihan: storage/app/cadangan/sebelum-bersihkan-uji-2026-11-18.sql.
- data-uji-bersih-sebelum-biaya.sql adalah salinan LAMA (struktur biaya_operasional sebelum migration 000020).
  JANGAN dipulihkan lagi. data-uji-bersih.sql dibuat ulang sesudah migration 000020 (struktur biaya baru).
- Pembersihan sesi percobaan 21/11/2026 (24/11/2026, disetujui pemilik): transaksi 646 dan 647, barang masuk 256,
  257 (21/11) dan 258 (22/11), serta 22 baris prediksi Ayam Potong dari Hitung Prediksi 21/11 dibuang. Caranya:
  salinan sebelum-migration-000019-2026-11-19.sql diimpor ke basis data terpisah, migration 000019 dan 000020
  dijalankan di sana, lalu tabel data utama diganti isinya (sessions, cache, cache_locks dibiarkan).
  Hasil: Ayam Potong 20,5 potong modal Rp8.797,59; Ikan Laut 10 ekor modal Rp17.899,16; biaya November Rp5.700.000;
  stok setiap bahan = total barang_masuk - total pemakaian_bahan. Prediksi Ayam Potong: WMA, MAPE 12,02% (Akurat).
  Cadangan sebelum pembersihan: storage/app/cadangan/sebelum-bersihkan-21nov-2026-11-24.sql.
  data-uji-bersih-sebelum-bersihkan-21nov.sql = salinan bersih LAMA yang masih memuat data 21/11; JANGAN dipulihkan.
  data-uji-bersih.sql dibuat ulang 24/11/2026 sesudah pembersihan.
- Salinan data uji bersih: storage/app/cadangan/data-uji-bersih.sql (mysqldump, tanpa tabel
  sessions, cache, cache_locks sehingga pengguna yang sedang login tidak keluar).
  Folder storage/app/cadangan tidak masuk git.
- Setelah uji manual di browser (transaksi, barang masuk, tutup buku uji), pulihkan dengan:
  - Terminal Laragon (cmd/cmder), dari folder proyek:
    `mysql -u root lalapan_cak_kus < storage\app\cadangan\data-uji-bersih.sql`
  - PowerShell: `cmd /c "mysql -u root lalapan_cak_kus < storage\app\cadangan\data-uji-bersih.sql"`
  Pemulihan MENIMPA semua tabel data dengan isi salinan, jadi semua yang dicatat sesudah salinan
  dibuat (termasuk menu, bahan baku, atau biaya baru) ikut hilang. Jika sesudah salinan dibuat ada
  migration baru, jalankan `php artisan migrate` (bukan migrate:fresh) setelah memulihkan.
- Membuat ulang salinan (hanya jika data uji memang sengaja diubah):
  `mysqldump -u root --single-transaction --ignore-table=lalapan_cak_kus.sessions --ignore-table=lalapan_cak_kus.cache --ignore-table=lalapan_cak_kus.cache_locks lalapan_cak_kus > storage\app\cadangan\data-uji-bersih.sql`

## Kriteria interpretasi MAPE (kriteria Lewis)
Pakai istilah ini persis, jangan diganti sinonim:
- MAPE < 10%          -> Sangat akurat
- 10% <= MAPE < 20%   -> Akurat
- 20% <= MAPE < 50%   -> Wajar
- MAPE >= 50%         -> Tidak akurat

## Parameter peramalan (sudah final)
- Jumlah periode n = 3 untuk KEDUA varian, SMA maupun WMA.
  Tidak ada pilihan periode lain di antarmuka.
- Bobot WMA tetap: 0,5 untuk satu periode sebelumnya,
  0,3 untuk dua periode sebelumnya, 0,2 untuk tiga periode sebelumnya.
- Alasan n dikunci sama: perbandingan SMA dan WMA hanya sah kalau
  jumlah periodenya identik. Yang boleh berbeda hanya cara pembobotan.
- Jendela data = 30 hari BERTRANSAKSI terakhir, bukan 30 hari kalender (PrediksiService::jendela()).
  Tanggal akhir: hari ini (hari usaha, hariUsaha()) jika sudah tutup buku, jika belum kemarin. Tanggal awal: tanggal paling lama
  di antara 30 tanggal terakhir (sampai tanggal akhir) yang punya transaksi. Jeda tanpa transaksi
  tidak menyusutkan data. Tanggal target prediksi = hari setelah tanggal akhir.
  Teks di antarmuka: "30 hari penjualan terakhir (dd/mm/yyyy s.d. dd/mm/yyyy)", rentangnya dari tanggal
  penjualan pertama sampai tanggal penjualan TERAKHIR di jendela (bukan sampai tanggal akhir)
  (partial resources/views/prediksi/_jendela.blade.php).
- Perlu dibeli = prediksi - stok sekarang (minimal 0), dibulatkan KE ATAS ke bilangan bulat untuk SEMUA satuan,
  termasuk kg dan liter (PrediksiService::bulatkanPembelian): 10,3 kg -> 11; 0,4 kg -> 1; 3 tetap 3; 0 tetap 0.
  Sebelum dibulatkan ke atas, angkanya dibulatkan dulu ke 3 desimal supaya sisa pecahan komputer (3,0000001)
  tidak menaikkan angka menjadi 4. Nilai negatif menjadi 0. Dipakai di Prediksi, Dashboard (disarankan beli),
  dan Rekomendasi belanja di Tambah Barang Masuk (tombol Pakai). Aturan lama (kg dan liter satu desimal) sudah tidak dipakai.
- Tampilan Prediksi (tahap 5): subjudul "Perkiraan pemakaian besok/hari ini dari N hari penjualan terakhir
  (8 Okt sampai 21 Nov 2026)" (tanggal singkat, dari jendela yang sama); tiga kotak jumlah bahan (merah Harus dibeli
  hari ini, kuning Hampir habis, hijau Aman); tabel kebutuhan semua bahan (stok sekarang, prediksi, metode, cukup untuk,
  perlu dibeli; 0 = lencana hijau "Belum perlu"; Dashboard tetap menulis "Tidak perlu"); kartu "Rincian per bahan" dengan pilih bahan dan
  Hitung Prediksi (menyimpan ke tabel prediksi; melihat rincian tanpa menyimpan lewat ?bahan_baku_id=), tiga kartu
  kecil, grafik aktual/SMA/WMA dengan legenda di bawah, dua kotak MAPE (terpilih bergaris --primary, lencana
  "Terpilih"), satu kalimat kesimpulan berkategori Lewis, tabel perbandingan dan Rincian hitung (APE).
  Data belum cukup = kotak informasi biru.
- Cukup untuk (PrediksiService::ketahananStok) = stok / prediksi per hari, dibulatkan ke BAWAH, dihitung dengan bilangan
  bulat perseribuan (0,3 / 0,1 harus 3, bukan 2). Status: beli jika perlu dibeli > 0; hampir jika cukup kurang dari 2 hari;
  aman jika 2 hari atau lebih; tidak_terpakai jika prediksi 0 (lencana abu-abu "Tidak terpakai belakangan ini", atau
  "Stok habis, tidak terpakai belakangan ini" jika stok 0). tidak_terpakai dan data belum cukup TIDAK dihitung di tiga
  kotak, hanya ditulis sebagai baris kecil di bawahnya. Urutan tabel: beli, hampir, aman, tidak_terpakai, data belum
  cukup; di dalam status yang sama stok / prediksi terkecil, lalu nama. Rumus perlu dibeli tidak terpengaruh.

## Transaksi Harian dan tutup buku
- Halaman /transaksi-harian menggabungkan riwayat transaksi dan tutup buku. Alamat lama
  /transaksi, /riwayat-transaksi, dan /tutup-buku dialihkan ke sana. Rincian tetap /transaksi/{id}.
- Ringkasan hari itu: total penjualan, tunai, QRIS, jumlah transaksi; laba kotor khusus owner.
- Tampilan (tahap 3): navigasi tanggal, penyaring cara bayar bersegmen, cari total; tabel Waktu, Pesanan (porsi),
  Metode, Total, Rincian dengan baris total semua transaksi yang cocok dengan filter. Panel Tutup Buku khusus owner
  di samping tabel (di atas tabel pada layar sempit); kasir hanya melihat lencana status. "Transaksi Baru" tombol garis.
- Tanggal yang boleh ditutup (dicek di TutupBukuController): hari ini (hari usaha) atau sebelumnya,
  belum pernah ditutup, dan punya minimal satu transaksi. Tombol hanya untuk owner dan HANYA tampil
  pada tanggal yang dapat ditutup, lewat modal konfirmasi (fokus awal Kembali). Setelah berhasil, pop up stok minimum tampil.
- Tanggal yang sudah ditutup menampilkan angka yang dibekukan dari tabel tutup_buku.
- Owner melihat pemberitahuan tanggal sebelumnya yang punya transaksi tetapi belum ditutup
  (lima terbaru, dengan tautan ke tiap tanggal).
- TransaksiService menolak transaksi untuk tanggal yang sudah tutup buku:
  "Hari ini sudah tutup buku. Transaksi tidak bisa ditambahkan." (TransaksiRequest juga
  memeriksa hal yang sama untuk formulir Kasir).

## Hari usaha (jam ganti hari)
- Warung tutup sekitar pukul 01.00 sampai 02.00 dini hari. Kegiatan sebelum JAM GANTI HARI dihitung sebagai hari
  sebelumnya. Jam ganti hari = config('warung.jam_ganti_hari') di config/warung.php, bawaan 3, bisa diganti lewat env
  JAM_GANTI_HARI (dipaksa ke 0 sampai 23; 0 = sama dengan tanggal kalender).
- Satu fungsi pusat: hariUsaha() di app/helpers.php = now() dikurangi jam ganti hari, diambil awal harinya (WITA).
  Dengan jam 3: 18.00 tgl 10 -> 10; 00.30 tgl 11 -> 10; 02.59 tgl 11 -> 10; 03.00 tgl 11 -> 11;
  00.30 tgl 1 Januari -> 31 Desember tahun sebelumnya.
- DILARANG memakai today(), now(), isToday(), isFuture(), isTomorrow(), atau before_or_equal:today langsung untuk urusan
  hari usaha. Pakai hariUsaha(), isSameDay(hariUsaha()), gt(hariUsaha()), dan 'before_or_equal:' . hariUsaha()->toDateString().
  Urusan hari usaha: tanggal transaksi kasir, cek tutup buku, "hari ini" di Kasir, Transaksi Harian, Tutup Buku,
  Prediksi (tanggal akhir jendela dan teks besok/hari ini), Dashboard, bulan berjalan di Laporan, Barang Masuk,
  Biaya Operasional, dan pilihan bulan (partials/pilih_periode), serta tanggal bawaan dan batas "tidak boleh masa depan".
- JAM ASLI tetap now(): created_at, jam tutup buku, waktu cetak laporan, batas percobaan login, sesi.
- Tutup buku sebelum jam ganti hari menutup hari usaha yang sedang berjalan (tanggal kemarin menurut kalender).
  Tanggal kalender hari ini baru bisa dibuka atau ditutup setelah jam ganti hari.
- Tampilan: Kasir dan Transaksi Harian menulis tanggal hari usaha (format panjang "Selasa, 22 Desember 2026").
  Setelah tengah malam dan sebelum jam ganti hari ada catatan kecil keteranganHariUsaha():
  "Hari usaha masih Kamis, 10 Desember 2026 sampai pukul 03.00." (prop catatan di x-kepala-halaman).
- Jam pencatatan transaksi (daftar dan rincian) dan jam tutup buku (Transaksi Harian, Dashboard): jika tanggal kalender
  created_at berbeda dari tanggal hari usahanya, tanggal kalendernya ikut ditulis ("11/12 00:30", "Sudah tutup buku
  11/12 01:00"); jika sama, cukup jamnya ("pukul 23:00"). Formatnya hanya di teksWaktuCatat() (app/helpers.php),
  dipanggil lewat Transaksi::teksWaktu() dan TutupBuku::teksWaktu(). Jangan menulis format jam baru.
- Tes yang memakai today() mengunci jam dengan Carbon::setTestNow() pukul 10.00 supaya hasilnya sama kapan pun
  dijalankan. Perilaku dini hari diuji di tests/Feature/HariUsahaTest.php.

## Pencatatan yang bersifat final
- barang_masuk dan transaksi TIDAK BISA diubah atau dihapus, seperti jurnal.
  Rute ubah dan hapus memang sengaja tidak dibuat.
- Transaksi ditolak kalau tanggalnya sudah ada di tutup_buku. Barang masuk TETAP boleh dicatat pada
  tanggal yang sudah tutup buku, karena tutup buku hanya membekukan angka penjualan dan barang masuk
  tidak mengubahnya.
- biaya_operasional BOLEH diubah dan dihapus, karena sifatnya beban bulanan.
- Tambah Barang Masuk (tahap 4 tampilan): kiri kartu "Nota belanja" (tanggal, SATU kolom cari bahan berpola combobox
  yang menambah baris nota; nama dan satuan bahan menjadi label tetap baris; jumlah, total harga, hapus; total nota;
  Periksa dan Simpan), kanan kartu "Rekomendasi belanja" (alasan singkat per bahan dan tombol "Pakai", plus "Pakai
  semua"). Di layar sempit rekomendasi di atas nota. Nama isian yang dikirim tetap item[i][bahan_baku_id|jumlah|total_harga].
- Daftar Barang Masuk tetap dikelompokkan per tanggal belanja (baris judul tanggal bisa diciutkan, paginasi per tanggal);
  kolom: bahan, jumlah, harga per satuan, total (tebal), modal per satuan baru.

## Biaya operasional
- Satu baris = satu kali bayar, dicatat pada TANGGAL BAYAR sebenarnya (migration 2026_11_22_000020).
  Empat jenis. BiayaOperasional::JENIS adalah SATU-SATUNYA daftar jenis: urutannya (gas, bumbu, bulanan, tak_terduga)
  = urutan kartu formulir, kelompok daftar biaya, dan rincian Laba Rugi. Jangan menulis ulang daftar jenis di tempat lain.
  - bulanan: sewa, listrik, air, gaji. Satu nama hanya SEKALI dalam satu bulan (bulan dari tanggal bayar,
    tidak peka huruf besar/kecil). Dijaga BiayaOperasionalRequest saja; tidak ada indeks unik di basis data
    (indeks unik nama + periode dari migration 000019 sudah dilepas). Pengingat dan peringatan "belum dicatat"
    hanya untuk jenis ini. Ditolak dengan pesan berisi tanggal dan
    jumlah yang sudah tercatat, plus tautan ubah.
  - gas: nama otomatis "Gas LPG", jumlah_tabung wajib 1 sampai 20. Boleh berkali-kali, juga di hari yang sama.
  - bumbu ("Bumbu dan pelengkap", migration 2026_12_19_000021): bumbu, rempah, kaldu, gula, saos yang TIDAK dicatat
    sebagai bahan baku. Nama ("Yang dibeli") wajib, boleh berkali-kali dengan nama yang sama. Bahan yang ada di
    Bahan Baku (cabai, bawang, tomat) dicatat di Barang Masuk, bukan di sini, supaya tidak terhitung dua kali.
  - tak_terduga: nama barang/keperluan wajib (Sapu, Perbaikan kompor). Boleh berkali-kali.
- Semua jenis: tanggal wajib dan tidak boleh melewati hari ini (tanggal lampau boleh); jumlah > 0.
- Nama di data lama: Sewa Tempat, Listrik, Gas LPG, Air, Gaji Karyawan. Data "Gaji Karyawan" di basis data
  belum diubah (menunggu rincian gaji dari pemilik); seeder memakai "Gaji Karyawan 1".
  Sampah, Banjar, dan Gaji Karyawan 2 belum ada di seeder sampai ada angka asli (TODO di seeder).
- Gas lama (Oktober/November) tidak punya jumlah tabung (tidak dikarang). Total tabung ditulis lewat
  BiayaOperasional::teksTabung(): semua tanpa tabung "belum dicatat"; sebagian "N tabung + M pembelian belum
  dicatat"; semua tercatat "N tabung". Tidak pernah "0 tabung". Dipakai di halaman Tambah, daftar, dan Laba Rugi.
- SATU halaman /biaya-operasional dengan SATU formulir (halaman Tambah lama sudah dihapus;
  /biaya-operasional/create dialihkan ke /biaya-operasional?bulan=&tahun= yang sama):
  - Pemilih bulan dan tahun, selalu satu bulan (tanpa "Semua bulan"), bawaan dan paling lambat bulan berjalan
    (partials/pilih_periode dengan sampaiBulanIni: bulan dan tahun sesudahnya tidak ada di pilihan).
  - Kotak "Tambah Biaya": pilih jenis lewat empat kartu berisi radio asli di dalam label. Saat dibuka TIDAK ada jenis
    terpilih (kotak putus-putus "Pilih jenis biaya dulu. ..."), kecuali sesudah validasi gagal (old) atau dari tautan
    pengingat (?jenis=bulanan&nama=...). Isian per jenis ditampilkan CSS (:has), jadi tanpa JavaScript tetap bekerja.
    Tulisan tombol simpan mengikuti jenis. Tanpa jenis: "Pilih jenis biaya dulu." (satu pesan saja).
    Isian bernama gas[...], bumbu[...], bulanan[...], tak_terduga[...]; BiayaOperasionalRequest::prepareForValidation()
    hanya memakai kelompok jenis yang dipilih. Bumbu: tombol "Pernah dicatat:" berisi 6 nama berbeda terbaru. Bulanan: pilihan nama berisi biaya bulanan bulan sumber (bulan
    sebelumnya, atau bulan terakhir yang punya) yang BELUM dicatat, jumlah terisi dari bulan sumber, plus
    "Biaya bulanan baru..." (BiayaOperasionalRequest::NAMA_BARU) yang memakai kolom nama baru.
  - Galat: jenis yang dipilih tetap terbuka, isian lama tetap, pesan di bawah kolomnya. Berhasil: kembali ke bulan
    yang sama, formulir kosong tanpa jenis terpilih.
  - Di bawahnya daftar biaya bulan itu: pengingat "Belum dicatat: ..." (nama berupa tombol garis kecil, memilih Bulanan
    dengan nama itu; tanpa JavaScript lewat ?jenis=bulanan&nama=...), satu kelompok per jenis dengan subtotal di kanan
    (gas ditambah total tabung), baris berisi nama, tanggal (gas: jumlah tabung), jumlah tebal, tombol kecil Ubah dan
    Hapus, lalu kotak total bulan berlatar --page-bg dengan "naik/turun Rp... dari [bulan]".
  - Fitur "Salin dari bulan lalu" dan "nama sama digabung" sudah dihapus.
- Ubah: jenis tidak bisa diganti, nama Gas LPG tidak bisa diubah. Mengubah atau menghapus biaya bulan lalu
  mengubah laba bersih bulan itu di Laporan Laba Rugi, jadi form ubah dan modal hapus menampilkan peringatannya.

## Status jual menu (kolom dijual)
- Menu yang pernah terjual TIDAK BOLEH dihapus supaya riwayat utuh. Untuk berhenti
  menjual, owner mengubah statusnya menjadi Tidak dijual (kotak centang "Masih dijual").
- Halaman Kasir hanya menampilkan menu yang dijual (Menu::dijual()). TransaksiRequest
  menolak menu yang tidak dijual walaupun dikirim lewat request langsung:
  "Menu <nama> sudah tidak dijual."
- Riwayat transaksi, laporan, dan laba rugi tetap menampilkan menu lama apa adanya
  (tidak memakai scope dijual).
- Di daftar menu, menu yang tidak dijual tampil paling bawah, abu-abu, lencana "Tidak dijual" (kolom Status;
  menu dijual berlencana hijau "Dijual"). Kolom: nama menu (resep di bawahnya), kategori, harga jual, modal per porsi,
  untung per porsi (negatif: "Rugi RpX (N%)" merah tebal), status, kelola.
- Pita merah di atas daftar jika ada menu DIJUAL dengan untung negatif: "N menu dijual di bawah modal: <nama>.
  Periksa harga jual atau komposisinya." Formulir menu hanya memberi peringatan merah di kartu Ringkasan per porsi,
  tanpa pop up konfirmasi (dihapus di tahap 4 tampilan).
- Bahan Baku: kolom Status berlencana Aman (hijau), Menipis (merah), Habis (merah tua); latar baris merah tetap.
  Subjudul "N bahan baku: M perlu segera dibeli" (M = stok <= stok minimum, termasuk habis).

## Salin resep dan "Ubah juga di menu lain?" (formulir menu)
- Tambah Menu: pilihan "Salin resep dari menu yang sudah ada" (semua menu urut nama, menu tidak dijual diberi
  " (tidak dijual)") hanya mengisi tabel komposisi di browser. Tabel berisi: kotak kuning dengan Ya, ganti / Batal
  (tanpa confirm()). Menu asal tidak berubah, tidak ada rute baru.
- Ubah Menu: versi resep (Menu::versiResep(), sha1 baris "id:jumlah" 3 desimal urut bahan_baku_id, dihitung dari
  NILAI angka lewat Menu::teksJumlah) dikirim sebagai versi_resep. Versi berbeda saat simpan = resep sudah diubah
  dari halaman lain, ditolak ("Perubahan belum disimpan. ...").
- Aturan pembanding ACUAN UTAMA di model Menu (perubahanResep, terapkanKeMenuLain); JavaScript di _form hanya
  menirunya untuk panel. DIUBAH/DIHAPUS bahan X cocok jika menu lain memakai X dengan jumlah lama yang sama.
  DITAMBAH Y cocok jika menu lain punya minimal satu baris sama persis dengan baris asli yang tidak berubah
  (sudah memakai Y jumlah sama: tidak berlaku; jumlah lain: diganti). Hasil tanpa bahan: tidak bisa ikut.
- MenuController::update dalam SATU DB::transaction: kunci baris resep (lockForUpdate), cek versi menu ini dan
  setiap menu samakan[] (versi_menu[id]), hitung perubahan sendiri di server, tolak menu yang tidak cocok atau
  menjadi tanpa bahan (tidak ada yang tersimpan sebagian). Resep tidak berubah: samakan diabaikan.

## Laporan
- Satu halaman /laporan dengan tiga tab: Penjualan, Persediaan, Laba Rugi. Tab aktif disimpan
  di alamat (?tab=penjualan|persediaan|laba-rugi). Alamat lama /laba-rugi dialihkan ke
  /laporan?tab=laba-rugi (bulan dan tahun ikut terbawa).
- Penjualan dan Persediaan memakai rentang tanggal; Laba Rugi memakai bulan dan tahun.
  Penyaring langsung berjalan saat diubah (tanpa tombol Tampilkan). Cetak hanya tab yang terbuka.
- Tampilan (tahap 5): tab bergaris bawah (tombol asli role tab, aria-selected), tombol Cetak bergaris.
  Cetak: sidebar, tombol, tab, dan penyaring disembunyikan; teks hitam di latar putih; kop warung lalu judul dan periode.
- Tab Penjualan: kartu Total penjualan (tunai dan QRIS ditulis kecil di bawahnya), Total laba kotor, Porsi terjual;
  tabel Menu Utama lalu Tambahan, masing-masing dengan subtotal, lalu Total Keseluruhan.
- Tab Persediaan: stok awal, masuk, terpakai, stok akhir, modal per satuan, nilai persediaan, total nilai persediaan;
  stok akhir <= stok minimum ditandai baris merah dan lencana "Menipis".
- Tab Laba Rugi: tiga kartu (Penjualan, Laba kotor, Laba bersih dengan lencana hijau "Untung" atau kuning "Rugi"),
  lalu laporan bertingkat (lebar maksimal 680px): Penjualan, HPP (minus), Laba kotor, biaya per kelompok menjorok,
  Total biaya operasional (minus), kotak Laba bersih (hijau jika untung; rugi: warna teks biasa dengan minus dan
  lencana kuning "Rugi", bukan merah; "Rugi Bersih" tanpa minus sudah tidak dipakai sejak tahap 5); keterangan bulan
  berjalan; peringatan jika bulan itu belum punya biaya jenis BULANAN (gas atau bumbu saja tidak menghilangkannya); kolom pembanding bulan
  sebelumnya (tidak tampil jika bulan sebelumnya tanpa transaksi dan tanpa biaya).
  Biaya bulan itu = semua biaya dengan tanggal bayar di dalam bulan tersebut, ditampilkan per kelompok:
  urutan BiayaOperasional::JENIS, bulanan dan bumbu per nama, gas satu baris "Gas LPG (N tabung)" atau "Gas LPG (N tabung + M pembelian belum dicatat)"
  ("Gas LPG" saja jika semua gas bulan itu tanpa jumlah tabung),
  tak terduga per nama.

## Hak akses
- Kasir HANYA boleh mengakses: Kasir (mencatat transaksi penjualan) dan Transaksi Harian
  (daftar, ringkasan, status tutup buku, dan rincian transaksi). Kasir tidak punya Dashboard:
  setelah login (dan saat membuka / atau /dasbor) kasir langsung diarahkan ke /kasir
  (User::halamanAwal()). Owner tetap ke /dasbor. Dashboard hanya berisi data owner
  (bagian kasir dan DasborService::dataKasir() sudah dihapus).
  Isi Dashboard (tahap 2 tampilan baru): pita tutup buku; tiga kartu (penjualan hari ini dengan pembanding
  kemarin: naik lencana hijau, turun lencana netral, sama, atau "Kemarin belum ada penjualan"; transaksi dan porsi
  hari ini; bahan menipis); grafik batang 14 hari; menu terlaris; ringkasan bulan (laba bersih hijau, rugi dengan
  minus dan lencana kuning "Rugi" di atas angka, bukan merah; label huruf kecil, tidak pindah baris); tabel bahan
  menipis dengan bilah sisa terhadap minimum. Baris kedua (ringkasan + menipis) dibagi 1/3 + 2/3 mulai 1200px.
  Grafik: batang selain hari ini --batang-grafik (#5E93B8); kepala "Tertinggi RpX (21 Nov)".
  Kartu laba kotor hari ini sudah dihapus. Semua angka dihitung di DasborService, bukan di Blade.
- Semua halaman lain khusus owner: Bahan Baku, Menu, Barang Masuk,
  Biaya Operasional, Prediksi, Laporan (termasuk tab Laba Rugi), termasuk formulir tambah/ubah
  dan aksi simpan/hapusnya, serta aksi tutup buku (POST /transaksi-harian/tutup-buku).
  Dilindungi middleware peran:owner di routes/web.php (kasir mendapat 403),
  bukan sekadar menu disembunyikan.
- Sidebar kasir hanya menampilkan menu dan tautan ke halaman yang
  boleh dibukanya. Pengecekan peran dilakukan di Blade (dirender di server).
  Urutan sidebar owner: Dashboard; Kasir, Transaksi Harian; Data (Bahan Baku, Menu,
  Barang Masuk, Biaya Operasional); Analisis (Prediksi Kebutuhan Stok, Laporan).
  Kasir hanya melihat Kasir dan Transaksi Harian, tanpa judul kelompok.
- Kasir TIDAK BOLEH melihat HPP, laba kotor, dan laba bersih di mana pun,
  termasuk di Kasir dan Transaksi Harian.
  Penyaringan dilakukan di sisi server lewat User::bolehLihatLaba(),
  bukan disembunyikan dengan CSS.

## Konsistensi data
- Setiap operasi yang mengubah stok dibungkus transaksi basis data
  dan memakai lockForUpdate() saat membaca bahan_baku.
- Pembulatan dilakukan di akhir saja, saat menyimpan atau menampilkan.
  Jangan membulatkan nilai antara karena kesalahannya menumpuk.

<!-- antislop:start -->
## Aturan Tampilan
Arah desain ada di DESIGN.md. Aturan ini adalah filter di atasnya.

Tampilan "Biru Laut Lamongan" (2026-11-23 sampai 2026-11-24, lima tahap di branch tampilan-baru, belum digabung ke main):
- Huruf Plus Jakarta Sans lokal (public/vendor/fonts, 400 sampai 800, lisensi OFL). Tanpa CDN. File Inter sudah dihapus.
- Palet dan komponen dasar di resources/views/partials/gaya.blade.php (:root). Pakai variabelnya
  (--primary, --teks-muted, --card-border, --garis-isian, dan lainnya), jangan menulis hex baru di halaman.
- Label kartu dan judul kolom tabel huruf biasa, bukan kapital. Kartu 14px, tombol dan isian 10px dan minimal 44px.
- Menu dan judul halaman ditulis "Dashboard"; alamatnya tetap /dasbor (DasborController, DasborService).
- Setiap pasangan teks dan latar baru wajib dihitung kontrasnya dan dicatat di DESIGN.md.

Wajib, tanpa pengecualian:
- Tidak ada tanda pisah panjang (—) di teks antarmuka. Gunakan koma, titik,
  titik dua, atau tanda kurung.
- Tidak ada angka, nama, atau data karangan di tampilan. Data yang belum ada
  dibiarkan kosong dengan pesan yang jelas.
- Setiap halaman yang menampilkan data punya keadaan kosong (sebutkan
  penyebab dan langkah berikutnya), memuat, dan galat (apa yang gagal dan
  apa yang harus dilakukan).
- Setiap tombol berfungsi. Tidak ada tautan ke halaman yang tidak ada atau
  tidak boleh diakses peran tersebut.
- Bisa dipakai dengan keyboard: Tab berurutan, Enter/Spasi mengaktifkan,
  modal tertutup dengan Escape, fokus terlihat jelas. Jangan memakai
  outline: none tanpa pengganti.
- Kontras teks minimal WCAG AA (4,5:1; 3:1 untuk teks 18px ke atas).
- Layak dipakai di layar HP: tanpa geser horizontal, target sentuh minimal
  44px.
- Rupiah ditulis Rp15.000.
- Sebelum menyatakan selesai: jalankan aplikasi, klik setiap elemen yang
  diubah, periksa konsol, dan laporkan hasilnya per elemen.

Boleh, dengan alasan tertulis di DESIGN.md:
- Bayangan hanya untuk modal dan elemen yang melayang. Kartu dan tabel datar.
- Ikon hanya jika relevan dan selalu disertai teks. Tanpa emoji di teks
  antarmuka.
- Animasi hanya transisi bawaan Bootstrap (modal, hover). Tanpa animasi
  berulang.
- Setiap keputusan tampilan baru dicatat alasannya satu baris di DESIGN.md.
<!-- antislop:end -->
