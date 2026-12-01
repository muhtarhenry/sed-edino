<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tahun fiskal INOVASI (Juli sampai Juni), mis. FY3 = Jul 2026 - Jun 2027. Satu yang aktif. */
class TahunFiskal extends Model
{
    protected $table = 'tahun_fiskal';

    protected $fillable = ['kode', 'mulai', 'selesai', 'aktif'];

    protected function casts(): array
    {
        return ['mulai' => 'date', 'selesai' => 'date', 'aktif' => 'boolean'];
    }

    private static ?self $aktif = null;

    public static function aktif(): self
    {
        if (! self::$aktif || ! self::$aktif->exists) {
            self::$aktif = self::where('aktif', true)->orderByDesc('mulai')->firstOrFail();
        }

        return self::$aktif;
    }

    public static function lupakan(): void
    {
        self::$aktif = null;
    }

    public function label(): string
    {
        return $this->kode.' ('.$this->mulai->translatedFormat('M Y').' – '.$this->selesai->translatedFormat('M Y').')';
    }
}
