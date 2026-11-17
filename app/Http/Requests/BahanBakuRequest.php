<?php

namespace App\Http\Requests;

use App\Models\BahanBaku;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// Aturan validasi formulir tambah dan ubah bahan baku.
// Laravel menjalankan validasi ini otomatis sebelum method controller dipanggil.
// Jika gagal, pengguna dikembalikan ke formulir beserta pesan kesalahannya.
//
// Stok dan harga rata-rata TIDAK ada di formulir ini. Bahan baru selalu mulai dari stok 0 dan
// harga 0; stok pertama dicatat lewat Barang Masuk supaya harga belinya ikut tercatat.
class BahanBakuRequest extends FormRequest
{
    // Semua pengguna yang sudah login boleh mengirim formulir ini (rute sudah dibatasi untuk owner).
    public function authorize(): bool
    {
        return true;
    }

    // Merapikan isian sebelum divalidasi.
    protected function prepareForValidation(): void
    {
        $data = [];

        // Nama: buang spasi di awal dan akhir, dan gabungkan spasi ganda menjadi satu.
        // Contoh: "  Telur   Ayam " -> "Telur Ayam". \s+ = satu atau lebih spasi/tab berturut-turut.
        if ($this->has('nama')) {
            $data['nama'] = trim(preg_replace('/\s+/u', ' ', (string) $this->input('nama')));
        }

        // Stok minimum boleh ditulis dengan koma desimal gaya Indonesia: "4,3" -> "4.3".
        // Jika ada koma, titik dianggap pemisah ribuan dan dibuang dulu ("1.234,5" -> "1234.5").
        if ($this->has('stok_minimum')) {
            $teks = str_replace(' ', '', (string) $this->input('stok_minimum'));
            if (str_contains($teks, ',')) {
                $teks = str_replace(['.', ','], ['', '.'], $teks);
            }
            $data['stok_minimum'] = $teks;
        }

        // Satuan yang terkunci ditampilkan sebagai teks saja, jadi tidak ikut terkirim.
        // Nilai lamanya dipakai supaya aturan "wajib diisi" tetap terpenuhi.
        $bahanBaku = $this->route('bahan_baku');
        if ($bahanBaku && ! $this->filled('satuan')) {
            $data['satuan'] = $bahanBaku->satuan;
        }

        $this->merge($data);
    }

    public function rules(): array
    {
        // Saat mengubah, ambil data bahan baku yang sedang diubah dari alamat URL. Saat menambah, null.
        $bahanBaku = $this->route('bahan_baku');

        // Satuan dari daftar pilihan. Satuan lama milik bahan ini tetap sah walaupun tidak ada di daftar.
        $satuanSah = BahanBaku::DAFTAR_SATUAN;
        if ($bahanBaku) {
            $satuanSah[] = $bahanBaku->satuan;
        }

        return [
            // Spasi sudah dirapikan di prepareForValidation(). min:2 = minimal 2 karakter.
            // Regex: diawali huruf (\p{L} = huruf apa pun), lalu hanya huruf, spasi, tanda hubung,
            // dan tanda kurung. Contoh sah: "Tempe", "Cabai (rawit)", "Kol-Kubis". Tidak sah: "Tempe123", "//".
            // Flag u: membaca teks sebagai UTF-8 supaya huruf seperti é tetap dianggap huruf.
            // unique: nama tidak boleh sama dengan bahan lain; ignore() supaya nama milik data itu
            // sendiri tidak dihitung sebagai duplikat saat mengubah.
            'nama' => ['required', 'string', 'min:2', 'max:255', 'regex:/^\p{L}[\p{L}\s\-()]*$/u', Rule::unique('bahan_baku', 'nama')->ignore($bahanBaku)],
            'satuan' => ['required', 'string', Rule::in($satuanSah)],
            'stok_minimum' => ['required', 'numeric', 'min:0', 'max:9999999'],
        ];
    }

    // Pemeriksaan tambahan: satuan bahan yang sudah dipakai tidak boleh diubah, walaupun permintaannya
    // dikirim langsung tanpa lewat formulir.
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $bahanBaku = $this->route('bahan_baku');
                if ($bahanBaku && $bahanBaku->satuanTerkunci() && $this->input('satuan') !== $bahanBaku->satuan) {
                    $validator->errors()->add('satuan', 'Satuan tidak bisa diubah karena sudah dipakai di resep atau pembelian.');
                }
            },
        ];
    }

    // Pesan kesalahan dalam bahasa Indonesia.
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'numeric' => ':attribute harus berupa angka, contoh 4,5.',
            'min.numeric' => ':attribute tidak boleh negatif.',
            'max.numeric' => ':attribute terlalu besar.',
            'max.string' => ':attribute maksimal :max karakter.',
            'nama.min' => 'Nama bahan baku minimal 2 karakter.',
            'nama.regex' => 'Nama bahan baku hanya boleh berisi huruf, spasi, tanda hubung (-), dan tanda kurung.',
            'nama.unique' => 'Bahan baku dengan nama ini sudah ada.',
            'satuan.in' => 'Pilih satuan dari daftar.',
        ];
    }

    // Nama kolom yang ditampilkan di pesan kesalahan.
    public function attributes(): array
    {
        return [
            'nama' => 'Nama',
            'satuan' => 'Satuan',
            'stok_minimum' => 'Stok minimum',
        ];
    }
}
