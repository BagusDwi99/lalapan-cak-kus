<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use App\Models\TutupBuku;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Mengatur halaman Transaksi Harian (gabungan riwayat transaksi dan tutup buku) dan rincian transaksi.
// Mencatat transaksi baru ada di KasirController (/kasir). Proses tutup buku ada di TutupBukuController.
// Transaksi tidak bisa diubah atau dihapus.
class TransaksiController extends Controller
{
    // Halaman Transaksi Harian: transaksi SATU tanggal saja (bawaannya hari ini), dengan filter metode dan total,
    // ringkasan hari itu, dan status tutup buku.
    // Semua filter dibaca dari query string (?tanggal=...&metode=...&total=...), jadi tetap terpasang
    // saat pindah halaman pagination atau kembali dari halaman rincian.
    public function index(Request $request)
    {
        // 1. Baca filter. Tanggal yang tidak valid atau di masa depan dikembalikan ke hari ini.
        $tanggalDiminta = $request->query('tanggal');
        $tanggal = $this->bacaTanggal($tanggalDiminta) ?? hariUsaha();
        // true jika pengguna meminta tanggal tertentu tetapi tidak bisa dipakai (untuk pesan pemberitahuan).
        $tanggalTidakSah = filled($tanggalDiminta) && $this->bacaTanggal($tanggalDiminta) === null;

        $metode = in_array($request->query('metode'), ['tunai', 'qris'], true) ? $request->query('metode') : null;

        // Cari total: hanya angka yang dipakai ("46.000" -> 46000), paling banyak 10 angka.
        $angkaTotal = substr(preg_replace('/\D/', '', (string) $request->query('total', '')), 0, 10);
        $total = $angkaTotal === '' ? null : (int) $angkaTotal;

        // Filter yang sedang aktif, dipakai untuk membuat tautan supaya filter tetap terbawa.
        $filter = array_filter([
            'tanggal' => $tanggal->isSameDay(hariUsaha()) ? null : $tanggal->toDateString(),
            'metode' => $metode,
            'total' => $total,
        ], fn ($nilai) => $nilai !== null);

        // 2. Daftar transaksi hari itu, terbaru di atas, 20 per halaman.
        //    detailTransaksi.menu ikut dimuat untuk ringkasan pesanan ("Ayam Goreng ×2, ...").
        $queryTabel = Transaksi::query()
            ->whereDate('tanggal', $tanggal)
            ->when($metode, fn ($query) => $query->where('metode_pembayaran', $metode))
            ->when($total !== null, fn ($query) => $query->where('total', $total));

        $daftarTransaksi = (clone $queryTabel)
            ->with('detailTransaksi.menu')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        // Baris total di bawah tabel: semua transaksi yang cocok dengan filter (bukan hanya halaman ini).
        $totalTabel = [
            'jumlah' => (clone $queryTabel)->count(),
            'nilai' => (float) (clone $queryTabel)->sum('total'),
            'porsi' => (int) DetailTransaksi::whereIn('transaksi_id', (clone $queryTabel)->select('id'))->sum('jumlah'),
        ];

        // 3. Ringkasan hari itu, mengikuti filter metode. Satu query: jumlah dan total per cara bayar.
        $perMetode = Transaksi::query()
            ->whereDate('tanggal', $tanggal)
            ->when($metode, fn ($query) => $query->where('metode_pembayaran', $metode))
            ->groupBy('metode_pembayaran')
            ->selectRaw('metode_pembayaran, COUNT(*) AS jumlah, SUM(total) AS nilai')
            ->get()
            ->keyBy('metode_pembayaran');

        $ringkasan = [
            'jumlah' => (int) $perMetode->sum('jumlah'),
            'penjualan' => (float) $perMetode->sum('nilai'),
            'tunai' => (float) ($perMetode['tunai']->nilai ?? 0),
            'qris' => (float) ($perMetode['qris']->nilai ?? 0),
        ];

        // Laba kotor hanya untuk owner. Diperiksa di server: untuk kasir angka ini tidak dihitung
        // dan tidak dikirim ke tampilan sama sekali (bukan disembunyikan dengan CSS).
        $tampilkanLaba = $request->user()->bolehLihatLaba();
        if ($tampilkanLaba) {
            $ringkasan['laba'] = (float) DetailTransaksi::whereHas('transaksi', fn ($query) => $query
                ->whereDate('tanggal', $tanggal)
                ->when($metode, fn ($query) => $query->where('metode_pembayaran', $metode)))
                ->sum('laba_kotor');
        }

        // 4. Status tutup buku tanggal ini. Angka di modal konfirmasi memakai SELURUH transaksi hari itu
        //    (tanpa filter metode), karena itulah yang dibekukan saat tutup buku.
        $tutupBuku = TutupBuku::whereDate('tanggal', $tanggal)->first();
        $hariItu = Transaksi::whereDate('tanggal', $tanggal)->groupBy('metode_pembayaran')
            ->selectRaw('metode_pembayaran, COUNT(*) AS jumlah, SUM(total) AS nilai')->get()->keyBy('metode_pembayaran');
        $ringkasanHariItu = [
            'jumlah' => (int) $hariItu->sum('jumlah'),
            'penjualan' => (float) $hariItu->sum('nilai'),
            'tunai' => (float) ($hariItu['tunai']->nilai ?? 0),
            'qris' => (float) ($hariItu['qris']->nilai ?? 0),
        ];
        // Laba kotor seluruh hari itu (tanpa filter) untuk panel Tutup Buku, khusus owner.
        if ($tampilkanLaba) {
            $ringkasanHariItu['laba'] = (float) DetailTransaksi::whereHas('transaksi', fn ($query) => $query
                ->whereDate('tanggal', $tanggal))->sum('laba_kotor');
        }

        // 5. Khusus owner: tanggal sebelum hari ini yang punya transaksi tetapi belum tutup buku.
        //    Urut dari yang terbaru. Ditampilkan sebagai pemberitahuan dengan tautan ke tiap tanggal.
        $belumDitutup = collect();
        if ($request->user()->peran === 'owner') {
            $sudahDitutup = TutupBuku::pluck('tanggal')->map(fn ($t) => Carbon::parse($t)->toDateString())->all();
            $belumDitutup = Transaksi::whereDate('tanggal', '<', hariUsaha())->pluck('tanggal')
                ->map(fn ($t) => Carbon::parse($t)->toDateString())->unique()
                ->reject(fn ($t) => in_array($t, $sudahDitutup, true))
                ->sortDesc()->values();
        }

        // 6. Pop up stok minimum hanya ditampilkan tepat setelah tutup buku berhasil
        //    (penanda dari TutupBukuController lewat session, berlaku sekali).
        $tampilkanModalStok = session('tampilkan_modal_stok', false);

        return view('transaksi.index', [
            'daftarTransaksi' => $daftarTransaksi,
            'totalTabel' => $totalTabel,
            'ringkasan' => $ringkasan,
            'tampilkanLaba' => $tampilkanLaba,
            'tutupBuku' => $tutupBuku,
            'ringkasanHariItu' => $ringkasanHariItu,
            'belumDitutup' => $belumDitutup,
            'tampilkanModalStok' => $tampilkanModalStok,
            'bahanMenipis' => $tampilkanModalStok ? BahanBaku::stokMenipis()->orderBy('nama')->get() : collect(),
            'tanggal' => $tanggal,
            'metode' => $metode,
            'total' => $total,
            'filterAktif' => $metode !== null || $total !== null,
            'tanggalTidakSah' => $tanggalTidakSah,
            // Batas bawah pemilih tanggal: tanggal transaksi paling awal (hari ini jika belum ada transaksi).
            'tanggalPalingAwal' => Carbon::parse(Transaksi::min('tanggal') ?? hariUsaha())->toDateString(),
            // Untuk memilih pesan keadaan kosong: hari itu memang kosong, atau filternya yang tidak cocok.
            'adaTransaksiHariItu' => Transaksi::whereDate('tanggal', $tanggal)->exists(),
            // Tautan navigasi. Filter metode dan total tetap terbawa saat pindah tanggal.
            'urlSebelumnya' => $this->tautan($filter, ['tanggal' => $tanggal->copy()->subDay()->toDateString()]),
            'urlBerikutnya' => $tanggal->isSameDay(hariUsaha()) ? null : $this->tautan($filter, ['tanggal' => $tanggal->copy()->addDay()->isSameDay(hariUsaha()) ? null : $tanggal->copy()->addDay()->toDateString()]),
            'urlHariIni' => $this->tautan($filter, ['tanggal' => null]),
            'urlHapusFilter' => $this->tautan($filter, ['metode' => null, 'total' => null]),
            'urlMetode' => [
                'semua' => $this->tautan($filter, ['metode' => null]),
                'tunai' => $this->tautan($filter, ['metode' => 'tunai']),
                'qris' => $this->tautan($filter, ['metode' => 'qris']),
            ],
            // Dibawa ke halaman rincian supaya tombol Kembali membuka tanggal, filter, dan halaman yang sama.
            'queryKembali' => http_build_query(array_merge($filter, $daftarTransaksi->currentPage() > 1 ? ['page' => $daftarTransaksi->currentPage()] : [])),
        ]);
    }

    // Halaman rincian satu transaksi.
    public function show(Request $request, Transaksi $transaksi)
    {
        $transaksi->load(['user', 'detailTransaksi.menu']);
        // HPP dan laba kotor hanya untuk owner. Kasir hanya melihat harga jual dan total.
        // Pemeriksaan ini di server: untuk kasir, kolom HPP dan laba tidak dikirim sama sekali ke browser.
        $tampilkanLaba = $request->user()->bolehLihatLaba();

        // Tombol Kembali: ke Transaksi Harian dengan tanggal, filter, dan halaman yang sama seperti sebelumnya.
        // Hanya kunci yang dikenal yang dibawa; nilainya diperiksa ulang oleh index().
        $urlKembali = $this->tautan(array_filter($request->only(['tanggal', 'metode', 'total', 'page']), 'is_string'), []);

        return view('transaksi.show', compact('transaksi', 'tampilkanLaba', 'urlKembali'));
    }

    // Membuat alamat /transaksi-harian dengan query string. $ubah menimpa $filter; nilai null berarti dibuang.
    private function tautan(array $filter, array $ubah): string
    {
        $query = array_filter(array_merge($filter, $ubah), fn ($nilai) => $nilai !== null && $nilai !== '');

        return '/transaksi-harian' . ($query ? '?' . http_build_query($query) : '');
    }

    // Mengubah teks "2026-11-16" menjadi tanggal. Hasil null jika kosong, formatnya salah,
    // tanggalnya tidak ada (misalnya 2026-02-30), atau di masa depan.
    private function bacaTanggal(?string $teks): ?Carbon
    {
        if (! $teks) {
            return null;
        }

        $hasil = DateTime::createFromFormat('!Y-m-d', $teks);

        // Dicocokkan ulang supaya tanggal yang "meluap" (2026-02-30 -> 2026-03-02) ditolak.
        if ($hasil === false || $hasil->format('Y-m-d') !== $teks) {
            return null;
        }

        $tanggal = Carbon::instance($hasil)->startOfDay();

        return $tanggal->gt(hariUsaha()) ? null : $tanggal;
    }
}
