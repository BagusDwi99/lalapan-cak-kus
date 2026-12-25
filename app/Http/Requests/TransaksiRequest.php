<?php

namespace App\Http\Requests;

use App\Models\Menu;
use App\Models\TutupBuku;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// Aturan validasi formulir transaksi penjualan (halaman kasir).
//
// Item dikirim dalam bentuk array, contoh:
//   item[0][menu_id] = 1, item[0][jumlah] = 2
//   item[1][menu_id] = 7, item[1][jumlah] = 1
// ditambah cara bayar:
//   metode_pembayaran = tunai / qris, uang_diterima = 50000 (hanya untuk tunai)
//
// Tanggal TIDAK diambil dari formulir: transaksi selalu dicatat pada hari ini (hariUsaha() di server),
// sehingga tanggal tidak bisa diakali lewat permintaan langsung.
class TransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'item' => ['required', 'array', 'min:1'],
            // distinct: menu yang sama tidak boleh muncul di dua baris.
            'item.*.menu_id' => ['required', 'integer', 'exists:menu,id', 'distinct'],
            // integer: jumlah porsi harus bilangan bulat, min:1 = lebih dari nol.
            'item.*.jumlah' => ['required', 'integer', 'min:1', 'max:1000'],

            // Cara bayar: hanya tunai atau qris (QRIS statis, hanya dicatat).
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'qris'])],
            // required_if: wajib diisi jika metode_pembayaran = tunai. Untuk QRIS boleh kosong (nullable).
            // max mengikuti batas kolom decimal(12,2). Kecukupan uang (>= total) diperiksa
            // di TransaksiService, karena total dihitung di server dari harga di basis data.
            'uang_diterima' => ['nullable', 'required_if:metode_pembayaran,tunai', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'item.required' => 'Transaksi wajib berisi minimal satu item.',
            'item.min' => 'Transaksi wajib berisi minimal satu item.',
            'item.*.menu_id.required' => 'Pilih menu.',
            'item.*.menu_id.integer' => 'Pilihan menu tidak valid.',
            'item.*.menu_id.exists' => 'Menu tidak ditemukan.',
            'item.*.menu_id.distinct' => 'Menu ini sudah ada di baris lain. Tambahkan jumlah porsinya saja.',
            'item.*.jumlah.required' => 'Jumlah porsi wajib diisi.',
            'item.*.jumlah.integer' => 'Jumlah porsi harus bilangan bulat.',
            'item.*.jumlah.min' => 'Jumlah porsi harus lebih dari nol.',
            'item.*.jumlah.max' => 'Jumlah porsi terlalu besar.',
            'metode_pembayaran.required' => 'Cara pembayaran wajib dipilih.',
            'metode_pembayaran.in' => 'Cara pembayaran harus Tunai atau QRIS.',
            'uang_diterima.required_if' => 'Uang yang diterima wajib diisi untuk pembayaran tunai.',
            'uang_diterima.numeric' => 'Uang yang diterima harus berupa angka.',
            'uang_diterima.min' => 'Uang yang diterima tidak boleh kurang dari 0.',
            'uang_diterima.max' => 'Uang yang diterima terlalu besar.',
        ];
    }

    // Pemeriksaan tambahan setelah aturan di atas:
    // 1. Tolak jika hari ini sudah ditutup buku, supaya rekap di tutup_buku tetap sama dengan transaksi yang tercatat.
    // 2. Tolak menu yang sudah tidak dijual, walaupun dikirim lewat permintaan langsung (bukan dari halaman Kasir).
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (TutupBuku::whereDate('tanggal', hariUsaha())->exists()) {
                    $validator->errors()->add('tanggal', 'Hari ini sudah tutup buku. Transaksi tidak bisa ditambahkan.');
                }
            },
            function (Validator $validator) {
                $idMenu = collect($this->input('item', []))->pluck('menu_id')->filter(fn ($id) => is_numeric($id));
                $tidakDijual = Menu::whereIn('id', $idMenu)->where('dijual', false)->orderBy('nama')->pluck('nama');
                foreach ($tidakDijual as $nama) {
                    $validator->errors()->add('item', "Menu {$nama} sudah tidak dijual.");
                }
            },
        ];
    }
}
