<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Strategi extends Model
{
    protected $table = 'strategi';

    protected $fillable = ['kode', 'label', 'keterangan', 'urutan', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }
}
