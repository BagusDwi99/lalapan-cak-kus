# DESIGN.md: Arah Tampilan Warung Lalapan Cak Kus

Dokumen ini mencatat nilai tampilan yang **sudah dipakai** di kode. Sumbernya:
`resources/views/partials/gaya.blade.php` (gaya bersama), `resources/views/layouts/app.blade.php`,
dan gaya khusus halaman di `kasir/index.blade.php`, `prediksi/index.blade.php`, `dasbor.blade.php`.
Tidak ada file CSS lokal lain selain Bootstrap 5.3.3 di `public/vendor/bootstrap`.
Bagian yang belum ada di kode ditandai **[ISI]**.

Aturan penyaring tambahan ada di CLAUDE.md, bagian "Aturan Tampilan".

---

## 1. Identitas

- Aplikasi internal Warung Lalapan Cak Kus (Ketewel, Sukawati, Gianyar), bukan untuk pembeli.
- Pengguna: **Owner** dan **Kasir**, keduanya awam teknologi.
- Nama di sidebar: "Lalapan Cak Kus", subjudul "Sistem Pencatatan Stok & Laba".
- Logo warung: **[ISI]** (belum ada; jangan membuat logo).

## 2. Dial

| Dial | Nilai | Alasan |
|---|---|---|
| ENERGY | 1 | Pengguna awam butuh layar yang tenang dan bisa ditebak. |
| RHYTHM | 1 | Pola sama di setiap halaman: judul + keterangan, penyaring, kartu/tabel. |
| MOTION | 1 | Tanpa animasi pengalih; hanya transisi bawaan Bootstrap. |

## 3. Palet

Semua warna didefinisikan sebagai variabel CSS di `:root` (gaya.blade.php), kecuali yang disebut lain.

### Warna dasar

| Variabel | Kode | Dipakai untuk |
|---|---|---|
| `--sidebar-bg` | `#152235` | Latar sidebar |
| `--sidebar-text` | `#C6D1E2` | Teks menu sidebar |
| `--sidebar-active` | `#1F4E79` | Latar menu sidebar yang sedang dibuka |
| (langsung) | `#9FB0C9` | Subjudul sidebar dan teks peran pengguna |
| `--page-bg` | `#F1F3F6` | Latar halaman; latar kartu menu yang Habis |
| `--card-border` | `#DDE3EC` | Garis tepi kartu, tabel, modal; sumbu x grafik dasbor |
| `--teks` | `#1B2230` | Teks utama |
| `--teks-muted` | `#55637A` | Teks keterangan, label kartu, judul kolom tabel |
| `--primary` | `#1F4E79` | Tombol utama, tautan, tombol garis, garis grafik dasbor |
| `--primary-gelap` | `#173B5C` | Hover/aktif tombol utama |
| `--primary-tipis` | `#E4ECF4` | Latar tipis: lencana Utama/QRIS, tombol metode bayar terpilih, baris tabel terpilih |
| `--danger` | `#BE123C` | Peringatan stok, galat, aksi hapus |
| `--danger-gelap` | `#9F0F32` | Hover tombol merah |
| `--danger-tipis` | `#FBE8ED` | Latar kotak galat dan baris tabel stok menipis |
| (langsung) | `#F7F9FB` | Latar judul kolom tabel |
| (langsung) | `#AEB9C8` | Garis atas baris total tabel (2px) |
| (langsung) | `#8FA9C4` | Garis isian saat fokus |
| (langsung) | `#E2E6EC` | Latar label "Habis" di kartu menu kasir |
| (langsung) | `#EDF0F5` | Garis bantu horizontal grafik (dasbor, prediksi) |

### Kotak pesan dan kepala modal

| Jenis | Latar | Garis | Teks |
|---|---|---|---|
| Berhasil (`.alert-success`, `.kepala-aman`) | `#EAF5EE` | `#BFDCC8` | `#1E5B35` |
| Galat (`.alert-danger`) | `#FBE8ED` | `#F2B8C6` | `#8E0E2E` |
| Peringatan (`.alert-warning`, `.kepala-peringatan`) | `#FDF6E3` | `#E8D9A8` | `#7A5C18` |
| Informasi (`.alert-info`) | `#EDF2F8` | `#C9D7E5` | `#1F4E79` |
| Netral (`.alert-secondary`) | `#F4F6F9` | `#DDE3EC` | `#1B2230` |

### Lencana

| Lencana | Latar | Teks | Dipakai di |
|---|---|---|---|
| Menu Utama (`.lencana-utama`) | `#E4ECF4` | `#1F4E79` | Daftar Menu |
| Tambahan (`.lencana-tambahan`) | `#FBF2E8` | `#8A4B10` | Daftar Menu |
| Tunai (`.lencana-tunai`) | `#E6F4EA` | `#1E6B3A` | Riwayat dan detail transaksi |
| QRIS (`.lencana-qris`) | `#E4ECF4` | `#1F4E79` | Riwayat dan detail transaksi |

### Grafik prediksi (prediksi/index.blade.php)

| Variabel | Kode | Gaya garis |
|---|---|---|
| `--garis-aktual` | `#1B2230` | Utuh, titik data bulat, tebal 2,5px |
| `--garis-sma` | `#1D4ED8` | Putus-putus panjang (8, 4), tebal 2,5px |
| `--garis-wma` | `#C2410C` | Titik-titik (2, 4), tebal 2,5px |
| `--sma` / `--sma-bg` / `--sma-bg-lembut` | `#1F4E79` / `#EDF2F8` / `#FAFCFE` | Kolom tabel dan label "Terpilih" SMA |
| `--wma` / `--wma-bg` / `--wma-bg-lembut` | `#8A4B10` / `#FBF2E8` / `#FEFCF9` | Kolom tabel dan label "Terpilih" WMA |

Grafik dasbor memakai satu garis `--primary`, tebal 2px.

### Kontras (dihitung dari kode warna di atas, rumus WCAG)

| Pasangan | Rasio |
|---|---|
| `--teks` di putih / di `--page-bg` | 15,93:1 / 14,33:1 |
| `--teks-muted` di putih / di `--page-bg` / di `#F7F9FB` | 6,08:1 / 5,47:1 / 5,76:1 |
| `--sidebar-text` / `#9FB0C9` di `--sidebar-bg` | 10,38:1 / 7,26:1 |
| Putih di `--primary` | 8,66:1 |
| `--danger` di putih | 6,29:1 |
| Label Habis (`#55637A` di `#E2E6EC`) | 4,86:1 |
| Lencana Tambahan / Tunai / Utama-QRIS | 6,13:1 / 5,74:1 / 7,26:1 |
| Kotak galat / peringatan | 7,93:1 / 5,77:1 |
| Garis SMA / WMA di putih | 6,70:1 / 5,18:1 |

Semua pasangan di atas memenuhi WCAG AA (4,5:1).

## 4. Aturan aksen

- **Warna utama (`--primary`, tombol penuh) hanya untuk SATU aksi utama per layar.**
  Contoh: "Simpan Transaksi" di Kasir, "Tutup Buku Hari Ini" di Tutup Buku.
- **Merah (`--danger`) hanya untuk:** peringatan stok, galat, dan aksi hapus.

## 5. Tipografi

- Huruf: **Inter**, disimpan lokal di `public/vendor/fonts` (berat 400, 500, 600, 700; subset latin; lisensi di `LICENSE-Inter.txt`).
  Cadangan: `system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif`.
- Alasan: angka mudah dibaca pada ukuran kecil (penting untuk nominal dan stok) dan tersedia tanpa internet.
- `font-variant-numeric: tabular-nums` di `body`: semua digit sama lebar, supaya angka di tabel sejajar.

| Peran | Ukuran / berat | Kelas |
|---|---|---|
| Teks dasar | 14px / 400 | `body` (`--bs-body-font-size`) |
| Judul halaman | 24px / 600, jarak huruf -0,01em | `main h1.h3` |
| Keterangan di bawah judul | 14px, `--teks-muted` | `.subjudul` |
| Label kartu dan judul kolom tabel | 12px / 600, huruf kapital, jarak huruf 0,06em (label) / 0,04em (tabel) | `.label-kartu`, `.table > thead th` |
| Angka di kartu ringkasan | 30px / 700 | `.angka-besar` |
| Angka kartu prediksi | 34px / 700 | `.angka-prediksi` |
| Angka kembalian (pop up Transaksi Berhasil) | 44px / 700 | `.angka-kembalian` |
| Nama warung di sidebar | 16px / 700 | `.sidebar-nama` |
| Nama menu di kartu kasir | 15px / 600 | `.kartu-menu-nama` |

## 6. Motif identitas

**Angka uang (total, kembalian) selalu menjadi elemen paling besar dan tebal di layarnya**, sebagai titik fokus.
Contoh yang sudah ada: Total di panel Pesanan dan pop up Cara Pembayaran (`.angka-besar`, 30px),
Kembalian di pop up Transaksi Berhasil (`.angka-kembalian`, 44px).

## 7. Radius, bayangan, dan jarak

### Radius

| Elemen | Radius |
|---|---|
| Kartu (`.card`), modal (`.modal-content`), kartu menu kasir | 12px |
| Tombol metode bayar (Tunai/QRIS) | 10px |
| Kotak pesan (`.alert`), menu sidebar | 8px |
| Tombol "Tambah" di kartu menu, kotak periode prediksi, kotak kesimpulan prediksi | 6px |
| Label "Habis", label "Terpilih" | 999px (pil) |
| Tombol dan isian lain | Bawaan Bootstrap |

### Bayangan

- Kartu: `box-shadow: none` (datar, hanya garis tepi 1px `--card-border`).
- Modal: bawaan Bootstrap 5.3.3 (tanpa bayangan tambahan dari gaya.blade.php).
- Cincin fokus: `0 0 0 .2rem rgba(31, 78, 121, .2)` untuk isian, `rgba(31, 78, 121, .25)` untuk tautan sidebar dan halaman.
- Garis tebal tambahan (bukan bayangan elevasi): `inset 0 0 0 1px` warna `--danger` pada kartu menu menipis,
  dan warna `--primary` pada tombol metode bayar terpilih.

### Jarak

| Elemen | Nilai |
|---|---|
| Lebar sidebar | 240px, padding 20px 14px |
| Padding isi halaman (`.isi-halaman`) | 24px 28px |
| Jarak antarbagian (`.jarak-bagian`, `.g-bagian`) | 20px |
| Padding kartu | 20px; kepala kartu 14px 20px |
| Sel tabel di dalam kartu | 10px atas-bawah, 20px di tepi kiri-kanan |
| Kotak pesan | jarak bawah 20px |
| Lebar maksimal formulir (`.kartu-form`) | 640px |
| Kasir: jarak kolom menu dan pesanan | 20px (65% / 35%, minimal 300px) |
| Kasir: jarak antar kartu menu | 12px; padding kartu 16px, tinggi minimal 118px |
| Kasir: baris pesanan | 12px 20px |

### Gerak

- Transisi bawaan Bootstrap (modal fade, alert fade, hover tombol).
- Kartu menu kasir: `transition: border-color .15s, background-color .15s` saat disorot.

## 8. Format angka

- **Rupiah: `Rp15.000`** (titik ribuan, tanpa ",00").
- Stok: koma desimal, tanpa nol di belakang koma, diikuti satuan (contoh: 4 potong, 1,5 kg).

## 9. Ikon

- Satu-satunya ikon: tong sampah (SVG di dalam `<template id="ikon-hapus">`, halaman Kasir), selalu disertai teks "Hapus".
- Tidak ada pustaka ikon dan tidak ada emoji.

## 10. Selisih antara aturan dan kode saat ini

Dicatat apa adanya. Baris yang belum bertanda "Sudah sesuai" belum diperbaiki di kode.

| Aturan | Keadaan kode sekarang |
|---|---|
| Rupiah `Rp15.000` | **Sudah sesuai** (2026-11-16): semua halaman memakai `rupiah()` (app/helpers.php) dan `formatRupiah()` (public/js/format.js). |
| Tanpa tanda pisah panjang (—) di teks antarmuka | **Sudah sesuai** (2026-11-16): tidak ada lagi di resources/views maupun app. |
| Kartu datar tanpa bayangan | Kartu menu menipis dan tombol metode terpilih memakai `box-shadow: inset 1px` sebagai garis tebal. |
| Animasi hanya bawaan Bootstrap | Transisi .15s pada kartu menu kasir ditulis sendiri. |
| Target sentuh minimal 44px | Tombol `btn-sm` (misalnya −, +, Kosongkan, Detail) memakai tinggi bawaan Bootstrap yang lebih kecil dari 44px. Belum diukur satu per satu. |
| Warna utama untuk satu aksi per layar | Tombol garis `--primary` (Tambah di kartu menu, Saring, Detail) muncul berkali-kali di satu layar. Perlu diputuskan apakah aturan ini hanya untuk tombol penuh: **[ISI]**. |
| Keadaan memuat | Belum ada penanda memuat di halaman mana pun: **[ISI]**. |

## 11. Catatan keputusan

Satu baris per keputusan tampilan baru, dengan alasannya.

- 2026-11-16: DESIGN.md dibuat dari nilai yang sudah ada di kode.
- 2026-11-16: Rupiah dibulatkan ke rupiah terdekat hanya saat tampil (Rp8.797,59 -> Rp8.798), karena uang tunai tidak punya sen; nilai di basis data tetap dua desimal.
- 2026-11-16: Satu sumber format rupiah, rupiah() untuk PHP dan formatRupiah() untuk JavaScript, supaya tampilan server dan browser selalu sama.
- 2026-11-16: Pemisah judul tab peramban memakai titik tengah (Kasir · Warung Lalapan Cak Kus), sama dengan pemisah yang sudah dipakai di pop up Transaksi Berhasil.
- 2026-11-16: Setelah pop up pembayaran ditutup, fokus kembali ke tombol Simpan Transaksi, supaya pengguna keyboard tidak kehilangan posisi.
- 2026-11-16: Tab di elemen terakhir pop up kembali ke elemen pertama, karena tanpa itu fokus keluar ke bilah alamat peramban.
- 2026-11-16: Fokus awal pop up tetap di bingkai pop up (tidak langsung di tombol Simpan atau Transaksi Baru), supaya Enter ganda tidak menyimpan tanpa membaca ringkasan atau menutup layar kembalian.
- 2026-11-16: Tombol Tunai/QRIS diberi garis fokus 2px warna utama, karena bukan tombol .btn Bootstrap sehingga tidak mewarisi cincin fokusnya.
- 2026-11-16: Riwayat Transaksi menampilkan satu tanggal per layar (bawaan hari ini), karena kasir mencocokkan transaksi hari berjalan dan daftar 600+ transaksi sekaligus sulit dibaca.
- 2026-11-16: Semua filter riwayat ada di query string, supaya tetap terpasang saat pindah halaman dan setelah kembali dari rincian (tombol "Kembali ke riwayat" membawa tanggal, filter, dan halaman).
- 2026-11-16: Filter metode berupa tiga tautan bersambung (Semua, Tunai, QRIS), bukan dropdown, karena sekali klik dan tidak mengirim ulang setiap kali panah keyboard ditekan.
- 2026-11-17: Pemilih tanggal riwayat langsung membuka tanggal yang dipilih dari kalender (tanpa tombol Buka, tanpa jeda karena tanggal tidak lagi diketik); Clear atau tanggal di luar min/max tidak memindahkan halaman dan tampilan dikembalikan ke tanggal yang dibuka.
- 2026-11-16: Ringkasan riwayat memakai 4 kartu; Total penjualan paling besar (30px, 22px di HP) sesuai motif angka uang sebagai titik fokus.
- 2026-11-16: Status tutup buku memakai lencana hijau kalem (#EAF5EE / #1E5B35, warna kotak "Berhasil") untuk "Sudah", dan abu-abu bergaris (#F4F6F9, teks --teks-muted) untuk "Belum", karena belum tutup buku bukan galat.
- 2026-11-16: Kolom laba dihapus dari daftar riwayat (juga untuk owner), karena kasir membuka halaman yang sama; laba tetap ada di halaman rincian khusus owner dan di Laba Rugi.
- 2026-11-16: Di bawah 768px tabel riwayat menjadi baris bertumpuk (No. dan waktu, pesanan, metode dan total, tombol Lihat 44px selebar baris), supaya halaman tidak bergeser ke samping.
- 2026-11-16: Di bawah 768px sidebar menjadi bilah atas dengan tombol "Menu" (collapse Bootstrap), karena sidebar tetap 240px menyisakan sekitar 135px untuk isi di layar 375px. Tampilan desktop tidak berubah.
- 2026-11-16: Cincin fokus isian juga berlaku untuk :focus-within, karena saat Tab sampai di ikon kalender kolom tanggal, cincin fokusnya hilang.
- 2026-11-16: Tabel riwayat tidak lagi dibungkus .table-responsive, supaya tidak ada scrollbar di dalam tabel; tinggi mengikuti jumlah baris (maksimal 20 per halaman) dan kolom Pesanan membungkus teks.
- 2026-11-16: Pagination bersama boleh turun ke baris kedua (flex-wrap) di layar sempit, karena teks "Menampilkan ..." dan tombol halaman meluber 14px di layar 375px. Di riwayat, tautan halaman setinggi 44px di HP.
- 2026-11-16: Tautan "Lihat daftar" di kartu Bahan Baku Menipis (dasbor) dihapus, karena daftarnya sudah tampil tepat di bawah kartu.
- 2026-11-17: Semua kolom tanggal memakai komponen x-input-tanggal: tombol berisi dd/mm/yyyy dan ikon kalender, dengan input date asli tak terlihat (opacity 0) yang membawa yyyy-mm-dd, karena input date bawaan mengikuti bahasa browser (mm/dd/yyyy di browser berbahasa Inggris) sedangkan pengguna terbiasa tanggal/bulan/tahun.
- 2026-11-17: Kalender dibuka dengan input.showPicker(); cadangannya fokus dan klik input asli, untuk browser yang belum mendukung showPicker.
- 2026-11-17: Tombol tanggal setinggi minimal 44px di semua ukuran layar (target sentuh), sehingga sedikit lebih tinggi dari tombol 38px di sebelahnya pada baris filter desktop.
- 2026-11-17: Deretan nomor halaman pagination juga boleh turun baris (flex-wrap), karena di Barang Masuk (24 halaman) deretan itu selebar 718px di layar 375px.
- 2026-11-17: Daftar bahan baku menampilkan semua bahan tanpa pagination, bahan menipis paling atas, karena jumlah bahan sedikit dan yang perlu dibeli harus terlihat pertama.
- 2026-11-17: Subjudul daftar bahan baku berisi ringkasan dari data ("8 bahan baku, 5 perlu segera dibeli."), bukan daftar nama kolom, supaya langsung memberi informasi.
- 2026-11-17: Angka stok dan harga ditulis menyatu dengan satuannya ("16,5 potong", "Rp8.798 / potong"), sehingga kolom Satuan terpisah dihapus.
- 2026-11-17: Judul kolom tombol di daftar bahan baku adalah "Kelola", bukan "Aksi", karena lebih jelas bagi pengguna awam.
- 2026-11-17: Konfirmasi hapus memakai modal Bootstrap berbahasa Indonesia, bukan confirm() bawaan browser, supaya bahasanya konsisten, bisa ditutup dengan Escape, dan fokus kembali ke tombol Hapus.
- 2026-11-17: Pesan berhasil di layout boleh membawa satu tautan langkah berikutnya (session "tautan"), dipakai untuk "Catat barang masuk untuk ..." setelah menambah bahan baku.
- 2026-11-17: Formulir tambah bahan baku tidak punya stok awal dan harga rata-rata; keterangan biru (alert-info) menjelaskan bahwa stok pertama dicatat lewat Barang Masuk.
- 2026-11-17: Satuan yang sudah terkunci ditampilkan sebagai teks biasa beserta alasannya, bukan pilihan yang dinonaktifkan, supaya tidak terlihat seperti isian yang bisa diubah.
- 2026-11-17: Di bawah 768px daftar bahan baku menjadi kartu bertumpuk (pasangan label dan nilai, tombol Ubah dan Hapus 44px); jarak tepi ada di sel supaya latar merah baris menipis penuh selebar kartu.
- 2026-11-17: Di bawah 768px semua tombol dan isian di area isi halaman minimal 44px (aturan di gaya bersama), karena formulir tambah/ubah masih memakai tinggi bawaan 38px.
- 2026-11-17: Tabel bahan baku tidak lagi dibungkus .table-responsive (tanpa scrollbar di dalam tabel), sama seperti Riwayat Transaksi; tinggi mengikuti jumlah bahan.
- 2026-11-17: Susunan kartu bertumpuk bahan baku dipakai di bawah 992px (bukan 768px), karena di 768-991px sidebar masih tampil dan tabel 6 kolom (sekitar 600px) lebih lebar dari kartu, sehingga tanpa wadah gulir akan terpotong.
- 2026-11-17: Tambah Barang Masuk berupa satu formulir untuk satu kali belanja dengan banyak baris, karena Owner membeli semua bahan sekaligus setiap pagi dan nota berisi harga total per bahan.
- 2026-11-17: Kolom yang diisi adalah Total harga (sesuai nota); Harga per satuan hanya tampil dan dihitung otomatis, supaya angka yang diketik sama dengan yang tertulis di nota.
- 2026-11-17: Harga per satuan boleh tampil dengan sen jika ada (Rp33.333,33 / liter), lewat rupiah(..., desimal: true) dan formatRupiah(..., true); angka uang lain tetap Rp15.000.
- 2026-11-17: Peringatan harga jauh berbeda (di atas 1,5x atau di bawah 0,5x harga beli terakhir) memakai warna kotak peringatan (kuning kalem), bukan merah, karena tidak memblokir penyimpanan.
- 2026-11-17: Teks bantuan "Dalam <satuan>, sesuai satuan resep (bukan berat timbangan)" di bawah Jumlah, supaya pembelian per kg untuk bahan bersatuan ekor atau potong tidak salah catat.
- 2026-11-17: Sebelum menyimpan ada modal ringkasan yang angkanya dihitung server (pratinjau), karena barang masuk tidak bisa diubah setelah disimpan. Enter di kolom isian membuka ringkasan, bukan langsung menyimpan.
- 2026-11-17: Daftar Barang Masuk dikelompokkan per tanggal belanja dengan total harian di judul kelompok (latar --primary-tipis) dan waktu dicatat kecil di sebelahnya, karena satu kali belanja menghasilkan beberapa baris pada tanggal yang sama.
- 2026-11-17: Filter daftar Barang Masuk (bulan, tahun, bahan) langsung berlaku saat diubah, tanpa tombol Saring, sesuai permintaan.
- 2026-11-17: Baris belanja dan daftar barang masuk menjadi kartu bertumpuk di bawah 992px, karena tabel 5 kolom tidak muat di samping sidebar desktop.

- 2026-11-17: Panel "Rekomendasi belanja hari ini" di atas formulir Tambah Barang Masuk, terbuka secara bawaan dan bisa diciutkan (collapse Bootstrap, tulisan tombol Ciutkan/Tampilkan), karena Owner memakainya sebagai daftar belanja sebelum mengisi nota.
- 2026-11-17: Angka di panel rekomendasi memakai format yang sama dengan halaman Prediksi (maksimal 2 desimal), supaya angka Disarankan Beli di kedua halaman persis sama; hanya isian dari tombol Pakai sebagai isian yang dibulatkan ke atas 1 desimal.
- 2026-11-17: Metode (SMA/WMA) tiap bahan ditulis kecil di samping Perkiraan Kebutuhan, karena metode terpilih ditetapkan per bahan dan bisa berbeda antarbahan.
- 2026-11-17: Pakai sebagai isian tidak menimpa baris yang sudah berisi bahan yang sama dan hanya mengganti baris yang masih kosong, supaya isian Owner tidak hilang; fokus pindah ke Total harga baris baru pertama.
- 2026-11-17: Tabel rekomendasi bertumpuk (pasangan label dan nilai) di bawah 576px, karena 4 kolom tidak muat di layar 375px.
- 2026-11-17: Bahan dengan stok 0 diberi lencana "Habis" berwarna merah tua (--danger-gelap, kontras 8,1:1) dan latar baris merah muda yang lebih pekat (#F7D4DD), supaya lebih tegas daripada "Stok menipis" (merah --danger, latar --danger-tipis). Urutan: habis, lalu stok menipis, lalu sisanya menurut nama.
- 2026-11-17: Subjudul bahan baku menjadi "8 bahan baku: 1 habis, 4 perlu segera dibeli."; bagian yang bernilai nol tidak ditulis.
- 2026-11-17: Pencarian bahan baku menyaring baris langsung di browser saat diketik (tanpa tombol Cari dan tanpa memuat ulang), karena semua bahan sudah tampil di satu halaman. Kolom type="search" (Escape mengosongkan), jumlah hasil diumumkan ke pembaca layar lewat role="status".
- 2026-11-17: Harga Jual dan Jumlah per Porsi di formulir menu berupa input teks (inputmode numeric/decimal) tanpa panah: harga diberi titik ribuan saat diketik, jumlah menerima koma desimal, karena input number tidak menerima koma dan panahnya mudah mengubah angka tanpa sengaja.
- 2026-11-17: Di bawah jumlah bahan bersatuan kg/liter tampil terjemahan "= 150 gram" / "= 50 ml", untuk mencegah salah takar (0,15 kg tertulis 1,5).
- 2026-11-17: Kolom Modal per baris ("≈ Rp1.934") dan kotak Ringkasan per porsi (latar #F7F9FB, datar) terhitung langsung; bahan berharga 0 ditulis "Belum ada harga (belum ada barang masuk)" dengan catatan kuning kalem "Ringkasan belum lengkap".
- 2026-11-17: Peringatan rugi memakai alert merah di ringkasan dan modal konfirmasi saat Simpan (Kembali / Tetap Simpan), karena harga jual di bawah modal hampir selalu salah ketik tetapi tetap boleh disimpan.
- 2026-11-17: Menu tidak dijual tampil paling bawah dengan teks abu-abu (--teks-muted) dan lencana "Tidak dijual" (#E9EDF2 / #3D4A5C), bukan disembunyikan, supaya owner tetap bisa mengaktifkannya kembali.
- 2026-11-17: Kolom untung di daftar menu ditulis "Rp2.821 (19%)"; merah jika rugi. Konfirmasi hapus menu memakai modal Bootstrap (sama dengan bahan baku), bukan confirm() bawaan browser.
- 2026-11-17: Daftar menu dan baris komposisi tidak lagi memakai wadah gulir: daftar bertumpuk di bawah 992px, baris komposisi bertumpuk di bawah 576px.
- 2026-11-17: Daftar Menu diseragamkan dengan Bahan Baku: semua menu tanpa pagination, subjudul berisi ringkasan data ("7 menu dijual, 2 di antaranya rugi per porsi."), pencarian langsung di browser tanpa tombol Cari, tombol "Tambah Menu", dan kolom "Kelola".
- 2026-11-17: Daftar Menu dikelompokkan dengan judul kelompok (Menu Utama, Tambahan, Tidak dijual; latar --primary-tipis seperti judul tanggal Barang Masuk); kolom Kategori dihapus karena sudah terwakili judul kelompok. Kelompok kosong tidak ditampilkan, dan judul kelompok ikut tersembunyi saat pencarian tidak menyisakan menu di dalamnya.
- 2026-11-17: Kolom "Jumlah Bahan" diganti "Resep" berisi ringkasan komposisi (3 bahan pertama lalu "+N lainnya"), teks 13px abu-abu, karena jumlah bahan saja tidak membantu memeriksa takaran.
- 2026-11-17: Di daftar Menu, kolom angka tidak dipotong ke baris kedua hanya di layar 1200px ke atas; di 992-1199px dibiarkan membungkus supaya tabel tidak lebih lebar dari kartu.
- 2026-11-17: Formulir menu di layar >= 1200px memakai dua kolom (isian | Ringkasan per porsi 320px). Ringkasan sticky (top 24px) supaya modal dan untung tetap terlihat saat mengubah takaran di bawah; di bawah 1200px ringkasan tetap di bawah tabel komposisi. Kartu formulir menu melebar ke 1040px hanya di layar itu.
- 2026-11-17: Urutan ringkasan: Harga Jual, Modal per Porsi, Untung per Porsi, lalu "Untung dari harga jual" (persen) dengan penjelasan kecil "Dari setiap Rp10.000 penjualan, untungnya sekitar RpX." (X = persen x Rp100), karena persentase saja sulit dibayangkan pemilik warung.
- 2026-11-17: Kotak satuan di samping Jumlah per Porsi selebar tetap 88px (muat "bungkus"), supaya semua kotak input jumlah sama lebar. Judul kolom "Perkiraan Modal" menjelaskan tanda ≈.
- 2026-11-17: Tombol Hapus baris komposisi nonaktif saat tersisa satu baris, dengan title "Menu harus punya minimal satu bahan."
- 2026-11-17: Peringatan takaran tidak wajar (kg/liter >= 1 per porsi) tampil kuning kalem selebar tabel di bawah baris komposisinya, tidak memblokir simpan. Setiap baris komposisi menjadi satu tbody berisi dua tr (isian dan peringatan), supaya teks panjang tidak terjepit di kolom Jumlah 190px.
- 2026-11-17: Jika untung negatif, ringkasan menulis "Rugi per Porsi" dan "Rugi dari harga jual" dengan angka tanpa tanda minus (tetap merah), karena "Untung -Rp7.213" membingungkan bagi pemilik warung.
- 2026-11-17: Catatan kecil "Modal per baris dibulatkan, sehingga jumlahnya bisa selisih Rp1 dari total." di bawah ringkasan, karena modal per baris tampil dibulatkan sedangkan total dijumlah dari angka sebelum dibulatkan.
- 2026-11-17: Modal konfirmasi rugi membuka dengan fokus di tombol Kembali (pilihan aman), sehingga Enter tidak langsung menyimpan.
- 2026-11-17: Di daftar Menu, tombol Hapus hanya tampil untuk menu yang belum pernah terjual; menu yang pernah terjual hanya punya tombol Ubah, dengan catatan di bawah tabel cara berhenti menjualnya. Tombol yang pasti ditolak tidak ditampilkan (aturan "setiap tombol berfungsi").
- 2026-11-17: Kolom Untung per Porsi menulis rugi sebagai "Rugi Rp1.206 (10%)" merah tanpa tanda minus, sama dengan label di formulir menu.
- 2026-11-18: Di Kasir, harga kartu menu tambahan ditulis "+Rp5.000" karena harganya menambah menu utama (contoh Nasi Putih, harga lauk belum termasuk nasi).
- 2026-11-18: Di keranjang dan ringkasan pembayaran, menu utama selalu tampil lebih dulu dan menu tambahan di bawahnya dengan label kecil "Tambahan" (warna lencana Tambahan, kontras 6,13:1), apa pun urutan memilihnya, supaya pesanan terbaca seperti nota.
- 2026-11-18: Biaya Operasional punya formulir "Salin dari <bulan lalu>": satu baris per biaya (kotak centang, nama hanya dibaca, jumlah bisa diubah, teks kecil jumlah bulan sumber), karena biaya bulanan warung hampir selalu sama setiap bulan. Tombolnya tampil di daftar hanya jika bulan berjalan belum memuat semua nama biaya bulan lalu, dan di keadaan kosong satu bulan.
- 2026-11-18: Nama Biaya memakai <datalist> nama yang pernah dicatat supaya penulisan seragam; Jumlah berupa teks dengan awalan Rp dan titik ribuan (sama dengan Harga Jual menu).
- 2026-11-18: Daftar Biaya Operasional tanpa kolom Periode (sudah ada di judul kelompok bulan), penyaring langsung berjalan dengan bawaan tahun berjalan, dan subtotal diberi perbandingan kecil abu-abu "naik/turun RpX dari <bulan>" tanpa warna, karena naik-turunnya biaya belum tentu baik atau buruk.
- 2026-11-18: Konfirmasi hapus biaya menyebut nama, bulan, jumlah, dan bahwa laba bersih bulan itu ikut berubah; form ubah biaya bulan yang sudah lewat menampilkan peringatan yang sama.
- 2026-11-18: Menambah biaya dengan nama yang sudah ada di bulan yang sama tidak ditolak, tetapi membuka modal konfirmasi "... sudah tercatat RpX. Tambahkan RpY sehingga menjadi RpZ?" (Batal / Tambahkan, fokus awal Batal), karena gas dan biaya lain sering dibayar berkali-kali dalam sebulan. Isian formulir tetap terisi supaya Batal bisa langsung memperbaiki nama.
- 2026-11-18: Riwayat Transaksi dan Tutup Buku digabung menjadi satu halaman "Transaksi Harian", karena owner menutup buku sambil melihat transaksi dan total hari itu. Kotak status tutup buku ada tepat di bawah ringkasan: kuning (alert-warning) dengan tombol untuk owner jika belum ditutup, hijau (alert-success) dengan angka yang dibekukan jika sudah ditutup.
- 2026-11-18: Modal konfirmasi tutup buku menampilkan ringkasan seluruh transaksi hari itu (tanpa filter metode) dan peringatan bahwa transaksi tidak bisa ditambahkan; fokus awal Kembali supaya Enter tidak langsung menutup buku.
- 2026-11-18: Pemberitahuan "Belum tutup buku" (khusus owner) hanya menampilkan lima tanggal terbaru sebagai tautan, ditambah "dan N tanggal sebelumnya", supaya tidak memanjang ketika banyak tanggal lama belum ditutup.
- 2026-11-18: Kartu Total laba kotor (khusus owner) memakai col-12 di HP sehingga lima kartu tetap tersusun rapi 2-2-1; di layar lebar lima kartu sama lebar (col-lg).
- 2026-11-18: Sidebar owner dikelompokkan dengan judul kecil kapital DATA dan ANALISIS (warna #9FB0C9, kontras 7,26:1 di latar sidebar), supaya halaman harian (Kasir, Transaksi Harian) terpisah dari halaman data dan analisis.
- 2026-11-18: Laporan dan Laba Rugi digabung menjadi satu halaman Laporan dengan tab Penjualan, Persediaan, Laba Rugi; tab aktif ditulis ke alamat dengan history.replaceState (riwayat browser tidak bertambah, muat ulang dan tombol kembali tetap di tab yang sama). Laba Rugi dihapus dari sidebar.
- 2026-11-18: Penyaring Laporan langsung berjalan saat diubah, dengan teks "Memuat laporan..." (tanpa animasi); fokus keyboard dikembalikan ke penyaring yang diubah setelah halaman dimuat ulang supaya pengguna keyboard bisa melanjutkan.
- 2026-11-18: Baris laba bersih di Laba Rugi berlatar hijau (laba) atau merah muda dengan teks merah tua (rugi, kontras di atas 7:1); kolom pembanding menulis kata "Laba"/"Rugi" jika tandanya berbeda dari label baris dan warnanya mengikuti nilainya sendiri, supaya angka tidak salah dibaca.
- 2026-11-18: Di HP (di bawah 576px) tabel Penjualan dan Persediaan ditumpuk per baris (nama di atas, angka dua kolom dengan label kecil), dan tabel Laba Rugi dengan pembanding menjadi keterangan di atas lalu dua angka di bawahnya, supaya tidak ada geser samping di layar 375px.
- 2026-11-18: Kartu Total Penjualan dan Laba Kotor di tab Penjualan selebar layar di HP (susunan 1-2-1), karena angka jutaan tidak muat di kartu setengah lebar.
- 2026-11-18: Kasir tidak punya Dasbor: menu Dasbor tidak tampil di sidebar kasir, dan nama warung di sidebar menuju halaman awal sesuai peran (kasir ke Kasir, owner ke Dasbor), supaya kasir langsung masuk ke pekerjaan utamanya.
- 2026-11-18: Prediksi menampilkan tabel ringkasan semua bahan di atas; seluruh baris bisa diklik, tetapi nama bahan tetap tautan biasa supaya bisa dibuka dengan Tab dan Enter. Baris yang sedang dilihat ditandai latar aktif dan teks "(sedang dilihat)", bukan warna saja.
- 2026-11-18: "n = 3 hari" ditulis sebagai teks abu-abu biasa, bukan kotak berbingkai, karena kotak membuat nilai tetap tampak bisa diisi.
- 2026-11-18: Rincian hitung per tanggal di Prediksi memakai pop up (modal Bootstrap) dengan tombol tanggal bergaris bawah; rumus SMA dan APE SMA berlatar biru, WMA dan APE WMA berlatar oranye, sama dengan warna kolom variannya di tabel.
- 2026-11-18: Di HP (di bawah 768px) tabel ringkasan dan tabel perbandingan Prediksi ditumpuk per baris seperti tabel Laporan; di layar sentuh tautan dan tombol tanggal setinggi minimal 44px.
- 2026-11-18: Tabel ringkasan Prediksi tampil penuh tanpa gulir di dalam pembungkusnya (overflow-y: hidden); jika lebih lebar dari layar, hanya pembungkus yang bergeser ke samping. Namanya diambil dari judul kartu (aria-labelledby), bukan caption tersembunyi, karena caption itu menambah 1px yang memunculkan gulir.
- 2026-11-18: Barang Masuk: tanggal belanja sebelum hari ini memunculkan kotak peringatan kuning (alert-warning, tidak memblokir) di bawah tanggal dan di modal ringkasan, karena tanggal lampau sah tetapi harga rata-ratanya tidak berlaku mundur. Kotak satuan dibiarkan kosong sampai bahan dipilih, supaya tidak tampak seperti satuan sungguhan.
- 2026-11-18: Ringkasan rekomendasi belanja ditulis sebagai kalimat (bagian angkanya tebal) di bawah tabel, bukan kartu angka, karena hanya satu informasi pendek.
- 2026-11-18: Barang Masuk menampilkan harga per satuan dan harga rata-rata sebagai rupiah bulat (Rp29.412) di form, modal, dan daftar; sen tidak membantu keputusan belanja. Nilai tersimpan tetap presisi penuh.
- 2026-11-18: Daftar Barang Masuk: setiap hari bisa diciutkan lewat tombol tanggal berpanah (hari terbaru terbuka, semua terbuka saat filter bahan); total hari ditulis "Total Rp..." di kolom Total Harga supaya sejajar dengan angka di bawahnya.
- 2026-11-18: Ringkasan bulan di Dasbor menulis rugi sebagai "Rugi Bersih Rp..." merah tanpa tanda minus (label dan angka merah), sama dengan tab Laba Rugi, supaya rugi terbaca dari kata, bukan dari warna saja.
- 2026-11-18: Tabel Bahan Baku Menipis di Dasbor punya kolom Disarankan Beli dan bertumpuk di bawah 576px (pasangan label dan nilai) supaya empat kolom tidak membuat halaman bergeser.
- 2026-11-18: Login: tombol teks "Tampilkan"/"Sembunyikan" (bukan ikon mata saja) di samping kata sandi; pesan gagal masuk berupa kotak merah di atas formulir tanpa menandai kolom tertentu, karena pesannya sengaja tidak menyebut bagian yang salah.
- 2026-11-22: Kolom bahan di Tambah Barang Masuk berupa kolom pencarian (pola ARIA combobox) dengan daftar melayang berbayangan, karena daftar bahan bertambah dan mengetik beberapa huruf lebih cepat daripada menggulir select. Bahan yang sudah dipakai tetap tampil abu-abu dengan teks "sudah di daftar", bukan warna saja; setiap pilihan setinggi 44px.
- 2026-11-22: Tombol "Tambah baris" dihapus; selalu ada satu baris kosong di akhir daftar yang muncul otomatis setelah bahan dipilih, supaya mencatat nota panjang tidak perlu bolak-balik ke tombol.
- 2026-11-22: Istilah "harga rata-rata" di layar diganti "modal per satuan" (Modal lama / Modal baru di ringkasan barang masuk, Modal Baru, Modal per Satuan) supaya mudah dipahami pemilik warung; nama kolom dan variabel tetap. Ringkasan barang masuk kini 6 kolom, jadi di HP tabelnya digeser ke samping di dalam .table-responsive (tidak lagi ditumpuk) dan halaman tidak melebar.
- 2026-11-22: Tambah Biaya Operasional dibagi tiga kartu sesuai cara biaya keluar (daftar periksa bulanan, gas, tak terduga) dengan satu pilihan bulan di atas, karena biaya bulanan cukup dicentang dari daftar bulan lalu sedangkan gas dan biaya tak terduga dicatat setiap kali bayar. Status daftar periksa ditulis dengan kata ("Sudah dicatat"/"Belum"), bukan warna saja. Di HP isian bertumpuk dan tombol selebar baris (44px).
- 2026-11-22: Daftar Biaya Operasional per bulan dibagi tiga kelompok dengan judul kecil (Bulanan, Gas, Tak terduga) dan subtotal masing-masing; tab Laba Rugi memakai pengelompokan yang sama, gas satu baris dengan jumlah tabung.
- 2026-11-22: Biaya Operasional menjadi satu halaman dengan satu formulir: jenis dipilih lewat tiga radio bergaya tombol besar (btn-check Bootstrap, bawaan Gas karena gas dibeli hampir setiap hari), isian berganti sesuai jenis, satu tombol Simpan, daftar bulan itu langsung di bawahnya. Menggantikan tiga kartu di halaman Tambah terpisah. Tanpa JavaScript ketiga kelompok isian tampil dengan judul kecil "Diisi jika memilih ...".
- 2026-11-22: Pengingat "Belum dicatat: ..." memakai kotak alert-warning yang sudah ada, dengan nama sebagai tautan (bukan warna saja) yang memilih biaya bulanan itu di formulir.
