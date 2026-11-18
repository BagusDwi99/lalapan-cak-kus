<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\Menu;
use App\Models\TutupBuku;
use App\Models\User;
use App\Services\TransaksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

// Menguji halaman Transaksi Harian dan aturan tutup buku di server.
// Berjalan di SQLite memori (phpunit.xml), bukan di basis data lalapan_cak_kus.
class TransaksiHarianTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $kasir;
    private Menu $menu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create(['name' => 'Owner Uji', 'email' => 'owner@uji.test', 'peran' => 'owner', 'password' => 'rahasia123']);
        $this->kasir = User::create(['name' => 'Kasir Uji', 'email' => 'kasir@uji.test', 'peran' => 'kasir', 'password' => 'rahasia123']);
        $beras = BahanBaku::create(['nama' => 'Beras', 'satuan' => 'kg', 'stok' => 10, 'stok_minimum' => 1, 'harga_rata_rata' => 13000]);
        $this->menu = Menu::create(['nama' => 'Nasi Putih', 'kategori' => 'tambahan', 'harga_jual' => 5000]);
        $this->menu->bahanBaku()->sync([$beras->id => ['jumlah' => 0.15]]);
    }

    private function catatTransaksi(string $tanggal): void
    {
        app(TransaksiService::class)->simpan($tanggal, [['menu_id' => $this->menu->id, 'jumlah' => 2]], $this->owner->id, 'qris', null);
    }

    public function test_kasir_tidak_boleh_tutup_buku(): void
    {
        $this->catatTransaksi(today()->toDateString());

        $this->actingAs($this->kasir)
            ->post('/transaksi-harian/tutup-buku', ['tanggal' => today()->toDateString()])
            ->assertForbidden();
        $this->assertSame(0, TutupBuku::count());
    }

    public function test_owner_menutup_tanggal_lalu_yang_punya_transaksi(): void
    {
        $kemarin = today()->subDay()->toDateString();
        $this->catatTransaksi($kemarin);

        $this->actingAs($this->owner)
            ->post('/transaksi-harian/tutup-buku', ['tanggal' => $kemarin])
            ->assertRedirect('/transaksi-harian?tanggal=' . $kemarin);

        $tutup = TutupBuku::first();
        $this->assertSame($kemarin, $tutup->tanggal->toDateString());
        $this->assertEquals(10000, (float) $tutup->total_penjualan);
        $this->assertEquals(10000, (float) $tutup->total_qris);
    }

    public function test_tanggal_tanpa_transaksi_masa_depan_atau_sudah_ditutup_ditolak(): void
    {
        $this->actingAs($this->owner);

        // Tanpa transaksi
        $this->post('/transaksi-harian/tutup-buku', ['tanggal' => today()->toDateString()])->assertSessionHas('gagal');
        // Masa depan
        $this->post('/transaksi-harian/tutup-buku', ['tanggal' => today()->addDay()->toDateString()])->assertSessionHas('gagal');
        $this->assertSame(0, TutupBuku::count());

        // Sudah ditutup: yang kedua ditolak
        $this->catatTransaksi(today()->toDateString());
        $this->post('/transaksi-harian/tutup-buku', ['tanggal' => today()->toDateString()]);
        $this->post('/transaksi-harian/tutup-buku', ['tanggal' => today()->toDateString()])->assertSessionHas('gagal');
        $this->assertSame(1, TutupBuku::count());
    }

    public function test_transaksi_ditolak_setelah_hari_ini_tutup_buku(): void
    {
        $this->catatTransaksi(today()->toDateString());
        TutupBuku::create(['tanggal' => today()->toDateString(), 'total_penjualan' => 10000, 'total_tunai' => 0, 'total_qris' => 10000, 'total_laba' => 0]);

        try {
            $this->catatTransaksi(today()->toDateString());
            $this->fail('Transaksi seharusnya ditolak.');
        } catch (ValidationException $galat) {
            $this->assertSame('Hari ini sudah tutup buku. Transaksi tidak bisa ditambahkan.', $galat->errors()['tanggal'][0]);
        }
    }

    public function test_laba_kotor_hanya_ada_di_html_owner(): void
    {
        $this->catatTransaksi(today()->toDateString());

        $this->actingAs($this->owner)->get('/transaksi-harian')->assertOk()->assertSee('Total laba kotor');
        // Kata "Laba" hanya boleh muncul di nama aplikasi ("Sistem Pencatatan Stok & Laba" di sidebar).
        $html = $this->actingAs($this->kasir)->get('/transaksi-harian')->assertOk()
            ->assertSee('Belum tutup buku')->assertDontSee('/transaksi-harian/tutup-buku', false)
            ->getContent();
        $this->assertSame(0, substr_count(mb_strtolower(str_replace('Stok &amp; Laba', '', $html)), 'laba'));
    }

    public function test_alamat_lama_dialihkan(): void
    {
        $this->actingAs($this->owner);
        $this->get('/tutup-buku')->assertRedirect('/transaksi-harian');
        $this->get('/riwayat-transaksi?tanggal=2026-11-16')->assertRedirect('/transaksi-harian?tanggal=2026-11-16');
        $this->get('/transaksi')->assertRedirect('/transaksi-harian');
    }
}
