<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Satu baris AWP = tema x kategori kegiatan. Strategi, EOPO/IO, marker, mitra, M/T, dan sub-kegiatan ada di dalamnya. */
class AwpBaris extends Model
{
    protected $table = 'awp_baris';

    /** Kolom Mainstreaming or Targeting. */
    public const MT = ['g' => 'Gender Equality', 'd' => 'Disability', 'si' => 'Social Inclusion', 'cc' => 'Climate Change'];

    protected $fillable = ['tema_id', 'kategori_kegiatan_id', 'g', 'd', 'si', 'cc', 'diubah_oleh'];

    public function tema(): BelongsTo
    {
        return $this->belongsTo(Tema::class);
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriKegiatan::class, 'kategori_kegiatan_id');
    }

    public function strategi(): BelongsToMany
    {
        return $this->belongsToMany(Strategi::class, 'awp_baris_strategi', 'awp_baris_id', 'strategi_id');
    }

    public function eopo(): BelongsToMany
    {
        return $this->belongsToMany(EopoIo::class, 'awp_baris_eopo', 'awp_baris_id', 'eopo_io_id');
    }

    public function marker(): BelongsToMany
    {
        return $this->belongsToMany(Marker::class, 'awp_baris_marker', 'awp_baris_id', 'marker_id');
    }

    public function mitra(): BelongsToMany
    {
        return $this->belongsToMany(Mitra::class, 'awp_baris_mitra', 'awp_baris_id', 'mitra_id')->withPivot('urutan')->orderByPivot('urutan');
    }

    public function subKegiatan(): HasMany
    {
        return $this->hasMany(SubKegiatan::class, 'awp_baris_id')->orderBy('urutan');
    }
}
