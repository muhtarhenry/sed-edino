<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/** Waktu disimpan UTC, ditampilkan dalam zona waktu tampilan (config app.zona_tampil). */
class Waktu
{
    public static function tampil(?DateTimeInterface $waktu): string
    {
        if (! $waktu) {
            return '-';
        }
        $zona = config('app.zona_tampil');
        $singkatan = ['Asia/Jakarta' => 'WIB', 'Asia/Makassar' => 'WITA', 'Asia/Jayapura' => 'WIT'][$zona] ?? $zona;

        return Carbon::instance($waktu)->timezone($zona)->translatedFormat('j M Y, H.i').' '.$singkatan;
    }
}
