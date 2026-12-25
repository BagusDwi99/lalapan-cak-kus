# DESIGN.md: Arah Tampilan Warung Lalapan Cak Kus

Dokumen ini mencatat nilai tampilan yang **sudah dipakai** di kode. Sumbernya:
`resources/views/partials/gaya.blade.php` (gaya bersama), `resources/views/layouts/app.blade.php`,
dan gaya khusus tiap halaman (blok `<style>` di view masing-masing).
Tampilan **"Biru Laut Lamongan"**, versi akhir 2026-11-24, dikerjakan lima tahap di branch tampilan-baru:
1. warna, huruf, komponen dasar, sidebar; 2. Dashboard; 3. Kasir dan Transaksi Harian;
4. halaman data (Bahan Baku, Menu, Barang Masuk, Biaya Operasional); 5. Prediksi, Laporan, dan perapian akhir.
Keputusan tiap tahap tercatat di bagian 11 (bertanggal 2026-11-23 dan 2026-11-24).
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

## 3. Palet "Biru Laut Lamongan"

Semua warna didefinisikan sebagai variabel CSS di `:root` (gaya.blade.php), kecuali yang disebut lain.
Nama variabel lama dipertahankan, jadi halaman yang memakai `var(--primary)` dan sebagainya ikut berubah.
Alasan: biru laut (pesisir Lamongan) untuk aksi dan navigasi, latar krem pasir supaya kartu putih menonjol
tanpa bayangan, merah bata hanya untuk peringatan.

### Warna dasar

| Variabel | Kode | Dipakai untuk |
|---|---|---|
| `--sidebar-bg` | `#0B3954` | Latar sidebar |
| `--sidebar-text` | `#D3E6F2` | Teks menu sidebar, teks tombol Keluar |
| `--sidebar-active` | `#145A82` | Latar menu sidebar yang sedang dibuka |
| `--subjudul-sidebar` | `#9CC3DC` | Subjudul sidebar, judul kelompok Data/Analisis, teks peran pengguna |
| `--page-bg` | `#F7F5F0` | Latar halaman; latar kotak "Rp" di isian; baris kelompok tabel Laporan |
| `--card-border` | `#E7E3D9` | Garis tepi kartu, modal, garis bawah judul kolom tabel; sumbu grafik |
| `--garis-pemisah` | `#F0EDE5` | Garis antarbaris tabel; garis bantu horizontal grafik |
| `--garis-input` | `#8C857A` | Garis tepi isian, pilihan, kolom cari, kotak "Rp" (3,65:1 di putih, batas komponen WCAG 1.4.11) |
| `--garis-isian` | `#D9D4C8` | Garis atas baris total tabel (2px); garis tombol garis netral (Batal, Kembali) |
| `--latar-segmen` | `#ECE8DF` | Latar lencana netral (Habis, Tidak dijual); latar tombol bersegmen (`.segmen`) |
| `--teks` | `#14212B` | Teks utama |
| `--teks-muted` | `#586470` | Teks keterangan, label kartu, judul kolom tabel |
| `--primary` | `#0E5E8C` | Tombol utama, tautan, teks tombol garis, garis grafik |
| `--primary-gelap` | `#0A4870` | Hover/aktif tombol utama |
| `--primary-tipis` | `#E3F1FA` | Latar tipis: lencana Utama/QRIS, kotak informasi, hover tombol garis |
| `--biru-awan` | `#BFDDF0` | Garis tombol garis biru dan kotak informasi; cincin fokus di sidebar |
| `--batang-grafik` | `#5E93B8` | Batang grafik penjualan Dashboard selain hari ini (3,31:1 di putih, objek grafis WCAG 1.4.11) |
| `--danger` | `#B42318` | Peringatan stok, galat, aksi hapus |
| `--danger-gelap` | `#8F1B12` | Hover tombol merah, teks kotak galat |
| `--danger-tipis` | `#FDEEEC` | Latar kotak galat dan baris tabel stok menipis |
| `--danger-garis` / `--hijau-garis` / `--kuning-garis` | `#F4C7C1` / `#BFDCC8` / `#E8D9A8` | Garis lencana dan kotak status merah, hijau, kuning |
| `--kuning` / `--kuning-tipis` | `#7A5C18` / `#FDF6E3` | Teks dan latar lencana serta kotak status kuning |
| `--hijau` / `--hijau-tipis` | `#1E6B3A` / `#E7F4EC` | Kotak berhasil, lencana Tunai |
| (langsung) | `#F4C7C1` | Garis kotak galat dan tombol hapus |
| (langsung) | `#3A6F94` | Garis tombol Keluar di sidebar |
| (langsung, Bahan Baku) | `#FBE1DD` / `#F8D7D2` | Baris stok habis / saat disorot |
| (langsung, Dashboard) | `#36434F` | Teks lencana "Turun N% dari kemarin" (latar `--latar-segmen`) |
| (langsung, Dashboard) | `#EEF3F6` / `#0A4870` | Lingkaran nomor menu terlaris peringkat 2 sampai 5 (peringkat 1: `--primary` / putih) |
| (langsung, Dashboard) | `#EDE9E0` | Garis bantu horizontal grafik batang penjualan |
| `--bs-emphasis-color` | = `--teks` | Warna teks sel tabel Bootstrap (bawaannya hitam murni) |

### Kotak pesan dan kepala modal

| Jenis | Latar | Garis | Teks |
|---|---|---|---|
| Berhasil (`.alert-success`, `.kepala-aman`) | `#E7F4EC` | `#BFDCC8` | `#1E6B3A` |
| Galat (`.alert-danger`) | `#FDEEEC` | `#F4C7C1` | `#8F1B12` |
| Peringatan (`.alert-warning`, `.kepala-peringatan`) | `#FDF6E3` | `#E8D9A8` | `#7A5C18` |
| Informasi (`.alert-info`) | `#E3F1FA` | `#BFDDF0` | `#0E5E8C` |
| Netral (`.alert-secondary`) | `#F7F5F0` | `#E7E3D9` | `#14212B` |

### Lencana (bentuk pil, 12px, berat 600)

| Lencana | Latar | Teks | Dipakai di |
|---|---|---|---|
| Menu Utama (`.lencana-utama`) | `#E3F1FA` | `#0E5E8C` | Daftar Menu |
| Tambahan (`.lencana-tambahan`) | `#FBF0E6` | `#8A4B10` | Daftar Menu |
| Tunai (`.lencana-tunai`) | `#E7F4EC` | `#1E6B3A` | Riwayat dan detail transaksi |
| QRIS (`.lencana-qris`) | `#E3F1FA` | `#0E5E8C` | Riwayat dan detail transaksi |
| Status hijau (`.lencana-hijau`, garis `#BFDCC8`) | `#E7F4EC` | `#1E6B3A` | "Hari ini belum tutup buku" (Kasir), "Sudah tutup buku" (Transaksi Harian) |
| Status kuning (`.lencana-kuning`, garis `#E8D9A8`) | `#FDF6E3` | `#7A5C18` | "Hari ini sudah ditutup buku" (Kasir), "Belum tutup buku" (Transaksi Harian) |
| Tidak dijual (`.lencana-tidak-dijual`) | `#ECE8DF` | `#3E4A55` | Daftar Menu |
| Tidak terpakai belakangan ini (`.lencana-netral`) | `#ECE8DF` | `#586470` | Kolom "Cukup untuk" di Prediksi (4,95:1) |
| Kurang dari 1 hari (`.lencana-merah`, garis `#F4C7C1`) | `#FDEEEC` | `#8F1B12` | Kolom "Cukup untuk" di Prediksi |
| Dijual / Aman (`.lencana-hijau`) | `#E7F4EC` | `#1E6B3A` | Kolom Status di Menu dan Bahan Baku |
| Menipis (`.lencana-menipis`) | `#B42318` | putih | Kolom Status Bahan Baku |
| Habis (`.lencana-habis`) | `#8F1B12` | putih | Kolom Status Bahan Baku |

### Grafik prediksi (prediksi/index.blade.php)

| Variabel | Kode | Gaya garis |
|---|---|---|
| `--garis-aktual` | `#14212B` | Utuh, titik data bulat, tebal 2,5px |
| `--garis-sma` | `#0E5E8C` | Putus-putus panjang (8, 4), tebal 2,5px |
| `--garis-wma` | `#C2410C` | Titik-titik (2, 4), tebal 2,5px |
| `--sma` / `--sma-bg` / `--sma-bg-lembut` | `#0E5E8C` / `#E3F1FA` / `#F5FAFD` | Kolom tabel dan label "Terpilih" SMA |
| `--wma` / `--wma-bg` / `--wma-bg-lembut` | `#8A4B10` / `#FBF0E6` / `#FEFCF9` | Kolom tabel dan label "Terpilih" WMA |

Grafik Dashboard: batang (Chart.js lokal), hari ini `--primary` dengan label nilai ringkas di atasnya (contoh "1,93 jt"),
hari lain `--batang-grafik`; sudut atas batang 6px; sumbu `#E7E3D9`, garis bantu `#EDE9E0`; tanpa animasi.
Kepala kartu menulis tanggal tertinggi singkat, contoh "Tertinggi Rp57.000 (21 Nov)"; aria-label tetap tanggal lengkap.

### Kontras (dihitung dari kode warna di atas, rumus WCAG 2.1)

| Pasangan | Rasio |
|---|---|
| `--teks` di putih / di `--page-bg` | 16,38:1 / 15,03:1 |
| `--teks-muted` di putih / di `--page-bg` | 6,05:1 / 5,55:1 |
| Putih (nama warung) / `--sidebar-text` / `--subjudul-sidebar` di `--sidebar-bg` | 12,16:1 / 9,48:1 / 6,51:1 |
| Putih di `--sidebar-active` (menu aktif) | 7,46:1 |
| Putih di `--primary` / di `--primary-gelap` | 7,00:1 / 9,66:1 |
| `--primary` di putih (tautan, tombol garis) | 7,00:1 |
| `--primary-gelap` di `--primary-tipis` (hover tombol garis) | 8,39:1 |
| `--danger` di putih / putih di `--danger` | 6,57:1 / 6,57:1 |
| Kotak berhasil (lencana Tunai) / galat / peringatan / informasi (lencana Utama, QRIS) | 5,76:1 / 7,98:1 / 5,77:1 / 6,08:1 |
| Lencana Tambahan / Tidak dijual / Habis (`--teks-muted` di `--latar-segmen`) | 6,05:1 / 7,42:1 / 4,95:1 |
| Baris stok menipis: `--teks` / `--teks-muted` / angka `--danger` di `--danger-tipis` | 14,52:1 / 5,36:1 / 5,83:1 |
| Baris stok habis: `--teks` / `--teks-muted` / angka `--danger` di `#FBE1DD` (disorot `#F8D7D2`) | 13,19:1 / 4,87:1 / 5,30:1 (12,20 / 4,51 / 4,90) |
| Garis grafik aktual / SMA / WMA di putih | 16,38:1 / 7,00:1 / 5,18:1 |
| Cincin fokus `--biru-awan` di `--sidebar-bg` | 8,58:1 |
| Garis isian `--garis-input` di putih / di `--page-bg` (batas komponen, minimal 3:1) | 3,65:1 / 3,35:1 |
| Dashboard: lencana naik (`--hijau` di `--hijau-tipis`) / lencana turun (`#36434F` di `--latar-segmen`) | 5,76:1 / 8,29:1 |
| Dashboard: nomor peringkat 1 (putih di `--primary`) / peringkat 2-5 (`#0A4870` di `#EEF3F6`) | 7,00:1 / 8,64:1 |
| Dashboard: lencana Rugi (`#7A5C18` di `#FDF6E3`) / angka laba bersih `--hijau` di putih | 5,77:1 / 6,52:1 |
| Dashboard: batang hari ini `--primary` di putih / batang lain `--batang-grafik` di putih | 7,00:1 / 3,31:1 |
| Tombol bersegmen: tidak aktif `--teks` di `--latar-segmen` / aktif `--primary` di putih | 13,40:1 / 7,00:1 |
| Kasir: sisa porsi `--teks-muted` di putih / hampir habis `--danger` di putih / lingkaran jumlah putih di `--primary` | 6,05:1 / 6,57:1 / 7,00:1 |
| Kasir: Tunai/QRIS terpilih `--primary` di `--primary-tipis` / tidak terpilih `--teks` di `--latar-segmen` | 6,08:1 / 13,40:1 |
| Kasir: kembalian `--teks` di `--page-bg` / uang kurang `--danger` di `--page-bg` | 15,03:1 / 6,03:1 |
| Lencana status hijau / kuning | 5,76:1 / 5,77:1 |
| Laporan: tab aktif `--primary` di `--page-bg` (teks dan garis bawah 3px) / tab lain `--teks-muted` di `--page-bg` | 6,43:1 / 5,55:1 |
| Laporan: laba bersih `--hijau` di `--hijau-tipis` / rugi `--teks` di `--page-bg` / lencana Untung (`--hijau` di `--hijau-tipis`) | 5,76:1 / 15,03:1 / 5,76:1 |
| Prediksi: kotak MAPE terpilih `--teks` / `--teks-muted` di `--primary-tipis` / lencana Terpilih putih di `--primary` | 14,22:1 / 5,25:1 / 7,00:1 |
| Prediksi: lencana metode `--primary` di `--primary-tipis` / lencana Belum perlu `--hijau` di `--hijau-tipis` | 6,08:1 / 5,76:1 |
| Prediksi: kotak dan lencana status merah / kuning / hijau; keterangan `--teks` di ketiga latar | 7,98:1 / 5,77:1 / 5,76:1; 14,52:1 / 15,18:1 / 14,47:1 |
| Prediksi: baris harus dibeli (`#FEF7F6`): `--teks` / tautan `--primary` / `--teks-muted` | 15,48:1 / 6,62:1 / 5,72:1 |
| Bahan Baku: lencana Menipis (putih di `--danger`) / Habis (putih di `--danger-gelap`) / angka stok menipis `--danger` di putih | 6,57:1 / 9,00:1 / 6,57:1 |
| Menu: untung negatif `--danger` di putih / pita di bawah modal (kotak galat) | 6,57:1 / 7,98:1 |
| Kartu jenis biaya terpilih: `--teks` / `--teks-muted` di `--primary-tipis`; kartu lain `--teks-muted` di putih; garis putus-putus `--garis-input` | 14,22:1 / 5,25:1; 6,05:1; 3,65:1 |
| Isian terkunci `--teks` di `--page-bg` / pembanding total biaya `--teks-muted` di `--page-bg` | 15,03:1 / 5,55:1 |
| Cari bahan: stok `--teks-muted` di putih / di pilihan disorot `--primary-tipis` | 6,05:1 / 5,25:1 |
| Menu, panel Ubah juga: judul `--teks` di `--primary-tipis` / baris nonaktif `--teks` di `--latar-segmen` / "Sudah memakai ... diganti" `#7A5C18` di putih / tautan Lihat pilihannya `--primary` di `--primary-tipis` | 14,22:1 / 13,40:1 / 6,23:1 / 6,08:1 |

Semua pasangan teks di atas memenuhi WCAG AA (4,5:1). Garis isian memenuhi 3:1 (WCAG 1.4.11) sejak tahap 2.
Catatan: garis tombol garis biru (`#BFDDF0`, 1,42:1) di putih di bawah 3:1, tetapi tombol terbaca dari teksnya;
batang grafik selain hari ini memakai `--batang-grafik` (3,31:1) sejak tahap 3, jadi memenuhi 3:1 untuk objek grafis.

## 4. Aturan aksen

- **Warna utama (`--primary`, tombol penuh) hanya untuk SATU aksi utama per layar.**
  Contoh: "Bayar" di Kasir, "Tutup Buku" di panel Transaksi Harian (hanya jika tanggal itu dapat ditutup).
- **Merah (`--danger`) hanya untuk:** peringatan stok, galat, dan aksi hapus.
- Tombol garis (`.btn-outline-primary`, `.btn-saring`) dan tombol hapus garis boleh muncul berkali-kali;
  aturan satu per layar berlaku untuk tombol penuh `--primary`.

## 5. Tipografi

- Huruf: **Plus Jakarta Sans**, disimpan lokal di `public/vendor/fonts` (berat 400, 500, 600, 700, 800; subset latin;
  lisensi OFL di `LICENSE-PlusJakartaSans.txt`). Cadangan: `system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif`.
  File huruf Inter (dipakai sebelum tampilan ini) sudah dihapus dari folder itu di tahap 5.
- Alasan: huruf karya desainer Indonesia, lebih hangat dari Inter, angka tetap jelas; berat 800 untuk judul dan angka uang.
- `font-variant-numeric: tabular-nums` di `body`: semua digit sama lebar, supaya angka di tabel sejajar.

| Peran | Ukuran / berat | Kelas |
|---|---|---|
| Teks dasar | 14px / 400 | `body` (`--bs-body-font-size`) |
| Judul halaman | 26px / 800, jarak huruf -0,02em (24px di HP) | `main h1.h3` |
| Judul kartu | 15px / 700 | `.card-header` |
| Keterangan di bawah judul | 14px, `--teks-muted` | `.subjudul` |
| Label kartu | 13px / 600, huruf biasa (bukan kapital), `--teks-muted` | `.label-kartu` |
| Judul kolom tabel | 12px / 700, huruf biasa, `--teks-muted`, latar putih | `.table > thead th` |
| Angka uang di kartu ringkasan | 30px / 800 | `.angka-besar` |
| Angka kartu prediksi | 34px / 700 | `.angka-prediksi` |
| Angka kembalian (pop up Transaksi Berhasil) | 44px / 700 | `.angka-kembalian` |
| Nama warung di sidebar | 17px / 800 | `.sidebar-nama` |
| Menu sidebar / menu aktif | 14px / 500, aktif 700 | `.sidebar .nav-link` |
| Judul kelompok sidebar (Data, Analisis) | 12px / 700, huruf biasa | `.sidebar-kelompok` |
| Lencana | 12px / 600 | `.badge` |
| Nama menu di kartu kasir | 15px / 600 | `.kartu-menu-nama` |

## 6. Motif identitas

**Angka uang (total, kembalian) selalu menjadi elemen paling besar dan tebal di layarnya**, sebagai titik fokus.
Contoh yang sudah ada: Total di panel Pesanan dan pop up Cara Pembayaran (`.angka-besar`, 30px),
Kembalian di pop up Transaksi Berhasil (`.angka-kembalian`, 44px).

## 7. Radius, bayangan, dan jarak

### Radius

| Elemen | Radius |
|---|---|
| Kartu (`.card`), modal (`.modal-content`) | 14px |
| Tombol, isian, pilihan, kotak pesan, menu sidebar (`--bs-border-radius`) | 10px |
| Tombol kecil (`.btn-sm`, Ubah/Hapus di tabel) | 8px |
| Kartu menu kasir, tombol "Tambah" di kartu menu, kotak prediksi | nilai di halaman masing-masing (ditinjau di tahap berikutnya) |
| Lencana, label "Habis", label "Terpilih" | 999px (pil) |

### Komponen dasar

- Tombol utama `.btn-primary`: latar `--primary`, teks putih, berat 600, tinggi minimal 44px; hover `--primary-gelap`.
- Tombol garis `.btn-outline-primary` / `.btn-saring`: latar putih, garis `--biru-awan`, teks `--primary`;
  hover latar `--primary-tipis`. Pilihan bergaya tombol (`.btn-check`) yang terpilih: latar `--primary`, teks putih.
- Tombol garis netral `.btn-outline-secondary` (Batal, Kembali): latar putih, garis `--garis-isian`, teks `--teks`.
- Tombol hapus `.btn-outline-danger`: latar putih, garis `#F4C7C1`, teks `--danger`.
- Isian dan pilihan: tinggi minimal 44px, garis `--garis-input`; fokus garis `--primary` + cincin `rgba(14, 94, 140, .25)`.
- Tabel: judul kolom latar putih dengan garis bawah `--card-border`; garis antarbaris `--garis-pemisah`.
- Tombol bersegmen `.segmen` + `.segmen-pilihan` (penyaring "Semua | ..."): latar `--latar-segmen`, pilihan aktif latar putih,
  teks `--primary`, garis `--card-border`. Tombol asli dengan `aria-pressed` (penyaring di halaman) atau tautan dengan
  `aria-current` (penyaring lewat alamat). Tinggi 38px di dalam bingkai 44px; 44px dan selebar layar di HP.

### Bayangan

- Kartu: `box-shadow: none` (datar, hanya garis tepi 1px `--card-border`).
- Modal dan daftar melayang (pencarian bahan di Tambah Barang Masuk): bayangan, karena elemen melayang.
- Cincin fokus: `0 0 0 .2rem rgba(14, 94, 140, .25)` untuk isian dan tautan halaman; di sidebar garis
  `2px solid --biru-awan` (offset 2px) supaya terlihat di latar gelap.
- Garis tebal tambahan (bukan bayangan elevasi): `inset 0 0 0 1px` warna `--danger` pada kartu menu menipis,
  dan warna `--primary` pada tombol metode bayar terpilih.

### Jarak

| Elemen | Nilai |
|---|---|
| Lebar sidebar | 240px, padding 20px 14px |
| Padding isi halaman (`.isi-halaman`) | 24px 28px |
| Jarak antarbagian (`.jarak-bagian`, `.g-bagian`) | 20px |
| Padding kartu | 18px 20px; kepala kartu 14px 20px |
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

- Ikon garis sederhana (SVG sebaris, garis `currentColor`, 18px, `aria-hidden="true"`) hanya di tiga menu teratas
  sidebar: Dashboard (empat kotak), Kasir (mesin kasir), Transaksi Harian (daftar bergaris). Selalu bersama teks menu.
  Menu dalam kelompok Data dan Analisis tanpa ikon, menjorok sejajar teks menu berikon.
- Tong sampah (SVG di `<template id="ikon-hapus">`, Kasir dan Tambah Barang Masuk), selalu disertai teks "Hapus".
- Tidak ada pustaka ikon dan tidak ada emoji.

## 10. Selisih antara aturan dan kode saat ini

Dicatat apa adanya. Baris yang belum bertanda "Sudah sesuai" belum diperbaiki di kode.

| Aturan | Keadaan kode sekarang |
|---|---|
| Rupiah `Rp15.000` | **Sudah sesuai** (2026-11-16): semua halaman memakai `rupiah()` (app/helpers.php) dan `formatRupiah()` (public/js/format.js). |
| Tanpa tanda pisah panjang (—) di teks antarmuka | **Sudah sesuai** (2026-11-16): tidak ada lagi di resources/views maupun app. |
| Kartu datar tanpa bayangan | Kartu menu menipis dan tombol metode terpilih memakai `box-shadow: inset 1px` sebagai garis tebal. |
| Animasi hanya bawaan Bootstrap | Transisi .15s pada kartu menu kasir ditulis sendiri. |
| Target sentuh minimal 44px | **Sudah sesuai** (2026-11-24): semua halaman owner dan kasir diukur di lebar 390px dengan peramban, tidak ada tombol, isian, tab, atau tautan halaman yang lebih pendek dari 44px, dan tidak ada geser ke samping. Di layar lebar tombol `btn-sm` (Ubah, Hapus, Rincian) tetap lebih kecil. |
| Warna utama untuk satu aksi per layar | **Sudah sesuai**: aturan berlaku untuk tombol penuh `--primary` (bagian 4); tombol garis boleh berulang. Tiap halaman punya paling banyak satu tombol penuh di luar pop up. |
| Keadaan memuat | Sebagian: penanda teks "Memuat laporan...", "Memuat rincian ...", "Memeriksa...", "Menyimpan...", "Menutup..." di Laporan, Prediksi, Tambah Barang Masuk, Kasir, dan Transaksi Harian. Halaman lain dirender penuh di server, tanpa keadaan memuat terpisah. |
| Grafik tanpa animasi | **Sudah sesuai** (2026-11-24): grafik Dashboard dan Prediksi memakai `animation: false`. |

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
- 2026-11-23: Tampilan "Biru Laut Lamongan" tahap 1: palet biru laut dan krem pasir menggantikan biru tua dan abu-abu, huruf Plus Jakarta Sans lokal (400 sampai 800) menggantikan Inter, supaya terasa lebih hangat dan lokal tanpa mengorbankan keterbacaan angka. Nama variabel warna lama dipertahankan supaya semua halaman ikut berubah.
- 2026-11-23: Label kartu dan judul kolom tabel tidak lagi huruf kapital (13px dan 12px tebal), karena huruf biasa lebih mudah dibaca pengguna awam; judul kolom berlatar putih supaya tabel terasa ringan di atas latar krem.
- 2026-11-23: Sidebar: ikon garis hanya di tiga menu harian teratas (Dashboard, Kasir, Transaksi Harian) sebagai penanda cepat, menu kelompok tanpa ikon dan menjorok sejajar teksnya; menu aktif berlatar biru, teks putih tebal, tinggi 42px. "Dasbor" ditulis "Dashboard" (alamat /dasbor tetap).
- 2026-11-23: Tombol garis biru bergaris biru awan (bukan garis biru penuh) dan tombol hapus bergaris merah muda, supaya tombol sekunder yang muncul berkali-kali di tabel tidak bersaing dengan satu tombol utama.
- 2026-11-23: Garis tepi isian, pilihan, dan kolom cari diganti `#8C857A` (variabel baru `--garis-input`, 3,65:1 di putih) supaya batas kolom isian memenuhi WCAG 1.4.11; garis kartu, garis pemisah, dan garis tombol biru muda tidak berubah. `--garis-isian` (#D9D4C8) tetap untuk garis total dan tombol netral supaya halaman lain tidak tersentuh.
- 2026-11-23: Dashboard tahap 2: tiga kartu ringkasan (kartu laba kotor hari ini dihapus karena laba harian sudah ada di Transaksi Harian dan ringkasan bulan). Penjualan hari ini diberi pembanding dengan kemarin; "turun" memakai lencana netral, bukan merah, karena merah hanya untuk stok, galat, dan hapus.
- 2026-11-23: Grafik penjualan 14 hari menjadi batang: hari ini biru tua dengan label nilai, hari lain biru awan, supaya hari berjalan langsung terlihat; animasi Chart.js dimatikan sesuai aturan gerak (hanya transisi bawaan Bootstrap).
- 2026-11-23: Menu terlaris berupa daftar bernomor lingkaran (peringkat 1 biru penuh) dengan porsi di kanan, tanpa kolom rupiah, karena yang ingin dilihat pemilik adalah menu yang paling laku.
- 2026-11-23: Di ringkasan bulan Dashboard, laba bersih berwarna hijau; rugi memakai warna teks biasa dengan tanda minus dan lencana kuning "Rugi" (bukan merah). Tab Laba Rugi di Laporan tetap "Rugi Bersih" tanpa minus.
- 2026-11-23: Bahan baku menipis di Dashboard diberi bilah tipis "Sisa terhadap minimum" (stok / minimum, maksimal 100%) dengan angka persen di sebelahnya, supaya bahan yang paling mendesak langsung terlihat; "Tidak perlu" memakai lencana hijau.
- 2026-11-23: Batang grafik Dashboard selain hari ini diganti `#5E93B8` (`--batang-grafik`, 3,31:1) dari `#BFDDF0` (1,42:1) supaya memenuhi 3:1 untuk objek grafis; batang hari ini tetap `--primary` dengan label nilai.
- 2026-11-23: Label ringkasan bulan Dashboard huruf kecil dan tidak pindah baris; baris kedua Dashboard baru dibagi 1/3 + 2/3 mulai 1200px dan lencana "Rugi" diletakkan di atas angka, karena di 992-1199px tabel melebar keluar kartu.
- 2026-11-23: Kasir tahap 3: lencana status tutup buku di kepala (hijau belum, kuning sudah); penyaring kategori bersegmen "Semua | Menu Utama | Tambahan" di samping kolom cari, supaya menu tambahan cepat ditemukan tanpa menggulir.
- 2026-11-23: Sisa porsi selalu tampil di kartu menu (redup jika lebih dari 5, merah tebal "hampir habis" beserta bahan pembatas jika 1 sampai 5, "Habis" jika 0), supaya kasir tahu stok sebelum menjual; teks tanpa tanda ± karena angka sudah dibulatkan ke bawah.
- 2026-11-23: Kartu yang sudah dipilih bergaris `--primary` tebal dengan lingkaran jumlah porsi di pojok kanan atas; jika kartu juga hampir habis, garis merah yang menang karena peringatan stok lebih penting.
- 2026-11-23: Tombol utama panel pesanan bernama "Bayar" (48px, lebar penuh). Tombol − pada jumlah 1 menghapus menu dari pesanan sehingga tombol Hapus per baris tidak diperlukan lagi; tanda − dan + berupa ikon garis karena huruf font duduk terlalu rendah.
- 2026-11-23: Tombol nominal 50.000 dan 100.000 kini MENGGANTI isi Uang Diterima dan hanya muncul jika nominalnya cukup untuk total; rincian "100.000 + 100.000" dan tombol Ulang dihapus karena tidak lagi bermakna.
- 2026-11-23: Transaksi Harian: panel Tutup Buku khusus owner di samping tabel (di atas tabel pada layar sempit) dengan tombol utama satu-satunya; "Transaksi Baru" menjadi tombol garis. Tabel tanpa kolom nomor (nomor transaksi tetap di nama tombol Rincian untuk pembaca layar dan di judul rincian), dengan baris total dari semua transaksi yang cocok dengan filter.
- 2026-11-23: Rincian transaksi menjadi satu kartu: tanggal, waktu, metode di atas; tabel menu; total, uang diterima, kembalian di bawah. Baris bawah tabel bernama "Jumlah" supaya tidak ada dua "Total".
- 2026-11-23: Kasir di layar sempit diberi bilah Bayar tetap di bawah (putih, garis atas `--card-border`, bayangan tipis ke atas karena melayang) supaya total dan Bayar selalu terlihat walaupun panel pesanan ada di bawah daftar menu; halaman diberi ruang bawah 96px agar bilah tidak menutupi panel.
- 2026-11-23: Bahan Baku: status stok pindah dari lencana di samping nama ke kolom Status (Aman hijau, Menipis merah, Habis merah tua), dengan dua kartu ringkasan kecil (jumlah bahan, stok menipis beserta namanya); latar baris merah tetap supaya bahan mendesak tetap menonjol saat digulir.
- 2026-11-23: Isian yang tidak bisa diubah (satuan terkunci, stok, modal per satuan) tampil sebagai kotak 44px berlatar `--page-bg`, sejajar dengan isian lain tetapi jelas bukan tempat mengetik.
- 2026-11-23: Menu: daftar datar dengan kolom Kategori dan Status (pengelompokan dengan baris judul dihapus karena sudah terwakili lencana); resep pindah ke bawah nama. Pita merah merangkum menu yang dijual di bawah modal supaya terlihat tanpa membaca seluruh tabel.
- 2026-11-23: Formulir menu dua kolom (Data menu dan Komposisi di kiri, Ringkasan per porsi menempel di kanan dengan tombol Simpan); untung 26px/800 sebagai titik fokus. Pop up "Tetap Simpan" untuk menu rugi dihapus: peringatan merah di ringkasan sudah cukup dan tidak menghalangi.
- 2026-11-23: Tambah Barang Masuk: satu kolom cari bahan di atas nota menggantikan kolom cari di setiap baris; bahan yang dipilih menjadi baris nota dengan nama dan satuan sebagai label tetap, sehingga satuan tidak salah baca. Rekomendasi pindah ke kartu kanan dengan tombol Pakai per bahan (di HP di atas nota).
- 2026-11-23: Daftar Barang Masuk tetap dikelompokkan per tanggal yang bisa diciutkan (keputusan sebelumnya), jadi tanggal ada di baris judul kelompok, bukan kolom sendiri; total per bahan ditebalkan.
- 2026-11-23: Biaya Operasional: jenis biaya memakai tiga tombol asli 48px dengan aria-pressed dalam bingkai bersegmen (gaya sama dengan Tunai/QRIS di Kasir); radio lama tetap di dalam noscript supaya formulir bisa dikirim tanpa JavaScript. Daftar menjadi kelompok berjudul dengan subtotal di kanan dan kotak total bulan berlatar `--page-bg`.
- 2026-11-24: Prediksi tahap 5: subjudul berisi rentang jendela dengan tanggal singkat ("8 Okt sampai 21 Nov 2026") supaya data yang dipakai langsung terbaca; tabel kebutuhan memakai lencana hijau "Tidak perlu" dan kolom MAPE pindah ke rincian.
- 2026-11-24: Rincian per bahan menjadi satu kartu dengan pilih bahan dan Hitung Prediksi (satu-satunya tombol utama), tiga kartu kecil, grafik dengan legenda di bawah, dan dua kotak MAPE di samping; kotak terpilih bergaris `--primary` tebal berlatar `--primary-tipis` supaya pemenang terlihat tanpa membaca tabel.
- 2026-11-24: Kategori akurasi hanya ditulis di kotak MAPE terpilih dan kalimat kesimpulan, karena PrediksiService menghitung kategori untuk metode terpilih saja (rumus tidak dipindah ke Blade). Aturan seri (MAPE sama, dipilih SMA) ditulis di bawah kotak MAPE.
- 2026-11-24: "Data belum mencukupi" di rincian memakai kotak informasi biru, karena keadaan ini wajar (belum cukup hari penjualan), bukan kesalahan.
- 2026-11-24: Laporan: tab bergaris bawah (aktif `--primary` dengan garis 3px) menggantikan tab berbingkai Bootstrap; tombol Cetak menjadi tombol garis karena bukan aksi utama.
- 2026-11-24: Tab Penjualan: tiga kartu (total penjualan, total laba kotor, porsi terjual); tunai dan QRIS tetap ditulis kecil di kartu total penjualan supaya informasinya tidak hilang.
- 2026-11-24: Tab Laba Rugi: tiga kartu dan laporan bertingkat selebar 680px; pengurang ditulis dengan tanda minus; laba bersih hijau, rugi memakai warna teks biasa dengan minus dan lencana kuning "Rugi" (sama dengan Dashboard), menggantikan "Rugi Bersih" merah tanpa minus.
- 2026-11-24: Cetak: sidebar, tombol, tab, dan penyaring disembunyikan; semua teks hitam di latar putih (lencana diberi garis hitam) supaya hemat tinta dan tetap terbaca di printer hitam putih.
- 2026-11-24: Perapian akhir: kelas warna teks Bootstrap (`text-body-secondary`, `text-muted`, `text-danger`) dipetakan ke `--teks-muted` dan `--danger`; lencana Menipis, Habis, dan Rugi pindah ke gaya bersama; label dan judul kolom yang masih berhuruf kapital tiap kata disamakan; laba kotor negatif di Transaksi Harian tidak lagi merah; file huruf Inter dihapus.
- 2026-11-24: Angka uang tidak pernah terpotong baris (white-space: nowrap di gaya bersama untuk angka kartu dan sel tabel rata kanan); di bawah 576px angka besar memakai clamp(22px, 6vw, 30px) dan kartu ringkasan satu kolom. Supaya tidak keluar kartu: kartu Laporan dan Prediksi sejajar mulai 992px, kartu Transaksi Harian mulai 1200px, tabel Laporan bertumpuk di bawah 992px, tabel rincian transaksi bertumpuk di HP, sel ringkasan bulan Dashboard dirapatkan. Diukur di 390, 768, 992, 1200, dan 1366px.
- 2026-12-16: Jumlah "perlu dibeli" dan isian tombol Pakai dibulatkan ke atas ke bilangan bulat untuk semua satuan (sebelumnya kg dan liter satu angka desimal), supaya saran belanja langsung berupa jumlah yang dibeli di pasar; teks penjelasan di Prediksi dan Tambah Barang Masuk ikut diubah.
- 2026-12-17: Tambah Menu: "Salin resep dari menu yang sudah ada" berupa select biasa di atas tabel komposisi; jika tabel sudah berisi, konfirmasi memakai kotak kuning (alert-warning) dengan tombol Ya, ganti dan Batal di halaman, bukan confirm(), supaya bisa dibaca dan dipakai dengan keyboard. Hasil salin diberi kotak biru (alert-info) role=status.
- 2026-12-17: Ubah Menu: panel "Ubah juga di menu lain?" di bawah kartu Komposisi, bergaris `--biru-awan` dan berkepala `--primary-tipis` seperti kotak informasi, karena sifatnya tawaran, bukan peringatan. Setiap menu satu <label> minimal 44px yang membungkus kotak centang (seluruh baris bisa diklik); semua kotak kosong saat panel muncul supaya tidak ada menu lain yang berubah tanpa dipilih. Menu yang tidak bisa ikut berlatar `--latar-segmen` dengan alasan tertulis, bukan warna saja. Takaran kg dan liter ditulis gram dan ml supaya mudah dibandingkan.
- 2026-12-17: Tombol Simpan menjadi "Simpan N menu" dengan daftar "Yang akan disimpan" di bawahnya jika ada menu lain dicentang, supaya jumlah menu yang berubah terlihat sebelum menekan tombol.
- 2026-12-19: Jenis biaya dipilih lewat empat kartu berisi radio asli dengan contoh isinya (menggantikan tiga tombol bersegmen), supaya pemilik langsung tahu belanjaannya masuk jenis mana. Tidak ada jenis terpilih di awal, supaya biaya tidak tercatat sebagai Gas karena lupa memilih; sebelum memilih tampil kotak bergaris putus-putus. Isian per jenis ditampilkan lewat CSS `:has`, jadi `noscript` tidak diperlukan.
- 2026-12-19: Tombol simpan biaya menyebut jenisnya ("Simpan bumbu dan pelengkap") sebagai pemeriksaan terakhir sebelum menyimpan; nama bumbu yang pernah dicatat menjadi tombol garis kecil tepat di bawah kolomnya karena belanja bumbu berulang hampir setiap hari.
- 2026-12-19: Bulan sesudah bulan berjalan tidak ada di pilihan bulan Biaya Operasional, menggantikan kalimat yang menjelaskan mengapa tidak bisa dipilih.
- 2026-12-19: Prediksi: tiga kotak jumlah bahan (merah, kuning, hijau) di atas tabel menjawab "apa yang harus dibeli hari ini" sebelum angka rinci; setiap kotak dan lencana selalu bertulisan, jadi tidak bergantung pada warna. Latar baris yang harus dibeli memakai setengah `--danger-tipis` supaya lencana merah di atasnya tetap terlihat.
- 2026-12-19: Tabel Prediksi diurutkan dari bahan yang paling cepat habis, bukan dari jumlah beli terbanyak, karena jumlah dengan satuan berbeda (kg dan potong) tidak bisa dibandingkan. "Tidak perlu" menjadi "Belum perlu" karena bahan itu tetap akan dibeli nanti.
- 2026-12-19: Peringatan di tab Laba Rugi hanya melihat biaya bulanan, karena bumbu dicatat hampir setiap hari sehingga peringatan lama selalu hilang di awal bulan walaupun listrik dan gaji belum dicatat.
- 2026-12-20: Bahan dengan prediksi 0 memakai lencana abu-abu netral dan tidak masuk kotak "Aman", karena stoknya bisa saja habis; jumlahnya ditulis sebagai baris kecil di bawah kotak.
- 2026-12-22: Hari usaha: Kasir dan Transaksi Harian menulis tanggal hari usaha (format panjang yang sama dengan Dashboard), dan antara tengah malam dan pukul 03.00 ada catatan kecil 13px `--teks-muted` di bawah keterangan (`.catatan-kepala`, prop `catatan` di x-kepala-halaman; pasangan warna sama dengan `.subjudul`, 5,55:1 di `--page-bg`), supaya kasir tidak bingung tanggal di layar masih kemarin. Jam transaksi dan jam tutup buku yang dicatat lewat tengah malam ditulis dengan tanggal kalendernya ("11/12 00:30", "Sudah tutup buku 11/12 01:00"), format jam tetap titik dua seperti kolom Waktu lainnya.
