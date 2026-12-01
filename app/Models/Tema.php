<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tema per tahun fiskal. */
class Tema extends Model
{
    protected $table = 'tema';

    protected $fillable = ['fy_id', 'kode', 'label', 'frasa', 'judul_awp', 'urutan'];

    protected function casts(): array
    {
        return ['awp_diubah_pada' => 'datetime'];
    }

    public function scopeFyAktif(Builder $q): void
    {
        $q->where('fy_id', TahunFiskal::aktif()->id);
    }

    /** Ganti [tema] dalam templat dengan frasa tema ini. */
    public function isi(string $teks): string
    {
        return str_replace('[tema]', $this->frasa, $teks);
    }

    /** Marker yang dipetakan Super Admin untuk tema ini (pilihan spesialis). */
    public function marker(): BelongsToMany
    {
        return $this->belongsToMany(Marker::class, 'tema_marker', 'tema_id', 'marker_id');
    }

    public function fy(): BelongsTo
    {
        return $this->belongsTo(TahunFiskal::class, 'fy_id');
    }

    public function spesialis(): HasMany
    {
        return $this->hasMany(User::class)->where('aktif', true)->where('peran', User::SPESIALIS)->orderBy('name');
    }

    public function budgetLine(): HasMany
    {
        return $this->hasMany(BudgetLine::class, 'tema_id');
    }

    public function baris(): HasMany
    {
        return $this->hasMany(AwpBaris::class);
    }

    public function pengubahAwp(): BelongsTo
    {
        return $this->belongsTo(User::class, 'awp_diubah_oleh');
    }
}
