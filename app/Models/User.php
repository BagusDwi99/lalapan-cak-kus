<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'peran', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Satu user (kasir) mencatat banyak transaksi.
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class);
    }

    // HPP dan laba (termasuk perkiraannya) hanya boleh dilihat owner.
    // Dipakai di modul Transaksi dan Menu supaya aturannya sama di semua tempat.
    public function bolehLihatLaba(): bool
    {
        return $this->peran === 'owner';
    }

    // Halaman pertama setelah login: owner ke Dasbor, kasir langsung ke halaman Kasir
    // (kasir tidak punya Dasbor). Dipakai di login, alamat utama "/", dan nama warung di sidebar.
    public function halamanAwal(): string
    {
        return $this->peran === 'owner' ? '/dasbor' : '/kasir';
    }
}
