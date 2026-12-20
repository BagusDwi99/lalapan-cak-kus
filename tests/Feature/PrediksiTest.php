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

    /**
     * Status dan "cukup untuk berapa hari". Kolom: stok, prediksi per hari, status, cukupHari.
     * Perlu dibeli dihitung dengan rumus yang sama seperti di hitung().
     */
    public function test_status_dan_cukup_hari(): void
    {
        $prediksi = app(PrediksiService::class);
        $kasus = [
            'stok 0' => [0, 10, 'beli', 0],
            'stok di bawah prediksi' => [9.999, 10, 'beli', 0],
            'stok sama dengan prediksi' => [10, 10, 'hampir', 1],
            'stok 1,5 kali prediksi' => [15, 10, 'hampir', 1],
            'sedikit di bawah 2 kali' => [19.999, 10, 'hampir', 1],
            'stok 2 kali prediksi' => [20, 10, 'aman', 2],
            'pecahan komputer 0,3 / 0,1' => [0.3, 0.1, 'aman', 3],
            'sisa pecahan di prediksi' => [2, 1.0000001, 'aman', 2],
            'prediksi 0, stok ada' => [5, 0, 'tidak_terpakai', null],
            'prediksi 0, stok 0' => [0, 0, 'tidak_terpakai', null],
        ];

        foreach ($kasus as $nama => [$stok, $ramalan, $status, $cukupHari]) {
            $perluDibeli = $prediksi->bulatkanPembelian(max(0, $ramalan - $stok));
            $hasil = $prediksi->ketahananStok($stok, $ramalan, $perluDibeli);
            $this->assertSame([$status, $cukupHari], [$hasil['status'], $hasil['cukupHari']], $nama);
        }
        $this->assertSame(2.0, floor(0.3 / 0.1)); // alasan memakai bilangan bulat perseribuan
    }

    // Urutan tabel: beli, hampir, aman, tidak terpakai; di dalamnya stok / prediksi terkecil dulu, lalu nama; data belum cukup di bawah.
    public function test_urutan_tabel_dan_tiga_kotak_ringkasan(): void
    {
        Carbon::setTestNow('2026-11-19 10:00:00');
        $owner = User::create(['name' => 'Owner Uji', 'email' => 'owner@uji.test', 'peran' => 'owner', 'password' => 'rahasia123']);
        // Setiap porsi memakai 1 dari setiap bahan, 10 porsi per hari: prediksi semua bahan 10 per hari.
        // Angka = stok yang tersisa setelah semua penjualan.
        $stokAkhir = ['Aman Dua' => 20, 'Aman Lima' => 50, 'Beli Banyak' => 5, 'Beli Kosong' => 0, 'Hampir B' => 10, 'Hampir A' => 10, 'Hampir Lebih' => 15];
        $menu = Menu::create(['nama' => 'Ayam Goreng', 'kategori' => 'utama', 'harga_jual' => 20000]);
        $id = [];
        foreach (array_keys($stokAkhir) as $nama) {
            $id[$nama] = BahanBaku::create(['nama' => $nama, 'satuan' => 'kg', 'stok' => 1000, 'stok_minimum' => 1, 'harga_rata_rata' => 1000])->id;
        }
        $menu->bahanBaku()->sync(array_fill_keys($id, ['jumlah' => 1]));
        foreach (['2026-11-14', '2026-11-15', '2026-11-16', '2026-11-17', '2026-11-18'] as $tanggal) {
            app(TransaksiService::class)->simpan($tanggal, [['menu_id' => $menu->id, 'jumlah' => 10]], $owner->id, 'qris', null);
        }
        foreach ($stokAkhir as $nama => $stok) {
            BahanBaku::whereKey($id[$nama])->update(['stok' => $stok]);
        }

        // Tidak dipakai di resep mana pun: prediksinya 0, di bawah Aman dan tidak masuk hitungan tiga kotak.
        BahanBaku::create(['nama' => 'Aaa Tak Terpakai', 'satuan' => 'kg', 'stok' => 0, 'stok_minimum' => 1, 'harga_rata_rata' => 1000]);
        BahanBaku::create(['nama' => 'Bbb Tak Terpakai', 'satuan' => 'kg', 'stok' => 7, 'stok_minimum' => 1, 'harga_rata_rata' => 1000]);

        $ringkasan = app(PrediksiService::class)->ringkasan();

        $this->assertSame(
            ['Beli Kosong', 'Beli Banyak', 'Hampir A', 'Hampir B', 'Hampir Lebih', 'Aman Dua', 'Aman Lima', 'Aaa Tak Terpakai', 'Bbb Tak Terpakai'],
            array_map(fn ($b) => $b['bahan']->nama, $ringkasan['baris'])
        );
        $this->assertSame(['beli' => 2, 'hampir' => 3, 'aman' => 2, 'tidak_terpakai' => 2, 'belumCukup' => 0], $ringkasan['jumlahStatus']);
        $this->assertSame([0, 0, 1, 1, 1, 2, 5, null, null], array_column($ringkasan['baris'], 'cukupHari'));
        $this->assertSame([10.0, 5.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0], array_column($ringkasan['baris'], 'perluDibeli')); // rumus tidak berubah

        $html = $this->actingAs($owner)->get('/prediksi')->assertOk()
            ->assertSeeInOrder(['2 bahan', 'Harus dibeli hari ini', 'Stok tidak cukup untuk hari ini.', '3 bahan', 'Hampir habis',
                'Cukup untuk hari ini, tapi tidak lebih dari 2 hari.', '2 bahan', 'Aman', 'Cukup untuk 2 hari atau lebih.', '2 bahan tidak terpakai belakangan ini.'])
            ->assertSeeInOrder(['Kurang dari 1 hari', '±1 hari', 'Belum perlu', '±2 hari', '±5 hari',
                'Stok habis, tidak terpakai belakangan ini', 'Belum perlu', '>Tidak terpakai belakangan ini<', 'Belum perlu'], false)
            ->assertSee('Diurutkan dari bahan yang paling cepat habis.')
            ->assertSee('Ini kebutuhan minimal, bukan jumlah belanja untuk beberapa hari.')
            ->assertDontSee('belum punya cukup data')->assertDontSee('Tidak perlu')
            ->getContent();
        $this->assertSame(2, preg_match_all('/<tr class="[^"]*baris-beli/', $html));
        $this->assertSame(2, substr_count($html, '<span class="badge lencana-netral">'));

        // Semua bahan terpakai: keterangan "tidak terpakai" tidak tampil.
        BahanBaku::where('nama', 'like', '%Tak Terpakai')->delete();
        $this->get('/prediksi')->assertOk()->assertDontSee('tidak terpakai belakangan ini');

        Carbon::setTestNow();
    }
}
