<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    public const SUPER_ADMIN = 'super_admin';

    public const SPESIALIS = 'spesialis';

    public const PERAN = [self::SUPER_ADMIN => 'Super Admin', self::SPESIALIS => 'Spesialis'];

    protected $fillable = ['name', 'email', 'peran', 'tema_id', 'aktif'];

    protected $hidden = ['remember_token', 'google_id'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'terakhir_masuk_pada' => 'datetime'];
    }

    public function tema(): BelongsTo
    {
        return $this->belongsTo(Tema::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->peran === self::SUPER_ADMIN;
    }

    /** Super Admin boleh semua tema; spesialis hanya temanya sendiri. Diperiksa di server. */
    public function bolehMenyusun(Tema $tema): bool
    {
        return $this->aktif && ($this->isSuperAdmin() || $this->tema_id === $tema->id);
    }

    public function getAuthPassword(): string
    {
        return ''; // tidak ada kata sandi; masuk hanya lewat Google
    }
}
