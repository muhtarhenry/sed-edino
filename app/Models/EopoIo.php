<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** EOPO dan IO program (acuan program), dicentang per baris AWP. */
class EopoIo extends Model
{
    protected $table = 'eopo_io';

    protected $fillable = ['kode', 'label', 'urutan', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function teks(): string
    {
        return $this->kode.' '.$this->label;
    }
}
