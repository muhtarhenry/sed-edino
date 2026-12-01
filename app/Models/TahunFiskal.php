<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tahun fiskal INOVASI (Juli sampai Juni), mis. FY3 = Jul 2026 - Jun 2027. Satu yang aktif. */
class TahunFiskal extends Model
{
    protected $table = 'tahun_fiskal';

    protected $fillable = ['kode', 'mulai', 'selesai', 'aktif', 'pagu_unit_aud'];

    protected function casts(): array
    {
        return ['mulai' => 'date', 'selesai' => 'date', 'aktif' => 'boolean'];
    }

    public function tema(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Tema::class, 'fy_id');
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

    /** Semester 1 = Juli sampai Desember, semester 2 = Januari sampai Juni. */
    public static function semesterDari(\DateTimeInterface $tanggal): int
    {
        return (int) $tanggal->format('n') >= 7 ? 1 : 2;
    }

    /** Label semester untuk tanggal tertentu di tahun fiskal ini, mis. "Semester 1 FY3 (Jul–Des 2026)". */
    public function labelSemester(\DateTimeInterface $tanggal): string
    {
        $s = self::semesterDari($tanggal);
        $rentang = $s === 1
            ? $this->mulai->translatedFormat('M').'–Des '.$this->mulai->format('Y')
            : 'Jan–Jun '.$this->selesai->format('Y');

        return "Semester {$s} {$this->kode} ({$rentang})";
    }
}
