<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'nim',
    'nia_pbsb',
    'name',
    'email',
    'angkatan',
    'asal_instansi',
    'password',
    'role',
    'status_aktif',
    'sudah_memilih',
    'waktu_memilih',
])]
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
            'status_aktif' => 'boolean',
            'sudah_memilih' => 'boolean',
            'waktu_memilih' => 'datetime',
        ];
    }

    /* ───── Helpers ───── */

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPemilih(): bool
    {
        return $this->role === 'pemilih';
    }
}
