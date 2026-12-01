<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Salinan AWP SED pada suatu waktu (Tahap 2). Isi berupa teks tampilan, lihat AwpService::ringkas(). */
class AwpSnapshot extends Model
{
    protected $table = 'awp_snapshot';

    protected $fillable = ['fy_id', 'semester', 'catatan', 'isi', 'dibuat_oleh'];

    protected function casts(): array
    {
        return ['isi' => 'array', 'semester' => 'integer'];
    }

    public function fy(): BelongsTo
    {
        return $this->belongsTo(TahunFiskal::class, 'fy_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
