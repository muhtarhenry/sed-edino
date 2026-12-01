<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kode budget (budget line): dipegang SED atau unit lain. Anggaran AUD pagu-nya ada di sini.
 * Setiap kode budget langsung punya PIC (spesialis). Tema-nya diturunkan dari tema PIC.
 */
class BudgetLine extends Model
{
    protected $table = 'budget_line';

    public const PEMILIK = ['sed' => 'SED', 'lain' => 'Unit lain'];

    protected $fillable = ['fy_id', 'nama', 'kode', 'pemilik', 'anggaran_aud', 'pic_user_id', 'aktif'];

    protected function casts(): array
    {
        return ['anggaran_aud' => 'float', 'aktif' => 'boolean'];
    }

    /** Urut menurut kode budget dari yang terkecil; yang belum punya kode di bawah. */
    public function scopeUrutKode(\Illuminate\Database\Eloquent\Builder $q): void
    {
        $q->orderByRaw('kode IS NULL, kode')->orderBy('nama');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    /** Tema kode budget = tema PIC-nya. */
    public function tema(): ?Tema
    {
        return $this->pic?->tema;
    }

    public function forecast(): HasMany
    {
        return $this->hasMany(ForecastAnggaran::class);
    }

    public function aktual(): HasMany
    {
        return $this->hasMany(AktualAnggaran::class);
    }

    public function namaPic(): ?string
    {
        return $this->pic?->name;
    }
}
