<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Outcome Area (tabel lama bernama marker_kelompok), per tahun fiskal. */
class MarkerKelompok extends Model
{
    protected $table = 'marker_kelompok';

    protected $fillable = ['fy_id', 'kode', 'judul', 'urutan'];

    public function marker(): HasMany
    {
        return $this->hasMany(Marker::class)->orderBy('urutan');
    }

    public function scopeFyAktif(Builder $q): void
    {
        $q->where('fy_id', TahunFiskal::aktif()->id);
    }
}
