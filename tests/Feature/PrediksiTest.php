<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\Menu;
use App\Models\User;
use App\Services\PrediksiService;
use App\Services\TransaksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Menguji pembulatan "Perlu Dibeli", tabel ringkasan, dan jendela 30 hari penjualan terakhir di halaman Prediksi.
// Berjalan di SQLite memori (phpunit.xml), bukan di basis data lalapan_cak_kus.
class PrediksiTest extends TestCase
{
    use RefreshDatabase;

    public function test_pembulatan_perlu_dibeli_ke_atas_ke_bilangan_bulat_untuk_semua_satuan(): void
    {
        $prediksi = app(PrediksiService::class);

        // Semua satuan, termasuk kg dan liter: ke atas ke bilangan bulat.
        $this->assertSame(11.0, $prediksi->bulatkanPembelian(10.3));
        $this->assertSame(1.0, $prediksi->bulatkanPembelian(0.4));
        $this->assertSame(3.0, $prediksi->bulatkanPembelian(3));
        $this->assertSame(3.0, $prediksi->bulatkanPembelian(2.63));
        $this->assertSame(15.0, $prediksi->bulatkanPembelian(14.8));

        // Dibulatkan 3 desimal dulu: sisa pecahan komputer tidak menaikkan angka bulat.
        $this->assertSame(3.0, $prediksi->bulatkanPembelian(3.0000001));
        $this->assertSame(3.0, $prediksi->bulatkanPembelian(0.1 + 0.2 + 2.7)); // 3,0000000000000004

        // Tidak perlu membeli tetap nol; nilai negatif menjadi nol (bukan -0).
        $this->assertSame(0.0, $prediksi->bulatkanPembelian(0));
        $this->assertSame(0.0, $prediksi->bulatkanPembelian(-2));
        $this->assertSame('0', (string) $prediksi->bulatkanPembelian(-0.0001));
    }

    /**
     * Membuat bahan Ayam (stok besar) dan menu Ayam Goreng, lalu satu transaksi per tanggal
     * dengan porsi bergantian supaya pemakaiannya tidak datar. Mengembalikan bahan Ayam.
     */
    private function siapkanPenjualan(array $daftarTanggal): BahanBaku
    {
        $owner = User::create(['name' => 'Owner Uji', 'email' => 'owner@uji.test', 'peran' => 'owner', 'password' => 'rahasia123']);
        $ayam = BahanBaku::create(['nama' => 'Ayam', 'satuan' => 'potong', 'stok' => 10000, 'stok_minimum' => 5, 'harga_rata_rata' => 10000]);
        $menu = Menu::create(['nama' => 'Ayam Goreng', 'kategori' => 'utama', 'harga_jual' => 20000]);
        $menu->bahanBaku()->sync([$ayam->id => ['jumlah' => 1]]);

        foreach (array_values($daftarTanggal) as $i => $tanggal) {
            app(TransaksiService::class)->simpan($tanggal, [['menu_id' => $menu->id, 'jumlah' => 3 + $i % 4]], $owner->id, 'qris', null);
        }

        return $ayam->fresh();
    }

    public function test_jeda_tanpa_transaksi_tetap_memakai_30_hari_penjualan_terakhir(): void
    {
        // Hari ini 19/11/2026, belum tutup buku: tanggal akhir 18/11, target 19/11.
        Carbon::setTestNow('2026-11-19 10:00:00');

        // 35 hari berjualan 20/09 s.d. 24/10, lalu jeda 25 hari (25/10 s.d. 18/11) tanpa transaksi.
        $daftarTanggal = [];
        for ($hari = Carbon::parse('2026-09-20'); $hari->lte(Carbon::parse('2026-10-24')); $hari->addDay()) {
            $daftarTanggal[] = $hari->toDateString();
        }
        $ayam = $this->siapkanPenjualan($daftarTanggal);

        $hasil = app(PrediksiService::class)->hitung($ayam);

        // Cara lama (30 hari kalender 20/10 s.d. 18/11) hanya mendapat 5 hari. Sekarang 30 hari penjualan.
        $this->assertTrue($hasil['cukup']);
        $this->assertSame(30, $hasil['jumlahHari']);
        $this->assertSame(30, $hasil['jumlahHariPenjualan']);
        $this->assertSame('2026-09-25', $hasil['tanggalAwal']->toDateString()); // tanggal ke-30 dari yang terbaru
        $this->assertSame('2026-11-18', $hasil['tanggalAkhir']->toDateString());
        $this->assertSame('2026-10-24', $hasil['tanggalPenjualanTerakhir']->toDateString()); // untuk teks rentang saja
        $this->assertSame('2026-11-19', $hasil['tanggalTarget']->toDateString());
        $this->assertCount(27, $hasil['baris']); // 30 hari - 3 hari jendela pertama

        Carbon::setTestNow();
    }

    public function test_kurang_dari_empat_hari_penjualan_tetap_data_belum_cukup(): void
    {
        Carbon::setTestNow('2026-11-19 10:00:00');
        $ayam = $this->siapkanPenjualan(['2026-10-01', '2026-10-20', '2026-11-10']);

        $hasil = app(PrediksiService::class)->hitung($ayam);

        $this->assertFalse($hasil['cukup']);
        $this->assertSame(3, $hasil['jumlahHari']);
        $this->assertSame('2026-10-01', $hasil['tanggalAwal']->toDateString());

        $owner = User::where('email', 'owner@uji.test')->first();
        $this->actingAs($owner)->get('/prediksi')
            ->assertOk()
            ->assertSee('Data belum cukup (baru 3 hari, minimal 4 hari)')
            ->assertSee('3 hari penjualan terakhir (01/10/2026 s.d. 10/11/2026)') // sampai penjualan terakhir, bukan 18/11
            // Subjudul (tahap 5 tampilan): rentang jendela dengan tanggal singkat
            ->assertSee('Perkiraan pemakaian hari ini dari 3 hari penjualan terakhir (1 Okt sampai 10 Nov 2026)');

        // Rincian bahan yang datanya belum cukup: kotak informasi biru, bukan peringatan atau galat
        $html = preg_replace('/\s+/', ' ', $this->actingAs($owner)->get('/prediksi?bahan_baku_id=' . $ayam->id)->assertOk()->getContent());
        $this->assertStringContainsString('<div class="alert alert-info mb-0"> <strong>Data belum mencukupi.</strong>', $html);
        $this->assertStringNotContainsString('id="kotak-mape-sma"', $html);

        Carbon::setTestNow();
    }

    public function test_ringkasan_tampil_tanpa_memilih_bahan(): void
    {
        $owner = User::create(['name' => 'Owner Uji', 'email' => 'owner@uji.test', 'peran' => 'owner', 'password' => 'rahasia123']);
        BahanBaku::create(['nama' => 'Beras', 'satuan' => 'kg', 'stok' => 10, 'stok_minimum' => 5, 'harga_rata_rata' => 12000]);

        $this->actingAs($owner)->get('/prediksi')
            ->assertOk()
            ->assertSee('Kebutuhan semua bahan untuk hari ini')
            ->assertSee('Data belum cukup')
            ->assertSee('n = 3 hari')
            ->assertDontSee('Periode: 3 hari');
    }
}
