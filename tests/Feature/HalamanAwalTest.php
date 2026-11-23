<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Menguji halaman awal sesuai peran: kasir tidak punya Dasbor dan langsung ke halaman Kasir.
// Berjalan di SQLite memori (phpunit.xml), bukan di basis data lalapan_cak_kus.
class HalamanAwalTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $peran): User
    {
        return User::create(['name' => ucfirst($peran) . ' Uji', 'email' => "{$peran}@uji.test", 'peran' => $peran, 'password' => 'rahasia123']);
    }

    public function test_kasir_login_langsung_ke_halaman_kasir(): void
    {
        $this->buatPengguna('kasir');

        $this->post('/login', ['email' => 'kasir@uji.test', 'password' => 'rahasia123'])->assertRedirect('/kasir');
        $this->get('/')->assertRedirect('/kasir');
        $this->get('/dasbor')->assertRedirect('/kasir');
        $this->get('/login')->assertRedirect('/kasir');

        // Sidebar kasir tanpa menu Dashboard.
        $this->get('/kasir')->assertOk()->assertDontSee('href="/dasbor"', false)->assertDontSee('>Dashboard<', false);
    }

    public function test_owner_tetap_ke_dasbor(): void
    {
        $this->buatPengguna('owner');

        $this->post('/login', ['email' => 'owner@uji.test', 'password' => 'rahasia123'])->assertRedirect('/dasbor');
        $this->get('/')->assertRedirect('/dasbor');
        $this->get('/dasbor')->assertOk()->assertSee('Laba Kotor Hari Ini');
    }
}
