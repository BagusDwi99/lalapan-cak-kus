<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\BiayaOperasional;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\TransaksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Menguji halaman Dashboard (alamat /dasbor) tampilan "Biru Laut Lamongan" tahap 2.
// Berjalan di SQLite memori (phpunit.xml), bukan di basis data lalapan_cak_kus.
class DasborTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        // "Hari ini" dibekukan: Rabu 18 November 2026; kemarin 17 November.
        Carbon::setTestNow('2026-11-18 10:00:00');
        $this->owner = User::create(['name' => 'Owner Uji', 'email' => 'owner@uji.test', 'peran' => 'owner', 'password' => 'rahasia123']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // Transaksi langsung (tanpa detail), cukup untuk total penjualan per hari.
    private function penjualan(string $tanggal, int $total): void
    {
        Transaksi::create(['tanggal' => $tanggal, 'total' => $total, 'metode_pembayaran' => 'qris', 'uang_diterima' => null, 'user_id' => $this->owner->id]);
    }

    // Isi HTML satu kartu berdasarkan id, sampai kartu berikutnya (cukup untuk memeriksa isinya).
    private function kartu(string $html, string $id, string $sampai): string
    {
        $awal = strpos($html, 'id="' . $id . '"');
        $akhir = strpos($html, $sampai, $awal);
        $this->assertNotFalse($awal);

        return preg_replace('/\s+/', ' ', substr($html, $awal, $akhir - $awal));
    }

    private function dashboard()
    {
        return $this->actingAs($this->owner)->get('/dasbor')->assertOk();
    }

    public function test_pembanding_naik_dari_kemarin(): void
    {
        $this->penjualan('2026-11-17', 100000);
        $this->penjualan('2026-11-18', 120000);

        $this->dashboard()->assertSee('<span class="badge lencana-naik">Naik 20% dari kemarin</span>', false);
    }

    public function test_pembanding_turun_dari_kemarin_memakai_lencana_netral(): void
    {
        $this->penjualan('2026-11-17', 300000);
        $this->penjualan('2026-11-18', 100000);

        // 200.000 / 300.000 = 66,7% -> dibulatkan 67%. Lencana netral, bukan merah.
        $kartu = $this->kartu($this->dashboard()->getContent(), 'kartu-penjualan', '</div></div>');
        $this->assertStringContainsString('<span class="badge lencana-turun">Turun 67% dari kemarin</span>', $kartu);
        $this->assertStringNotContainsString('danger', $kartu);
    }

    public function test_pembanding_sama_dengan_kemarin(): void
    {
        $this->penjualan('2026-11-17', 100000);
        $this->penjualan('2026-11-18', 100000);

        $this->dashboard()->assertSee('Sama dengan kemarin')->assertDontSee('dari kemarin</span>', false);
    }

    public function test_pembanding_kemarin_belum_ada_penjualan(): void
    {
        $this->penjualan('2026-11-18', 50000);

        $kartu = $this->kartu($this->dashboard()->getContent(), 'kartu-penjualan', '</div></div>');
        $this->assertStringContainsString('Kemarin belum ada penjualan', $kartu);
        $this->assertStringNotContainsString('%', $kartu);
    }

    public function test_kartu_laba_kotor_hari_ini_tidak_tampil(): void
    {
        $this->dashboard()
            ->assertSee('Penjualan hari ini')->assertSee('Transaksi hari ini')->assertSee('Bahan baku menipis')
            ->assertDontSee('Laba Kotor Hari Ini')->assertDontSee('Laba kotor hari ini');
    }

    public function test_menu_terlaris_lima_menu_dengan_porsi_tanpa_rupiah(): void
    {
        $ayam = BahanBaku::create(['nama' => 'Ayam', 'satuan' => 'potong', 'stok' => 1000, 'stok_minimum' => 5, 'harga_rata_rata' => 10000]);
        // Enam menu utama, terjual 6, 5, 4, 3, 2, 1 porsi hari ini. Menu ke-6 tidak boleh tampil.
        foreach (['Ayam Goreng' => 6, 'Lele Goreng' => 5, 'Bebek Goreng' => 4, 'Soto Ayam' => 3, 'Nasi Goreng' => 2, 'Bakso Sapi' => 1] as $nama => $porsi) {
            $menu = Menu::create(['nama' => $nama, 'kategori' => 'utama', 'harga_jual' => 15000]);
            $menu->bahanBaku()->sync([$ayam->id => ['jumlah' => 1]]);
            app(TransaksiService::class)->simpan('2026-11-18', [['menu_id' => $menu->id, 'jumlah' => $porsi]], $this->owner->id, 'qris', null);
        }

        $kartu = $this->kartu($this->dashboard()->getContent(), 'kartu-terlaris', 'id="kartu-ringkasan-bulan"');
        $this->assertSame(5, substr_count($kartu, '<li>'));
        $this->assertMatchesRegularExpression('/Ayam Goreng.*6 porsi.*Lele Goreng.*5 porsi.*Bebek Goreng.*4 porsi.*Soto Ayam.*3 porsi.*Nasi Goreng.*2 porsi/', $kartu);
        $this->assertStringNotContainsString('Bakso Sapi', $kartu);
        $this->assertStringNotContainsString('Rp', $kartu);       // kolom penjualan rupiah sudah dihapus
        $this->assertStringNotContainsString('Penjualan', $kartu);

        // Kartu transaksi: 6 nota, 21 porsi terjual.
        $this->dashboard()->assertSee('21 porsi terjual');
    }

    public function test_menu_terlaris_kosong(): void
    {
        $this->dashboard()->assertSee('Belum ada penjualan bulan ini.');
    }

    public function test_persen_sisa_bahan_menipis_benar_dan_maksimal_100(): void
    {
        BahanBaku::create(['nama' => 'Bebek', 'satuan' => 'potong', 'stok' => 3, 'stok_minimum' => 10, 'harga_rata_rata' => 20000]);
        BahanBaku::create(['nama' => 'Beras', 'satuan' => 'kg', 'stok' => 10, 'stok_minimum' => 10, 'harga_rata_rata' => 12000]);
        BahanBaku::create(['nama' => 'Lele', 'satuan' => 'ekor', 'stok' => 0, 'stok_minimum' => 8, 'harga_rata_rata' => 3500]);
        BahanBaku::create(['nama' => 'Minyak', 'satuan' => 'liter', 'stok' => 50, 'stok_minimum' => 5, 'harga_rata_rata' => 17000]); // aman

        $html = preg_replace('/\s+/', ' ', $this->dashboard()->getContent());
        $this->assertMatchesRegularExpression('/Bebek<\/td>.*?width: 30%;.*?>30%</', $html);
        $this->assertMatchesRegularExpression('/Beras<\/td>.*?width: 100%;.*?>100%</', $html);
        $this->assertMatchesRegularExpression('/Lele<\/td>.*?width: 0%;.*?>0%</', $html);
        $this->assertStringNotContainsString('Minyak</td>', $html); // stok di atas minimum tidak masuk tabel
        preg_match_all('/width: (\d+)%;/', $html, $lebar);
        $this->assertLessThanOrEqual(100, max(array_map('intval', $lebar[1])));

        // Kartu menipis: 3 bahan, dua nama pertama lalu "dan 1 lainnya", garis kartu merah muda.
        $kartu = $this->kartu($html, 'kartu-menipis', '</div></div>');
        $this->assertStringContainsString('Bebek, Beras dan 1 lainnya', $kartu);
        $this->assertStringContainsString('h-100 kartu-menipis-ada', $html);
    }

    public function test_tanpa_bahan_menipis(): void
    {
        BahanBaku::create(['nama' => 'Minyak', 'satuan' => 'liter', 'stok' => 50, 'stok_minimum' => 5, 'harga_rata_rata' => 17000]);

        $this->dashboard()->assertSee('Semua stok aman')->assertSee('Semua stok di atas batas minimum.')
            ->assertDontSee('h-100 kartu-menipis-ada', false);
    }

    public function test_rugi_bersih_tidak_memakai_warna_merah(): void
    {
        $this->penjualan('2026-11-10', 20000);
        BiayaOperasional::create(['jenis' => 'bulanan', 'nama' => 'Sewa Tempat', 'jumlah' => 100000, 'tanggal' => '2026-11-01']);

        $kartu = $this->kartu($this->dashboard()->getContent(), 'kartu-ringkasan-bulan', 'Laba bersih bulan ini dihitung');
        $this->assertStringContainsString('<span class="badge lencana-rugi d-inline-block mb-1">Rugi</span>', $kartu);
        $this->assertStringContainsString('-Rp80.000', $kartu); // tanpa HPP (transaksi uji tanpa detail): 20.000 - 100.000
        $this->assertStringNotContainsString('danger', $kartu);
    }

    public function test_tanggal_tertinggi_singkat_dan_label_ringkasan_huruf_kecil(): void
    {
        // Dimasukkan langsung dengan tanggal murni (yyyy-mm-dd) seperti kolom DATE di MySQL. Lewat model,
        // SQLite menyimpan "2026-11-17 00:00:00" sehingga tidak cocok dengan pengelompokan per tanggal di grafik.
        foreach (['2026-11-17' => 57000, '2026-11-18' => 20000] as $tanggal => $total) {
            \Illuminate\Support\Facades\DB::table('transaksi')->insert(['tanggal' => $tanggal, 'total' => $total, 'metode_pembayaran' => 'qris',
                'uang_diterima' => null, 'user_id' => $this->owner->id, 'created_at' => now(), 'updated_at' => now()]);
        }

        $html = preg_replace('/\s+/', ' ', $this->dashboard()->getContent());
        $this->assertStringContainsString('Tertinggi Rp57.000 (17 Nov)', $html);
        $kartu = $this->kartu($html, 'kartu-ringkasan-bulan', 'Laba bersih bulan ini dihitung');
        foreach (['Laba kotor', 'Biaya operasional', 'Laba bersih'] as $label) {
            $this->assertStringContainsString('text-nowrap">' . $label . '</td>', $kartu);
        }
        $this->assertStringNotContainsString('Biaya Operasional', $kartu);
    }

    public function test_laba_bersih_berwarna_hijau(): void
    {
        $this->penjualan('2026-11-10', 300000);
        BiayaOperasional::create(['jenis' => 'bulanan', 'nama' => 'Sewa Tempat', 'jumlah' => 100000, 'tanggal' => '2026-11-01']);

        $this->dashboard()->assertSee('<span class="fs-5 fw-bold text-nowrap angka-laba">Rp200.000</span>', false)->assertDontSee('lencana-rugi d-inline-block', false);
    }
}
