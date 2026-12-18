<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Aturan validasi formulir tambah dan ubah menu, termasuk komposisi bahan bakunya.
//
// Komposisi dikirim dari formulir dalam bentuk array, contoh:
//   komposisi[0][bahan_baku_id] = 1, komposisi[0][jumlah] = 1
//   komposisi[1][bahan_baku_id] = 6, komposisi[1][jumlah] = 0.15
class MenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Merapikan isian sebelum divalidasi:
    // - Harga jual diketik dengan titik ribuan ("13.000") -> 13000.
    // - Jumlah per porsi boleh memakai koma desimal ("0,15") -> 0.15. Jika ada koma, titik dianggap ribuan.
    // - Kotak centang "Masih dijual": tercentang = true, tidak tercentang (tidak terkirim) = false.
    protected function prepareForValidation(): void
    {
        $data = ['dijual' => $this->boolean('dijual')];

        if (is_string($this->harga_jual)) {
            $harga = str_replace([' ', 'Rp', '.'], '', $this->harga_jual);
            $data['harga_jual'] = str_replace(',', '.', $harga);
        }

        if (is_array($this->komposisi)) {
            $data['komposisi'] = array_map(function ($baris) {
                if (is_array($baris) && is_string($baris['jumlah'] ?? null)) {
                    $jumlah = str_replace(' ', '', $baris['jumlah']);
                    if (str_contains($jumlah, ',')) {
                        $jumlah = str_replace(',', '.', str_replace('.', '', $jumlah));
                    }
                    $baris['jumlah'] = $jumlah;
                }

                return $baris;
            }, $this->komposisi);
        }

        $this->merge($data);
    }

    public function rules(): array
    {
        $aturan = [
            'nama' => ['required', 'string', 'max:255', Rule::unique('menu', 'nama')->ignore($this->route('menu'))],
            // in: hanya boleh salah satu dari dua pilihan ini.
            'kategori' => ['required', Rule::in(['utama', 'tambahan'])],
            'harga_jual' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'dijual' => ['required', 'boolean'],

            // Minimal satu baris komposisi.
            'komposisi' => ['required', 'array', 'min:1'],

            // Tanda * berarti aturan berlaku untuk setiap baris komposisi.
            // exists: bahan baku harus benar-benar ada di tabel bahan_baku.
            // distinct: bahan baku yang sama tidak boleh dipilih di dua baris.
            'komposisi.*.bahan_baku_id' => ['required', 'integer', 'exists:bahan_baku,id', 'distinct'],
            // decimal:0,3: paling banyak 3 angka di belakang koma, sama dengan kolom jumlah decimal(10,3).
            // Tanpa ini 0,1234 tersimpan 0,123 sehingga modal di formulir berbeda dengan di daftar.
            'komposisi.*.jumlah' => ['required', 'numeric', 'gt:0', 'max:999999', 'decimal:0,3'],
        ];

        // Khusus Ubah Menu (ada {menu} di alamat): versi resep saat halaman dibuka, dan menu lain yang
        // dicentang di panel "Ubah juga di menu lain?" beserta versi resepnya masing-masing.
        // Apakah menu yang dicentang benar-benar cocok diperiksa lagi di MenuController::update().
        $menu = $this->route('menu');
        if ($menu) {
            $aturan['versi_resep'] = ['required', 'string'];
            $aturan['samakan'] = ['nullable', 'array'];
            // not_in: menu yang sedang diubah tidak boleh ikut dicentang sebagai "menu lain".
            $aturan['samakan.*'] = ['integer', 'distinct', 'exists:menu,id', Rule::notIn([$menu->id])];
            $aturan['versi_menu'] = ['nullable', 'array'];
            $aturan['versi_menu.*'] = ['string'];
        }

        return $aturan;
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'numeric' => ':attribute harus berupa angka.',
            'gt' => ':attribute harus lebih dari nol.',
            'max.numeric' => ':attribute terlalu besar.',
            'max.string' => ':attribute maksimal :max karakter.',
            'nama.unique' => 'Menu dengan nama ini sudah ada.',
            'kategori.required' => 'Kategori wajib dipilih.',
            'kategori.in' => 'Kategori harus Menu Utama atau Tambahan.',
            'komposisi.required' => 'Komposisi wajib diisi minimal satu bahan baku.',
            'komposisi.min' => 'Komposisi wajib diisi minimal satu bahan baku.',
            'komposisi.*.bahan_baku_id.required' => 'Pilih bahan baku.',
            'komposisi.*.bahan_baku_id.integer' => 'Pilihan bahan baku tidak valid.',
            'komposisi.*.bahan_baku_id.exists' => 'Bahan baku tidak ditemukan.',
            'komposisi.*.bahan_baku_id.distinct' => 'Bahan baku ini sudah dipilih di baris lain.',
            'komposisi.*.jumlah.decimal' => 'Jumlah per porsi paling banyak 3 angka di belakang koma.',
            'versi_resep.required' => 'Perubahan belum disimpan. Muat ulang halaman, lalu ulangi perubahan Anda.',
            'versi_resep.string' => 'Perubahan belum disimpan. Muat ulang halaman, lalu ulangi perubahan Anda.',
            'samakan.array' => 'Pilihan menu lain tidak valid. Muat ulang halaman lalu coba lagi.',
            'samakan.*.integer' => 'Pilihan menu lain tidak valid. Muat ulang halaman lalu coba lagi.',
            'samakan.*.distinct' => 'Menu lain yang sama tercentang dua kali. Muat ulang halaman lalu coba lagi.',
            'samakan.*.exists' => 'Menu lain yang dicentang tidak ditemukan. Muat ulang halaman lalu coba lagi.',
            'samakan.*.not_in' => 'Menu yang sedang diubah tidak bisa dicentang sebagai menu lain.',
            'versi_menu.array' => 'Pilihan menu lain tidak valid. Muat ulang halaman lalu coba lagi.',
            'versi_menu.*.string' => 'Pilihan menu lain tidak valid. Muat ulang halaman lalu coba lagi.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'Nama menu',
            'kategori' => 'Kategori',
            'harga_jual' => 'Harga jual',
            'komposisi.*.jumlah' => 'Jumlah per porsi',
        ];
    }

    // Data untuk tabel menu: nama, kategori, harga jual, dan status jual.
    public function dataMenu(): array
    {
        return $this->safe()->only(['nama', 'kategori', 'harga_jual', 'dijual']);
    }

    // Data untuk tabel pivot menu_bahan_baku, dalam bentuk yang dipahami sync():
    //   [bahan_baku_id => ['jumlah' => ...], ...]
    // contoh: [1 => ['jumlah' => 1], 6 => ['jumlah' => 0.15]]
    public function dataKomposisi(): array
    {
        $hasil = [];

        foreach ($this->validated('komposisi') as $baris) {
            $hasil[$baris['bahan_baku_id']] = ['jumlah' => $baris['jumlah']];
        }

        return $hasil;
    }
}
