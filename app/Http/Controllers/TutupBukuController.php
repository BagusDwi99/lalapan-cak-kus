<?php

namespace App\Http\Controllers;

use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use App\Models\TutupBuku;
use DateTime;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Tutup buku harian: merekap dan "membekukan" total penjualan, tunai, QRIS, dan laba kotor satu tanggal.
// Khusus owner (middleware peran:owner). Tombolnya ada di halaman Transaksi Harian.
// Setelah ditutup, transaksi penjualan untuk tanggal itu ditolak. Barang masuk tetap boleh dicatat,
// karena tidak mengubah angka yang dibekukan (penjualan, tunai, QRIS, laba kotor).
class TutupBukuController extends Controller
{
    // Menutup buku satu tanggal (dikirim dari modal konfirmasi).
    // Tanggal yang boleh ditutup: hari ini atau sebelumnya, belum pernah ditutup, dan punya minimal satu transaksi.
    public function store(Request $request)
    {
        $tanggal = $this->bacaTanggal($request->input('tanggal'));
        $alamatKembali = '/transaksi-harian' . ($tanggal && ! $tanggal->isSameDay(hariUsaha()) ? '?tanggal=' . $tanggal->toDateString() : '');

        // 1. Tanggal harus sah dan tidak di masa depan.
        if (! $tanggal) {
            return redirect('/transaksi-harian')->with('gagal', 'Tutup buku ditolak: tanggal tidak valid atau masih di masa depan.');
        }
        $teksTanggal = $tanggal->format('d/m/Y');

        // 2. Satu tanggal hanya boleh ditutup sekali.
        if (TutupBuku::whereDate('tanggal', $tanggal)->exists()) {
            return redirect($alamatKembali)->with('gagal', "Tanggal {$teksTanggal} sudah tutup buku. Satu tanggal hanya bisa ditutup sekali.");
        }

        // 3. Harus ada minimal satu transaksi pada tanggal itu.
        if (! Transaksi::whereDate('tanggal', $tanggal)->exists()) {
            return redirect($alamatKembali)->with('gagal', "Tutup buku ditolak: belum ada transaksi pada {$teksTanggal}.");
        }

        // 4. Hitung angka yang dibekukan: total penjualan, rincian per cara bayar, dan total laba kotor.
        //    Hasilnya: total tunai + total QRIS = total penjualan.
        $transaksiHariItu = fn () => Transaksi::whereDate('tanggal', $tanggal);
        $data = [
            'tanggal' => $tanggal->toDateString(),
            'total_penjualan' => $transaksiHariItu()->sum('total'),
            'total_tunai' => $transaksiHariItu()->where('metode_pembayaran', 'tunai')->sum('total'),
            'total_qris' => $transaksiHariItu()->where('metode_pembayaran', 'qris')->sum('total'),
            'total_laba' => DetailTransaksi::whereHas('transaksi', fn ($query) => $query->whereDate('tanggal', $tanggal))->sum('laba_kotor'),
        ];

        // 5. Simpan ke tabel tutup_buku.
        try {
            TutupBuku::create($data);
        } catch (UniqueConstraintViolationException $e) {
            // Terjadi jika tombol ditekan dua kali sangat cepat atau oleh dua orang bersamaan:
            // kolom tanggal di basis data bersifat unique, jadi yang kedua ditolak.
            return redirect($alamatKembali)->with('gagal', "Tanggal {$teksTanggal} sudah tutup buku. Satu tanggal hanya bisa ditutup sekali.");
        }

        // 6. Kembali ke hari itu, dengan pesan berhasil dan penanda untuk menampilkan pop up stok minimum.
        return redirect($alamatKembali)
            ->with('berhasil', "Tutup buku tanggal {$teksTanggal} berhasil.")
            ->with('tampilkan_modal_stok', true);
    }

    // "2026-11-16" -> tanggal. Null jika kosong, formatnya salah, tanggalnya tidak ada, atau di masa depan.
    private function bacaTanggal($teks): ?Carbon
    {
        if (! is_string($teks)) {
            return null;
        }
        $hasil = DateTime::createFromFormat('!Y-m-d', $teks);
        if ($hasil === false || $hasil->format('Y-m-d') !== $teks) {
            return null;
        }
        $tanggal = Carbon::instance($hasil)->startOfDay();

        return $tanggal->gt(hariUsaha()) ? null : $tanggal;
    }
}
