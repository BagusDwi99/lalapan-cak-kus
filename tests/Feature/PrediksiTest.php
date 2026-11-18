<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\User;
use App\Services\PrediksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Menguji pembulatan "Perlu Dibeli" dan tabel ringkasan di halaman Prediksi.
// Berjalan di SQLite memori (phpunit.xml), bukan di basis data lalapan_cak_kus.
class PrediksiTest extends TestCase
{
    use RefreshDatabase;

    public function test_pembulatan_perlu_dibeli_mengikuti_satuan(): void
    {
        $prediksi = app(PrediksiService::class);

        // Satuan hitungan: ke atas ke bilangan bulat.
        $this->assertSame(15.0, $prediksi->bulatkanPembelian(14.8, 'potong'));
        $this->assertSame(3.0, $prediksi->bulatkanPembelian(2.01, 'ekor'));
        $this->assertSame(4.0, $prediksi->bulatkanPembelian(4, 'butir'));
        $this->assertSame(1.0, $prediksi->bulatkanPembelian(0.2, 'bungkus'));

        // kg dan liter: ke atas satu angka desimal; 2,7 tetap 2,7 (bukan 2,8 karena sisa pecahan komputer).
        $this->assertSame(2.7, $prediksi->bulatkanPembelian(2.63, 'kg'));
        $this->assertSame(2.7, $prediksi->bulatkanPembelian(2.7, 'kg'));
        $this->assertSame(0.4, $prediksi->bulatkanPembelian(0.31, 'liter'));

        // Tidak perlu membeli tetap nol.
        $this->assertSame(0.0, $prediksi->bulatkanPembelian(0, 'kg'));
    }

    public function test_ringkasan_tampil_tanpa_memilih_bahan(): void
    {
        $owner = User::create(['name' => 'Owner Uji', 'email' => 'owner@uji.test', 'peran' => 'owner', 'password' => 'rahasia123']);
        BahanBaku::create(['nama' => 'Beras', 'satuan' => 'kg', 'stok' => 10, 'stok_minimum' => 5, 'harga_rata_rata' => 12000]);

        $this->actingAs($owner)->get('/prediksi')
            ->assertOk()
            ->assertSee('Kebutuhan hari ini untuk semua bahan')
            ->assertSee('Data belum cukup')
            ->assertSee('n = 3 hari')
            ->assertDontSee('Periode: 3 hari');
    }
}
