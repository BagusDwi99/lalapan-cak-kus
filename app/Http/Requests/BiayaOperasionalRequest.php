<?php

namespace App\Http\Requests;

use App\Models\BiayaOperasional;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// Aturan validasi tambah dan ubah biaya operasional. Satu permintaan = satu kali bayar.
//
// Semua jenis : tanggal wajib dan tidak boleh melewati hari ini (tanggal lampau boleh, untuk biaya
//               yang lupa dicatat); jumlah wajib dan lebih dari nol.
// bulanan     : nama wajib; satu nama hanya sekali dalam satu bulan (tidak peka huruf besar/kecil).
// gas         : nama otomatis "Gas LPG"; jumlah tabung wajib, bilangan bulat 1 sampai 20; boleh berkali-kali.
// tak_terduga : nama barang/keperluan wajib; boleh berkali-kali.
//
// Saat MENGUBAH, jenis diambil dari biaya yang diubah (jenis tidak bisa diganti).
class BiayaOperasionalRequest extends FormRequest
{
    // Nilai pilihan "Biaya bulanan baru..." di daftar nama bulanan (nama diambil dari kolom teks).
    public const NAMA_BARU = '__baru__';

    public function authorize(): bool
    {
        return true;
    }

    // Biaya yang sedang diubah (null saat menambah).
    private function biayaDiubah(): ?BiayaOperasional
    {
        return $this->route('biaya_operasional');
    }

    // Dijalankan sebelum validasi:
    // - Jenis: dari biaya yang diubah, atau dari pilihan jenis di formulir Tambah Biaya.
    // - Formulir Tambah Biaya punya tiga kelompok isian bernama gas[...], bulanan[...], tak_terduga[...]
    //   (supaya tetap bisa dikirim tanpa JavaScript, saat ketiga kelompok tampil sekaligus).
    //   Hanya kelompok jenis yang dipilih yang dipakai: isiannya dipindah ke nama, tanggal, jumlah, jumlah_tabung.
    //   Bulanan: nama dari pilihan daftar, atau dari kolom "Biaya bulanan baru" jika itu yang dipilih.
    //   Formulir ubah mengirim nama, tanggal, jumlah, jumlah_tabung langsung (tanpa kelompok).
    // - Nama gas selalu "Gas LPG". Nama lain dirapikan: spasi di awal/akhir dibuang, spasi ganda menjadi satu.
    // - Jumlah diketik dengan titik ribuan ("2.500.000") -> angka murni 2500000.
    protected function prepareForValidation(): void
    {
        $jenis = $this->biayaDiubah()?->jenis ?? $this->input('jenis');

        $kelompok = is_string($jenis) ? $this->input($jenis) : null;
        if (is_array($kelompok)) {
            $pilihan = $kelompok['nama_pilihan'] ?? null;
            $this->merge([
                'nama' => $pilihan !== null && $pilihan !== '' && $pilihan !== self::NAMA_BARU ? $pilihan : ($kelompok['nama'] ?? null),
                'tanggal' => $kelompok['tanggal'] ?? null,
                'jumlah' => $kelompok['jumlah'] ?? null,
                'jumlah_tabung' => $kelompok['jumlah_tabung'] ?? null,
            ]);
        }

        $data = ['jenis' => $jenis];

        if ($jenis === 'gas') {
            $data['nama'] = BiayaOperasional::NAMA_GAS;
        } elseif (is_string($this->nama)) {
            $data['nama'] = preg_replace('/\s+/', ' ', trim($this->nama));
        }
        if (is_string($this->jumlah)) {
            $jumlah = str_replace([' ', 'Rp', '.'], '', $this->jumlah);
            $data['jumlah'] = str_replace(',', '.', $jumlah);
        }
        if (is_string($this->jumlah_tabung)) {
            $data['jumlah_tabung'] = trim($this->jumlah_tabung);
        }

        $this->merge($data);
    }

    public function rules(): array
    {
        return [
            'jenis' => ['required', Rule::in(array_keys(BiayaOperasional::JENIS))],
            'nama' => ['required', 'string', 'max:255'],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            // before_or_equal:today = tidak boleh melewati hari ini (zona waktu aplikasi).
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            // Hanya untuk gas: wajib, bilangan bulat 1 sampai 20. Jenis lain tidak memakainya.
            'jumlah_tabung' => [
                Rule::requiredIf($this->input('jenis') === 'gas'),
                'nullable', 'integer', 'between:' . BiayaOperasional::TABUNG_MIN . ',' . BiayaOperasional::TABUNG_MAKS,
            ],
        ];
    }

    // Biaya BULANAN: satu nama hanya sekali dalam satu bulan (bulan dari tanggal bayarnya).
    // Saat mengubah, baris itu sendiri tidak dihitung. Pesannya menyebut tanggal dan jumlah yang sudah
    // tercatat, dan id biaya itu dikirim lewat session supaya formulir bisa menampilkan tautan ubahnya.
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->input('jenis') !== 'bulanan' || $validator->errors()->hasAny(['jenis', 'nama', 'tanggal'])) {
                    return;
                }

                $bulan = Carbon::parse($this->input('tanggal'));
                // LOWER(...) di kedua sisi: tidak peka huruf besar/kecil, juga di SQLite (feature test).
                $sudahAda = BiayaOperasional::where('jenis', 'bulanan')
                    ->dalamBulan($bulan)
                    ->whereRaw('LOWER(nama) = ?', [mb_strtolower($this->input('nama'))])
                    ->when($this->biayaDiubah(), fn ($query, $biaya) => $query->whereKeyNot($biaya->id))
                    ->first();

                if ($sudahAda) {
                    $namaBulan = BiayaOperasional::namaBulan($bulan);
                    $validator->errors()->add('nama',
                        "{$sudahAda->nama} untuk {$namaBulan} sudah dicatat tanggal " . $sudahAda->tanggal->format('d/m/Y')
                        . ' sebesar ' . rupiah($sudahAda->jumlah) . '.');
                    $this->session()->flash('biayaGanda', ['id' => $sudahAda->id, 'teks' => "Ubah {$sudahAda->nama} {$namaBulan}"]);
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
            'jenis.in' => 'Jenis biaya tidak valid.',
            'tanggal.date_format' => 'Tanggal tidak valid.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh melewati hari ini.',
            'jumlah_tabung.integer' => 'Jumlah tabung harus bilangan bulat.',
            'jumlah_tabung.between' => 'Jumlah tabung antara :min sampai :max.',
        ];
    }

    public function attributes(): array
    {
        return [
            'jenis' => 'Jenis biaya',
            'nama' => $this->input('jenis') === 'tak_terduga' ? 'Nama barang/keperluan' : 'Nama biaya',
            'jumlah' => 'Jumlah',
            'tanggal' => 'Tanggal',
            'jumlah_tabung' => 'Jumlah tabung',
        ];
    }

    // Data yang disimpan ke tabel biaya_operasional. Jumlah tabung hanya untuk gas.
    public function dataBiaya(): array
    {
        $jenis = $this->validated('jenis');

        return [
            'jenis' => $jenis,
            'nama' => $this->validated('nama'),
            'jumlah' => $this->validated('jumlah'),
            'jumlah_tabung' => $jenis === 'gas' ? (int) $this->validated('jumlah_tabung') : null,
            'tanggal' => $this->validated('tanggal'),
        ];
    }
}
