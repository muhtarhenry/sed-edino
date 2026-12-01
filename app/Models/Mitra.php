<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Daftar mitra eksternal, berlaku lintas tahun fiskal. Nama baru dari Susun AWP otomatis masuk ke sini. */
class Mitra extends Model
{
    protected $table = 'mitra';

    protected $fillable = ['nama'];

    public const PANJANG = 120;

    public static function rapikan(string $nama): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', $nama)), 0, self::PANJANG);
    }
}
