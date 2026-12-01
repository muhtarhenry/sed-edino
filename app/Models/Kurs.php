<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Kurs IDR per AUD yang berlaku mulai tanggal tertentu. Yang dipakai adalah yang terbaru sampai hari ini. */
class Kurs extends Model
{
    protected $table = 'kurs';

    protected $fillable = ['berlaku_mulai', 'idr_per_aud', 'catatan'];

    protected function casts(): array
    {
        return ['berlaku_mulai' => 'date', 'idr_per_aud' => 'float'];
    }

    public static function terkini(): ?self
    {
        return self::whereDate('berlaku_mulai', '<=', now()->toDateString())->orderByDesc('berlaku_mulai')->first();
    }
}
