<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Menguji pesan gagal masuk dan pembatasan percobaan masuk.
// Berjalan di SQLite memori dan cache array (phpunit.xml), bukan di basis data lalapan_cak_kus.
class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        User::create(['name' => 'Owner Uji', 'email' => 'owner@uji.test', 'peran' => 'owner', 'password' => 'rahasia123']);
    }

    public function test_salah_kata_sandi_dan_salah_email_memakai_pesan_yang_sama(): void
    {
        // Kata sandi salah: pesan umum, email tetap terisi, kolom email tidak ditandai salah.
        $this->from('/login')->post('/login', ['email' => 'owner@uji.test', 'password' => 'salah'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['login' => 'Email atau kata sandi salah.'])
            ->assertSessionDoesntHaveErrors('email')
            ->assertSessionHasInput('email', 'owner@uji.test');

        // Email tidak terdaftar: pesan yang persis sama.
        $this->from('/login')->post('/login', ['email' => 'tidakada@uji.test', 'password' => 'rahasia123'])
            ->assertSessionHasErrors(['login' => 'Email atau kata sandi salah.']);
    }

    public function test_percobaan_keenam_dalam_semenit_ditolak(): void
    {
        $this->freezeTime();

        for ($i = 1; $i <= 5; $i++) {
            $this->from('/login')->post('/login', ['email' => 'owner@uji.test', 'password' => 'salah'])
                ->assertSessionHasErrors(['login' => 'Email atau kata sandi salah.']);
        }

        // Percobaan ke-6, walaupun kata sandinya benar, ditolak dan tidak masuk.
        // Waktu dibekukan, jadi sisa tunggunya tepat 60 detik.
        $this->from('/login')->post('/login', ['email' => 'owner@uji.test', 'password' => 'rahasia123'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['login' => 'Terlalu banyak percobaan masuk. Coba lagi dalam 60 detik.']);
        $this->assertGuest();
    }
}
