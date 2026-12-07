<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected $fillable = [
        'username',
        'name',
        'password',
        'role',
        'pic_kategori',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isStaf(): bool
    {
        return $this->role === 'staf';
    }

    public function canAccessKategori(string $kategori): bool
    {
        if ($this->isOwner()) {
            return true;
        }

        return $this->pic_kategori === $kategori;
    }

    public function roleLabel(): string
    {
        return $this->isOwner() ? 'Owner' : 'Staf';
    }
}
