<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Kategori kegiatan (Pengembangan, Implementasi, Dokumentasi Bukti) per tahun fiskal: satu baris AWP per tema. */
class KategoriKegiatan extends Model
{
    protected $table = 'kategori_kegiatan';

    protected $fillable = ['fy_id', 'kode', 'label', 'nama_kegiatan', 'deskripsi', 'hasil', 'kode_hasil', 'urutan'];

    public function scopeFyAktif(Builder $q): void
    {
        $q->where('fy_id', TahunFiskal::aktif()->id);
    }

    /** Strategi yang boleh dipilih untuk kategori ini. */
    public function strategi(): BelongsToMany
    {
        return $this->belongsToMany(Strategi::class, 'kategori_strategi', 'kategori_kegiatan_id', 'strategi_id');
    }
}
