<?php

namespace App\Http\Requests;

use App\Models\BiayaOperasional;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

// Aturan validasi formulir tambah dan ubah biaya operasional.
// Periode dikirim sebagai dua isian (bulan dan tahun), lalu disimpan
// sebagai tanggal 1 pada bulan itu, contoh: bulan 11 tahun 2026 -> 2026-11-01.
class BiayaOperasionalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Dijalankan sebelum validasi:
    // - Nama dirapikan: spasi di awal/akhir dibuang, spasi berturut-turut menjadi satu ("Gas  LPG" -> "Gas LPG").
    // - Jumlah diketik dengan titik ribuan ("2.500.000") -> angka murni 2500000.
    // - Bulan dan tahun digabung menjadi tanggal periode, untuk memeriksa nama yang sama dalam satu periode.
    protected function prepareForValidation(): void
    {
        $data = [];

        if (is_string($this->nama)) {
            $data['nama'] = preg_replace('/\s+/', ' ', trim($this->nama));
        }
        if (is_string($this->jumlah)) {
            $jumlah = str_replace([' ', 'Rp', '.'], '', $this->jumlah);
            $data['jumlah'] = str_replace(',', '.', $jumlah);
        }
        if (is_numeric($this->input('bulan')) && is_numeric($this->input('tahun'))) {
            $data['periode'] = $this->susunPeriode($this->input('bulan'), $this->input('tahun'));
        }

        $this->merge($data);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
        ];
    }

    // Pemeriksaan tambahan KHUSUS FORM UBAH: nama biaya tidak boleh diubah menjadi nama biaya lain
    // PADA PERIODE YANG SAMA (nama yang sama di bulan lain boleh, misalnya "Listrik" setiap bulan).
    // Pesannya menyebut jumlah yang sudah dicatat, dan id biaya itu dikirim lewat session
    // supaya formulir bisa menampilkan tautan ke halaman ubahnya.
    // Di form TAMBAH nama yang sama tidak ditolak: controller menawarkan untuk menambahkan jumlahnya
    // ke biaya yang sudah ada (misalnya gas yang dibeli berkali-kali dalam sebulan).
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->route('biaya_operasional') || $validator->errors()->hasAny(['nama', 'bulan', 'tahun'])) {
                    return;
                }

                $sudahAda = BiayaOperasional::where('nama', $this->input('nama'))
                    ->whereDate('periode', $this->input('periode'))
                    ->when($this->route('biaya_operasional'), fn ($query, $biaya) => $query->whereKeyNot($biaya->id))
                    ->first();

                if ($sudahAda) {
                    $periode = BiayaOperasional::namaBulan(Carbon::parse($this->input('periode')));
                    $validator->errors()->add('nama',
                        "{$sudahAda->nama} untuk {$periode} sudah dicatat (" . rupiah($sudahAda->jumlah) . '). '
                        . 'Ubah biaya itu untuk menambah jumlahnya.');
                    $this->session()->flash('biayaGanda', ['id' => $sudahAda->id, 'teks' => "Ubah {$sudahAda->nama} {$periode}"]);
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'numeric' => ':attribute harus berupa angka.',
            'gt' => ':attribute harus lebih dari nol.',
            'max.numeric' => ':attribute terlalu besar.',
            'max.string' => ':attribute maksimal :max karakter.',
            'integer' => ':attribute tidak valid.',
            'between' => ':attribute tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'Nama biaya',
            'jumlah' => 'Jumlah',
            'bulan' => 'Bulan',
            'tahun' => 'Tahun',
        ];
    }

    // Data yang disimpan ke tabel biaya_operasional.
    public function dataBiaya(): array
    {
        return [
            'nama' => $this->validated('nama'),
            'jumlah' => $this->validated('jumlah'),
            'periode' => $this->susunPeriode($this->validated('bulan'), $this->validated('tahun')),
        ];
    }

    // Contoh: bulan 3, tahun 2026 -> "2026-03-01".
    private function susunPeriode($bulan, $tahun): string
    {
        return sprintf('%04d-%02d-01', $tahun, $bulan);
    }
}
