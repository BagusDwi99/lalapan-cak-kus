<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Menguji fitur "Salin resep dari menu yang sudah ada" (Tambah Menu) dan "Ubah juga di menu lain?" (Ubah Menu):
// versi resep, aturan pembanding perubahan di model Menu, dan pemeriksaan di MenuController::update().
// Berjalan di SQLite memori (phpunit.xml), bukan di basis data lalapan_real atau lalapan_cak_kus.
class MenuResepTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    /** @var array<string, BahanBaku> */
    private array $bahan = [];

    /** @var array<string, Menu> */
    private array $menu = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::create(['name' => 'Owner Uji', 'email' => 'owner@uji.test', 'peran' => 'owner', 'password' => 'rahasia123']);

        foreach ([
            'Ayam' => ['potong', 9000], 'Lele' => ['ekor', 5000], 'Beras' => ['kg', 13000], 'Kemangi' => ['kg', 20000],
            'Kol' => ['kg', 8000], 'Minyak Goreng' => ['liter', 18000], 'Cabai' => ['kg', 40000],
        ] as $nama => [$satuan, $harga]) {
            $this->bahan[$nama] = BahanBaku::create(['nama' => $nama, 'satuan' => $satuan, 'stok' => 0, 'stok_minimum' => 1, 'harga_rata_rata' => $harga]);
        }

        // Resep mirip data warung: Kemangi 0,015 dipakai Ayam Goreng, Lele Goreng, dan Lalapan;
        // Kol 0,04 di Ayam Goreng dan Lele Goreng, tetapi 0,033 di Nasi Goreng dan Soto.
        $this->buatMenu('Ayam Goreng', ['Ayam' => 1, 'Kemangi' => 0.015, 'Kol' => 0.04, 'Minyak Goreng' => 0.05]);
        $this->buatMenu('Lele Goreng', ['Lele' => 1, 'Kemangi' => 0.015, 'Kol' => 0.04, 'Minyak Goreng' => 0.05]);
        $this->buatMenu('Nasi Goreng', ['Beras' => 0.2, 'Kol' => 0.033, 'Minyak Goreng' => 0.015]);
        $this->buatMenu('Soto', ['Ayam' => 1, 'Kol' => 0.033]);
        $this->buatMenu('Lalapan', ['Kemangi' => 0.015]);
        $this->buatMenu('Ayam Pedas', ['Ayam' => 1, 'Kemangi' => 0.015, 'Cabai' => 0.02]);
    }

    private function buatMenu(string $nama, array $resep, bool $dijual = true): Menu
    {
        $menu = Menu::create(['nama' => $nama, 'kategori' => 'utama', 'harga_jual' => 15000, 'dijual' => $dijual]);
        $sync = [];
        foreach ($resep as $namaBahan => $jumlah) {
            $sync[$this->bahan[$namaBahan]->id] = ['jumlah' => $jumlah];
        }
        $menu->bahanBaku()->sync($sync);

        return $this->menu[$nama] = $menu;
    }

    // Resep satu menu dari basis data: [nama bahan => "0.015"].
    private function resep(string $namaMenu): array
    {
        $hasil = DB::table('menu_bahan_baku')->join('bahan_baku', 'bahan_baku.id', '=', 'menu_bahan_baku.bahan_baku_id')
            ->where('menu_id', $this->menu[$namaMenu]->id)->pluck('menu_bahan_baku.jumlah', 'bahan_baku.nama')
            ->map(fn ($jumlah) => Menu::teksJumlah($jumlah))->all();
        ksort($hasil);

        return $hasil;
    }

    private function versi(string $namaMenu): string
    {
        return Menu::with('bahanBaku')->find($this->menu[$namaMenu]->id)->versiResep();
    }

    // Isian formulir Ubah Menu untuk Ayam Goreng. $resep: [nama bahan => jumlah seperti diketik, contoh "0,02"].
    private function kirimUbah(array $resep, array $tambahan = [], string $namaMenu = 'Ayam Goreng')
    {
        $menu = $this->menu[$namaMenu];
        $komposisi = [];
        foreach ($resep as $namaBahan => $jumlah) {
            $komposisi[] = ['bahan_baku_id' => $this->bahan[$namaBahan]->id, 'jumlah' => $jumlah];
        }

        return $this->actingAs($this->owner)->from("/menu/{$menu->id}/edit")->put("/menu/{$menu->id}", array_merge([
            'nama' => $menu->nama, 'kategori' => 'utama', 'harga_jual' => '15.000', 'dijual' => '1',
            'komposisi' => $komposisi, 'versi_resep' => $this->versi($namaMenu),
        ], $tambahan));
    }

    // Isian samakan[] dan versi_menu[id] untuk menu-menu lain.
    private function samakan(string ...$namaMenu): array
    {
        $data = ['samakan' => [], 'versi_menu' => []];
        foreach ($namaMenu as $nama) {
            $data['samakan'][] = $this->menu[$nama]->id;
            $data['versi_menu'][$this->menu[$nama]->id] = $this->versi($nama);
        }

        return $data;
    }

    private const RESEP_AYAM_GORENG = ['Ayam' => '1.000', 'Kemangi' => '0.015', 'Kol' => '0.040', 'Minyak Goreng' => '0.050'];
    private const RESEP_LELE_GORENG = ['Kemangi' => '0.015', 'Kol' => '0.040', 'Lele' => '1.000', 'Minyak Goreng' => '0.050'];

    // ===================== Versi resep =====================

    public function test_versi_resep_dari_nilai_angka_bukan_teks_basis_data(): void
    {
        // 0.015 dan "0.0150" (atau "0.015") adalah angka yang sama, jadi versinya harus sama.
        $this->assertSame(Menu::hitungVersiResep([4 => 0.015]), Menu::hitungVersiResep([4 => '0.0150']));
        $this->assertSame(Menu::hitungVersiResep([4 => 0.015]), Menu::hitungVersiResep([4 => '0.015']));
        $this->assertSame(sha1('4:0.015'), Menu::hitungVersiResep([4 => '0.0150']));

        // Urutan baris tidak berpengaruh (diurutkan berdasarkan bahan_baku_id), jumlah berbeda berarti versi berbeda.
        $this->assertSame(Menu::hitungVersiResep([1 => 1, 7 => 0.04]), Menu::hitungVersiResep([7 => '0.040', 1 => '1.000']));
        $this->assertSame(sha1('1:1.000|7:0.040'), Menu::hitungVersiResep([7 => 0.04, 1 => 1]));
        $this->assertNotSame(Menu::hitungVersiResep([4 => 0.015]), Menu::hitungVersiResep([4 => 0.02]));

        // Resep kosong tetap punya versi.
        $this->assertSame(sha1(''), Menu::hitungVersiResep([]));

        // Versi dari basis data (SQLite di tes ini) sama dengan versi dari angka.
        $this->assertSame(Menu::hitungVersiResep([$this->bahan['Kemangi']->id => 0.015]), $this->versi('Lalapan'));
    }

    // ===================== Aturan pembanding di model =====================

    public function test_aturan_pembanding_diubah_dihapus_ditambah(): void
    {
        $asli = [1 => 1, 4 => 0.015, 5 => 0.04, 6 => 0.05];

        $perubahan = Menu::perubahanResep($asli, [1 => '1', 4 => '0.02', 5 => '0.040', 7 => '0.013']);
        $this->assertSame([4 => ['lama' => '0.015', 'baru' => '0.020']], $perubahan['diubah']);
        $this->assertSame([6 => '0.050'], $perubahan['dihapus']);
        $this->assertSame([7 => '0.013'], $perubahan['ditambah']);

        // Menu yang memakai Kemangi dan Minyak dengan jumlah lama yang sama: keduanya berlaku, ditambah Cabai
        // (karena punya baris Kol 0,04 yang sama dan tidak berubah).
        $hasil = Menu::terapkanKeMenuLain($asli, $perubahan, [2 => 1, 4 => 0.015, 5 => 0.04, 6 => 0.05]);
        $this->assertSame(['diubah', 'dihapus', 'ditambah'], array_column($hasil['cocok'], 'jenis'));
        $this->assertSame([2 => '1.000', 4 => '0.020', 5 => '0.040', 7 => '0.013'], $this->urut($hasil['resep']));

        // Jumlah lama berbeda (Kol 0,033, Minyak 0,015): tidak ada yang cocok.
        $hasil = Menu::terapkanKeMenuLain($asli, $perubahan, [3 => 0.2, 5 => 0.033, 6 => 0.015]);
        $this->assertSame([], $hasil['cocok']);

        // Ditambah: sudah memakai Cabai dengan jumlah sama -> tidak berlaku; jumlah lain -> diganti.
        $tambah = Menu::perubahanResep($asli, [1 => 1, 4 => 0.015, 5 => 0.04, 6 => 0.05, 7 => 0.013]);
        $this->assertSame([], Menu::terapkanKeMenuLain($asli, $tambah, [1 => 1, 7 => 0.013])['cocok']);
        $diganti = Menu::terapkanKeMenuLain($asli, $tambah, [1 => 1, 7 => 0.02]);
        $this->assertSame([['jenis' => 'diganti', 'bahan' => 7, 'lama' => '0.020', 'baru' => '0.013']], $diganti['cocok']);

        // Ditambah butuh minimal satu baris yang sama persis dan TIDAK ikut berubah.
        $this->assertSame([], Menu::terapkanKeMenuLain($asli, $tambah, [2 => 1, 5 => 0.033])['cocok']);

        // Satu-satunya bahan dihapus: cocok, tetapi resepnya menjadi kosong.
        $hapus = Menu::perubahanResep($asli, [1 => 1, 5 => 0.04, 6 => 0.05]);
        $kosong = Menu::terapkanKeMenuLain($asli, $hapus, [4 => 0.015]);
        $this->assertCount(1, $kosong['cocok']);
        $this->assertSame([], $kosong['resep']);
    }

    private function urut(array $peta): array
    {
        ksort($peta);

        return $peta;
    }

    // ===================== Halaman =====================

    public function test_halaman_tambah_menampilkan_salin_resep(): void
    {
        $this->buatMenu('Bebek Lama', ['Ayam' => 1], dijual: false);

        $html = $this->actingAs($this->owner)->get('/menu/create')->assertOk()
            ->assertSee('Bahan dan jumlahnya untuk membuat 1 porsi menu ini.')
            ->assertSee('Salin resep dari menu yang sudah ada')
            ->assertSee('(boleh dilewati)')
            ->assertSee('<option value="">Pilih menu untuk disalin</option>', false)
            ->assertSee('Bebek Lama (tidak dijual)')
            ->assertSee('Menu asalnya tidak ikut berubah.')
            ->assertSee('Modal adalah harga semua bahan untuk 1 porsi.')
            ->assertDontSee('Ubah juga di menu lain?')
            ->assertDontSee('name="versi_resep"', false)
            ->getContent();

        // Pilihan menu urut nama.
        preg_match_all('/<option value="\d+">([^<]+)<\/option>/', explode('id="salin-resep"', $html)[1], $cocok);
        $nama = array_slice($cocok[1], 0, 7);
        $this->assertSame(['Ayam Goreng', 'Ayam Pedas', 'Bebek Lama (tidak dijual)', 'Lalapan', 'Lele Goreng', 'Nasi Goreng', 'Soto'], $nama);
    }

    public function test_halaman_ubah_mengirim_versi_resep_dan_panel(): void
    {
        $menu = $this->menu['Ayam Goreng'];
        $this->actingAs($this->owner)->get("/menu/{$menu->id}/edit")->assertOk()
            ->assertSee('<input type="hidden" name="versi_resep" value="' . $this->versi('Ayam Goreng') . '">', false)
            ->assertSee('id="ubah-juga" role="status" aria-live="polite"', false)
            ->assertSee('Ubah juga di menu lain?')
            ->assertSee('Bahan dan jumlahnya untuk membuat 1 porsi menu ini.')
            ->assertSee('Modal adalah harga semua bahan untuk 1 porsi. Perubahan berlaku untuk penjualan berikutnya, penjualan sebelumnya tidak berubah.')
            ->assertDontSee('Perubahan harga dan resep berlaku')
            ->assertDontSee('Salin resep dari menu yang sudah ada');
    }

    // ===================== Simpan =====================

    public function test_simpan_tanpa_centang_hanya_mengubah_menu_ini(): void
    {
        $this->kirimUbah(['Ayam' => '1', 'Kemangi' => '0,02', 'Kol' => '0,04', 'Minyak Goreng' => '0,05'])
            ->assertRedirect('/menu')->assertSessionHas('berhasil', 'Menu Ayam Goreng berhasil diubah.');

        $this->assertSame('0.020', $this->resep('Ayam Goreng')['Kemangi']);
        $this->assertSame(self::RESEP_LELE_GORENG, $this->resep('Lele Goreng'));
        $this->assertSame(['Kemangi' => '0.015'], $this->resep('Lalapan'));
    }

    public function test_menu_yang_dicentang_ikut_diubah_hanya_bahan_yang_cocok(): void
    {
        $this->kirimUbah(['Ayam' => '1', 'Kemangi' => '0,02', 'Kol' => '0,04', 'Minyak Goreng' => '0,05'], $this->samakan('Lele Goreng', 'Lalapan', 'Ayam Pedas'))
            ->assertRedirect('/menu')
            ->assertSessionHas('berhasil', 'Ayam Goreng dan 3 menu lain berhasil diubah: Lele Goreng, Lalapan, Ayam Pedas.');

        $this->assertSame(['Kemangi' => '0.020', 'Kol' => '0.040', 'Lele' => '1.000', 'Minyak Goreng' => '0.050'], $this->resep('Lele Goreng'));
        $this->assertSame(['Kemangi' => '0.020'], $this->resep('Lalapan'));
        $this->assertSame(['Ayam' => '1.000', 'Cabai' => '0.020', 'Kemangi' => '0.020'], $this->resep('Ayam Pedas'));
        // Menu yang tidak dicentang tidak berubah.
        $this->assertSame(['Beras' => '0.200', 'Kol' => '0.033', 'Minyak Goreng' => '0.015'], $this->resep('Nasi Goreng'));
        // Tetap satu baris per bahan per menu.
        $this->assertSame(0, DB::table('menu_bahan_baku')->select('menu_id', 'bahan_baku_id')->groupBy('menu_id', 'bahan_baku_id')->havingRaw('count(*) > 1')->count());
    }

    public function test_beberapa_perubahan_sekaligus(): void
    {
        // Kemangi diubah, Minyak dihapus, Cabai ditambah.
        $this->kirimUbah(['Ayam' => '1', 'Kemangi' => '0,02', 'Kol' => '0,04', 'Cabai' => '0,013'], $this->samakan('Lele Goreng'))
            ->assertRedirect('/menu')->assertSessionHas('berhasil', 'Ayam Goreng dan 1 menu lain berhasil diubah: Lele Goreng.');

        $this->assertSame(['Cabai' => '0.013', 'Kemangi' => '0.020', 'Kol' => '0.040', 'Lele' => '1.000'], $this->resep('Lele Goreng'));
    }

    public function test_menu_tidak_cocok_ditolak_dan_tidak_ada_yang_tersimpan(): void
    {
        // Kol 0,04 -> 0,05. Nasi Goreng memakai Kol 0,033 (jumlah lama berbeda), jadi tidak cocok.
        $this->kirimUbah(['Ayam' => '1', 'Kemangi' => '0,015', 'Kol' => '0,05', 'Minyak Goreng' => '0,05'], $this->samakan('Lele Goreng', 'Nasi Goreng'))
            ->assertRedirect("/menu/{$this->menu['Ayam Goreng']->id}/edit")
            ->assertSessionHasErrors(['samakan' => 'Nasi Goreng tidak memakai bahan yang diubah. Muat ulang halaman lalu coba lagi.']);

        // Tidak ada yang tersimpan sebagian: Ayam Goreng dan Lele Goreng tetap.
        $this->assertSame(self::RESEP_AYAM_GORENG, $this->resep('Ayam Goreng'));
        $this->assertSame(self::RESEP_LELE_GORENG, $this->resep('Lele Goreng'));
    }

    public function test_ditambah_hanya_untuk_menu_yang_punya_baris_sama(): void
    {
        // Soto (Ayam 1, Kol 0,033) punya Ayam 1 yang sama dengan Ayam Goreng, jadi Cabai boleh ditambahkan.
        // Nasi Goreng tidak punya baris yang sama persis, jadi ditolak.
        $this->kirimUbah(['Ayam' => '1', 'Kemangi' => '0,015', 'Kol' => '0,04', 'Minyak Goreng' => '0,05', 'Cabai' => '0,013'], $this->samakan('Nasi Goreng'))
            ->assertSessionHasErrors(['samakan' => 'Nasi Goreng tidak memakai bahan yang diubah. Muat ulang halaman lalu coba lagi.']);
        $this->assertSame(self::RESEP_AYAM_GORENG, $this->resep('Ayam Goreng'));

        // Ayam Pedas sudah memakai Cabai 0,02: diganti menjadi 0,013.
        $this->kirimUbah(['Ayam' => '1', 'Kemangi' => '0,015', 'Kol' => '0,04', 'Minyak Goreng' => '0,05', 'Cabai' => '0,013'], $this->samakan('Soto', 'Ayam Pedas'))
            ->assertRedirect('/menu');
        $this->assertSame(['Ayam' => '1.000', 'Cabai' => '0.013', 'Kol' => '0.033'], $this->resep('Soto'));
        $this->assertSame(['Ayam' => '1.000', 'Cabai' => '0.013', 'Kemangi' => '0.015'], $this->resep('Ayam Pedas'));
    }

    public function test_satu_satunya_bahan_tidak_bisa_dihapus_dari_menu_lain(): void
    {
        $this->kirimUbah(['Ayam' => '1', 'Kol' => '0,04', 'Minyak Goreng' => '0,05'], $this->samakan('Lele Goreng', 'Lalapan'))
            ->assertSessionHasErrors(['samakan' => 'Tidak bisa disimpan: Kemangi satu-satunya bahan di menu Lalapan.']);

        $this->assertSame(self::RESEP_AYAM_GORENG, $this->resep('Ayam Goreng'));
        $this->assertSame(self::RESEP_LELE_GORENG, $this->resep('Lele Goreng'));
        $this->assertSame(['Kemangi' => '0.015'], $this->resep('Lalapan'));
    }

    public function test_resep_diubah_dari_halaman_lain_ditolak(): void
    {
        $versiLama = $this->versi('Ayam Goreng');
        // Halaman lain (tab kedua) sudah mengubah Kemangi menjadi 0,018.
        $this->menu['Ayam Goreng']->bahanBaku()->updateExistingPivot($this->bahan['Kemangi']->id, ['jumlah' => 0.018]);

        $this->kirimUbah(['Ayam' => '1', 'Kemangi' => '0,02', 'Kol' => '0,04', 'Minyak Goreng' => '0,05'], ['versi_resep' => $versiLama, 'harga_jual' => '20.000'])
            ->assertSessionHasErrors(['versi_resep' => 'Perubahan belum disimpan. Resep Ayam Goreng sudah diubah dari halaman lain sejak halaman ini dibuka. Muat ulang halaman untuk melihat resep terbaru, lalu ulangi perubahan Anda.']);

        $this->assertSame('0.018', $this->resep('Ayam Goreng')['Kemangi']);
        $this->assertSame('15000.00', (string) Menu::find($this->menu['Ayam Goreng']->id)->harga_jual);

        // Halaman yang kembali: kotak merah bisa diberi fokus (JavaScript memfokuskannya), nama menu tidak autofocus.
        $this->followingRedirects()
            ->kirimUbah(['Ayam' => '1', 'Kemangi' => '0,02', 'Kol' => '0,04', 'Minyak Goreng' => '0,05'], ['versi_resep' => $versiLama])
            ->assertOk()
            ->assertSee('<div class="alert alert-danger" role="alert" id="galat-resep" tabindex="-1"', false)
            ->assertSee('Resep Ayam Goreng sudah diubah dari halaman lain')
            ->assertSee('<input type="hidden" name="versi_resep" value="' . $versiLama . '">', false)
            ->assertDontSee('autofocus', false);
        $this->assertSame('0.018', $this->resep('Ayam Goreng')['Kemangi']);
    }

    public function test_resep_menu_lain_diubah_dari_halaman_lain_ditolak(): void
    {
        $data = $this->samakan('Lele Goreng');
        $this->menu['Lele Goreng']->bahanBaku()->updateExistingPivot($this->bahan['Kol']->id, ['jumlah' => 0.05]);

        $this->kirimUbah(['Ayam' => '1', 'Kemangi' => '0,02', 'Kol' => '0,04', 'Minyak Goreng' => '0,05'], $data)
            ->assertSessionHasErrors(['samakan' => 'Perubahan belum disimpan. Resep Lele Goreng sudah diubah dari halaman lain sejak halaman ini dibuka. Muat ulang halaman untuk melihat resep terbaru, lalu ulangi perubahan Anda.']);

        $this->assertSame(self::RESEP_AYAM_GORENG, $this->resep('Ayam Goreng'));
        $this->assertSame('0.015', $this->resep('Lele Goreng')['Kemangi']);
    }

    public function test_jumlah_nol_atau_lebih_dari_tiga_desimal_tidak_menyimpan_apa_pun(): void
    {
        foreach (['0', '0,0001'] as $jumlah) {
            $this->kirimUbah(['Ayam' => '1', 'Kemangi' => $jumlah, 'Kol' => '0,04', 'Minyak Goreng' => '0,05'], $this->samakan('Lele Goreng', 'Lalapan'))
                ->assertSessionHasErrors('komposisi.1.jumlah');
        }

        $this->assertSame(self::RESEP_AYAM_GORENG, $this->resep('Ayam Goreng'));
        $this->assertSame(self::RESEP_LELE_GORENG, $this->resep('Lele Goreng'));
        $this->assertSame(['Kemangi' => '0.015'], $this->resep('Lalapan'));
    }

    public function test_resep_tidak_berubah_menu_lain_diabaikan(): void
    {
        // Hanya harga yang diubah. Menu lain yang ikut terkirim (dengan versi asal-asalan) diabaikan.
        $this->kirimUbah(['Ayam' => '1', 'Kemangi' => '0,015', 'Kol' => '0,04', 'Minyak Goreng' => '0,05'], [
            'harga_jual' => '16.000', 'samakan' => [$this->menu['Nasi Goreng']->id], 'versi_menu' => [$this->menu['Nasi Goreng']->id => 'lama'],
        ])->assertRedirect('/menu')->assertSessionHas('berhasil', 'Menu Ayam Goreng berhasil diubah.');

        $this->assertSame('16000.00', (string) Menu::find($this->menu['Ayam Goreng']->id)->harga_jual);
        $this->assertSame(['Beras' => '0.200', 'Kol' => '0.033', 'Minyak Goreng' => '0.015'], $this->resep('Nasi Goreng'));
    }

    public function test_versi_resep_wajib_dan_menu_sendiri_tidak_boleh_dicentang(): void
    {
        $this->kirimUbah(['Ayam' => '1', 'Kemangi' => '0,02', 'Kol' => '0,04', 'Minyak Goreng' => '0,05'], ['versi_resep' => null])
            ->assertSessionHasErrors('versi_resep');

        $this->kirimUbah(['Ayam' => '1', 'Kemangi' => '0,02', 'Kol' => '0,04', 'Minyak Goreng' => '0,05'], [
            'samakan' => [$this->menu['Ayam Goreng']->id], 'versi_menu' => [$this->menu['Ayam Goreng']->id => $this->versi('Ayam Goreng')],
        ])->assertSessionHasErrors(['samakan.0' => 'Menu yang sedang diubah tidak bisa dicentang sebagai menu lain.']);

        $this->assertSame(self::RESEP_AYAM_GORENG, $this->resep('Ayam Goreng'));
    }

    public function test_tambah_menu_hasil_salin_tidak_mengubah_menu_asal(): void
    {
        // Salin terjadi di browser; yang dikirim tetap baris komposisi biasa.
        $this->actingAs($this->owner)->post('/menu', [
            'nama' => 'Ayam Bakar', 'kategori' => 'utama', 'harga_jual' => '17.000', 'dijual' => '1',
            'komposisi' => [
                ['bahan_baku_id' => $this->bahan['Ayam']->id, 'jumlah' => '1'],
                ['bahan_baku_id' => $this->bahan['Kemangi']->id, 'jumlah' => '0,015'],
                ['bahan_baku_id' => $this->bahan['Kol']->id, 'jumlah' => '0,04'],
            ],
        ])->assertRedirect('/menu');

        $this->assertSame(self::RESEP_AYAM_GORENG, $this->resep('Ayam Goreng'));
        $this->assertSame(3, DB::table('menu_bahan_baku')->where('menu_id', Menu::where('nama', 'Ayam Bakar')->value('id'))->count());
    }
}
