<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\Menu;
use App\Models\PemakaianBahan;
use App\Models\User;
use App\Services\TransaksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Menguji tabel pemakaian_bahan: pemakaian disimpan saat transaksi terjadi,
// sehingga mengubah resep tidak mengubah riwayat pemakaian (data peramalan).
// Berjalan di SQLite memori (phpunit.xml), bukan di basis data lalapan_cak_kus.
class PemakaianBahanTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private BahanBaku $beras;
    private BahanBaku $minyak;
    private Menu $nasiGoreng;
    private Menu $nasiPutih;

    protected function setUp(): void
    {
        parent::setUp();
        // Jam dikunci pukul 10.00 supaya "hari ini" sama kapan pun tes dijalankan
        // (pukul 00.00 sampai 03.00 hari usaha masih kemarin; itu diuji di HariUsahaTest).
        Carbon::setTestNow('2026-11-18 10:00:00');

        $this->owner = User::create(['name' => 'Owner Uji', 'email' => 'owner@uji.test', 'peran' => 'owner', 'password' => 'rahasia123']);
        $this->beras = BahanBaku::create(['nama' => 'Beras', 'satuan' => 'kg', 'stok' => 10, 'stok_minimum' => 1, 'harga_rata_rata' => 13000]);
        $this->minyak = BahanBaku::create(['nama' => 'Minyak Goreng', 'satuan' => 'liter', 'stok' => 5, 'stok_minimum' => 1, 'harga_rata_rata' => 17000]);

        // Dua menu yang sama-sama memakai Beras.
        $this->nasiGoreng = Menu::create(['nama' => 'Nasi Goreng', 'kategori' => 'utama', 'harga_jual' => 13000]);
        $this->nasiGoreng->bahanBaku()->sync([$this->beras->id => ['jumlah' => 0.2], $this->minyak->id => ['jumlah' => 0.03]]);
        $this->nasiPutih = Menu::create(['nama' => 'Nasi Putih', 'kategori' => 'tambahan', 'harga_jual' => 5000]);
        $this->nasiPutih->bahanBaku()->sync([$this->beras->id => ['jumlah' => 0.15]]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // Uji b: transaksi tersimpan, lalu resep diubah. Pemakaian tanggal transaksi itu tidak berubah.
    public function test_mengubah_resep_tidak_mengubah_pemakaian_yang_sudah_tercatat(): void
    {
        $tanggal = today()->toDateString();
        app(TransaksiService::class)->simpan($tanggal, [
            ['menu_id' => $this->nasiGoreng->id, 'jumlah' => 3], // beras 3 x 0,2 = 0,6
            ['menu_id' => $this->nasiPutih->id, 'jumlah' => 2],  // beras 2 x 0,15 = 0,3
        ], $this->owner->id, 'qris', null);

        $sebelum = BahanBaku::getPemakaianHarian($this->beras->id, $tanggal, $tanggal);
        $this->assertEqualsWithDelta(0.9, $sebelum[$tanggal], 1e-9);

        // Resep diubah: Beras Nasi Goreng 0,2 -> 1,5, dan Beras dihapus dari Nasi Putih.
        $this->nasiGoreng->bahanBaku()->updateExistingPivot($this->beras->id, ['jumlah' => 1.5]);
        $this->nasiPutih->bahanBaku()->detach($this->beras->id);

        $sesudah = BahanBaku::getPemakaianHarian($this->beras->id, $tanggal, $tanggal);
        $this->assertSame($sebelum, $sesudah);
    }

    // Uji c: transaksi baru membuat baris pemakaian_bahan, dan stok berkurang sebesar jumlah itu.
    public function test_pengurangan_stok_sama_dengan_jumlah_pemakaian(): void
    {
        $transaksi = app(TransaksiService::class)->simpan(today()->toDateString(), [
            ['menu_id' => $this->nasiGoreng->id, 'jumlah' => 3],
            ['menu_id' => $this->nasiPutih->id, 'jumlah' => 2],
        ], $this->owner->id, 'tunai', 50000);

        // Satu baris per (detail x bahan): Nasi Goreng 2 bahan + Nasi Putih 1 bahan = 3 baris.
        $pemakaian = PemakaianBahan::whereIn('detail_transaksi_id', $transaksi->detailTransaksi()->pluck('id'))->get();
        $this->assertCount(3, $pemakaian);

        // Stok berkurang tepat sebesar jumlah pemakaian tiap bahan.
        foreach ([$this->beras, $this->minyak] as $bahan) {
            $dipakai = (float) $pemakaian->where('bahan_baku_id', $bahan->id)->sum('jumlah');
            $this->assertEqualsWithDelta((float) $bahan->stok - $dipakai, (float) $bahan->fresh()->stok, 1e-9, $bahan->nama);
        }
        $this->assertEqualsWithDelta(9.1, (float) $this->beras->fresh()->stok, 1e-9);  // 10 - 0,6 - 0,3
        $this->assertEqualsWithDelta(4.91, (float) $this->minyak->fresh()->stok, 1e-9); // 5 - 3 x 0,03
    }

    // Hari yang ada transaksinya tetapi tidak memakai bahan ini tetap muncul dengan nilai 0.
    public function test_hari_tanpa_pemakaian_bahan_ini_bernilai_nol(): void
    {
        $tanggal = today()->toDateString();
        $menuLain = Menu::create(['nama' => 'Es Teh', 'kategori' => 'utama', 'harga_jual' => 3000]);
        $menuLain->bahanBaku()->sync([$this->minyak->id => ['jumlah' => 0.001]]);

        app(TransaksiService::class)->simpan($tanggal, [['menu_id' => $menuLain->id, 'jumlah' => 1]], $this->owner->id, 'qris', null);

        $this->assertSame([$tanggal => 0.0], BahanBaku::getPemakaianHarian($this->beras->id, $tanggal, $tanggal));
    }
}
