<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\BiayaOperasional;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\TutupBuku;
use App\Models\User;
use App\Services\PrediksiService;
use App\Services\TransaksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Menguji aturan hari usaha: kegiatan sebelum pukul 03.00 dihitung sebagai hari sebelumnya.
// Jam diatur dengan Carbon::setTestNow(). Tanggal contoh: hari usaha 10 dan 11 Desember 2026.
class HariUsahaTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $kasir;

    private BahanBaku $ayam;

    private Menu $menu;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::create(['name' => 'Owner Uji', 'email' => 'owner@uji.test', 'peran' => 'owner', 'password' => 'rahasia123']);
        $this->kasir = User::create(['name' => 'Kasir Uji', 'email' => 'kasir@uji.test', 'peran' => 'kasir', 'password' => 'rahasia123']);
        $this->ayam = BahanBaku::create(['nama' => 'Ayam', 'satuan' => 'potong', 'stok' => 1000, 'stok_minimum' => 5, 'harga_rata_rata' => 10000]);
        $this->menu = Menu::create(['nama' => 'Ayam Goreng', 'kategori' => 'utama', 'harga_jual' => 20000]);
        $this->menu->bahanBaku()->sync([$this->ayam->id => ['jumlah' => 1]]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // Jam sekarang dibekukan pada waktu tertentu (WITA).
    private function jam(string $waktu): void
    {
        Carbon::setTestNow(Carbon::parse($waktu));
    }

    // Kasir menyimpan satu transaksi lewat halaman Kasir (alur yang sebenarnya).
    private function bayarDiKasir()
    {
        return $this->actingAs($this->kasir)->from('/kasir')->post('/kasir', [
            'item' => [['menu_id' => $this->menu->id, 'jumlah' => 1]],
            'metode_pembayaran' => 'qris',
        ]);
    }

    // Transaksi langsung lewat TransaksiService pada tanggal tertentu (jam pencatatan = jam yang dibekukan).
    private function catatTransaksi(string $tanggal): Transaksi
    {
        return app(TransaksiService::class)->simpan($tanggal, [['menu_id' => $this->menu->id, 'jumlah' => 1]], $this->owner->id, 'qris', null);
    }

    // ===== hariUsaha() =====

    public function test_hari_usaha_berganti_pukul_03_00(): void
    {
        $contoh = [
            '2026-12-10 18:00:00' => '2026-12-10',
            '2026-12-11 00:30:00' => '2026-12-10',
            '2026-12-11 02:59:59' => '2026-12-10',
            '2026-12-11 03:00:00' => '2026-12-11',
        ];
        foreach ($contoh as $waktu => $harapan) {
            $this->jam($waktu);
            $this->assertSame($harapan . ' 00:00:00', hariUsaha()->format('Y-m-d H:i:s'), "Jam {$waktu}");
            $this->assertSame('Asia/Makassar', hariUsaha()->timezoneName);
        }
    }

    public function test_hari_usaha_saat_pergantian_bulan_dan_tahun(): void
    {
        $this->jam('2027-01-01 00:30:00');
        $this->assertSame('2026-12-31', hariUsaha()->toDateString());

        $this->jam('2026-12-01 00:30:00');
        $this->assertSame('2026-11-30', hariUsaha()->toDateString());

        $this->jam('2027-01-01 03:00:00');
        $this->assertSame('2027-01-01', hariUsaha()->toDateString());
    }

    public function test_jam_ganti_hari_mengikuti_pengaturan(): void
    {
        $this->jam('2026-12-11 00:30:00');
        config(['warung.jam_ganti_hari' => 0]);
        $this->assertSame('2026-12-11', hariUsaha()->toDateString());
        $this->assertNull(keteranganHariUsaha());

        config(['warung.jam_ganti_hari' => 3]);
        $this->assertSame('2026-12-10', hariUsaha()->toDateString());
    }

    public function test_keterangan_hari_usaha_hanya_antara_tengah_malam_dan_pukul_03_00(): void
    {
        $this->jam('2026-12-11 00:30:00');
        $this->assertSame('Hari usaha masih Kamis, 10 Desember 2026 sampai pukul 03.00.', keteranganHariUsaha());

        $this->jam('2026-12-10 18:00:00');
        $this->assertNull(keteranganHariUsaha());

        $this->jam('2026-12-11 03:00:00');
        $this->assertNull(keteranganHariUsaha());
    }

    // ===== Kasir dan tutup buku =====

    public function test_transaksi_kasir_pukul_00_30_tersimpan_dengan_tanggal_hari_usaha(): void
    {
        $this->jam('2026-12-11 00:30:00');
        $this->bayarDiKasir()->assertSessionHasNoErrors()->assertRedirect('/kasir');

        $transaksi = Transaksi::firstOrFail();
        $this->assertSame('2026-12-10', $transaksi->tanggal->toDateString());
        // Jam asli tetap dicatat apa adanya.
        $this->assertSame('2026-12-11 00:30:00', $transaksi->created_at->format('Y-m-d H:i:s'));
    }

    public function test_halaman_kasir_pukul_00_30_menampilkan_hari_usaha_dan_keterangan(): void
    {
        $this->jam('2026-12-11 00:30:00');
        $this->actingAs($this->kasir)->get('/kasir')->assertOk()
            ->assertSee('Kamis, 10 Desember 2026')
            ->assertSee('Hari usaha masih Kamis, 10 Desember 2026 sampai pukul 03.00.');

        $this->jam('2026-12-11 18:00:00');
        $this->actingAs($this->kasir)->get('/kasir')->assertOk()
            ->assertSee('Jumat, 11 Desember 2026')
            ->assertDontSee('Hari usaha masih');
    }

    public function test_tutup_buku_pukul_01_00_menutup_hari_usaha_lalu_pukul_18_00_kasir_tetap_bisa_menyimpan(): void
    {
        $this->jam('2026-12-10 20:00:00');
        $this->bayarDiKasir()->assertSessionHasNoErrors();

        // Pukul 01.00 tanggal 11: Transaksi Harian masih membuka tanggal 10 dan tombol tutup buku mengirim tanggal 10.
        $this->jam('2026-12-11 01:00:00');
        $this->actingAs($this->owner)->get('/transaksi-harian')->assertOk()
            ->assertSee('name="tanggal" value="2026-12-10"', false)
            ->assertSee('id="tombol-tutup-buku"', false);
        // Tanggal kalender 11 masih dianggap masa depan.
        $this->actingAs($this->owner)->post('/transaksi-harian/tutup-buku', ['tanggal' => '2026-12-11'])
            ->assertSessionHas('gagal', 'Tutup buku ditolak: tanggal tidak valid atau masih di masa depan.');
        $this->actingAs($this->owner)->post('/transaksi-harian/tutup-buku', ['tanggal' => '2026-12-10'])
            ->assertRedirect('/transaksi-harian')
            ->assertSessionHas('berhasil', 'Tutup buku tanggal 10/12/2026 berhasil.');
        $this->assertSame(['2026-12-10'], TutupBuku::pluck('tanggal')->map->toDateString()->all());

        // Pukul 18.00 tanggal 11: hari usaha baru, transaksi kasir diterima dengan tanggal 11.
        $this->jam('2026-12-11 18:00:00');
        $this->bayarDiKasir()->assertSessionHasNoErrors();
        $this->assertSame(['2026-12-10', '2026-12-11'], Transaksi::orderBy('id')->pluck('tanggal')->map->toDateString()->all());
    }

    public function test_transaksi_pukul_02_00_setelah_tutup_buku_ditolak_pukul_03_30_diterima(): void
    {
        $this->jam('2026-12-10 20:00:00');
        $this->catatTransaksi('2026-12-10');
        $this->jam('2026-12-11 01:00:00');
        $this->actingAs($this->owner)->post('/transaksi-harian/tutup-buku', ['tanggal' => '2026-12-10']);

        // Pukul 02.00: hari usaha 10 sudah ditutup, jadi transaksi ditolak dan halaman Kasir menandainya.
        $this->jam('2026-12-11 02:00:00');
        $this->bayarDiKasir()->assertSessionHasErrors(['tanggal' => 'Hari ini sudah tutup buku. Transaksi tidak bisa ditambahkan.']);
        $this->assertSame(1, Transaksi::count());
        $this->actingAs($this->kasir)->get('/kasir')->assertSee('Hari ini sudah ditutup buku');

        // Pukul 03.30: hari usaha 11, transaksi diterima dengan tanggal 11.
        $this->jam('2026-12-11 03:30:00');
        $this->bayarDiKasir()->assertSessionHasNoErrors();
        $this->assertSame('2026-12-11', Transaksi::latest('id')->first()->tanggal->toDateString());
    }

    public function test_jam_tutup_buku_pukul_01_00_ditulis_dengan_tanggal_kalender(): void
    {
        // Tanggal 9 ditutup pukul 23.00 di hari yang sama: cukup jamnya.
        $this->jam('2026-12-09 20:00:00');
        $this->catatTransaksi('2026-12-09');
        $this->jam('2026-12-09 23:00:00');
        $this->actingAs($this->owner)->post('/transaksi-harian/tutup-buku', ['tanggal' => '2026-12-09'])->assertSessionHas('berhasil');

        // Tanggal 10 ditutup pukul 01.00 tanggal 11: tanggal kalendernya ikut ditulis.
        $this->jam('2026-12-10 20:00:00');
        $this->catatTransaksi('2026-12-10');
        $this->jam('2026-12-11 01:00:00');
        $this->actingAs($this->owner)->post('/transaksi-harian/tutup-buku', ['tanggal' => '2026-12-10'])->assertSessionHas('berhasil');

        $this->jam('2026-12-11 01:30:00');
        // Kasir: lencana status di Transaksi Harian.
        $this->actingAs($this->kasir)->get('/transaksi-harian')->assertOk()
            ->assertSee('Sudah tutup buku 11/12 01:00');
        $this->actingAs($this->kasir)->get('/transaksi-harian?tanggal=2026-12-09')->assertOk()
            ->assertSee('Sudah tutup buku pukul 23:00');
        // Owner: panel Tutup Buku dan pita Dashboard.
        $this->actingAs($this->owner)->get('/transaksi-harian')->assertOk()
            ->assertSee('Ditutup 11/12 01:00. Angka di bawah dibekukan.');
        $this->actingAs($this->owner)->get('/transaksi-harian?tanggal=2026-12-09')->assertOk()
            ->assertSee('Ditutup pukul 23:00. Angka di bawah dibekukan.');
        $this->actingAs($this->owner)->get('/dasbor')->assertOk()
            ->assertSee('Hari ini ditutup pada 11/12 01:00.');
    }

    // ===== Transaksi Harian =====

    public function test_transaksi_harian_pukul_00_30_menampilkan_tanggal_hari_usaha_sebagai_hari_ini(): void
    {
        $this->jam('2026-12-10 23:45:00');
        $sebelumTengahMalam = $this->catatTransaksi('2026-12-10');
        $this->jam('2026-12-11 00:30:00');
        $lewatTengahMalam = $this->catatTransaksi('2026-12-10');

        $halaman = $this->actingAs($this->kasir)->get('/transaksi-harian')->assertOk();
        $this->assertSame('2026-12-10', $halaman->viewData('tanggal')->toDateString());
        $this->assertSame(2, $halaman->viewData('totalTabel')['jumlah']);
        $halaman->assertSee('Hari ini Kamis, 10 Desember 2026.')
            ->assertSee('Kamis, 10 Desember 2026 (hari ini)')
            ->assertSee('Hari usaha masih Kamis, 10 Desember 2026 sampai pukul 03.00.')
            // Jam pencatatan: tanggal kalender hanya ditulis untuk transaksi lewat tengah malam.
            ->assertSee('<td class="sel-waktu">11/12 00:30</td>', false)
            ->assertSee('<td class="sel-waktu">23:45</td>', false)
            // Tanggal 11 belum bisa dibuka (tombol Berikutnya nonaktif).
            ->assertSee('<span class="btn btn-saring disabled" aria-disabled="true" aria-label="Hari berikutnya">', false);

        // Rincian transaksi juga menulis tanggal kalendernya.
        $this->actingAs($this->kasir)->get('/transaksi/' . $lewatTengahMalam->id)->assertOk()
            ->assertSee('11/12 00:30:00 WITA');
        $this->actingAs($this->kasir)->get('/transaksi/' . $sebelumTengahMalam->id)->assertOk()
            ->assertSee('23:45:00 WITA')->assertDontSee('10/12 23:45:00');

        // Membuka tanggal 11 lewat alamat ditolak (masih masa depan), kembali ke hari usaha 10.
        $halaman11 = $this->actingAs($this->kasir)->get('/transaksi-harian?tanggal=2026-12-11')->assertOk();
        $this->assertSame('2026-12-10', $halaman11->viewData('tanggal')->toDateString());
    }

    // ===== Dashboard =====

    public function test_dashboard_pukul_00_30_menghitung_penjualan_hari_ini_dari_hari_usaha(): void
    {
        $this->jam('2026-12-10 20:00:00');
        $this->catatTransaksi('2026-12-10');
        $this->catatTransaksi('2026-12-10');
        $this->jam('2026-12-09 20:00:00');
        $this->catatTransaksi('2026-12-09');

        $this->jam('2026-12-11 00:30:00');
        $this->actingAs($this->owner)->get('/dasbor')->assertOk()
            ->assertViewHas('penjualanHariIni', 40000.0)
            ->assertViewHas('jumlahTransaksiHariIni', 2)
            ->assertViewHas('porsiHariIni', 2)
            ->assertSee('Hari ini Kamis, 10 Desember 2026.');
    }

    // ===== Prediksi =====

    public function test_prediksi_pukul_00_30_mengikuti_hari_usaha(): void
    {
        foreach (['2026-12-06', '2026-12-07', '2026-12-08', '2026-12-09', '2026-12-10'] as $tanggal) {
            $this->jam($tanggal . ' 20:00:00');
            $this->catatTransaksi($tanggal);
        }

        // Pukul 00.30 tanggal 11, hari usaha 10 belum tutup buku: data sampai 9, prediksi untuk 10 ("hari ini").
        $this->jam('2026-12-11 00:30:00');
        $hasil = app(PrediksiService::class)->hitung($this->ayam->fresh());
        $this->assertSame('2026-12-09', $hasil['tanggalAkhir']->toDateString());
        $this->assertSame('2026-12-10', $hasil['tanggalTarget']->toDateString());
        $this->assertFalse($hasil['targetBesok']);

        // Hari usaha 10 sudah tutup buku: data sampai 10, prediksi untuk 11 ("besok" menurut hari usaha).
        $this->actingAs($this->owner)->post('/transaksi-harian/tutup-buku', ['tanggal' => '2026-12-10'])->assertSessionHas('berhasil');
        $hasil = app(PrediksiService::class)->hitung($this->ayam->fresh());
        $this->assertSame('2026-12-10', $hasil['tanggalAkhir']->toDateString());
        $this->assertSame('2026-12-11', $hasil['tanggalTarget']->toDateString());
        $this->assertTrue($hasil['targetBesok']);
    }

    // ===== Barang Masuk dan Biaya Operasional =====

    public function test_barang_masuk_tanggal_bawaan_dan_batas_mengikuti_hari_usaha(): void
    {
        $this->jam('2026-12-11 00:30:00');
        $this->actingAs($this->owner)->get('/barang-masuk/create')->assertOk()
            ->assertViewHas('tanggalAwal', '2026-12-10')
            ->assertSee('max="2026-12-10"', false);

        $isian = fn (string $tanggal) => ['tanggal' => $tanggal, 'item' => [['bahan_baku_id' => $this->ayam->id, 'jumlah' => '5', 'total_harga' => '50.000']]];
        $this->actingAs($this->owner)->postJson('/barang-masuk/pratinjau', $isian('2026-12-11'))
            ->assertStatus(422)
            ->assertJsonPath('errors.tanggal.0', 'Tanggal belanja tidak boleh melewati hari ini.');
        $this->actingAs($this->owner)->postJson('/barang-masuk/pratinjau', $isian('2026-12-10'))->assertOk();

        // Pukul 03.00 tanggal 11 sudah hari usaha 11.
        $this->jam('2026-12-11 03:00:00');
        $this->actingAs($this->owner)->postJson('/barang-masuk/pratinjau', $isian('2026-12-11'))->assertOk();
    }

    public function test_biaya_operasional_tanggal_bawaan_dan_batas_mengikuti_hari_usaha(): void
    {
        $this->jam('2026-12-11 00:30:00');
        $halaman = $this->actingAs($this->owner)->get('/biaya-operasional')->assertOk()
            ->assertSee('max="2026-12-10"', false);
        $this->assertSame('2026-12-10', $halaman->viewData('tanggalBawaan')->toDateString());

        $isian = fn (string $tanggal) => [
            'jenis' => 'tak_terduga', 'halaman' => '2026-12',
            'tak_terduga' => ['nama' => 'Sapu', 'jumlah' => '25.000', 'tanggal' => $tanggal],
        ];
        $this->actingAs($this->owner)->from('/biaya-operasional')->post('/biaya-operasional', $isian('2026-12-11'))
            ->assertSessionHasErrors(['tanggal' => 'Tanggal tidak boleh melewati hari ini.']);
        $this->actingAs($this->owner)->post('/biaya-operasional', $isian('2026-12-10'))->assertSessionHasNoErrors();
        $this->assertSame(['2026-12-10'], BiayaOperasional::pluck('tanggal')->map->toDateString()->all());
    }

    public function test_pukul_00_30_tanggal_1_januari_bulan_berjalan_masih_desember(): void
    {
        $this->jam('2027-01-01 00:30:00');

        // Biaya Operasional: bulan bawaan Desember 2026, Januari 2027 belum bisa dibuka.
        $halaman = $this->actingAs($this->owner)->get('/biaya-operasional')->assertOk();
        $this->assertSame('2026-12', $halaman->viewData('bulanTerpilih')->format('Y-m'));
        $this->assertSame('2026-12', $this->actingAs($this->owner)->get('/biaya-operasional?bulan=1&tahun=2027')
            ->viewData('bulanTerpilih')->format('Y-m'));

        // Laporan Laba Rugi: bulan bawaan Desember 2026 dan ditandai bulan berjalan.
        $laporan = $this->actingAs($this->owner)->get('/laporan?tab=laba-rugi')->assertOk();
        $this->assertSame(12, $laporan->viewData('bulan'));
        $this->assertSame(2026, $laporan->viewData('tahun'));
        $this->assertTrue($laporan->viewData('labaRugi')['bulanBerjalan']);
    }
}
