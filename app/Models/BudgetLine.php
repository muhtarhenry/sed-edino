<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Budget line: kode anggaran yang dipegang SED atau unit lain. Setiap budget line punya satu PIC spesialis. */
class BudgetLine extends Model
{
    protected $table = 'budget_line';

    public const PEMILIK = ['sed' => 'SED', 'lain' => 'Unit lain'];

    protected $fillable = ['fy_id', 'nama', 'kode', 'pemilik', 'anggaran_aud', 'pic_user_id', 'aktif'];

    protected function casts(): array
    {
        return ['anggaran_aud' => 'float', 'aktif' => 'boolean'];
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function forecast(): HasMany
    {
        return $this->hasMany(ForecastAnggaran::class);
    }

    public function aktual(): HasMany
    {
        return $this->hasMany(AktualAnggaran::class);
    }
}
