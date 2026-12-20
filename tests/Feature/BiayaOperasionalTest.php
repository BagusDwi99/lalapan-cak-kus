<?php

namespace Tests\Feature;

use App\Http\Requests\BiayaOperasionalRequest;
use App\Models\BiayaOperasional;
use App\Models\User;
use App\Services\LaporanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Menguji aturan pencatatan biaya operasional per jenis (gas, bumbu, bulanan, tak terduga),
// penjumlahan biaya per bulan di laba rugi, dan fitur Salin yang sudah dihapus.
// Berjalan di SQLite memori (phpunit.xml), bukan di basis data lalapan_cak_kus.
class BiayaOperasionalTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        // "Hari ini" dibekukan: 18 November 2026.
        Carbon::setTestNow('2026-11-18 10:00:00');
        $this->owner = User::create(['name' => 'Owner Uji', 'email' => 'owner@uji.test', 'peran' => 'owner', 'password' => 'rahasia123']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // Jenis yang terpilih (radio checked) di formulir Tambah Biaya, atau null jika tidak ada.
    private function jenisTerpilih(string $html): ?string
    {
        preg_match_all('/<input type="radio"[^>]*name="jenis"[^>]*value="([a-z_]+)"[^>]*>/s', $html, $radio, PREG_SET_ORDER);
        foreach ($radio as $r) {
            if (preg_match('/\schecked[\s>]/', $r[0])) {
                return $r[1];
            }
        }

        return null;
    }

    private function catat(array $isian)
    {
        return $this->actingAs($this->owner)->from('/biaya-operasional')->post('/biaya-operasional', $isian);
    }

    // (1) Biaya bulanan: nama sama di bulan yang sama ditolak (tidak peka huruf besar/kecil), di bulan berbeda diterima.
    public function test_bulanan_nama_sama_di_bulan_sama_ditolak_di_bulan_berbeda_diterima(): void
    {
        $this->catat(['jenis' => 'bulanan', 'nama' => 'Gaji Karyawan 1', 'jumlah' => '2.500.000', 'tanggal' => '2026-11-03'])
            ->assertSessionHasNoErrors();

        // Bulan yang sama, tanggal lain, huruf kecil: ditolak dengan pesan berisi tanggal dan jumlah yang sudah tercatat.
        $this->catat(['jenis' => 'bulanan', 'nama' => 'gaji karyawan 1', 'jumlah' => '2.500.000', 'tanggal' => '2026-11-15'])
            ->assertSessionHasErrors(['nama' => 'Gaji Karyawan 1 untuk November 2026 sudah dicatat tanggal 03/11/2026 sebesar Rp2.500.000.']);
        $this->assertSame(1, BiayaOperasional::count());

        // Bulan berbeda: diterima.
        $this->catat(['jenis' => 'bulanan', 'nama' => 'Gaji Karyawan 1', 'jumlah' => '2.500.000', 'tanggal' => '2026-10-03'])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, BiayaOperasional::count());
    }

    // (2) Gas dua kali di hari yang sama diterima; nama otomatis "Gas LPG".
    public function test_gas_dua_kali_di_hari_yang_sama_diterima(): void
    {
        foreach ([1, 2] as $_) {
            $this->catat(['jenis' => 'gas', 'jumlah_tabung' => '2', 'jumlah' => '44.000', 'tanggal' => '2026-11-05'])
                ->assertSessionHasNoErrors()
                ->assertRedirect('/biaya-operasional?bulan=11&tahun=2026');
        }

        $gas = BiayaOperasional::where('jenis', 'gas')->get();
        $this->assertCount(2, $gas);
        $this->assertSame(['Gas LPG'], $gas->pluck('nama')->unique()->values()->all());
        $this->assertSame(4, $gas->sum('jumlah_tabung'));
    }

    // (3) Gas tanpa jumlah tabung ditolak; jumlah tabung di luar 1 sampai 20 juga ditolak.
    public function test_gas_tanpa_jumlah_tabung_ditolak(): void
    {
        $this->catat(['jenis' => 'gas', 'jumlah' => '44.000', 'tanggal' => '2026-11-05'])
            ->assertSessionHasErrors(['jumlah_tabung' => 'Jumlah tabung wajib diisi.']);
        $this->catat(['jenis' => 'gas', 'jumlah_tabung' => '21', 'jumlah' => '44.000', 'tanggal' => '2026-11-05'])
            ->assertSessionHasErrors('jumlah_tabung');
        $this->assertSame(0, BiayaOperasional::count());
    }

    // (4) Tanggal besok ditolak, kemarin diterima (biaya yang lupa dicatat).
    public function test_tanggal_besok_ditolak_kemarin_diterima(): void
    {
        $this->catat(['jenis' => 'tak_terduga', 'nama' => 'Sapu', 'jumlah' => '25.000', 'tanggal' => '2026-11-19'])
            ->assertSessionHasErrors(['tanggal' => 'Tanggal tidak boleh melewati hari ini.']);
        $this->catat(['jenis' => 'tak_terduga', 'nama' => 'Sapu', 'jumlah' => '25.000', 'tanggal' => '2026-11-17'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, BiayaOperasional::count());
    }

    // (5) Laba rugi menjumlahkan semua biaya bertanggal di dalam bulan itu (3, 7, dan 20 November),
    //     dan tidak menghitung biaya di luar bulan (31 Oktober, 1 Desember).
    public function test_laba_rugi_menjumlahkan_biaya_tanggal_3_7_dan_20(): void
    {
        BiayaOperasional::create(['jenis' => 'bulanan', 'nama' => 'Gaji Karyawan 1', 'jumlah' => 2500000, 'tanggal' => '2026-11-03']);
        BiayaOperasional::create(['jenis' => 'gas', 'nama' => 'Gas LPG', 'jumlah' => 44000, 'jumlah_tabung' => 2, 'tanggal' => '2026-11-07']);
        BiayaOperasional::create(['jenis' => 'tak_terduga', 'nama' => 'Sapu', 'jumlah' => 25000, 'tanggal' => '2026-11-20']);
        BiayaOperasional::create(['jenis' => 'bulanan', 'nama' => 'Listrik', 'jumlah' => 430000, 'tanggal' => '2026-10-31']);
        BiayaOperasional::create(['jenis' => 'bulanan', 'nama' => 'Listrik', 'jumlah' => 450000, 'tanggal' => '2026-12-01']);

        $lr = app(LaporanService::class)->labaRugi(Carbon::parse('2026-11-01'));

        $this->assertEquals(2569000, $lr['totalBiaya']);
        $this->assertSame(-2569000.0, (float) $lr['labaBersih']); // tanpa penjualan: rugi sebesar total biaya

        // Tab Laba Rugi: biaya per kelompok dengan urutan BiayaOperasional::JENIS, gas satu baris dengan jumlah tabung.
        $this->actingAs($this->owner)->get('/laporan?tab=laba-rugi&bulan=11&tahun=2026')
            ->assertOk()
            ->assertSeeInOrder(['Gas LPG (2 tabung)', 'Bulanan', 'Gaji Karyawan 1', 'Tak terduga', 'Sapu', 'Total biaya operasional']);
    }

    // (6) Fitur Salin sudah dihapus: alamatnya tidak ada lagi.
    public function test_route_salin_sudah_tidak_ada(): void
    {
        $this->actingAs($this->owner)->get('/biaya-operasional/salin')->assertNotFound();
        $this->actingAs($this->owner)->post('/biaya-operasional/salin', [])->assertNotFound();
    }

    // Ubah biaya bulanan: menyimpan dengan nama yang sama (baris itu sendiri) boleh;
    // mengganti nama menjadi nama lain yang sudah ada di bulan yang sama ditolak.
    public function test_ubah_bulanan_mengabaikan_baris_sendiri(): void
    {
        $listrik = BiayaOperasional::create(['jenis' => 'bulanan', 'nama' => 'Listrik', 'jumlah' => 450000, 'tanggal' => '2026-11-02']);
        BiayaOperasional::create(['jenis' => 'bulanan', 'nama' => 'Air', 'jumlah' => 150000, 'tanggal' => '2026-11-02']);

        $this->actingAs($this->owner)->put("/biaya-operasional/{$listrik->id}", ['nama' => 'Listrik', 'jumlah' => '460.000', 'tanggal' => '2026-11-04'])
            ->assertSessionHasNoErrors();
        $this->assertEquals(460000, $listrik->fresh()->jumlah);

        $this->actingAs($this->owner)->from("/biaya-operasional/{$listrik->id}/edit")
            ->put("/biaya-operasional/{$listrik->id}", ['nama' => 'Air', 'jumlah' => '460.000', 'tanggal' => '2026-11-04'])
            ->assertSessionHasErrors('nama');
    }

    // Ubah gas: jenis tidak bisa diganti dan nama tetap "Gas LPG" walaupun dikirim lain.
    public function test_ubah_gas_jenis_dan_nama_tetap(): void
    {
        $gas = BiayaOperasional::create(['jenis' => 'gas', 'nama' => 'Gas LPG', 'jumlah' => 44000, 'jumlah_tabung' => 2, 'tanggal' => '2026-11-05']);

        $this->actingAs($this->owner)->put("/biaya-operasional/{$gas->id}", [
            'jenis' => 'bulanan', 'nama' => 'Sewa', 'jumlah_tabung' => '3', 'jumlah' => '66.000', 'tanggal' => '2026-11-05',
        ])->assertSessionHasNoErrors();

        $gas->refresh();
        $this->assertSame('gas', $gas->jenis);
        $this->assertSame('Gas LPG', $gas->nama);
        $this->assertSame(3, $gas->jumlah_tabung);
    }

    // Membuat pembelian gas November 2026 dengan jumlah tabung tertentu (null = belum dicatat),
    // lalu mengambil dua halaman yang menampilkan total tabung: halaman utama Biaya Operasional dan Laba Rugi.
    private function halamanGas(array $daftarTabung): array
    {
        foreach ($daftarTabung as $i => $tabung) {
            BiayaOperasional::create(['jenis' => 'gas', 'nama' => 'Gas LPG', 'jumlah' => 44000, 'jumlah_tabung' => $tabung, 'tanggal' => '2026-11-0' . ($i + 1)]);
        }
        $ambil = fn ($alamat) => preg_replace('/\s+/', ' ', $this->actingAs($this->owner)->get($alamat)->assertOk()->getContent());

        return [
            'daftar' => $ambil('/biaya-operasional?bulan=11&tahun=2026'),
            'labaRugi' => $ambil('/laporan?tab=laba-rugi&bulan=11&tahun=2026'),
        ];
    }

    // Tabung (a): semua pembelian tanpa jumlah tabung -> "belum dicatat", bukan "0 tabung"; Laba Rugi "Gas LPG" saja.
    public function test_tabung_semua_belum_dicatat(): void
    {
        $halaman = $this->halamanGas([null, null]);

        $this->assertSame('belum dicatat', BiayaOperasional::teksTabung(BiayaOperasional::all()));
        $this->assertStringContainsString('Jumlah tabung: belum dicatat', $halaman['daftar']);
        $this->assertStringContainsString('<td class="sel-rincian sel-rincian-2">Gas LPG</td>', $halaman['labaRugi']);
        foreach ($halaman as $isi) {
            $this->assertStringNotContainsString('0 tabung', $isi);
        }
    }

    // Tabung (b): sebagian tanpa jumlah tabung -> "N tabung + M pembelian belum dicatat".
    public function test_tabung_sebagian_belum_dicatat(): void
    {
        $halaman = $this->halamanGas([2, null, 3]);

        $this->assertSame('5 tabung + 1 pembelian belum dicatat', BiayaOperasional::teksTabung(BiayaOperasional::all()));
        $this->assertStringContainsString('Jumlah tabung: 5 tabung + 1 pembelian belum dicatat', $halaman['daftar']);
        $this->assertStringContainsString('Gas LPG (5 tabung + 1 pembelian belum dicatat)', $halaman['labaRugi']);
    }

    // Tabung (c): semua tercatat -> "N tabung".
    public function test_tabung_semua_tercatat(): void
    {
        $halaman = $this->halamanGas([2, 3]);

        $this->assertSame('5 tabung', BiayaOperasional::teksTabung(BiayaOperasional::all()));
        $this->assertStringContainsString('Jumlah tabung: 5 tabung', $halaman['daftar']);
        $this->assertStringContainsString('Gas LPG (5 tabung)', $halaman['labaRugi']);
        $this->assertStringNotContainsString('belum dicatat', $halaman['daftar']);
    }

    // Biaya tak terduga wajib punya nama barang/keperluan.
    public function test_tak_terduga_tanpa_nama_ditolak(): void
    {
        $this->catat(['jenis' => 'tak_terduga', 'nama' => '', 'jumlah' => '25.000', 'tanggal' => '2026-11-17'])
            ->assertSessionHasErrors(['nama' => 'Nama barang/keperluan wajib diisi.']);
    }

    // Alamat lama halaman Tambah dialihkan ke halaman utama, bulan dan tahun ikut terbawa.
    public function test_halaman_create_dialihkan_ke_halaman_utama(): void
    {
        $this->actingAs($this->owner)->get('/biaya-operasional/create?bulan=10&tahun=2026')
            ->assertRedirect('/biaya-operasional?bulan=10&tahun=2026');
        // Tanpa bulan: bulan berjalan. Bulan depan: dibatasi bulan berjalan.
        $this->actingAs($this->owner)->get('/biaya-operasional/create')->assertRedirect('/biaya-operasional?bulan=11&tahun=2026');
        $this->actingAs($this->owner)->get('/biaya-operasional/create?bulan=12&tahun=2026')->assertRedirect('/biaya-operasional?bulan=11&tahun=2026');
    }

    // Halaman utama: formulir Tambah Biaya (tanpa jenis terpilih) dan daftar biaya bulan berjalan saja.
    public function test_halaman_utama_menampilkan_formulir_dan_daftar_bulan_berjalan(): void
    {
        BiayaOperasional::create(['jenis' => 'tak_terduga', 'nama' => 'Sapu November', 'jumlah' => 25000, 'tanggal' => '2026-11-12']);
        BiayaOperasional::create(['jenis' => 'tak_terduga', 'nama' => 'Ember Oktober', 'jumlah' => 30000, 'tanggal' => '2026-10-12']);

        $this->actingAs($this->owner)->get('/biaya-operasional')
            ->assertOk()
            ->assertSee('Tambah Biaya November 2026')
            ->assertSee('Daftar Biaya November 2026')
            ->assertSee('Sapu November')
            ->assertDontSee('Ember Oktober')
            ->assertDontSee('Semua bulan')
            ->assertDontSee('/biaya-operasional/create', false); // tombol halaman Tambah lama sudah tidak ada
        $this->assertNull($this->jenisTerpilih($this->actingAs($this->owner)->get('/biaya-operasional')->getContent()));
    }

    // Pilihan nama bulanan hanya berisi nama dari bulan sumber yang BELUM dicatat bulan ini,
    // dengan jumlah bulan sumber sebagai isian awal; ditambah pilihan "Biaya bulanan baru...".
    public function test_pilihan_nama_bulanan_hanya_yang_belum_dicatat(): void
    {
        BiayaOperasional::create(['jenis' => 'bulanan', 'nama' => 'Listrik', 'jumlah' => 430000, 'tanggal' => '2026-10-01']);
        BiayaOperasional::create(['jenis' => 'bulanan', 'nama' => 'Air', 'jumlah' => 140000, 'tanggal' => '2026-10-01']);
        BiayaOperasional::create(['jenis' => 'bulanan', 'nama' => 'Air', 'jumlah' => 150000, 'tanggal' => '2026-11-02']);

        $html = $this->actingAs($this->owner)->get('/biaya-operasional?bulan=11&tahun=2026')
            ->assertOk()
            ->assertSee('Jumlah terisi dari Oktober 2026')
            ->getContent();

        // Hanya isi <select> pilihan nama (bukan datalist saran nama untuk kolom biaya bulanan baru).
        preg_match('/<select id="bulanan-pilihan".*?<\/select>/s', $html, $select);
        $this->assertStringContainsString('<option value="Listrik" data-jumlah="430.000"', $select[0]);
        $this->assertStringNotContainsString('value="Air"', $select[0]);
        $this->assertStringContainsString('Biaya bulanan baru...', $select[0]);
    }

    // Pengingat "Belum dicatat" muncul selama masih ada biaya bulanan bulan sumber yang belum dicatat,
    // dan hilang setelah semuanya dicatat (formulir lalu menyebut semua sudah dicatat).
    public function test_pengingat_belum_dicatat_muncul_dan_hilang(): void
    {
        BiayaOperasional::create(['jenis' => 'bulanan', 'nama' => 'Sampah', 'jumlah' => 30000, 'tanggal' => '2026-10-01']);
        BiayaOperasional::create(['jenis' => 'bulanan', 'nama' => 'Banjar', 'jumlah' => 20000, 'tanggal' => '2026-10-01']);

        $this->actingAs($this->owner)->get('/biaya-operasional?bulan=11&tahun=2026')
            ->assertSee('Belum dicatat:')
            ->assertSee('jenis=bulanan&nama=Banjar#catat-biaya', false)
            ->assertSee('jenis=bulanan&nama=Sampah#catat-biaya', false);

        // Sampah dicatat lewat kelompok isian bulanan, nama dari daftar.
        $this->actingAs($this->owner)->post('/biaya-operasional', [
            'jenis' => 'bulanan', 'halaman' => '2026-11',
            'bulanan' => ['nama_pilihan' => 'Sampah', 'nama' => '', 'jumlah' => '30.000', 'tanggal' => '2026-11-05'],
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->get('/biaya-operasional?bulan=11&tahun=2026')
            ->assertSee('Belum dicatat:')
            ->assertDontSee('nama=Sampah#catat-biaya', false);

        // Banjar lewat pilihan "Biaya bulanan baru..." dengan nama yang diketik.
        $this->actingAs($this->owner)->post('/biaya-operasional', [
            'jenis' => 'bulanan', 'halaman' => '2026-11',
            'bulanan' => ['nama_pilihan' => BiayaOperasionalRequest::NAMA_BARU, 'nama' => 'Banjar', 'jumlah' => '20.000', 'tanggal' => '2026-11-06'],
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->get('/biaya-operasional?bulan=11&tahun=2026')
            ->assertDontSee('Belum dicatat:')
            ->assertSee('Semua biaya bulanan November 2026 sudah dicatat.');
    }

    // Galat validasi: kembali ke halaman utama dengan jenis yang tadi dipilih, isian lama, dan pesan di kolomnya.
    public function test_galat_validasi_mengembalikan_jenis_yang_dipilih(): void
    {
        $halaman = $this->actingAs($this->owner)->from('/biaya-operasional?bulan=11&tahun=2026')->followingRedirects()
            ->post('/biaya-operasional', [
                'jenis' => 'tak_terduga', 'halaman' => '2026-11',
                'gas' => ['tanggal' => '2026-11-17', 'jumlah_tabung' => '', 'jumlah' => ''],
                'tak_terduga' => ['nama' => '', 'jumlah' => '25.000', 'tanggal' => '2026-11-17'],
            ]);

        $this->assertSame('tak_terduga', $this->jenisTerpilih($halaman->getContent()));
        $halaman->assertOk()
            ->assertSee('Nama barang/keperluan wajib diisi.')
            ->assertSee('value="25.000"', false); // jumlah yang tadi diketik tetap ada
        $this->assertSame(0, BiayaOperasional::count());
    }

    // Berhasil menyimpan gas lewat formulir: tidak ada jenis yang terpilih lagi, isian dikosongkan, pesan berhasil.
    // Kelompok isian jenis lain yang ikut terkirim (seperti saat JavaScript mati) diabaikan.
    public function test_simpan_lewat_formulir_jenis_kembali_kosong_dan_kelompok_lain_diabaikan(): void
    {
        $this->actingAs($this->owner)->post('/biaya-operasional', [
            'jenis' => 'tak_terduga', 'halaman' => '2026-11',
            'tak_terduga' => ['nama' => 'Sapu', 'jumlah' => '25.000', 'tanggal' => '2026-11-17'],
            'gas' => ['tanggal' => '2026-11-17', 'jumlah_tabung' => '9', 'jumlah' => '99.000'],
        ])->assertSessionHasNoErrors();

        $halaman = $this->actingAs($this->owner)->followingRedirects()->post('/biaya-operasional', [
            'jenis' => 'gas', 'halaman' => '2026-11',
            'gas' => ['tanggal' => '2026-11-17', 'jumlah_tabung' => '2', 'jumlah' => '44.000'],
        ]);

        $this->assertNull($this->jenisTerpilih($halaman->getContent()));
        $halaman->assertOk()
            ->assertSee('Gas LPG 2 tabung tanggal 17/11/2026 (Rp44.000) berhasil dicatat.')
            ->assertDontSee('value="44.000"', false); // isian dikosongkan
        $this->assertSame(['Sapu', 'Gas LPG'], BiayaOperasional::orderBy('id')->pluck('nama')->all());
        $this->assertSame(2, BiayaOperasional::where('jenis', 'gas')->value('jumlah_tabung')); // bukan 9 dari kelompok lain
    }

    // Bumbu: nama yang sama boleh dicatat berkali-kali dalam sebulan. Aturan bulanan (sekali sebulan) tetap.
    public function test_bumbu_nama_sama_boleh_berkali_kali_bulanan_tetap_ditolak(): void
    {
        foreach (['2026-11-17', '2026-11-17', '2026-11-18'] as $tanggal) {
            $this->catat(['jenis' => 'bumbu', 'halaman' => '2026-11',
                'bumbu' => ['nama' => 'Bumbu sambal lalapan', 'jumlah' => '35.000', 'tanggal' => $tanggal]])
                ->assertSessionHasNoErrors()->assertRedirect('/biaya-operasional?bulan=11&tahun=2026');
        }
        $this->assertSame(3, BiayaOperasional::where('jenis', 'bumbu')->where('nama', 'Bumbu sambal lalapan')->count());

        $listrik = ['jenis' => 'bulanan', 'nama' => 'Listrik', 'jumlah' => '450.000', 'tanggal' => '2026-11-02'];
        $this->catat($listrik)->assertSessionHasNoErrors();
        $this->catat($listrik)->assertSessionHasErrors('nama');
        $this->assertSame(1, BiayaOperasional::where('jenis', 'bulanan')->count());
    }

    // Nama wajib dan tanggal tidak boleh melewati hari ini, dengan label yang sama seperti di formulir.
    public function test_bumbu_tanpa_nama_atau_tanggal_besok_ditolak(): void
    {
        $this->catat(['jenis' => 'bumbu', 'bumbu' => ['nama' => ' ', 'jumlah' => '', 'tanggal' => '2026-11-19']])
            ->assertSessionHasErrors([
                'nama' => 'Yang dibeli wajib diisi.',
                'jumlah' => 'Jumlah uang wajib diisi.',
                'tanggal' => 'Tanggal tidak boleh melewati hari ini.',
            ]);
        $this->assertSame(0, BiayaOperasional::count());
    }

    // Tanpa jenis: satu pesan saja (isian lain belum dinilai), tampil di bawah kartu jenis. Jenis tidak dikenal ditolak.
    public function test_tanpa_jenis_atau_jenis_tidak_valid_ditolak(): void
    {
        $this->catat(['halaman' => '2026-11', 'bumbu' => ['nama' => 'Kaldu']])
            ->assertSessionHasErrors(['jenis' => 'Pilih jenis biaya dulu.'])
            ->assertSessionDoesntHaveErrors(['nama', 'jumlah', 'tanggal']);
        $this->catat(['jenis' => 'pajak', 'nama' => 'Pajak', 'jumlah' => '1.000', 'tanggal' => '2026-11-17'])
            ->assertSessionHasErrors(['jenis' => 'Jenis biaya tidak valid.']);
        $this->catat(['jenis' => ['bumbu'], 'nama' => 'Kaldu', 'jumlah' => '1.000', 'tanggal' => '2026-11-17'])
            ->assertSessionHasErrors('jenis');
        $this->assertSame(0, BiayaOperasional::count());

        $halaman = $this->actingAs($this->owner)->from('/biaya-operasional')->followingRedirects()->post('/biaya-operasional', ['halaman' => '2026-11']);
        $halaman->assertOk()->assertSee('<div class="invalid-feedback d-block" id="galat-jenis">Pilih jenis biaya dulu.</div>', false);
        $this->assertNull($this->jenisTerpilih($halaman->getContent()));
    }

    // Daftar bulan itu: kelompok mengikuti urutan JENIS, subtotal per jenis dan total bulan ikut menghitung bumbu.
    public function test_subtotal_dan_total_bulan_dengan_bumbu(): void
    {
        foreach ([['gas', 'Gas LPG', 44000, 2], ['bumbu', 'Bumbu rawon', 35000, null], ['bumbu', 'Bumbu rawon', 40000, null],
            ['bulanan', 'Listrik', 450000, null], ['tak_terduga', 'Sapu', 25000, null]] as [$jenis, $nama, $jumlah, $tabung]) {
            BiayaOperasional::create(['jenis' => $jenis, 'nama' => $nama, 'jumlah' => $jumlah, 'jumlah_tabung' => $tabung, 'tanggal' => '2026-11-10']);
        }
        BiayaOperasional::create(['jenis' => 'bumbu', 'nama' => 'Kaldu Oktober', 'jumlah' => 99000, 'tanggal' => '2026-10-10']);

        $html = $this->actingAs($this->owner)->get('/biaya-operasional?bulan=11&tahun=2026')->assertOk()->getContent();
        $daftar = preg_replace('/\s+/', ' ', strip_tags(substr($html, strpos($html, 'id="judul-daftar"'), strpos($html, 'id="modal-hapus"') - strpos($html, 'id="judul-daftar"'))));
        $posisi = -1;
        foreach (['Subtotal gas Rp44.000', 'Subtotal bumbu dan pelengkap Rp75.000', 'Subtotal bulanan Rp450.000',
            'Subtotal tak terduga Rp25.000', 'Total November 2026 Rp594.000'] as $teks) {
            $ketemu = strpos($daftar, $teks);
            $this->assertNotFalse($ketemu, "Tidak ada: {$teks}");
            $this->assertGreaterThan($posisi, $ketemu, "Urutan salah: {$teks}");
            $posisi = $ketemu;
        }
        $this->assertStringNotContainsString('Kaldu Oktober', $daftar);
    }

    // "Pernah dicatat": paling banyak 6 nama berbeda dari biaya bumbu saja, yang paling baru lebih dulu.
    public function test_saran_nama_bumbu(): void
    {
        $saran = function (): array {
            $html = $this->actingAs($this->owner)->get('/biaya-operasional')->assertOk()->getContent();
            preg_match_all('/<button type="button" class="btn btn-sm btn-outline-primary" data-nama="([^"]*)"/', $html, $tombol);

            return [str_contains($html, 'Pernah dicatat:'), $tombol[1]];
        };
        BiayaOperasional::create(['jenis' => 'tak_terduga', 'nama' => 'Sapu', 'jumlah' => 25000, 'tanggal' => '2026-11-18']);
        $this->assertSame([false, []], $saran()); // belum ada riwayat bumbu: baris saran tidak tampil

        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'b'] as $i => $nama) {
            BiayaOperasional::create(['jenis' => 'bumbu', 'nama' => $nama, 'jumlah' => 1000, 'tanggal' => '2026-11-0' . ($i + 1)]);
        }
        $this->assertSame([true, ['b', 'G', 'F', 'E', 'D', 'C']], $saran());
    }

    // Tautan pengingat memilih Bulanan. Jenis lain di alamat diabaikan.
    public function test_hanya_tautan_pengingat_bulanan_yang_memilih_jenis(): void
    {
        $terpilih = fn ($alamat) => $this->jenisTerpilih($this->actingAs($this->owner)->get($alamat)->assertOk()->getContent());

        $this->assertSame('bulanan', $terpilih('/biaya-operasional?jenis=bulanan&nama=Listrik'));
        $this->assertNull($terpilih('/biaya-operasional?jenis=gas'));
    }

    // Formulir ubah untuk bumbu: label "Yang dibeli", tanpa saran nama bulanan, jenis tidak berubah.
    public function test_ubah_bumbu(): void
    {
        $biaya = BiayaOperasional::create(['jenis' => 'bumbu', 'nama' => 'Kaldu', 'jumlah' => 10000, 'tanggal' => '2026-11-10']);

        $this->actingAs($this->owner)->get("/biaya-operasional/{$biaya->id}/edit")->assertOk()
            ->assertSee('Bumbu dan pelengkap')->assertSee('Yang dibeli')->assertDontSee('daftar-nama-bulanan', false);
        $this->put("/biaya-operasional/{$biaya->id}", ['nama' => 'Kaldu ayam', 'jumlah' => '12.000', 'tanggal' => '2026-11-11'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['bumbu', 'Kaldu ayam', '12000.00'], array_values($biaya->fresh()->only(['jenis', 'nama', 'jumlah'])));
    }

    // Pilihan bulan berhenti di bulan berjalan (November 2026), tahun lalu tetap lengkap 12 bulan.
    public function test_bulan_depan_tidak_tersedia_di_pilihan(): void
    {
        $pilihan = function (string $alamat): array {
            $html = $this->actingAs($this->owner)->get($alamat)->assertOk()->getContent();
            preg_match('/<select id="bulan".*?<\/select>/s', $html, $bulan);
            preg_match('/<select id="tahun".*?<\/select>/s', $html, $tahun);

            return [substr_count($bulan[0], '<option'), str_contains($tahun[0], 'value="2027"')];
        };

        $this->assertSame([11, false], $pilihan('/biaya-operasional'));
        $this->assertSame([12, false], $pilihan('/biaya-operasional?bulan=12&tahun=2025'));
        $this->assertSame([12, true], $pilihan('/barang-masuk')); // halaman lain tidak berubah
    }

    // Rollback migration jenis bumbu ditolak selama masih ada biaya bumbu, dan tidak mengubah apa pun.
    public function test_rollback_migration_bumbu_ditolak_jika_masih_ada_bumbu(): void
    {
        $migration = require database_path('migrations/2026_12_19_000021_tambah_jenis_bumbu_ke_tabel_biaya_operasional.php');
        $biaya = BiayaOperasional::create(['jenis' => 'bumbu', 'nama' => 'Kaldu', 'jumlah' => 10000, 'tanggal' => '2026-11-10']);
        try {
            $migration->down();
            $this->fail('down() seharusnya menolak.');
        } catch (\RuntimeException $galat) {
            $this->assertStringContainsString('Ada 1 biaya berjenis bumbu.', $galat->getMessage());
        }
        $this->assertSame('bumbu', $biaya->fresh()->jenis);

        $biaya->delete();
        $migration->down();
        $this->assertFalse($this->bisaDisimpan('bumbu'));
        $this->assertTrue($this->bisaDisimpan('gas'));
        $migration->up();
        $this->assertTrue($this->bisaDisimpan('bumbu'));
    }

    private function bisaDisimpan(string $jenis): bool
    {
        try {
            BiayaOperasional::create(['jenis' => $jenis, 'nama' => 'Uji', 'jumlah' => 1, 'tanggal' => '2026-11-10']);

            return true;
        } catch (\Illuminate\Database\QueryException) {
            return false;
        }
    }
}
