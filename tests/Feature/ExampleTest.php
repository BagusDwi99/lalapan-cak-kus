<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    // Semua halaman aplikasi wajib login: tamu yang membuka dasbor (/) dialihkan ke halaman login.
    public function test_tamu_dialihkan_ke_halaman_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }

    // Halaman login bisa dibuka tanpa login.
    public function test_halaman_login_bisa_dibuka(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }
}
