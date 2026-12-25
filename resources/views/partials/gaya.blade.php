{{--
    Gaya tampilan aplikasi "Biru Laut Lamongan": huruf Plus Jakarta Sans lokal, palet warna,
    dan penyesuaian komponen Bootstrap. Dipakai bersama oleh layouts/app.blade.php dan halaman login,
    supaya tampilannya seragam. Harus dimuat SETELAH bootstrap.min.css supaya bisa menimpa warnanya.
    Alasan setiap keputusan tampilan dicatat di DESIGN.md.
--}}
    <style>
        /* ---------- Huruf Plus Jakarta Sans, disimpan lokal di public/vendor/fonts (lisensi OFL) ---------- */
        @font-face { font-family: 'Plus Jakarta Sans'; font-style: normal; font-weight: 400; font-display: swap;
            src: url('{{ asset('vendor/fonts/plus-jakarta-sans-latin-400-normal.woff2') }}') format('woff2'); }
        @font-face { font-family: 'Plus Jakarta Sans'; font-style: normal; font-weight: 500; font-display: swap;
            src: url('{{ asset('vendor/fonts/plus-jakarta-sans-latin-500-normal.woff2') }}') format('woff2'); }
        @font-face { font-family: 'Plus Jakarta Sans'; font-style: normal; font-weight: 600; font-display: swap;
            src: url('{{ asset('vendor/fonts/plus-jakarta-sans-latin-600-normal.woff2') }}') format('woff2'); }
        @font-face { font-family: 'Plus Jakarta Sans'; font-style: normal; font-weight: 700; font-display: swap;
            src: url('{{ asset('vendor/fonts/plus-jakarta-sans-latin-700-normal.woff2') }}') format('woff2'); }
        @font-face { font-family: 'Plus Jakarta Sans'; font-style: normal; font-weight: 800; font-display: swap;
            src: url('{{ asset('vendor/fonts/plus-jakarta-sans-latin-800-normal.woff2') }}') format('woff2'); }

        /* ---------- Palet warna "Biru Laut Lamongan" ----------
           Nama variabel lama dipertahankan supaya semua halaman ikut berubah tanpa disentuh satu per satu. */
        :root {
            --sidebar-bg: #0B3954;
            --sidebar-text: #D3E6F2;
            --sidebar-active: #145A82;
            --subjudul-sidebar: #9CC3DC;
            --page-bg: #F7F5F0;          /* latar halaman: krem pasir, kartu putih di atasnya */
            --card-border: #E7E3D9;
            --garis-pemisah: #F0EDE5;    /* garis antarbaris tabel */
            --garis-isian: #D9D4C8;      /* garis atas baris total tabel dan tombol garis netral */
            --garis-input: #8C857A;      /* garis tepi isian, pilihan, dan kolom cari: 3,65:1 di putih (WCAG 1.4.11) */
            --latar-segmen: #ECE8DF;     /* latar lencana netral dan bagian yang diredupkan */
            --teks: #14212B;
            --teks-muted: #586470;
            --primary: #0E5E8C;
            --biru-awan: #BFDDF0;        /* garis tombol garis biru dan kotak informasi */
            --batang-grafik: #5E93B8;    /* batang grafik selain hari ini (3,31:1 di putih, objek grafis WCAG 1.4.11) */
            --danger: #B42318;
            --hijau: #1E6B3A;
            --hijau-tipis: #E7F4EC;

            /* Turunan untuk keadaan hover/aktif dan latar tipis */
            --primary-gelap: #0A4870;
            --primary-tipis: #E3F1FA;
            --danger-gelap: #8F1B12;
            --danger-tipis: #FDEEEC;
            --danger-garis: #F4C7C1;     /* garis kotak dan lencana merah muda */
            --hijau-garis: #BFDCC8;      /* garis lencana dan kotak hijau */
            --kuning: #7A5C18;           /* teks lencana dan kotak kuning */
            --kuning-tipis: #FDF6E3;
            --kuning-garis: #E8D9A8;

            /* Variabel Bootstrap diarahkan ke palet di atas, sehingga berlaku di seluruh halaman */
            --bs-body-font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            --bs-body-font-size: 14px;
            /* Catatan: --bs-body-bg sengaja tidak diubah, karena Bootstrap juga memakainya untuk
               latar kartu, tabel, dan isian. Latar halaman diatur langsung pada body di bawah. */
            --bs-body-color: var(--teks);
            /* Warna teks tabel Bootstrap (bawaannya hitam murni) disamakan dengan --teks */
            --bs-emphasis-color: var(--teks);
            --bs-emphasis-color-rgb: 20, 33, 43;
            --bs-secondary-color: var(--teks-muted);
            --bs-border-color: var(--card-border);
            --bs-border-radius: 10px;
            --bs-border-radius-sm: 8px;
            --bs-border-radius-lg: 14px;
            --bs-tertiary-bg: var(--page-bg);
            --bs-primary: var(--primary);
            --bs-primary-rgb: 14, 94, 140;
            --bs-primary-text-emphasis: var(--primary-gelap);
            --bs-primary-bg-subtle: var(--primary-tipis);
            --bs-primary-border-subtle: var(--biru-awan);
            --bs-danger: var(--danger);
            --bs-danger-rgb: 180, 35, 24;
            --bs-danger-text-emphasis: var(--danger-gelap);
            --bs-danger-bg-subtle: var(--danger-tipis);
            --bs-danger-border-subtle: #F4C7C1;
            --bs-link-color: var(--primary);
            --bs-link-color-rgb: 14, 94, 140;
            --bs-link-hover-color: var(--primary-gelap);
            --bs-link-hover-color-rgb: 10, 72, 112;
            --bs-focus-ring-color: rgba(14, 94, 140, .25);
            --bs-form-invalid-color: var(--danger);
            --bs-form-invalid-border-color: var(--danger);
        }

        body {
            background: var(--page-bg);
            color: var(--teks);
            /* Digit sama lebar, supaya angka antarbaris tabel sejajar */
            font-variant-numeric: tabular-nums;
        }

        /* ---------- Tombol: sudut 10px, berat 600, tinggi minimal 44px ----------
           .btn-sm (Ubah/Hapus di tabel) dan .btn-link tetap ringkas di layar lebar; di HP semuanya 44px (lihat bawah). */
        .btn { --bs-btn-font-weight: 600; --bs-btn-border-radius: 10px; }
        .btn:not(.btn-sm):not(.btn-link):not(.btn-close) { min-height: 44px; display: inline-flex; align-items: center; justify-content: center; gap: 6px; }
        .btn-sm { --bs-btn-border-radius: 8px; }
        /* Tombol utama: biru laut, teks putih. Satu tombol utama per layar. */
        .btn-primary {
            --bs-btn-bg: var(--primary); --bs-btn-border-color: var(--primary);
            --bs-btn-hover-bg: var(--primary-gelap); --bs-btn-hover-border-color: var(--primary-gelap);
            --bs-btn-active-bg: var(--primary-gelap); --bs-btn-active-border-color: var(--primary-gelap);
            --bs-btn-disabled-bg: var(--primary); --bs-btn-disabled-border-color: var(--primary);
            --bs-btn-focus-shadow-rgb: 14, 94, 140;
        }
        /* Tombol garis biru (juga dipakai pilihan bergaya tombol .btn-check: saat terpilih latarnya biru penuh) */
        .btn-outline-primary, .btn-saring {
            --bs-btn-color: var(--primary); --bs-btn-bg: #fff; --bs-btn-border-color: var(--biru-awan);
            --bs-btn-hover-color: var(--primary-gelap); --bs-btn-hover-bg: var(--primary-tipis); --bs-btn-hover-border-color: var(--primary);
            --bs-btn-active-color: #fff; --bs-btn-active-bg: var(--primary); --bs-btn-active-border-color: var(--primary);
            --bs-btn-disabled-color: var(--primary); --bs-btn-disabled-bg: #fff; --bs-btn-disabled-border-color: var(--biru-awan);
            --bs-btn-focus-shadow-rgb: 14, 94, 140;
        }
        /* Tombol garis netral (Batal, Kembali) */
        .btn-outline-secondary {
            --bs-btn-color: var(--teks); --bs-btn-bg: #fff; --bs-btn-border-color: var(--garis-isian);
            --bs-btn-hover-color: var(--teks); --bs-btn-hover-bg: var(--page-bg); --bs-btn-hover-border-color: var(--teks-muted);
            --bs-btn-active-color: var(--teks); --bs-btn-active-bg: var(--latar-segmen); --bs-btn-active-border-color: var(--teks-muted);
            --bs-btn-focus-shadow-rgb: 14, 94, 140;
        }
        /* Merah hanya untuk hapus, galat, dan stok menipis */
        .btn-danger {
            --bs-btn-bg: var(--danger); --bs-btn-border-color: var(--danger);
            --bs-btn-hover-bg: var(--danger-gelap); --bs-btn-hover-border-color: var(--danger-gelap);
            --bs-btn-active-bg: var(--danger-gelap); --bs-btn-active-border-color: var(--danger-gelap);
            --bs-btn-disabled-bg: var(--danger); --bs-btn-disabled-border-color: var(--danger);
            --bs-btn-focus-shadow-rgb: 180, 35, 24;
        }
        .btn-outline-danger {
            --bs-btn-color: var(--danger); --bs-btn-bg: #fff; --bs-btn-border-color: #F4C7C1;
            --bs-btn-hover-color: var(--danger-gelap); --bs-btn-hover-bg: var(--danger-tipis); --bs-btn-hover-border-color: var(--danger);
            --bs-btn-active-color: #fff; --bs-btn-active-bg: var(--danger); --bs-btn-active-border-color: var(--danger);
            --bs-btn-focus-shadow-rgb: 180, 35, 24;
        }
        .pagination {
            --bs-pagination-color: var(--primary); --bs-pagination-hover-color: var(--primary-gelap);
            --bs-pagination-focus-color: var(--primary-gelap);
            --bs-pagination-border-color: var(--card-border); --bs-pagination-hover-border-color: var(--card-border);
            --bs-pagination-hover-bg: var(--primary-tipis);
            --bs-pagination-active-bg: var(--primary); --bs-pagination-active-border-color: var(--primary);
            --bs-pagination-focus-box-shadow: 0 0 0 .2rem rgba(14, 94, 140, .25);
        }
        .nav-pills { --bs-nav-pills-link-active-bg: var(--primary); }
        .list-group { --bs-list-group-active-bg: var(--primary); --bs-list-group-active-border-color: var(--primary); }
        .dropdown-menu { --bs-dropdown-link-active-bg: var(--primary); }
        .progress, .progress-stacked { --bs-progress-bar-bg: var(--primary); }

        /* ---------- Isian dan pilihan: tinggi minimal 44px, garis --garis-input, sudut 10px ---------- */
        .form-control, .form-select { min-height: 44px; border-color: var(--garis-input); }
        .form-control-sm, .form-select-sm { min-height: 36px; }
        .input-group-text { background: var(--page-bg); border-color: var(--garis-input); color: var(--teks-muted); }
        /* Fokus: garis biru dan cincin biru tipis.
           :focus-within untuk kolom tanggal: saat Tab sampai di ikon kalender bawaan peramban,
           kolomnya tidak lagi :focus, sehingga tanpa ini cincin fokusnya hilang. */
        .form-control:focus, .form-control:focus-within, .form-select:focus, .form-check-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 .2rem rgba(14, 94, 140, .25);
        }
        .form-check-input { border-color: var(--garis-input); }
        .form-check-input:checked, .form-check-input[type=checkbox]:indeterminate {
            background-color: var(--primary); border-color: var(--primary);
        }
        .nav-link:focus-visible { box-shadow: 0 0 0 .2rem rgba(14, 94, 140, .25); }
        /* Ikon tanda seru pada isian tidak valid, digambar ulang dengan warna --danger */
        .form-control.is-invalid {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23B42318'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23B42318' stroke='none'/%3e%3c/svg%3e");
        }
        /* Selektor dibuat sama persis dengan Bootstrap supaya tidak kalah kuat */
        .form-select.is-invalid:not([multiple]):not([size]), .form-select.is-invalid:not([multiple])[size="1"] {
            --bs-form-select-bg-icon: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23B42318'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23B42318' stroke='none'/%3e%3c/svg%3e");
        }

        /* ---------- Tabel: judul kolom huruf biasa 12px tebal, latar putih; garis antarbaris tipis ---------- */
        .table { --bs-table-border-color: var(--garis-pemisah); }
        .table > thead > tr > th {
            background: #fff; color: var(--teks-muted); font-size: 12px; font-weight: 700;
            text-transform: none; letter-spacing: 0; vertical-align: middle;
            border-bottom: 1px solid var(--card-border);
        }
        /* Latar baris tabel bertema (dipakai penanda stok menipis dan varian terpilih) */
        .table-danger { --bs-table-bg: var(--danger-tipis); --bs-table-border-color: #F4C7C1; --bs-table-color: var(--teks); }
        .table-primary { --bs-table-bg: var(--primary-tipis); --bs-table-border-color: var(--biru-awan); --bs-table-color: var(--teks); }
        /* Baris total di bagian bawah tabel */
        .table > tfoot > tr > * { border-top: 2px solid var(--garis-isian); border-bottom: 0; font-weight: 700; }

        /* ---------- Kartu: putih, garis 1px, sudut 14px, padding 18px 20px, tanpa bayangan ---------- */
        .card {
            --bs-card-border-color: var(--card-border);
            --bs-card-border-radius: 14px;
            --bs-card-inner-border-radius: 13px;
            --bs-card-spacer-y: 18px;
            --bs-card-spacer-x: 20px;
            --bs-card-cap-padding-y: 14px;
            --bs-card-cap-padding-x: 20px;
            --bs-card-cap-bg: #fff;
            box-shadow: none;
        }
        /* Kartu yang berisi tabel: sudut tabel ikut membulat mengikuti kartu */
        .card:has(> .table) { overflow: hidden; }
        .card-header { border-bottom-color: var(--card-border); font-size: 15px; font-weight: 700; }
        /* Judul kartu 15px tebal, juga untuk judul yang memakai kelas utilitas Bootstrap (fs-6, fw-semibold) */
        .card-header :is(h2, h3).fs-6, .card-header > .fw-semibold, .card-header > span.fw-semibold { font-size: 15px !important; font-weight: 700 !important; }
        .card-header.fw-semibold { font-weight: 700 !important; }
        .card-footer { background: #fff; border-top-color: var(--card-border); }

        /* ---------- Huruf isi halaman ---------- */
        /* Judul halaman: 26px, berat 800 */
        main h1.h3 { font-size: 26px; font-weight: 800; letter-spacing: -.02em; }
        .alert { margin-bottom: 20px; }

        /* Label kecil di kartu: huruf biasa (bukan kapital), 13px tebal, warna redup */
        .label-kartu {
            font-size: 13px; font-weight: 600; text-transform: none;
            letter-spacing: 0; color: var(--teks-muted);
        }
        /* Angka uang di kartu ringkasan: paling besar di layar */
        .angka-besar { font-size: 30px; font-weight: 800; line-height: 1.15; letter-spacing: -.02em; }
        /* Angka uang TIDAK PERNAH terpotong baris, di layar mana pun: angka besar di kartu, angka di kotak dan pop up,
           serta sel tabel rata kanan (kolom angka) dan baris total. */
        .angka-besar, .angka-ringkasan, .angka-prediksi, .angka-mape, .angka-kembalian, .angka-untung,
        .table td.text-end, .table th.text-end, .table > tfoot td { white-space: nowrap; }
        /* Layar sempit (< 576px): angka besar mengecil mengikuti lebar layar supaya tetap satu baris */
        @media (max-width: 575.98px) {
            .angka-besar, .angka-ringkasan, .angka-ringkasan.utama, .angka-prediksi { font-size: clamp(22px, 6vw, 30px) !important; }
        }
        /* Tabel di dalam kartu: tepi kiri-kanan sejajar dengan padding kartu (20px) */
        .tabel-kartu { margin-bottom: 0; }
        .tabel-kartu > :not(caption) > * > * { padding-top: 10px; padding-bottom: 10px; }
        .tabel-kartu > :not(caption) > * > *:first-child { padding-left: 20px; }
        .tabel-kartu > :not(caption) > * > *:last-child { padding-right: 20px; }
        .tabel-kartu tbody tr:last-child > * { border-bottom: 0; }
        /* Jarak antarbagian halaman 20px */
        .jarak-bagian { margin-bottom: 20px; }
        .g-bagian { --bs-gutter-x: 20px; --bs-gutter-y: 20px; }

        /* ---------- Sidebar ---------- */
        /* Sidebar tetap di tempat saat halaman digulir: menempel di kiri, setinggi layar.
           Isinya tersusun atas-bawah (d-flex flex-column di HTML): nama warung, daftar menu, blok pengguna. */
        .sidebar {
            position: fixed; top: 0; bottom: 0; left: 0; z-index: 1020;
            width: 240px; height: 100vh; overflow: hidden;
            background: var(--sidebar-bg); color: var(--sidebar-text); padding: 20px 14px;
        }
        /* Hanya daftar menu yang bisa digulir jika lebih panjang dari layar.
           min-height: 0 wajib supaya bagian flex ini boleh lebih pendek dari isinya dan menampilkan gulungan.
           flex-wrap: nowrap supaya menu tidak pindah ke kolom kedua saat ruangnya sempit. */
        .sidebar .nav { flex-wrap: nowrap; min-height: 0; overflow-y: auto; }
        /* Nama warung dan blok pengguna tidak ikut menyusut, jadi selalu terlihat */
        .sidebar > :not(.nav) { flex-shrink: 0; }
        .sidebar-nama { color: #fff; font-size: 17px; font-weight: 800; letter-spacing: -.01em; text-decoration: none; line-height: 1.25; }
        .sidebar-nama:hover { color: #fff; }
        .sidebar-sub { font-size: 12px; color: var(--subjudul-sidebar); margin-top: 2px; }
        /* Judul kelompok menu (Data, Analisis): huruf biasa 12px tebal */
        .sidebar-kelompok {
            margin-top: 16px; padding: 0 12px 6px; font-size: 12px; font-weight: 700;
            letter-spacing: 0; text-transform: none; color: var(--subjudul-sidebar); list-style: none;
        }
        .sidebar-garis { border-color: rgba(255, 255, 255, .14); opacity: 1; margin: 16px 0; }
        /* Tautan menu: tinggi 42px, sudut 10px. Menu teratas punya ikon garis 18px;
           menu kelompok tanpa ikon menjorok sejajar teks menu berikon (12 + 18 + 10 = 40px). */
        .sidebar .nav-link {
            display: flex; align-items: center; gap: 10px; min-height: 42px;
            color: var(--sidebar-text); font-size: 14px; font-weight: 500; padding: 0 12px;
            border-radius: 10px; margin-bottom: 2px;
        }
        .sidebar .nav-link.tanpa-ikon { padding-left: 40px; }
        .sidebar .nav-link svg { flex-shrink: 0; }
        .sidebar .nav-link:hover { color: #fff; background: rgba(255, 255, 255, .08); }
        .sidebar .nav-link.active { color: #fff; background: var(--sidebar-active); font-weight: 700; }
        /* Cincin fokus terang supaya terlihat di latar sidebar yang gelap */
        .sidebar .nav-link:focus-visible, .sidebar-nama:focus-visible, .btn-keluar:focus-visible {
            outline: 2px solid var(--biru-awan); outline-offset: 2px; box-shadow: none;
        }
        .sidebar-pengguna { color: #fff; font-weight: 700; font-size: 14px; }
        .sidebar-peran { color: var(--subjudul-sidebar); font-size: 12px; margin-bottom: 10px; }
        .btn-keluar {
            --bs-btn-color: var(--sidebar-text); --bs-btn-bg: transparent; --bs-btn-border-color: #3A6F94;
            --bs-btn-hover-color: #fff; --bs-btn-hover-bg: rgba(255, 255, 255, .08); --bs-btn-hover-border-color: var(--subjudul-sidebar);
            --bs-btn-active-color: #fff; --bs-btn-active-bg: rgba(255, 255, 255, .12); --bs-btn-active-border-color: var(--subjudul-sidebar);
        }

        /* Isi halaman. min-width: 0 supaya tabel lebar tidak mendorong tata letak keluar layar. */
        /* margin-left 240px: memberi tempat untuk sidebar yang menempel, supaya isi tidak tertimpa. */
        .isi-halaman { padding: 24px 28px; min-width: 0; margin-left: 240px; }

        /* Bagian menu di dalam sidebar (daftar halaman + blok pengguna). Boleh menyusut supaya
           daftar halaman bisa digulir jika layar pendek; blok pengguna tetap utuh di bawah. */
        .sidebar > .sidebar-menu { flex-shrink: 1; min-height: 0; }
        .sidebar-menu > :not(.nav) { flex-shrink: 0; }

        /* Saat dicetak sidebar disembunyikan (kelas d-print-none di HTML), jadi ruangnya juga dilepas. */
        @media print {
            .isi-halaman { margin-left: 0; }
        }

        /* Layar HP (di bawah 768px): sidebar tidak menempel di kiri, tetapi menjadi bilah di atas
           halaman dengan tombol Menu. Tanpa ini sidebar 240px menyisakan isi halaman sekitar 135px
           di layar 375px dan halaman bergeser ke samping. */
        @media (max-width: 767.98px) {
            .tata-utama { flex-direction: column; }
            .sidebar { position: static; width: auto; height: auto; overflow: visible; padding: 12px 16px; }
            .isi-halaman { margin-left: 0; padding: 16px; }
            main h1.h3 { font-size: 24px; }
            /* Target sentuh minimal 44px: tombol menu, dan semua tombol serta isian di area isi halaman */
            .btn-menu-hp, .sidebar .nav-link, .btn-keluar { min-height: 44px; }
            .isi-halaman .btn, .isi-halaman .form-control, .isi-halaman .form-select { min-height: 44px; }
            .isi-halaman .btn { display: inline-flex; align-items: center; justify-content: center; }
        }

        /* ================= Aturan seragam untuk seluruh halaman ================= */

        /* Keterangan singkat di bawah judul halaman */
        .subjudul { font-size: 14px; color: var(--teks-muted); }
        /* Catatan kecil di bawah keterangan (contoh: hari usaha masih kemarin sampai pukul 03.00). Warna sama dengan .subjudul. */
        .catatan-kepala { font-size: 13px; color: var(--teks-muted); margin-top: 2px; }

        /* Formulir tidak melebar ke seluruh layar */
        .kartu-form { max-width: 640px; }

        /* Tabel yang langsung berada di dalam kartu: tepi kiri-kanan sejajar dengan padding kartu (20px) */
        .card > .table, .card > .table-responsive > .table { margin-bottom: 0; }
        .card > .table > :not(caption) > * > *,
        .card > .table-responsive > .table > :not(caption) > * > * { padding-top: 10px; padding-bottom: 10px; }
        .card > .table > :not(caption) > * > *:first-child,
        .card > .table-responsive > .table > :not(caption) > * > *:first-child { padding-left: 20px; }
        .card > .table > :not(caption) > * > *:last-child,
        .card > .table-responsive > .table > :not(caption) > * > *:last-child { padding-right: 20px; }
        .card > .table > tbody > tr:last-child > *,
        .card > .table-responsive > .table > tbody > tr:last-child > * { border-bottom: 0; }
        .card:has(> .table-responsive) { overflow: hidden; }

        /* ---------- Kolom tanggal (komponen x-input-tanggal): tombol dd/mm/yyyy + input date asli tak terlihat ---------- */
        .input-tanggal { position: relative; }
        .input-tanggal-tombol {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            min-height: 44px; text-align: left; white-space: nowrap; cursor: pointer; background-color: #fff;
        }
        .input-tanggal-tombol svg { flex-shrink: 0; color: var(--teks-muted); }
        /* Input asli menumpuk tepat di belakang tombol: opacity 0 (bukan display: none) supaya kalender
           bisa dibuka dan muncul di posisi tombol. pointer-events: none supaya klik mengenai tombol. */
        .input-tanggal-asli {
            position: absolute; inset: 0; width: 100%; height: 100%;
            opacity: 0; pointer-events: none; border: 0; padding: 0;
        }

        /* ---------- Lencana status: bentuk pil, 12px, berat 600 ---------- */
        .badge { --bs-badge-border-radius: 999px; --bs-badge-font-size: 12px; --bs-badge-font-weight: 600; --bs-badge-padding-x: .7em; }
        /* Lencana kategori menu */
        .lencana-utama    { background: var(--primary-tipis); color: var(--primary); font-weight: 600; }
        .lencana-tambahan { background: #FBF0E6; color: #8A4B10; font-weight: 600; }
        /* Lencana cara bayar di riwayat transaksi */
        .lencana-tunai    { background: var(--hijau-tipis); color: var(--hijau); font-weight: 600; }
        .lencana-qris     { background: var(--primary-tipis); color: var(--primary); font-weight: 600; }
        /* Lencana status tutup buku (Kasir, Transaksi Harian): hijau = aman/sudah, kuning = perlu perhatian */
        .lencana-hijau    { background: var(--hijau-tipis); color: var(--hijau); border: 1px solid var(--hijau-garis); }
        .lencana-kuning   { background: var(--kuning-tipis); color: var(--kuning); border: 1px solid var(--kuning-garis); }
        /* Merah muda: stok tidak cukup untuk satu hari (kolom "Cukup untuk" di Prediksi) */
        .lencana-merah    { background: var(--danger-tipis); color: var(--danger-gelap); border: 1px solid var(--danger-garis); }
        /* Abu-abu netral: keterangan, bukan status baik atau buruk (bahan dengan prediksi 0) */
        .lencana-netral   { background: var(--latar-segmen); color: var(--teks-muted); }
        .lencana-status   { --bs-badge-font-size: 13px; --bs-badge-padding-y: .5em; --bs-badge-padding-x: .9em; }
        /* Lencana stok bahan baku (Bahan Baku, Laporan Persediaan): Menipis merah, Habis merah tua */
        .lencana-menipis  { background: var(--danger); color: #fff; }
        .lencana-habis    { background: var(--danger-gelap); color: #fff; }
        /* Lencana Untung (hijau) dan Rugi (kuning, bukan merah; merah hanya stok, galat, hapus) */
        .lencana-rugi     { background: #FDF6E3; color: #7A5C18; border: 1px solid #E8D9A8; }

        /* ---------- Tombol bersegmen (penyaring Semua | ... ): latar --latar-segmen, pilihan aktif putih teks biru ----------
           Dipakai dengan <button aria-pressed> (penyaring di halaman) atau <a aria-current> (penyaring lewat alamat). */
        .segmen { display: inline-flex; gap: 2px; padding: 3px; background: var(--latar-segmen); border-radius: 10px; max-width: 100%; }
        .segmen-pilihan {
            display: inline-flex; align-items: center; justify-content: center; min-height: 38px; padding: 0 14px;
            border: 1px solid transparent; border-radius: 8px; background: transparent; color: var(--teks);
            font-size: 14px; font-weight: 600; text-decoration: none; white-space: nowrap;
        }
        .segmen-pilihan:hover { color: var(--primary); }
        .segmen-pilihan[aria-pressed="true"], .segmen-pilihan[aria-current] {
            background: #fff; color: var(--primary); border-color: var(--card-border); font-weight: 700;
        }
        .segmen-pilihan:focus-visible { outline: 2px solid var(--primary); outline-offset: 1px; }
        @media (max-width: 767.98px) {
            .segmen { display: flex; }
            .segmen-pilihan { flex: 1 1 0; min-height: 44px; padding: 0 8px; }
        }

        /* Kelas warna teks bawaan Bootstrap dipetakan ke palet (bawaannya abu-abu dan merah Bootstrap) */
        .text-body-secondary, .text-muted { color: var(--teks-muted) !important; }
        .text-danger { color: var(--danger) !important; }

        /* Keterangan tabel kosong, di tengah */
        /* Selektor dibuat lebih kuat dari aturan warna sel tabel bawaan Bootstrap */
        .table > tbody > tr > td.sel-kosong {
            text-align: center; color: var(--teks-muted); padding-top: 32px !important; padding-bottom: 32px !important;
        }

        /* ---------- Kotak pesan: warna kalem yang sama di seluruh halaman ---------- */
        .alert { --bs-alert-border-radius: 10px; }
        .alert-success   { --bs-alert-bg: var(--hijau-tipis); --bs-alert-border-color: #BFDCC8; --bs-alert-color: var(--hijau); --bs-alert-link-color: var(--hijau); }
        .alert-danger    { --bs-alert-bg: var(--danger-tipis); --bs-alert-border-color: #F4C7C1; --bs-alert-color: var(--danger-gelap); --bs-alert-link-color: var(--danger-gelap); }
        .alert-warning   { --bs-alert-bg: #FDF6E3; --bs-alert-border-color: #E8D9A8; --bs-alert-color: #7A5C18; --bs-alert-link-color: #7A5C18; }
        .alert-info      { --bs-alert-bg: var(--primary-tipis); --bs-alert-border-color: var(--biru-awan); --bs-alert-color: var(--primary); --bs-alert-link-color: var(--primary); }
        .alert-secondary { --bs-alert-bg: var(--page-bg); --bs-alert-border-color: var(--card-border); --bs-alert-color: var(--teks); }

        /* Kepala jendela modal dengan warna status yang sama dengan kotak pesan.
           Bayangan hanya untuk modal (elemen melayang); kartu dan tabel tetap datar. */
        .modal-content { border-color: var(--card-border); border-radius: 14px; }
        .kepala-peringatan { background: #FDF6E3; color: #7A5C18; border-bottom-color: #E8D9A8; }
        .kepala-aman { background: var(--hijau-tipis); color: var(--hijau); border-bottom-color: #BFDCC8; }
    </style>
