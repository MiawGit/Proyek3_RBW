<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // Hanya ada dua peran pada aplikasi ini:
    // - user     : pembeli / customer (tanpa akses dashboard admin)
    // - admin    : pengelola katalog, stok, paket, pesanan, dan laporan
    public const USER = 'user';
    public const CUSTOMER = 'user';
    public const ADMIN = 'admin';

    public const DAFTAR_ROLE = [
        self::USER => 'Customer (User)',
        self::ADMIN => 'Admin',
    ];

    protected $fillable = ['name', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'user_id');
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ADMIN;
    }

    public function isCustomer(): bool
    {
        return $this->role === self::USER;
    }

    public function labelRole(): string
    {
        return self::DAFTAR_ROLE[$this->role] ?? ucfirst((string) $this->role);
    }
}
