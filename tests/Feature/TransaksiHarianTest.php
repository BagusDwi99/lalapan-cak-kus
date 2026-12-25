<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\Menu;
use App\Models\TutupBuku;
use App\Models\User;
use App\Services\TransaksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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
        // Jam dikunci pukul 10.00 supaya "hari ini" sama kapan pun tes dijalankan
        // (pukul 00.00 sampai 03.00 hari usaha masih kemarin; itu diuji di HariUsahaTest).
        Carbon::setTestNow('2026-11-18 10:00:00');

        $this->owner = User::create(['name' => 'Owner Uji', 'email' => 'owner@uji.test', 'peran' => 'owner', 'password' => 'rahasia123']);
        $this->kasir = User::create(['name' => 'Kasir Uji', 'email' => 'kasir@uji.test', 'peran' => 'kasir', 'password' => 'rahasia123']);
        $beras = BahanBaku::create(['nama' => 'Beras', 'satuan' => 'kg', 'stok' => 10, 'stok_minimum' => 1, 'harga_rata_rata' => 13000]);
        $this->menu = Menu::create(['nama' => 'Nasi Putih', 'kategori' => 'tambahan', 'harga_jual' => 5000]);
        $this->menu->bahanBaku()->sync([$beras->id => ['jumlah' => 0.15]]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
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
        // Kasir tidak mendapat panel Tutup Buku sama sekali
        $this->assertStringNotContainsString('panel-tutup-buku', $html);

        // Rincian transaksi: kolom HPP dan laba kotor hanya untuk owner
        $id = \App\Models\Transaksi::first()->id;
        $this->actingAs($this->owner)->get('/transaksi/' . $id)->assertOk()->assertSee('HPP / porsi')->assertSee('Laba kotor');
        $rincian = $this->actingAs($this->kasir)->get('/transaksi/' . $id)->assertOk()->assertDontSee('HPP')->getContent();
        $this->assertSame(0, substr_count(mb_strtolower(str_replace('Stok &amp; Laba', '', $rincian)), 'laba'));
    }

    public function test_tombol_tutup_buku_hanya_pada_tanggal_yang_dapat_ditutup(): void
    {
        $tombol = 'data-bs-target="#modal-tutup-buku"';
        $kemarin = today()->subDay()->toDateString();
        $this->actingAs($this->owner);

        // Hari ini tanpa transaksi: tidak ada tombol, ada penjelasan
        $this->get('/transaksi-harian')->assertOk()->assertDontSee($tombol, false)
            ->assertSee('Belum ada transaksi pada tanggal ini, jadi belum ada yang perlu ditutup.');

        // Hari ini dengan transaksi: tombol ada, dan menjadi satu-satunya tombol utama di halaman
        $this->catatTransaksi(today()->toDateString());
        $html = $this->get('/transaksi-harian')->assertOk()->assertSee($tombol, false)
            ->assertSee('<span class="badge lencana-kuning" id="status-tutup-buku">Belum tutup buku</span>', false)
            ->getContent();
        // Di luar modal konfirmasi (tombol di dalam modal baru tampil setelah tombol panel ditekan)
        $halaman = strstr($html, 'id="modal-tutup-buku"', true);
        $this->assertSame(1, substr_count($halaman, 'btn btn-primary'));

        // Sudah ditutup: tombol hilang, lencana hijau
        $this->post('/transaksi-harian/tutup-buku', ['tanggal' => today()->toDateString()]);
        $this->get('/transaksi-harian')->assertOk()->assertDontSee($tombol, false)
            ->assertSee('<span class="badge lencana-hijau" id="status-tutup-buku">Sudah tutup buku</span>', false)
            ->assertSee('Angka di bawah dibekukan.');

        // Tanggal lalu dengan transaksi dan belum ditutup: tombol ada
        $this->catatTransaksi($kemarin);
        $this->get('/transaksi-harian?tanggal=' . $kemarin)->assertOk()->assertSee($tombol, false);
    }

    public function test_tabel_transaksi_berisi_porsi_metode_dan_baris_total(): void
    {
        $this->catatTransaksi(today()->toDateString());
        $this->catatTransaksi(today()->toDateString());

        $html = preg_replace('/\s+/', ' ', $this->actingAs($this->kasir)->get('/transaksi-harian')->assertOk()->getContent());
        $this->assertStringContainsString('<div class="fw-semibold">2 porsi</div>', $html);
        $this->assertStringContainsString('<span class="badge lencana-qris">QRIS</span>', $html);
        $this->assertStringContainsString('>Rincian</a>', $html);
        // Baris total: 2 transaksi, 4 porsi, Rp20.000
        $this->assertMatchesRegularExpression('/<tfoot> <tr> <td>Total, 2 transaksi<\/td> <td>4 porsi<\/td> <td><\/td> <td class="text-end text-nowrap">Rp20\.000<\/td>/', $html);
    }

    public function test_alamat_lama_dialihkan(): void
    {
        $this->actingAs($this->owner);
        $this->get('/tutup-buku')->assertRedirect('/transaksi-harian');
        $this->get('/riwayat-transaksi?tanggal=2026-11-16')->assertRedirect('/transaksi-harian?tanggal=2026-11-16');
        $this->get('/transaksi')->assertRedirect('/transaksi-harian');
    }
}
