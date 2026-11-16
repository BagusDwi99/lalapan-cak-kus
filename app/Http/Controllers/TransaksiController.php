<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Models\TutupBuku;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Mengatur halaman riwayat transaksi penjualan: daftar per hari dan rincian.
// Mencatat transaksi baru ada di KasirController (/kasir).
// Transaksi tidak bisa diubah atau dihapus.
class TransaksiController extends Controller
{
    // Halaman riwayat: transaksi SATU tanggal saja (bawaannya hari ini), dengan filter metode dan total.
    // Semua filter dibaca dari query string (?tanggal=...&metode=...&total=...), jadi tetap terpasang
    // saat pindah halaman pagination atau kembali dari halaman rincian.
    public function index(Request $request)
    {
        // 1. Baca filter. Tanggal yang tidak valid atau di masa depan dikembalikan ke hari ini.
        $tanggalDiminta = $request->query('tanggal');
        $tanggal = $this->bacaTanggal($tanggalDiminta) ?? today();
        // true jika pengguna meminta tanggal tertentu tetapi tidak bisa dipakai (untuk pesan pemberitahuan).
        $tanggalTidakSah = filled($tanggalDiminta) && $this->bacaTanggal($tanggalDiminta) === null;

        $metode = in_array($request->query('metode'), ['tunai', 'qris'], true) ? $request->query('metode') : null;

        // Cari total: hanya angka yang dipakai ("46.000" -> 46000), paling banyak 10 angka.
        $angkaTotal = substr(preg_replace('/\D/', '', (string) $request->query('total', '')), 0, 10);
        $total = $angkaTotal === '' ? null : (int) $angkaTotal;

        // Filter yang sedang aktif, dipakai untuk membuat tautan supaya filter tetap terbawa.
        $filter = array_filter([
            'tanggal' => $tanggal->isToday() ? null : $tanggal->toDateString(),
            'metode' => $metode,
            'total' => $total,
        ], fn ($nilai) => $nilai !== null);

        // 2. Daftar transaksi hari itu, terbaru di atas, 20 per halaman.
        //    detailTransaksi.menu ikut dimuat untuk ringkasan pesanan ("Ayam Goreng ×2, ...").
        $daftarTransaksi = Transaksi::query()
            ->with('detailTransaksi.menu')
            ->whereDate('tanggal', $tanggal)
            ->when($metode, fn ($query) => $query->where('metode_pembayaran', $metode))
            ->when($total !== null, fn ($query) => $query->where('total', $total))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        // 3. Ringkasan hari itu, mengikuti filter metode. Tidak ada HPP atau laba (kasir juga membuka halaman ini).
        //    Satu query: jumlah dan total per cara bayar.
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
            'sudahTutupBuku' => TutupBuku::whereDate('tanggal', $tanggal)->exists(),
        ];

        return view('transaksi.index', [
            'daftarTransaksi' => $daftarTransaksi,
            'ringkasan' => $ringkasan,
            'tanggal' => $tanggal,
            'metode' => $metode,
            'total' => $total,
            'filterAktif' => $metode !== null || $total !== null,
            'tanggalTidakSah' => $tanggalTidakSah,
            // Batas bawah pemilih tanggal: tanggal transaksi paling awal (hari ini jika belum ada transaksi).
            'tanggalPalingAwal' => Carbon::parse(Transaksi::min('tanggal') ?? today())->toDateString(),
            // Untuk memilih pesan keadaan kosong: hari itu memang kosong, atau filternya yang tidak cocok.
            'adaTransaksiHariItu' => Transaksi::whereDate('tanggal', $tanggal)->exists(),
            // Tautan navigasi. Filter metode dan total tetap terbawa saat pindah tanggal.
            'urlSebelumnya' => $this->tautan($filter, ['tanggal' => $tanggal->copy()->subDay()->toDateString()]),
            'urlBerikutnya' => $tanggal->isToday() ? null : $this->tautan($filter, ['tanggal' => $tanggal->copy()->addDay()->isToday() ? null : $tanggal->copy()->addDay()->toDateString()]),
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

        // Tombol Kembali: ke riwayat dengan tanggal, filter, dan halaman yang sama seperti sebelumnya.
        // Hanya kunci yang dikenal yang dibawa; nilainya diperiksa ulang oleh index().
        $urlKembali = $this->tautan(array_filter($request->only(['tanggal', 'metode', 'total', 'page']), 'is_string'), []);

        return view('transaksi.show', compact('transaksi', 'tampilkanLaba', 'urlKembali'));
    }

    // Membuat alamat /transaksi dengan query string. $ubah menimpa $filter; nilai null berarti dibuang.
    private function tautan(array $filter, array $ubah): string
    {
        $query = array_filter(array_merge($filter, $ubah), fn ($nilai) => $nilai !== null && $nilai !== '');

        return '/transaksi' . ($query ? '?' . http_build_query($query) : '');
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

        return $tanggal->isFuture() ? null : $tanggal;
    }
}
