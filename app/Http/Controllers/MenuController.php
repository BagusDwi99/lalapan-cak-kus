<?php

namespace App\Http\Controllers;

use App\Http\Requests\MenuRequest;
use App\Models\BahanBaku;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Mengatur halaman daftar, tambah, ubah, dan hapus menu beserta komposisinya.
class MenuController extends Controller
{
    // Halaman daftar menu dengan resep, modal (HPP), dan untung per porsi.
    // Semua menu tanpa pagination (jumlahnya sedikit), dikelompokkan: Menu Utama, Tambahan,
    // lalu Tidak dijual paling bawah. Pencarian nama dilakukan di browser saat diketik.
    public function index(Request $request)
    {
        $semuaMenu = Menu::query()
            // with('bahanBaku'): ambil komposisi sekaligus, supaya tidak query berulang per menu.
            ->with('bahanBaku')
            // pernah_terjual = true jika menu ini ada di detail_transaksi. Dipakai untuk menyembunyikan
            // tombol Hapus (menu yang pernah terjual tidak boleh dihapus). destroy() tetap memeriksa ulang.
            ->withExists('detailTransaksi as pernah_terjual')
            ->orderBy('nama')
            ->get();

        // Perkiraan HPP dan laba hanya untuk owner, sama seperti di modul transaksi.
        $tampilkanLaba = $request->user()->bolehLihatLaba();

        // Hitung perkiraan HPP (method model Menu) dan laba kotor untuk setiap menu.
        // Nilainya hanya untuk ditampilkan, tidak disimpan ke basis data.
        // Untuk kasir tidak dihitung sama sekali, jadi angkanya tidak pernah sampai ke tampilan.
        if ($tampilkanLaba) {
            foreach ($semuaMenu as $menu) {
                $menu->perkiraan_hpp = $menu->hitungHppPerPorsi();
                $menu->perkiraan_laba = $menu->harga_jual - $menu->perkiraan_hpp;
                $menu->persen_untung = Menu::hitungPersenUntung($menu->perkiraan_laba, (float) $menu->harga_jual);
            }
        }

        // Tiga kelompok sesuai urutan tampil. Kelompok yang kosong tidak ditampilkan.
        $kelompok = [
            'Menu Utama' => $semuaMenu->filter(fn ($menu) => $menu->dijual && $menu->kategori === 'utama'),
            'Tambahan' => $semuaMenu->filter(fn ($menu) => $menu->dijual && $menu->kategori === 'tambahan'),
            'Tidak dijual' => $semuaMenu->reject(fn ($menu) => $menu->dijual),
        ];

        // Ringkasan untuk subjudul. Jumlah rugi hanya dihitung untuk owner (butuh HPP).
        $menuDijual = $semuaMenu->where('dijual', true);
        $ringkasan = [
            'jumlah' => $semuaMenu->count(),
            'dijual' => $menuDijual->count(),
            'tidakDijual' => $semuaMenu->count() - $menuDijual->count(),
            'rugi' => $tampilkanLaba ? $menuDijual->filter(fn ($menu) => $menu->perkiraan_laba < 0)->count() : null,
        ];

        // Pita peringatan di atas tabel: menu yang masih dijual tetapi untungnya negatif (harga jual < modal).
        $menuDiBawahModal = $tampilkanLaba
            ? $menuDijual->filter(fn ($menu) => $menu->perkiraan_laba < 0)->pluck('nama')->values()
            : collect();

        return view('menu.index', compact('kelompok', 'ringkasan', 'tampilkanLaba', 'menuDiBawahModal'));
    }

    // Formulir tambah menu.
    public function create()
    {
        $menu = new Menu();

        // Jika validasi gagal, tampilkan lagi baris komposisi yang tadi diisi.
        // Jika tidak, tampilkan satu baris kosong.
        $komposisi = old('komposisi', [['bahan_baku_id' => null, 'jumlah' => null]]);

        // Untuk "Salin resep dari menu yang sudah ada": resep semua menu, urut nama.
        // Halaman ini khusus owner, jadi data resep boleh dikirim ke browser.
        $resepSemua = Menu::with('bahanBaku')->orderBy('nama')->get()->map(fn ($menuAda) => [
            'id' => $menuAda->id,
            'nama' => $menuAda->nama,
            'dijual' => (bool) $menuAda->dijual,
            'resep' => $this->barisResep($menuAda->petaResep()),
        ])->values();

        return view('menu.create', [
            'menu' => $menu,
            'komposisi' => $komposisi,
            'daftarBahan' => $this->daftarBahan(),
            'resepSemua' => $resepSemua,
        ]);
    }

    // Menyimpan menu baru beserta komposisinya.
    public function store(MenuRequest $request)
    {
        // DB::transaction: semua perintah di dalamnya berhasil semua, atau batal semua.
        $menu = DB::transaction(function () use ($request) {
            $menu = Menu::create($request->dataMenu());

            // sync() mengisi tabel menu_bahan_baku sesuai daftar komposisi.
            $menu->bahanBaku()->sync($request->dataKomposisi());

            return $menu;
        });

        return redirect('/menu')->with('berhasil', "Menu {$menu->nama} berhasil ditambahkan.");
    }

    // Formulir ubah menu, komposisi lama langsung tampil terisi.
    public function edit(Menu $menu)
    {
        // Ubah komposisi dari basis data ke bentuk baris formulir:
        // [['bahan_baku_id' => 1, 'jumlah' => 1], ['bahan_baku_id' => 6, 'jumlah' => 0.15], ...]
        $komposisiLama = $menu->bahanBaku->map(fn ($bahan) => [
            'bahan_baku_id' => $bahan->id,
            // + 0 mengubah "0.150" menjadi 0.15, lalu titik diganti koma supaya tampil gaya Indonesia ("0,15").
            'jumlah' => str_replace('.', ',', (string) ($bahan->pivot->jumlah + 0)),
        ])->all();

        $komposisi = old('komposisi', $komposisiLama);

        // Ringkasan awal di kartu kanan (sebelum JavaScript menghitung ulang). Modal dari Menu::hitungHppPerPorsi().
        $modal = $menu->hitungHppPerPorsi();
        $untung = (float) $menu->harga_jual - $modal;

        // Untuk panel "Ubah juga di menu lain?": resep asli menu ini saat halaman dibuka, versinya,
        // dan resep serta versi setiap menu LAIN. Browser hanya memakai data ini untuk menampilkan panel;
        // yang disimpan tetap diputuskan ulang di update().
        $menuLain = Menu::with('bahanBaku')->whereKeyNot($menu->id)->orderBy('nama')->get()->map(fn ($lain) => [
            'id' => $lain->id,
            'nama' => $lain->nama,
            'resep' => $this->barisResep($lain->petaResep()),
            'versi' => $lain->versiResep(),
        ])->values();

        return view('menu.edit', [
            'menu' => $menu,
            'komposisi' => $komposisi,
            'daftarBahan' => $this->daftarBahan(),
            'ringkasanAwal' => [
                'harga' => (float) $menu->harga_jual,
                'modal' => $modal,
                'untung' => $untung,
                'persen' => Menu::hitungPersenUntung($untung, (float) $menu->harga_jual),
            ],
            'resepAsli' => $this->barisResep($menu->petaResep()),
            'versiResep' => $menu->versiResep(),
            'menuLain' => $menuLain,
        ]);
    }

    // Menyimpan perubahan menu beserta komposisinya, dan (jika dicentang di panel "Ubah juga di menu lain?")
    // menerapkan perubahan resep yang sama ke menu lain.
    //
    // Semua langkah di dalam SATU transaksi basis data: jika satu pemeriksaan gagal, tidak ada yang berubah.
    // 1. Baris resep menu ini dan menu yang dicentang dikunci (lockForUpdate) lalu dibaca.
    // 2. Versi resep dibandingkan dengan versi saat halaman dibuka. Jika berbeda, resepnya sudah diubah dari
    //    halaman lain, jadi perubahan ditolak supaya tidak menimpa perubahan orang lain.
    // 3. Perubahan (diubah, dihapus, ditambah) dihitung SENDIRI oleh server dari resep di basis data dan
    //    komposisi yang sudah divalidasi, dengan aturan di model Menu. Daftar perubahan dari browser tidak dipakai.
    // 4. Untuk setiap menu yang dicentang, hanya perubahan yang cocok yang diterapkan.
    public function update(MenuRequest $request, Menu $menu)
    {
        $namaLain = DB::transaction(function () use ($request, $menu) {
            $idSamakan = array_values(array_map('intval', $request->validated('samakan') ?? []));
            $idSemua = array_merge([$menu->id], $idSamakan);

            // 1. Kunci dan baca resep: [menu_id => [bahan_baku_id => jumlah]].
            $resep = array_fill_keys($idSemua, []);
            $barisResep = DB::table('menu_bahan_baku')->whereIn('menu_id', $idSemua)->lockForUpdate()
                ->get(['menu_id', 'bahan_baku_id', 'jumlah']);
            foreach ($barisResep as $baris) {
                $resep[$baris->menu_id][$baris->bahan_baku_id] = $baris->jumlah;
            }

            // 2a. Versi resep menu ini (selalu diperiksa, juga jika hanya nama, harga, atau status yang diubah).
            if (Menu::hitungVersiResep($resep[$menu->id]) !== $request->validated('versi_resep')) {
                throw ValidationException::withMessages(['versi_resep' => $this->pesanSudahDiubah($menu->nama)]);
            }

            $komposisiBaru = $request->dataKomposisi();
            $resepBaru = array_map(fn ($baris) => $baris['jumlah'], $komposisiBaru);
            $perubahan = Menu::perubahanResep($resep[$menu->id], $resepBaru);

            // Resep tidak berubah (hanya nama, harga, atau status): menu lain yang dicentang diabaikan.
            $resepLainBaru = [];
            $menuLain = collect();
            if (Menu::adaPerubahan($perubahan) && $idSamakan !== []) {
                $menuLain = Menu::whereIn('id', $idSamakan)->get()->keyBy('id');
                $versiMenu = $request->validated('versi_menu') ?? [];
                $namaBahan = BahanBaku::pluck('nama', 'id');

                foreach ($idSamakan as $idLain) {
                    $lain = $menuLain[$idLain];

                    // 2b. Versi resep setiap menu yang dicentang.
                    if (($versiMenu[$idLain] ?? null) !== Menu::hitungVersiResep($resep[$idLain])) {
                        throw ValidationException::withMessages(['samakan' => $this->pesanSudahDiubah($lain->nama)]);
                    }

                    // 3 dan 4. Perubahan yang cocok untuk menu ini (aturan di model Menu).
                    $hasil = Menu::terapkanKeMenuLain($resep[$menu->id], $perubahan, $resep[$idLain]);
                    if ($hasil['cocok'] === []) {
                        throw ValidationException::withMessages(['samakan' => "{$lain->nama} tidak memakai bahan yang diubah. Muat ulang halaman lalu coba lagi."]);
                    }
                    if ($hasil['resep'] === []) {
                        $dihapus = collect($hasil['cocok'])->firstWhere('jenis', 'dihapus');
                        $bahan = $namaBahan[$dihapus['bahan'] ?? null] ?? 'bahan yang dihapus';
                        throw ValidationException::withMessages(['samakan' => "Tidak bisa disimpan: {$bahan} satu-satunya bahan di menu {$lain->nama}."]);
                    }

                    $resepLainBaru[$idLain] = $hasil['resep'];
                }
            }

            // 5. Simpan menu ini seperti sebelumnya. sync() otomatis menambah bahan baru, mengubah jumlah
            //    yang berubah, dan menghapus bahan yang tidak ada lagi di formulir.
            $menu->update($request->dataMenu());
            $menu->bahanBaku()->sync($komposisiBaru);

            // 6. Simpan setiap menu yang dicentang dengan resep hasil hitungan server.
            foreach ($resepLainBaru as $idLain => $resepHasil) {
                $menuLain[$idLain]->bahanBaku()->sync(array_map(fn ($jumlah) => ['jumlah' => $jumlah], $resepHasil));
            }

            return array_map(fn ($idLain) => $menuLain[$idLain]->nama, array_keys($resepLainBaru));
        });

        $pesan = $namaLain === []
            ? "Menu {$menu->nama} berhasil diubah."
            : "{$menu->nama} dan " . count($namaLain) . ' menu lain berhasil diubah: ' . implode(', ', $namaLain) . '.';

        return redirect('/menu')->with('berhasil', $pesan);
    }

    // Pesan jika resep sebuah menu sudah diubah dari halaman lain sejak halaman ini dibuka.
    private function pesanSudahDiubah(string $namaMenu): string
    {
        return "Perubahan belum disimpan. Resep {$namaMenu} sudah diubah dari halaman lain sejak halaman ini dibuka. "
            . 'Muat ulang halaman untuk melihat resep terbaru, lalu ulangi perubahan Anda.';
    }

    // Resep sebagai daftar baris untuk browser: [['bahan_baku_id' => 1, 'jumlah' => 0.2], ...].
    // Daftar (bukan peta) supaya selalu menjadi array di JSON, apa pun nomor id bahannya.
    private function barisResep(array $peta): array
    {
        $hasil = [];
        foreach ($peta as $idBahan => $jumlah) {
            $hasil[] = ['bahan_baku_id' => (int) $idBahan, 'jumlah' => (float) $jumlah];
        }

        return $hasil;
    }

    // Menghapus menu, kecuali jika sudah pernah terjual.
    public function destroy(Menu $menu)
    {
        $jumlahTerjual = $menu->detailTransaksi()->count();

        if ($jumlahTerjual > 0) {
            // Riwayat penjualan harus utuh, jadi menu tidak dihapus. Untuk berhenti menjual, ubah statusnya.
            return back()->with('gagal',
                'Menu ini sudah pernah terjual sehingga tidak bisa dihapus. '
                . 'Ubah statusnya menjadi Tidak dijual agar tidak tampil di halaman Kasir.');
        }

        $nama = $menu->nama;

        // Baris komposisi di menu_bahan_baku ikut terhapus otomatis (cascade di migration).
        $menu->delete();

        return redirect('/menu')->with('berhasil', "Menu {$nama} berhasil dihapus.");
    }

    // Daftar bahan baku untuk pilihan dropdown dan perhitungan modal di formulir.
    // Harga rata-rata ikut dikirim ke browser (sebagai JSON) supaya modal per porsi terhitung langsung.
    // Aman karena halaman menu khusus owner (middleware peran:owner); kasir tidak pernah membuka halaman ini.
    private function daftarBahan()
    {
        return BahanBaku::orderBy('nama')->get(['id', 'nama', 'satuan', 'harga_rata_rata'])->map(fn ($bahan) => [
            'id' => $bahan->id,
            'nama' => $bahan->nama,
            'satuan' => $bahan->satuan,
            'harga_rata_rata' => (float) $bahan->harga_rata_rata,
        ]);
    }
}
