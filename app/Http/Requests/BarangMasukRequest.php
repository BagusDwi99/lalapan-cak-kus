<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Aturan validasi formulir pencatatan barang masuk: SATU kali belanja, banyak baris bahan.
//
// Isian dikirim dalam bentuk:
//   tanggal = 2026-11-17
//   item[0][bahan_baku_id] = 4, item[0][jumlah] = 10,  item[0][total_harga] = 189000
//   item[1][bahan_baku_id] = 6, item[1][jumlah] = 11,  item[1][total_harga] = 137500
//
// Dipakai oleh dua aksi: pratinjau (menghitung tanpa menyimpan) dan simpan.
class BarangMasukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Merapikan angka gaya Indonesia sebelum divalidasi.
    protected function prepareForValidation(): void
    {
        $item = $this->input('item');
        if (! is_array($item)) {
            return;
        }

        foreach ($item as $kunci => $baris) {
            if (! is_array($baris)) {
                continue;
            }
            // Jumlah: koma desimal ("1,5" -> "1.5"). Jika ada koma, titik dianggap pemisah ribuan.
            if (isset($baris['jumlah'])) {
                $teks = str_replace(' ', '', (string) $baris['jumlah']);
                if (str_contains($teks, ',')) {
                    $teks = str_replace(['.', ','], ['', '.'], $teks);
                }
                $item[$kunci]['jumlah'] = $teks;
            }
            // Total harga: titik selalu pemisah ribuan ("189.000" -> "189000"), koma desimal -> titik.
            if (isset($baris['total_harga'])) {
                $teks = str_replace([' ', 'Rp', '.'], '', (string) $baris['total_harga']);
                $item[$kunci]['total_harga'] = str_replace(',', '.', $teks);
            }
        }

        $this->merge(['item' => $item]);
    }

    public function rules(): array
    {
        return [
            // before_or_equal:today = tidak di masa depan.
            // unique:tutup_buku,tanggal = tanggal yang sudah ditutup buku tidak boleh dipakai,
            // supaya catatan persediaan hari yang sudah ditutup tidak berubah lagi.
            'tanggal' => ['required', 'date', 'before_or_equal:today', Rule::unique('tutup_buku', 'tanggal')],
            'item' => ['required', 'array', 'min:1'],
            // distinct: bahan yang sama tidak boleh ada di dua baris.
            'item.*.bahan_baku_id' => ['required', 'integer', 'exists:bahan_baku,id', 'distinct'],
            'item.*.jumlah' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'item.*.total_harga' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'numeric' => ':attribute harus berupa angka.',
            'gt' => ':attribute harus lebih dari nol.',
            'max' => ':attribute terlalu besar.',
            'date' => ':attribute bukan tanggal yang valid.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
            'tanggal.unique' => 'Tanggal ini sudah ditutup buku, barang masuk tidak dapat dicatat.',
            'item.required' => 'Isi minimal satu baris belanja.',
            'item.min' => 'Isi minimal satu baris belanja.',
            'item.*.bahan_baku_id.required' => 'Pilih bahan baku.',
            'item.*.bahan_baku_id.integer' => 'Pilihan bahan baku tidak valid.',
            'item.*.bahan_baku_id.exists' => 'Bahan baku tidak ditemukan.',
            'item.*.bahan_baku_id.distinct' => 'Bahan yang sama ada di dua baris, gabungkan jumlahnya.',
        ];
    }

    // Nama kolom di pesan kesalahan. Tanda * berlaku untuk semua baris.
    public function attributes(): array
    {
        return [
            'tanggal' => 'Tanggal',
            'item.*.jumlah' => 'Jumlah',
            'item.*.total_harga' => 'Total harga',
        ];
    }
}
