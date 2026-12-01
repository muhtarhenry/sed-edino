<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Actual spending satu budget line untuk satu bulan laporan, dalam AUD (laporan manajemen). Tidak per sub-kegiatan (settlement bisa terlambat). */
class AktualAnggaran extends Model
{
    protected $table = 'aktual_anggaran';

    protected $fillable = ['budget_line_id', 'bulan', 'jumlah_aud'];

    protected function casts(): array
    {
        return ['bulan' => 'date', 'jumlah_aud' => 'float'];
    }

    public function budgetLine(): BelongsTo
    {
        return $this->belongsTo(BudgetLine::class);
    }
}
