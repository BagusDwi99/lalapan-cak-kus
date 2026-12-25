<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\Menu;
use App\Models\User;
use App\Services\LaporanService;
use App\Services\TransaksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Menguji laporan persediaan: angka pemakaian berasal dari pemakaian_bahan (dicatat saat transaksi),
// sehingga mengubah resep setelah transaksi tidak mengubah laporan untuk tanggal itu.
// Berjalan di SQLite memori (phpunit.xml), bukan di basis data lalapan_cak_kus.
class LaporanPersediaanTest extends TestCase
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

    public function test_mengubah_resep_tidak_mengubah_pemakaian_di_laporan_persediaan(): void
    {
        $owner = User::create(['name' => 'Owner Uji', 'email' => 'owner@uji.test', 'peran' => 'owner', 'password' => 'rahasia123']);
        $beras = BahanBaku::create(['nama' => 'Beras', 'satuan' => 'kg', 'stok' => 10, 'stok_minimum' => 1, 'harga_rata_rata' => 13000]);
        $menu = Menu::create(['nama' => 'Nasi Putih', 'kategori' => 'tambahan', 'harga_jual' => 5000]);
        $menu->bahanBaku()->sync([$beras->id => ['jumlah' => 0.15]]);

        $tanggal = today()->toDateString();
        app(TransaksiService::class)->simpan($tanggal, [['menu_id' => $menu->id, 'jumlah' => 4]], $owner->id, 'qris', null);

        $barisBeras = fn () => collect(app(LaporanService::class)->persediaan($tanggal, $tanggal)['baris'])->firstWhere('nama', 'Beras');

        // 4 porsi x 0,15 kg = 0,6 kg terpakai; stok awal hari itu 10 kg, stok akhir 9,4 kg.
        $sebelum = $barisBeras();
        $this->assertEqualsWithDelta(0.6, $sebelum['terpakai'], 1e-9);
        $this->assertEqualsWithDelta(10, $sebelum['stokAwal'], 1e-9);
        $this->assertEqualsWithDelta(9.4, $sebelum['stokAkhir'], 1e-9);

        // Resep diubah setelah transaksi: 0,15 kg menjadi 1,5 kg per porsi.
        $menu->bahanBaku()->updateExistingPivot($beras->id, ['jumlah' => 1.5]);

        // Angka laporan untuk tanggal transaksi itu tidak berubah.
        $this->assertSame($sebelum, $barisBeras());
    }
}
