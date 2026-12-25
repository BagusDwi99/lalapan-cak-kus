<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\BarangMasuk;
use App\Models\Menu;
use App\Models\TutupBuku;
use App\Models\User;
use App\Services\TransaksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Menguji tanggal belanja dan ringkasan rekomendasi di formulir Tambah Barang Masuk.
// Berjalan di SQLite memori (phpunit.xml), bukan di basis data lalapan_cak_kus.
class BarangMasukTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Jam dikunci pukul 10.00 supaya "hari ini" sama kapan pun tes dijalankan
        // (pukul 00.00 sampai 03.00 hari usaha masih kemarin; itu diuji di HariUsahaTest).
        Carbon::setTestNow('2026-11-18 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function owner(): User
    {
        return User::create(['name' => 'Owner Uji', 'email' => 'owner@uji.test', 'peran' => 'owner', 'password' => 'rahasia123']);
    }

    private function bahan(): BahanBaku
    {
        return BahanBaku::create(['nama' => 'Beras', 'satuan' => 'kg', 'stok' => 10, 'stok_minimum' => 5, 'harga_rata_rata' => 12000]);
    }

    public function test_tanggal_besok_ditolak_server(): void
    {
        $owner = $this->owner();
        $bahan = $this->bahan();
        $isian = [
            'tanggal' => today()->addDay()->toDateString(),
            'item' => [['bahan_baku_id' => $bahan->id, 'jumlah' => '5', 'total_harga' => '60.000']],
        ];

        // Pratinjau (modal ringkasan) menolak dengan pesan yang diminta.
        $this->actingAs($owner)->postJson('/barang-masuk/pratinjau', $isian)
            ->assertStatus(422)
            ->assertJsonPath('errors.tanggal.0', 'Tanggal belanja tidak boleh melewati hari ini.');

        // Simpan langsung (melewati formulir) juga ditolak, dan stok tidak berubah.
        $this->actingAs($owner)->post('/barang-masuk', $isian)
            ->assertSessionHasErrors(['tanggal' => 'Tanggal belanja tidak boleh melewati hari ini.']);
        $this->assertDatabaseCount('barang_masuk', 0);
        $this->assertEquals(10, $bahan->fresh()->stok);
    }

    public function test_tanggal_kemarin_tetap_diterima(): void
    {
        $owner = $this->owner();
        $bahan = $this->bahan();

        $this->actingAs($owner)->postJson('/barang-masuk/pratinjau', [
            'tanggal' => today()->subDay()->toDateString(),
            'item' => [['bahan_baku_id' => $bahan->id, 'jumlah' => '5', 'total_harga' => '60.000']],
        ])->assertOk();
    }

    public function test_barang_masuk_pada_tanggal_sudah_tutup_buku_tersimpan_dan_angka_tutup_buku_tetap(): void
    {
        $owner = $this->owner();
        $bahan = $this->bahan();
        $menu = Menu::create(['nama' => 'Nasi Goreng', 'kategori' => 'utama', 'harga_jual' => 15000]);
        $menu->bahanBaku()->sync([$bahan->id => ['jumlah' => 0.2]]);
        $kemarin = today()->subDay()->toDateString();

        // Penjualan kemarin, lalu kemarin ditutup buku lewat alur yang sebenarnya.
        app(TransaksiService::class)->simpan($kemarin, [['menu_id' => $menu->id, 'jumlah' => 2]], $owner->id, 'tunai', 50000);
        $this->actingAs($owner)->post('/transaksi-harian/tutup-buku', ['tanggal' => $kemarin]);
        $sebelum = TutupBuku::firstOrFail()->only(['total_penjualan', 'total_tunai', 'total_qris', 'total_laba']);

        // Barang masuk bertanggal kemarin: pratinjau dan simpan diterima.
        $isian = ['tanggal' => $kemarin, 'item' => [['bahan_baku_id' => $bahan->id, 'jumlah' => '5', 'total_harga' => '65.000']]];
        $this->actingAs($owner)->postJson('/barang-masuk/pratinjau', $isian)->assertOk();
        $this->actingAs($owner)->post('/barang-masuk', $isian)->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseCount('barang_masuk', 1);
        $this->assertEquals(today()->subDay(), BarangMasuk::first()->tanggal);
        // Angka yang dibekukan tutup buku tidak berubah.
        $this->assertSame($sebelum, TutupBuku::firstOrFail()->only(['total_penjualan', 'total_tunai', 'total_qris', 'total_laba']));
    }

    public function test_ringkasan_menyebut_bahan_tanpa_prediksi(): void
    {
        $owner = $this->owner();
        $this->bahan(); // tanpa transaksi, jadi datanya belum cukup untuk prediksi

        $this->actingAs($owner)->get('/barang-masuk/create')
            ->assertOk()
            ->assertSee('Belum ada prediksi: Beras.')
            ->assertDontSee('bahan perlu dibeli');
    }
}
