<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Forecast satu sub-kegiatan pada satu budget line di satu bulan, dalam IDR. */
class ForecastAnggaran extends Model
{
    protected $table = 'forecast_anggaran';

    protected $fillable = ['sub_kegiatan_id', 'budget_line_id', 'bulan', 'jumlah_idr', 'kurs_idr_per_aud'];

    protected function casts(): array
    {
        return ['bulan' => 'date', 'jumlah_idr' => 'float'];
    }

    public function budgetLine(): BelongsTo
    {
        return $this->belongsTo(BudgetLine::class);
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class);
    }
}
