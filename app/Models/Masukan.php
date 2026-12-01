<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Masukan pengguna dari tombol "Beri masukan". */
class Masukan extends Model
{
    protected $table = 'feedback';

    public const JENIS = ['tampilan' => 'Tampilan', 'proses' => 'Proses', 'data' => 'Data'];

    public const STATUS = ['baru' => 'Baru', 'dikerjakan' => 'Dikerjakan', 'selesai' => 'Selesai'];

    protected $fillable = ['user_id', 'jenis', 'isi', 'status', 'url', 'route', 'selector', 'teks_elemen', 'tema_id', 'layar'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tema(): BelongsTo
    {
        return $this->belongsTo(Tema::class);
    }
}
