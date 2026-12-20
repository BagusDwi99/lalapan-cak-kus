<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\BiayaOperasional;
use App\Models\Menu;
use App\Models\User;
use App\Services\LaporanService;
use App\Services\TransaksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Menguji halaman Laporan (tab Penjualan, Persediaan, Laba Rugi).
// Berjalan di SQLite memori (phpunit.xml), bukan di basis data lalapan_cak_kus.
class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Menu $ayam;
    private Menu $nasi;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-18 10:00:00');

        $this->owner = User::create(['name' => 'Owner Uji', 'email' => 'owner@uji.test', 'peran' => 'owner', 'password' => 'rahasia123']);
        $ayam = BahanBaku::create(['nama' => 'Ayam', 'satuan' => 'potong', 'stok' => 100, 'stok_minimum' => 5, 'harga_rata_rata' => 10000]);
        $beras = BahanBaku::create(['nama' => 'Beras', 'satuan' => 'kg', 'stok' => 100, 'stok_minimum' => 1, 'harga_rata_rata' => 12000]);

        // Ayam Goreng Rp20.000, HPP Rp10.000. Nasi Putih Rp5.000, HPP 0,15 x Rp12.000 = Rp1.800.
        $this->ayam = Menu::create(['nama' => 'Ayam Goreng', 'kategori' => 'utama', 'harga_jual' => 20000]);
        $this->ayam->bahanBaku()->sync([$ayam->id => ['jumlah' => 1]]);
        $this->nasi = Menu::create(['nama' => 'Nasi Putih', 'kategori' => 'tambahan', 'harga_jual' => 5000]);
        $this->nasi->bahanBaku()->sync([$beras->id => ['jumlah' => 0.15]]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function jual(string $tanggal, int $ayam, int $nasi, string $metode = 'qris'): void
    {
        $item = [['menu_id' => $this->ayam->id, 'jumlah' => $ayam], ['menu_id' => $this->nasi->id, 'jumlah' => $nasi]];
        $uang = $metode === 'tunai' ? 1000000 : null;
        app(TransaksiService::class)->simpan($tanggal, $item, $this->owner->id, $metode, $uang);
    }

    public function test_alamat_lama_laba_rugi_dialihkan_ke_tab_laba_rugi(): void
    {
        $this->actingAs($this->owner)->get('/laba-rugi?bulan=10&tahun=2026')
            ->assertRedirect('/laporan?tab=laba-rugi&bulan=10&tahun=2026');
    }

    public function test_kasir_ditolak(): void
    {
        $kasir = User::create(['name' => 'Kasir Uji', 'email' => 'kasir@uji.test', 'peran' => 'kasir', 'password' => 'rahasia123']);
        $this->actingAs($kasir)->get('/laporan?tab=laba-rugi')->assertForbidden();
    }

    public function test_penjualan_dikelompokkan_dengan_subtotal(): void
    {
        $this->jual('2026-11-10', 2, 2, 'tunai');
        $this->jual('2026-11-11', 1, 0, 'qris');

        $hasil = app(LaporanService::class)->penjualan('2026-11-01', '2026-11-30');

        $this->assertEquals(60000, $hasil['kelompok']['utama']['subtotal']['penjualan']);
        $this->assertEquals(30000, $hasil['kelompok']['utama']['subtotal']['hpp']);
        $this->assertEquals(10000, $hasil['kelompok']['tambahan']['subtotal']['penjualan']);
        $this->assertEquals(70000, $hasil['total']['penjualan']);
        // Kartu: tunai + QRIS = total penjualan = total tabel
        $this->assertEquals(50000, $hasil['totalTunai']);
        $this->assertEquals(20000, $hasil['totalQris']);
        $this->assertEquals($hasil['total']['penjualan'], $hasil['totalPenjualan']);

        $this->actingAs($this->owner)->get('/laporan')->assertOk()
            ->assertSeeInOrder(['Menu Utama', 'Ayam Goreng', 'Subtotal Menu Utama', 'Tambahan', 'Nasi Putih', 'Subtotal Tambahan', 'Total Keseluruhan'])
            ->assertSee('Total penjualan memakai harga saat transaksi terjadi');
    }

    public function test_rugi_bersih_dengan_minus_lencana_rugi_dan_kolom_pembanding(): void
    {
        // Oktober: laba. November: rugi karena biaya besar.
        $this->jual('2026-10-20', 10, 0);
        BiayaOperasional::create(['nama' => 'Sewa Tempat', 'jumlah' => 50000, 'jenis' => 'bulanan', 'tanggal' => '2026-10-01']);
        $this->jual('2026-11-16', 1, 0);
        BiayaOperasional::create(['nama' => 'Sewa Tempat', 'jumlah' => 60000, 'jenis' => 'bulanan', 'tanggal' => '2026-11-01']);

        // November: laba kotor 10.000 - biaya 60.000 = rugi 50.000. Oktober: 100.000 - 50.000 = laba 50.000.
        // Sejak tahap 5 tampilan: rugi ditulis dengan tanda minus dan lencana kuning "Rugi" (bukan merah).
        $html = preg_replace('/\s+/', ' ', $this->actingAs($this->owner)->get('/laporan?tab=laba-rugi&bulan=11&tahun=2026')->assertOk()
            ->assertSee('Oktober 2026')
            ->assertSee('Bulan berjalan. Penjualan tercatat sampai 16/11/2026, biaya sampai hari ini.')
            ->assertDontSee('belum dicatat')
            ->getContent());
        $this->assertStringContainsString('<tr class="baris-hasil rugi"> <td> Laba bersih <span class="badge lencana-rugi ms-1">Rugi</span> </td> <td class="text-end">-Rp50.000</td> <td class="text-end kolom-pembanding">Rp50.000</td>', $html);
        $this->assertStringContainsString('<span class="badge lencana-rugi">Rugi</span>', $html); // kartu laba bersih
        $this->assertStringNotContainsString('Rugi Bersih', $html);

        // Oktober: September kosong, jadi kolom pembanding tidak ada. Bukan bulan berjalan. Untung: lencana hijau.
        $this->get('/laporan?tab=laba-rugi&bulan=10&tahun=2026')->assertOk()
            ->assertSee('<tr class="baris-hasil laba">', false)
            ->assertSee('<span class="badge lencana-hijau">Untung</span>', false)
            ->assertDontSee('September 2026')
            ->assertDontSee('Bulan berjalan');
    }

    public function test_laba_bersih_dihitung_dari_angka_bulat(): void
    {
        // HPP Ayam Goreng Rp10.000,50 per porsi: laba kotor penuh Rp9.999,50.
        BahanBaku::where('nama', 'Ayam')->update(['harga_rata_rata' => 10000.5]);
        $this->jual('2026-11-16', 1, 0);
        BiayaOperasional::create(['nama' => 'Sewa Tempat', 'jumlah' => 60000, 'jenis' => 'bulanan', 'tanggal' => '2026-11-01']);

        $lr = app(LaporanService::class)->labaRugi(Carbon::parse('2026-11-01'));

        // Angka yang tampil bisa dikurangkan langsung tanpa selisih Rp1.
        $this->assertEquals(10000, $lr['labaKotor']);
        $this->assertEquals($lr['totalPenjualan'] - $lr['totalHpp'], $lr['labaKotor']);
        $this->assertEquals($lr['labaKotor'] - $lr['totalBiaya'], $lr['labaBersih']);
        $this->assertEquals(-50000, $lr['labaBersih']); // dulu -50.000,50, tampil Rp50.001

        // Dashboard (sejak tahap 2) dan tab Laba Rugi (sejak tahap 5): rugi ditulis dengan tanda minus
        // dan lencana kuning "Rugi", angkanya bukan merah.
        $html = preg_replace('/\s+/', ' ', $this->actingAs($this->owner)->get('/dasbor')->assertOk()->getContent());
        $this->assertStringContainsString('<span class="badge lencana-rugi d-inline-block mb-1">Rugi</span><br> <span class="fs-5 fw-bold text-nowrap">-Rp50.000</span>', $html);
        $this->actingAs($this->owner)->get('/laporan?tab=laba-rugi&bulan=11&tahun=2026')
            ->assertSee('<td class="text-end">-Rp50.000</td>', false);
    }

    public function test_bulan_tanpa_biaya_menampilkan_peringatan(): void
    {
        $this->jual('2026-11-10', 1, 1);

        $this->actingAs($this->owner)->get('/laporan?tab=laba-rugi&bulan=11&tahun=2026')->assertOk()
            ->assertSee('Biaya bulanan November 2026 belum dicatat, sehingga laba bersih belum mencerminkan keadaan sebenarnya.')
            ->assertSee('/biaya-operasional?bulan=11&amp;tahun=2026', false);
    }

    // Peringatan hanya melihat jenis bulanan: biaya bumbu saja belum cukup, satu biaya bulanan menghilangkannya.
    public function test_peringatan_biaya_bulanan_muncul_jika_hanya_ada_bumbu(): void
    {
        $peringatan = 'Biaya bulanan November 2026 belum dicatat, sehingga laba bersih belum mencerminkan keadaan sebenarnya.';
        BiayaOperasional::create(['nama' => 'Bumbu rawon', 'jumlah' => 35000, 'jenis' => 'bumbu', 'tanggal' => '2026-11-10']);
        $this->actingAs($this->owner)->get('/laporan?tab=laba-rugi&bulan=11&tahun=2026')->assertOk()->assertSee($peringatan);

        BiayaOperasional::create(['nama' => 'Listrik', 'jumlah' => 450000, 'jenis' => 'bulanan', 'tanggal' => '2026-11-12']);
        $this->get('/laporan?tab=laba-rugi&bulan=11&tahun=2026')->assertOk()->assertDontSee($peringatan);
    }

    // Semua jenis di BiayaOperasional::JENIS harus muncul di rincian. Daftar jenisnya diambil dari JENIS,
    // jadi tes ini gagal jika kelak ada jenis baru yang tidak ikut dirinci.
    public function test_jumlah_rincian_per_jenis_sama_dengan_total_biaya(): void
    {
        $no = 0;
        foreach (array_keys(BiayaOperasional::JENIS) as $jenis) {
            foreach (['2026-11-03', '2026-11-04', '2026-10-05'] as $tanggal) {
                BiayaOperasional::create(['nama' => $jenis === 'gas' ? 'Gas LPG' : "Biaya {$jenis}", 'jumlah' => 1000 * 2 ** $no++,
                    'jumlah_tabung' => $jenis === 'gas' ? 1 : null, 'jenis' => $jenis, 'tanggal' => $tanggal]);
            }
        }

        $labaRugi = $this->actingAs($this->owner)->get('/laporan?tab=laba-rugi&bulan=11&tahun=2026')->assertOk()
            ->assertSeeInOrder(['Gas LPG (2 tabung)', 'Bumbu dan pelengkap', 'Biaya bumbu', 'Biaya bulanan', 'Biaya tak_terduga', 'Total biaya operasional'])
            ->viewData('labaRugi');

        $this->assertSame(array_values(BiayaOperasional::JENIS), array_column($labaRugi['barisBiaya'], 'judul'));
        $baris = collect($labaRugi['barisBiaya'])->flatMap(fn ($kelompok) => $kelompok['baris']);
        foreach (['terpilih' => '2026-11', 'pembanding' => '2026-10'] as $kolom => $bulan) {
            $total = (float) BiayaOperasional::dalamBulan(Carbon::parse($bulan . '-01'))->sum('jumlah');
            $this->assertGreaterThan(0, $total);
            $this->assertEquals($total, $baris->sum($kolom));
            $this->assertEquals($total, $labaRugi[$kolom]['totalBiaya']);
        }
    }
}
