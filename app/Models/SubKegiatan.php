<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sub-kegiatan: isian PIC tema di bawah satu baris AWP. Nama wajib; tipe, status, dan bulan bersifat opsional
 * (rincian menyusul). Anggaran nanti menempel di sini.
 */
class SubKegiatan extends Model
{
    protected $table = 'sub_kegiatan';

    /** Tipe kegiatan (istilah edino.id lama, dipertahankan). */
    public const TIPE = [
        'workshop' => 'Workshop', 'diskusi' => 'Diskusi', 'pelatihan' => 'Pelatihan',
        'pengembangan_bahan' => 'Pengembangan Bahan', 'lainnya' => 'Lainnya',
    ];

    /** Status pelaksanaan. Daftar ini menebak istilah umum; Amat dapat merevisinya. */
    public const STATUS = [
        'direncanakan' => 'Direncanakan', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan',
    ];

    protected $fillable = ['awp_baris_id', 'nama', 'urutan', 'diubah_oleh', 'tipe', 'status', 'bulan_rencana', 'bulan_realisasi'];

    public function baris(): BelongsTo
    {
        return $this->belongsTo(AwpBaris::class, 'awp_baris_id');
    }
}
