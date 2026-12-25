<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\Menu;
use App\Models\TutupBuku;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Menguji tampilan halaman Kasir (tahap 3 tampilan "Biru Laut Lamongan"): sisa porsi di kartu menu,
// tombol Bayar, tombol nominal cepat, dan lencana status tutup buku.
// Berjalan di SQLite memori (phpunit.xml), bukan di basis data lalapan_cak_kus.
class KasirTest extends TestCase
{
    use RefreshDatabase;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        // Jam dikunci pukul 10.00 supaya "hari ini" sama kapan pun tes dijalankan
        // (pukul 00.00 sampai 03.00 hari usaha masih kemarin; itu diuji di HariUsahaTest).
        Carbon::setTestNow('2026-11-18 10:00:00');
        $this->kasir = User::create(['name' => 'Kasir Uji', 'email' => 'kasir@uji.test', 'peran' => 'kasir', 'password' => 'rahasia123']);

        // Ayam 12 potong -> Ayam Goreng sisa 12 porsi. Bebek 3 potong -> Bebek Goreng sisa 3 porsi.
        // Lele 0 ekor -> Lele Goreng habis.
        foreach (['Ayam Goreng' => ['Ayam', 12], 'Bebek Goreng' => ['Bebek', 3], 'Lele Goreng' => ['Lele', 0]] as $namaMenu => [$namaBahan, $stok]) {
            $bahan = BahanBaku::create(['nama' => $namaBahan, 'satuan' => 'potong', 'stok' => $stok, 'stok_minimum' => 1, 'harga_rata_rata' => 10000]);
            $menu = Menu::create(['nama' => $namaMenu, 'kategori' => 'utama', 'harga_jual' => 20000]);
            $menu->bahanBaku()->sync([$bahan->id => ['jumlah' => 1]]);
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // Potongan HTML satu kartu menu (tombol .kartu-menu) berdasarkan nama menunya.
    private function kartu(string $html, string $nama): string
    {
        $html = preg_replace('/\s+/', ' ', $html);
        $this->assertSame(1, preg_match('/<button type="button" class="kartu-menu[^"]*"[^>]*data-nama="' . preg_quote(mb_strtolower($nama), '/') . '".*?<\/button>/', $html, $cocok));

        return $cocok[0];
    }

    public function test_sisa_porsi_selalu_tampil_redup_merah_dan_habis(): void
    {
        $html = $this->actingAs($this->kasir)->get('/kasir')->assertOk()->getContent();

        // Lebih dari 5 porsi: teks biasa (redup), tanpa garis merah
        $ayam = $this->kartu($html, 'Ayam Goreng');
        $this->assertStringContainsString('<span class="teks-sisa ">Sisa 12 porsi</span>', $ayam);
        $this->assertStringNotContainsString('kartu-menipis', $ayam);
        $this->assertStringNotContainsString('hampir habis', $ayam);

        // 1 sampai 5 porsi: merah tebal "hampir habis" dan bahan pembatasnya
        $bebek = $this->kartu($html, 'Bebek Goreng');
        $this->assertStringContainsString('class="kartu-menu kartu-menipis"', $bebek);
        $this->assertStringContainsString('Sisa 3 porsi, hampir habis', $bebek);
        $this->assertStringContainsString('<span class="teks-pembatas ">Bebek tersisa 3 potong</span>', $bebek);

        // 0 porsi: Habis, kartu nonaktif, tanpa teks sisa dan tanpa tombol Tambah
        $lele = $this->kartu($html, 'Lele Goreng');
        $this->assertStringContainsString('disabled', $lele);
        $this->assertStringContainsString('<span class="label-habis ">Habis</span>', $lele);
        $this->assertStringContainsString('<span class="kartu-menu-tombol d-none">Tambah</span>', $lele);
        $this->assertStringContainsString('aria-label="Lele Goreng, habis"', $lele);
    }

    public function test_tombol_panel_bernama_bayar_dan_nominal_cepat_tersembunyi_sampai_dihitung(): void
    {
        $html = preg_replace('/\s+/', ' ', $this->actingAs($this->kasir)->get('/kasir')->assertOk()->getContent());

        // Tombol utama panel pesanan: "Bayar", nonaktif selama pesanan kosong
        $this->assertStringContainsString('<button type="button" id="tombol-bayar" class="btn btn-primary w-100 tombol-bayar" disabled>Bayar</button>', $html);
        $this->assertStringNotContainsString('>Simpan Transaksi</button>', $html);

        // Uang Pas selalu ada. 50.000 dan 100.000 tersembunyi dulu; JavaScript hanya menampilkan
        // yang nominalnya >= total (diuji di browser, lihat laporan tahap 3).
        $this->assertStringContainsString('data-nominal="pas">Uang Pas</button>', $html);
        $this->assertStringContainsString('class="btn btn-saring tombol-nominal d-none" data-nominal="50000">50.000</button>', $html);
        $this->assertStringContainsString('class="btn btn-saring tombol-nominal d-none" data-nominal="100000">100.000</button>', $html);
        $this->assertStringContainsString('uangCukup(Number(tombol.dataset.nominal), total)', $html);
    }

    public function test_penyaring_kategori_berupa_tombol_dengan_aria_pressed(): void
    {
        $this->actingAs($this->kasir)->get('/kasir')->assertOk()
            ->assertSee('<button type="button" class="segmen-pilihan" data-kategori="semua" aria-pressed="true">Semua</button>', false)
            ->assertSee('data-kategori="utama" aria-pressed="false">Menu Utama</button>', false)
            ->assertSee('data-kategori="tambahan" aria-pressed="false">Tambahan</button>', false);
    }

    public function test_bilah_bayar_layar_sempit_tersembunyi_sampai_pesanan_ada(): void
    {
        $html = preg_replace('/\s+/', ' ', $this->actingAs($this->kasir)->get('/kasir')->assertOk()->getContent());

        // Saat halaman dibuka pesanan kosong: bilah tersembunyi (hidden). JavaScript menampilkannya hanya jika
        // pesanan berisi dan hari belum ditutup buku (diuji juga di browser, lihat laporan tahap 4).
        $this->assertStringContainsString('<div class="bilah-bayar" id="bilah-bayar" hidden>', $html);
        $this->assertStringContainsString('<button type="button" class="btn btn-primary" id="bilah-tombol-bayar">Bayar</button>', $html);
        $this->assertStringContainsString('const tampilBilah = keranjang.length > 0 && !sudahTutupBuku;', $html);
        $this->assertStringContainsString("ambil('bilah-bayar').hidden = !tampilBilah;", $html);
    }

    public function test_lencana_status_tutup_buku(): void
    {
        $this->actingAs($this->kasir)->get('/kasir')
            ->assertSee('<span class="badge lencana-hijau lencana-status" id="status-hari-ini">Hari ini belum tutup buku</span>', false);

        TutupBuku::create(['tanggal' => today()->toDateString(), 'total_penjualan' => 0, 'total_tunai' => 0, 'total_qris' => 0, 'total_laba' => 0]);

        $this->actingAs($this->kasir)->get('/kasir')
            ->assertSee('<span class="badge lencana-kuning lencana-status" id="status-hari-ini">Hari ini sudah ditutup buku</span>', false)
            ->assertSee('Tombol Bayar dinonaktifkan.');
    }
}
