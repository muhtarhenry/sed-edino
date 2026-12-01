<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Sub-kegiatan: isian singkat PIC tema di bawah satu baris AWP. Anggaran nanti menempel di sini. */
class SubKegiatan extends Model
{
    protected $table = 'sub_kegiatan';

    protected $fillable = ['awp_baris_id', 'nama', 'urutan', 'diubah_oleh'];

    public function baris(): BelongsTo
    {
        return $this->belongsTo(AwpBaris::class, 'awp_baris_id');
    }
}
