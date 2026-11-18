<?php

namespace App\Http\Requests;

use App\Models\BiayaOperasional;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

// Validasi formulir "Salin dari bulan lalu": banyak biaya sekaligus ke satu bulan tujuan.
//
// Isian yang dikirim, contoh:
//   bulan = 12, tahun = 2026                        (bulan tujuan)
//   item[0][salin] = 1, item[0][nama] = Listrik, item[0][jumlah] = 450.000
//   item[1][nama] = Air, item[1][jumlah] = 150.000  (tidak dicentang: tidak disalin)
// Hanya baris yang dicentang yang divalidasi dan disimpan.
class SalinBiayaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Sebelum validasi: buang baris yang tidak dicentang (nomor baris asli tetap,
    // supaya pesan galat muncul di baris yang benar), lalu rapikan jumlah "450.000" -> 450000.
    protected function prepareForValidation(): void
    {
        $item = [];
        foreach ((array) $this->input('item', []) as $nomor => $baris) {
            if (! is_array($baris) || empty($baris['salin'])) {
                continue;
            }
            $jumlah = is_string($baris['jumlah'] ?? null) ? str_replace([' ', 'Rp', '.'], '', $baris['jumlah']) : ($baris['jumlah'] ?? null);
            $item[$nomor] = [
                'nama' => is_string($baris['nama'] ?? null) ? trim($baris['nama']) : null,
                'jumlah' => is_string($jumlah) ? str_replace(',', '.', $jumlah) : $jumlah,
            ];
        }

        $data = ['item' => $item];
        if (is_numeric($this->input('bulan')) && is_numeric($this->input('tahun'))) {
            $data['periode'] = sprintf('%04d-%02d-01', $this->input('tahun'), $this->input('bulan'));
        }
        $this->merge($data);
    }

    public function rules(): array
    {
        return [
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'item' => ['required', 'array', 'min:1'],
            'item.*.nama' => ['required', 'string', 'max:255', 'distinct'],
            'item.*.jumlah' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'item.required' => 'Pilih minimal satu biaya untuk disalin.',
            'item.min' => 'Pilih minimal satu biaya untuk disalin.',
            'required' => ':attribute wajib diisi.',
            'numeric' => ':attribute harus berupa angka.',
            'gt' => ':attribute harus lebih dari nol.',
            'max.numeric' => ':attribute terlalu besar.',
            'distinct' => ':attribute muncul dua kali.',
            'integer' => ':attribute tidak valid.',
            'between' => ':attribute tidak valid.',
        ];
    }

    // Nama isian di pesan galat menyebut nama biayanya, contoh "Jumlah Listrik harus lebih dari nol."
    public function attributes(): array
    {
        $nama = ['bulan' => 'Bulan tujuan', 'tahun' => 'Tahun tujuan'];
        foreach ((array) $this->input('item', []) as $nomor => $baris) {
            $namaBiaya = is_array($baris) && is_string($baris['nama'] ?? null) ? $baris['nama'] : 'baris ' . ($nomor + 1);
            $nama["item.$nomor.nama"] = "Nama biaya {$namaBiaya}";
            $nama["item.$nomor.jumlah"] = "Jumlah {$namaBiaya}";
        }

        return $nama;
    }

    // Biaya yang namanya sudah ada di bulan tujuan ditolak (bisa terjadi jika dicatat di tab lain
    // setelah formulir ini dibuka).
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }
                $periode = Carbon::parse($this->input('periode'));
                foreach ($this->input('item') as $nomor => $baris) {
                    if (BiayaOperasional::where('nama', $baris['nama'])->whereDate('periode', $periode)->exists()) {
                        $validator->errors()->add("item.$nomor.nama",
                            "{$baris['nama']} untuk " . BiayaOperasional::namaBulan($periode) . ' sudah dicatat.');
                    }
                }
            },
        ];
    }
}
