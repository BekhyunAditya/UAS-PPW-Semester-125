<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Model User (Layer Model dalam arsitektur MVC).
 * Mendukung autentikasi Session (Web) sekaligus Bearer Token via Laravel Sanctum (REST API).
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_PEMBELI = 'pembeli';

    public const ROLE_ADMIN = 'admin';

    /**
     * Atribut yang diizinkan untuk mass assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'email',
        'password',
        'nomor_induk',
        'role',
    ];

    /**
     * Atribut sensitif yang disembunyikan saat serialisasi JSON (REST API).
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Konversi tipe atribut otomatis (termasuk auto-hashing password).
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

    /**
     * Relasi One-to-Many: satu pengguna (pembeli) dapat memiliki banyak pesanan.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Helper pengecekan role Admin / Dapur.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Helper pengecekan role Pembeli.
     */
    public function isPembeli(): bool
    {
        return $this->role === self::ROLE_PEMBELI;
    }
}
