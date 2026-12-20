<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Menguji tampilan halaman data tahap 4 tampilan "Biru Laut Lamongan": kolom Status Bahan Baku,
// pita menu di bawah modal, untung negatif di daftar dan formulir menu, serta kartu jenis Biaya Operasional.
// Berjalan di SQLite memori (phpunit.xml), bukan di basis data lalapan_cak_kus.
class HalamanDataTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::create(['name' => 'Owner Uji', 'email' => 'owner@uji.test', 'peran' => 'owner', 'password' => 'rahasia123']);
    }

    // HTML satu baris tabel (tr.baris-data atau tr.baris-menu) berdasarkan data-nama.
    private function baris(string $html, string $nama): string
    {
        $html = preg_replace('/\s+/', ' ', $html);
        $this->assertSame(1, preg_match('/<tr class="[^"]*"[^>]*data-nama="' . preg_quote($nama, '/') . '">.*?<\/tr>/', $html, $cocok));

        return $cocok[0];
    }

    public function test_kolom_status_bahan_baku_aman_menipis_habis(): void
    {
        BahanBaku::create(['nama' => 'Ayam', 'satuan' => 'potong', 'stok' => 20, 'stok_minimum' => 5, 'harga_rata_rata' => 10000]);
        BahanBaku::create(['nama' => 'Bebek', 'satuan' => 'potong', 'stok' => 3, 'stok_minimum' => 5, 'harga_rata_rata' => 20000]);
        BahanBaku::create(['nama' => 'Lele', 'satuan' => 'ekor', 'stok' => 0, 'stok_minimum' => 5, 'harga_rata_rata' => 3500]);

        $html = $this->actingAs($this->owner)->get('/bahan-baku')->assertOk()
            ->assertSee('3 bahan baku: 2 perlu segera dibeli')
            ->assertSee('<th scope="col">Status</th>', false)
            ->getContent();

        $this->assertStringContainsString('<span class="badge lencana-hijau">Aman</span>', $this->baris($html, 'Ayam'));
        $this->assertStringContainsString('<span class="badge lencana-menipis">Menipis</span>', $this->baris($html, 'Bebek'));
        $this->assertStringContainsString('table-danger', $this->baris($html, 'Bebek'));
        $this->assertStringContainsString('<span class="badge lencana-habis">Habis</span>', $this->baris($html, 'Lele'));
        $this->assertStringContainsString('baris-habis', $this->baris($html, 'Lele'));
        // Lencana tidak lagi di samping nama
        $this->assertStringContainsString('<td class="sel-nama">Bebek</td>', $this->baris($html, 'Bebek'));

        // Kartu ringkasan: angka merah dan nama bahan; jika semua aman, angka biasa dan "Semua stok aman"
        $kartu = preg_replace('/\s+/', ' ', $html);
        $this->assertStringContainsString('<div class="angka-besar angka-menipis">2</div> <div class="small" style="color: var(--teks-muted);">Lele dan Bebek</div>', $kartu);

        BahanBaku::whereIn('nama', ['Bebek', 'Lele'])->update(['stok' => 50]);
        $this->actingAs($this->owner)->get('/bahan-baku')->assertSee('Semua stok aman')->assertSee('3 bahan baku: semua stok aman')
            ->assertDontSee('angka-besar angka-menipis', false);
    }

    private function menuDiBawahModal(): Menu
    {
        $ayam = BahanBaku::create(['nama' => 'Ayam', 'satuan' => 'potong', 'stok' => 20, 'stok_minimum' => 5, 'harga_rata_rata' => 10000]);
        // Bakso Sapi: harga Rp8.000, modal Rp10.000 -> rugi Rp2.000 per porsi
        $bakso = Menu::create(['nama' => 'Bakso Sapi', 'kategori' => 'utama', 'harga_jual' => 8000]);
        $bakso->bahanBaku()->sync([$ayam->id => ['jumlah' => 1]]);
        // Ayam Goreng: untung
        $goreng = Menu::create(['nama' => 'Ayam Goreng', 'kategori' => 'utama', 'harga_jual' => 15000]);
        $goreng->bahanBaku()->sync([$ayam->id => ['jumlah' => 1]]);

        return $bakso;
    }

    public function test_pita_menu_di_bawah_modal_muncul_dan_hilang(): void
    {
        $bakso = $this->menuDiBawahModal();

        $html = $this->actingAs($this->owner)->get('/menu')->assertOk()
            ->assertSee('1 menu dijual di bawah modal:')
            ->assertSee('Bakso Sapi. Periksa harga jual atau komposisinya.')
            ->getContent();

        // Daftar: untung negatif merah tebal
        $baris = $this->baris($html, 'Bakso Sapi');
        $this->assertStringContainsString('class="text-end untung-negatif"', $baris);
        $this->assertStringContainsString('Rugi Rp2.000 (25%)', $baris);
        $this->assertStringNotContainsString('untung-negatif', $this->baris($html, 'Ayam Goreng'));
        $this->assertStringContainsString('<span class="badge lencana-hijau">Dijual</span>', $baris);
        $this->assertStringContainsString('<span class="badge lencana-utama">Menu utama</span>', $baris);

        // Menu yang tidak dijual tidak masuk pita
        $bakso->update(['dijual' => false]);
        $this->actingAs($this->owner)->get('/menu')->assertDontSee('pita-di-bawah-modal', false)
            ->assertSee('<span class="badge lencana-tidak-dijual">Tidak dijual</span>', false);

        // Harga dinaikkan di atas modal: pita hilang
        $bakso->update(['dijual' => true, 'harga_jual' => 12000]);
        $this->actingAs($this->owner)->get('/menu')->assertDontSee('dijual di bawah modal', false);
    }

    public function test_untung_negatif_merah_di_formulir_ubah_menu_tanpa_konfirmasi(): void
    {
        $bakso = $this->menuDiBawahModal();

        $html = preg_replace('/\s+/', ' ', $this->actingAs($this->owner)->get('/menu/' . $bakso->id . '/edit')->assertOk()->getContent());
        $this->assertStringContainsString('<dt id="label-untung">Rugi per porsi</dt>', $html);
        $this->assertStringContainsString('<dd id="ringkasan-untung" class="angka-untung rugi">Rp2.000</dd>', $html);
        $this->assertStringContainsString('<div class="alert alert-danger mt-3 mb-0 " id="peringatan-rugi" role="status"> Harga jual lebih kecil dari modal. Menu ini rugi Rp2.000 per porsi.', $html);
        // Hanya peringatan: tidak ada pop up konfirmasi "Tetap Simpan"
        $this->assertStringNotContainsString('Tetap Simpan', $html);
        $this->assertStringNotContainsString('modal-rugi', $html);

        // Menu yang untung: peringatan tersembunyi
        $goreng = Menu::where('nama', 'Ayam Goreng')->first();
        $this->actingAs($this->owner)->get('/menu/' . $goreng->id . '/edit')
            ->assertSee('<dt id="label-untung">Untung per porsi</dt>', false)
            ->assertSee('id="peringatan-rugi" role="status"', false)
            ->assertSee('alert alert-danger mt-3 mb-0 d-none', false);
    }

    // Empat kartu berisi radio asli di dalam label (bisa dipakai tanpa JavaScript), tanpa jenis terpilih di awal.
    public function test_jenis_biaya_memakai_empat_kartu_radio(): void
    {
        $halaman = $this->actingAs($this->owner)->get('/biaya-operasional')->assertOk()
            ->assertSeeInOrder(['Jenis biaya', '(pilih satu)', 'Setiap beli tabung gas.', 'Boleh dicatat setiap hari.',
                'Sekali sebulan.', 'misalnya perbaikan kompor.', 'Pilih jenis biaya dulu. Isian yang perlu diisi akan muncul di sini.'])
            ->assertDontSee('Bulan depan belum bisa dipilih');
        preg_match_all('/<label class="kartu-jenis">\s*<input type="radio"[^>]*name="jenis"[^>]*value="([a-z_]+)"([^>]*)>/s', $halaman->getContent(), $kartu);

        $this->assertSame(['gas', 'bumbu', 'bulanan', 'tak_terduga'], $kartu[1]);
        foreach ($kartu[2] as $atribut) {
            $this->assertStringNotContainsString('checked', $atribut);
        }
        $this->assertStringContainsString('id="tombol-simpan">Simpan</button>', $halaman->getContent());
    }
}
