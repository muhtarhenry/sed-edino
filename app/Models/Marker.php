<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu marker = satu sel Outcome Area x Level, dengan periode (boleh kosong). */
class Marker extends Model
{
    protected $table = 'marker';

    protected $fillable = ['marker_kelompok_id', 'marker_level_id', 'periode', 'teks', 'urutan', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    /** Outcome Area. */
    public function kelompok(): BelongsTo
    {
        return $this->belongsTo(MarkerKelompok::class, 'marker_kelompok_id');
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(MarkerLevel::class, 'marker_level_id');
    }
}
