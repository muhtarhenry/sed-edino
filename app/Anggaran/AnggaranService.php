<?php

namespace App\Anggaran;

use App\Models\AktualAnggaran;
use App\Models\BudgetLine;
use App\Models\ForecastAnggaran;
use App\Models\Kurs;
use App\Models\TahunFiskal;
use App\Models\Tema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Anggaran (Tahap 4). Sumber angka dalam IDR (PAB dan TR); pagu dan ringkasan dalam AUD memakai kurs terkini.
 * Forecast menempel pada sub-kegiatan dan budget line; aktual dicatat per budget line per bulan laporan.
 */
class AnggaranService
{
    /** @return list<string> bulan tahun fiskal dalam format "Y-m" */
    public static function bulanFy(TahunFiskal $fy): array
    {
        $awal = $fy->mulai->copy()->startOfMonth();

        return collect(range(0, 11))->map(fn ($i) => $awal->copy()->addMonths($i)->format('Y-m'))->all();
    }

    /** IDR -> AUD memakai kurs terkini. Null bila belum ada kurs. */
    public static function ke_aud(float $idr, ?Kurs $kurs): ?float
    {
        return $kurs ? round($idr / $kurs->idr_per_aud, 2) : null;
    }

    /**
     * Ringkasan untuk Super Admin dalam AUD. Pagu ada pada kode budget (budget line); tema dari PIC kode budget.
     * Forecast (IDR) dikonversi memakai kurs di setiap baris; aktual sudah dalam AUD.
     */
    public function ringkasan(TahunFiskal $fy): array
    {
        $kurs = Kurs::terkini();
        $bulanSah = self::bulanFy($fy);

        $forecastPerLine = ForecastAnggaran::select('budget_line_id', DB::raw('SUM(jumlah_idr / kurs_idr_per_aud) as total'))
            ->groupBy('budget_line_id')->pluck('total', 'budget_line_id');
        $aktualPerLine = AktualAnggaran::select('budget_line_id', DB::raw('SUM(jumlah_aud) as total'))
            ->groupBy('budget_line_id')->pluck('total', 'budget_line_id');

        $lines = BudgetLine::where('fy_id', $fy->id)->with('pic.tema')->urutKode()->get();

        $lineRows = $lines->map(function (BudgetLine $l) use ($forecastPerLine, $aktualPerLine) {
            $anggaran = $l->anggaran_aud;
            $tertaut = round((float) ($forecastPerLine[$l->id] ?? 0), 2);
            $aktual = round((float) ($aktualPerLine[$l->id] ?? 0), 2);

            return [
                'id' => $l->id,
                'nama' => $l->nama,
                'kode' => $l->kode,
                'tema' => $l->tema()?->label,
                'pemilik' => BudgetLine::PEMILIK[$l->pemilik] ?? $l->pemilik,
                'pic' => $l->namaPic(),
                'aktif' => $l->aktif,
                'anggaran_aud' => $anggaran,
                'forecast_aud' => $tertaut,
                'belum_direncanakan_aud' => $anggaran !== null ? round($anggaran - $tertaut, 2) : null,
                'aktual_aud' => $aktual,
                'sisa_aud' => $anggaran !== null ? round($anggaran - $aktual, 2) : null,
            ];
        })->values()->all();

        $temaRows = Tema::where('fy_id', $fy->id)->orderBy('urutan')->get()->map(function (Tema $t) use ($lines, $forecastPerLine) {
            $milik = $lines->filter(fn (BudgetLine $l) => $l->tema()?->id === $t->id);
            $pagu = round((float) $milik->sum('anggaran_aud'), 2);
            $forecast = round((float) $milik->sum(fn ($l) => $forecastPerLine[$l->id] ?? 0), 2);

            return [
                'id' => $t->id,
                'tema' => $t->label,
                'pic' => $t->spesialis->pluck('name')->implode(', ') ?: null,
                'jumlah_kode' => $milik->count(),
                'pagu_aud' => $pagu,
                'forecast_aud' => $forecast,
                'selisih_aud' => round($pagu - $forecast, 2),
            ];
        })->values()->all();

        $pagusSed = round((float) $lines->where('pemilik', 'sed')->sum('anggaran_aud'), 2);

        return [
            'kurs' => $kurs,
            'pagu_unit_aud' => $fy->pagu_unit_aud,
            'jumlah_pagu_kode_sed_aud' => $pagusSed,
            'tema' => $temaRows,
            'budget_line' => $lineRows,
            'bulan' => $bulanSah,
        ];
    }

    /**
     * Forecast satu kode budget: satu baris per sub-kegiatan di tema PIC-nya, kolom per bulan (IDR).
     *
     * @return array{subs: \Illuminate\Support\Collection, nilai: array<int, array<string, float>>}
     */
    public function forecastKode(BudgetLine $line): array
    {
        $subs = $this->subTema($line);
        $nilai = [];
        ForecastAnggaran::where('budget_line_id', $line->id)->whereIn('sub_kegiatan_id', $subs->pluck('id'))->get()
            ->each(function (ForecastAnggaran $f) use (&$nilai) {
                $nilai[$f->sub_kegiatan_id][$f->bulan->format('Y-m')] = (float) $f->jumlah_idr;
            });

        return ['subs' => $subs, 'nilai' => $nilai];
    }

    /**
     * Simpan forecast satu kode budget. $nilai = [sub_id => [Y-m => jumlah IDR]]. Hanya baris kode ini
     * untuk sub-kegiatan tema PIC yang diganti. Baris yang jumlahnya tidak berubah mempertahankan kursnya.
     *
     * @param  array<int|string, array<string, mixed>>  $nilai
     */
    public function simpanForecastKode(BudgetLine $line, array $nilai): void
    {
        $fy = TahunFiskal::findOrFail($line->fy_id);
        $subs = $this->subTema($line)->pluck('id')->all();
        $bulanSah = self::bulanFy($fy);

        $rows = [];
        foreach ($nilai as $sub => $per) {
            if (! in_array((int) $sub, $subs, true)) {
                throw ValidationException::withMessages(["sub.$sub" => 'Sub-kegiatan bukan bagian dari tema PIC kode budget ini.']);
            }
            foreach ((array) $per as $b => $jumlah) {
                if (! in_array($b, $bulanSah, true)) {
                    throw ValidationException::withMessages(["sub.$sub" => 'Bulan di luar tahun fiskal.']);
                }
                if ($jumlah === null || $jumlah === '') {
                    continue;
                }
                if (! is_numeric($jumlah) || (float) $jumlah < 0) {
                    throw ValidationException::withMessages(["sub.$sub" => 'Jumlah harus angka nol atau lebih.']);
                }
                if ((float) $jumlah > 0) {
                    $rows[] = ['sub_kegiatan_id' => (int) $sub, 'budget_line_id' => $line->id, 'bulan' => $b.'-01', 'jumlah_idr' => round((float) $jumlah, 2)];
                }
            }
        }

        $kursSekarang = Kurs::terkini()?->idr_per_aud;
        if (! $kursSekarang && $rows) {
            throw ValidationException::withMessages(['sub' => 'Belum ada kurs. Isi kurs di Pengaturan anggaran dulu.']);
        }

        $lama = ForecastAnggaran::where('budget_line_id', $line->id)->whereIn('sub_kegiatan_id', $subs)->get()
            ->mapWithKeys(fn ($f) => [$f->sub_kegiatan_id.'|'.$f->bulan->format('Y-m') => $f]);
        // Kode budget nonaktif: angka lama boleh dipertahankan, tetapi angka baru atau yang diubah tidak.
        if (! $line->aktif) {
            foreach ($rows as $x) {
                $k = $x['sub_kegiatan_id'].'|'.substr($x['bulan'], 0, 7);
                if (! $lama->has($k) || (float) $lama[$k]->jumlah_idr !== (float) $x['jumlah_idr']) {
                    throw ValidationException::withMessages(['sub' => 'Kode budget ini nonaktif, jadi jumlah baru tidak bisa ditambahkan.']);
                }
            }
            if ($lama->count() !== count($rows)) {
                throw ValidationException::withMessages(['sub' => 'Kode budget ini nonaktif, jadi jumlah tidak bisa dihapus.']);
            }
        }

        DB::transaction(function () use ($line, $subs, $rows, $kursSekarang, $lama) {
            ForecastAnggaran::where('budget_line_id', $line->id)->whereIn('sub_kegiatan_id', $subs)->delete();
            $rows = array_map(function ($x) use ($lama, $kursSekarang) {
                $k = $x['sub_kegiatan_id'].'|'.substr($x['bulan'], 0, 7);
                $kurs = ($lama->has($k) && (float) $lama[$k]->jumlah_idr === (float) $x['jumlah_idr'])
                    ? (float) $lama[$k]->kurs_idr_per_aud : (float) $kursSekarang;

                return $x + ['kurs_idr_per_aud' => $kurs];
            }, $rows);
            foreach (array_chunk($rows, 200) as $potong) {
                ForecastAnggaran::insert(array_map(fn ($x) => $x + ['created_at' => now(), 'updated_at' => now()], $potong));
            }
        });
    }

    /** Sub-kegiatan di tema PIC kode budget (kosong bila kode belum punya PIC). */
    public function subTema(BudgetLine $line): \Illuminate\Support\Collection
    {
        $tema = $line->tema();
        if (! $tema) {
            return collect();
        }

        return $tema->baris()->with('subKegiatan')->get()->flatMap->subKegiatan->values();
    }
}
