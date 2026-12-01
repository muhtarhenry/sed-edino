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
     * Ringkasan untuk Super Admin dalam AUD. Forecast (IDR) dikonversi memakai kurs di setiap baris, sehingga angka
     * laporan lama tidak berubah ketika kurs baru berlaku. Aktual sudah dalam AUD.
     */
    public function ringkasan(TahunFiskal $fy): array
    {
        $kurs = Kurs::terkini();
        $bulanSah = self::bulanFy($fy);

        $forecastPerSub = ForecastAnggaran::query()
            ->whereHas('budgetLine', fn ($q) => $q->where('fy_id', $fy->id))
            ->select('sub_kegiatan_id', DB::raw('SUM(jumlah_idr / kurs_idr_per_aud) as total'))
            ->groupBy('sub_kegiatan_id')->pluck('total', 'sub_kegiatan_id');

        $temaRows = Tema::where('fy_id', $fy->id)->orderBy('urutan')->with('baris.subKegiatan')->get()->map(function (Tema $t) use ($forecastPerSub) {
            $forecastAud = 0.0;
            foreach ($t->baris as $b) {
                foreach ($b->subKegiatan as $s) {
                    $forecastAud += (float) ($forecastPerSub[$s->id] ?? 0);
                }
            }
            $forecastAud = round($forecastAud, 2);

            return [
                'id' => $t->id,
                'tema' => $t->label,
                'pagu_aud' => $t->pagu_aud,
                'forecast_aud' => $forecastAud,
                'selisih_aud' => $t->pagu_aud !== null ? round($t->pagu_aud - $forecastAud, 2) : null,
            ];
        })->values()->all();

        $forecastPerLine = ForecastAnggaran::select('budget_line_id', DB::raw('SUM(jumlah_idr / kurs_idr_per_aud) as total'))->groupBy('budget_line_id')->pluck('total', 'budget_line_id');
        $aktualPerLine = AktualAnggaran::select('budget_line_id', DB::raw('SUM(jumlah_aud) as total'))->groupBy('budget_line_id')->pluck('total', 'budget_line_id');

        $lineRows = BudgetLine::where('fy_id', $fy->id)->with('pic')->orderBy('nama')->get()->map(function (BudgetLine $l) use ($forecastPerLine, $aktualPerLine) {
            $anggaran = $l->anggaran_aud;
            $tertaut = round((float) ($forecastPerLine[$l->id] ?? 0), 2);
            $aktual = round((float) ($aktualPerLine[$l->id] ?? 0), 2);

            return [
                'id' => $l->id,
                'nama' => $l->nama,
                'kode' => $l->kode,
                'pemilik' => BudgetLine::PEMILIK[$l->pemilik] ?? $l->pemilik,
                'pic' => $l->pic?->name,
                'aktif' => $l->aktif,
                'anggaran_aud' => $anggaran,
                'forecast_aud' => $tertaut,
                'belum_direncanakan_aud' => $anggaran !== null ? round($anggaran - $tertaut, 2) : null,
                'aktual_aud' => $aktual,
                'sisa_aud' => $anggaran !== null ? round($anggaran - $aktual, 2) : null,
            ];
        })->values()->all();

        return [
            'kurs' => $kurs,
            'pagu_unit_aud' => $fy->pagu_unit_aud,
            'jumlah_pagu_tema_aud' => round(collect($temaRows)->sum(fn ($t) => $t['pagu_aud'] ?? 0), 2),
            'tema' => $temaRows,
            'budget_line' => $lineRows,
            'bulan' => $bulanSah,
        ];
    }

    /**
     * Simpan forecast satu tema: daftar baris (sub-kegiatan, budget line, dan jumlah per bulan dalam IDR).
     * Forecast lama milik sub-kegiatan tema ini diganti seluruhnya.
     *
     * @param  list<array{sub:int, line:int, bulan:array<string, mixed>}>  $baris
     */
    public function simpanForecast(Tema $tema, array $baris): void
    {
        $fy = TahunFiskal::findOrFail($tema->fy_id);
        $subTema = $tema->baris()->with('subKegiatan:id,awp_baris_id')->get()->flatMap->subKegiatan->pluck('id')->all();
        $bulanSah = self::bulanFy($fy);
        // Budget line yang nonaktif hanya boleh dipertahankan bila sudah dipakai forecast tema ini.
        $lineSah = BudgetLine::where('fy_id', $fy->id)->where('aktif', true)->pluck('id')
            ->merge(ForecastAnggaran::whereIn('sub_kegiatan_id', $subTema)->pluck('budget_line_id'))
            ->unique()->values()->all();

        $rows = [];
        foreach ($baris as $i => $r) {
            if (! in_array($r['sub'], $subTema, true) || ! in_array($r['line'], $lineSah, true)) {
                throw ValidationException::withMessages(["baris.$i" => 'Sub-kegiatan atau budget line tidak sah.']);
            }
            foreach (($r['bulan'] ?? []) as $b => $jumlah) {
                if (! in_array($b, $bulanSah, true)) {
                    throw ValidationException::withMessages(["baris.$i" => 'Bulan di luar tahun fiskal.']);
                }
                if (! is_numeric($jumlah) || (float) $jumlah < 0) {
                    throw ValidationException::withMessages(["baris.$i" => 'Jumlah harus angka nol atau lebih.']);
                }
                if ((float) $jumlah > 0) {
                    $rows[] = ['sub_kegiatan_id' => $r['sub'], 'budget_line_id' => $r['line'], 'bulan' => $b.'-01', 'jumlah_idr' => round((float) $jumlah, 2)];
                }
            }
        }

        $kursSekarang = Kurs::terkini()?->idr_per_aud;
        if (! $kursSekarang && $rows) {
            throw ValidationException::withMessages(['baris' => 'Belum ada kurs. Isi kurs di Pengaturan anggaran dulu.']);
        }

        DB::transaction(function () use ($subTema, $rows, $kursSekarang) {
            // Baris yang jumlahnya tidak berubah mempertahankan kursnya; baris yang berubah memakai kurs terkini.
            $lama = ForecastAnggaran::whereIn('sub_kegiatan_id', $subTema)->get()
                ->mapWithKeys(fn ($f) => [$f->sub_kegiatan_id.'|'.$f->budget_line_id.'|'.$f->bulan->format('Y-m') => $f]);
            ForecastAnggaran::whereIn('sub_kegiatan_id', $subTema)->delete();
            $rows = array_map(function ($x) use ($lama, $kursSekarang) {
                $k = $x['sub_kegiatan_id'].'|'.$x['budget_line_id'].'|'.substr($x['bulan'], 0, 7);
                $kurs = ($lama->has($k) && (float) $lama[$k]->jumlah_idr === (float) $x['jumlah_idr'])
                    ? (float) $lama[$k]->kurs_idr_per_aud : (float) $kursSekarang;

                return $x + ['kurs_idr_per_aud' => $kurs];
            }, $rows);
            foreach (array_chunk($rows, 200) as $potong) {
                ForecastAnggaran::insert(array_map(fn ($x) => $x + ['created_at' => now(), 'updated_at' => now()], $potong));
            }
        });
    }

    /** Baris forecast satu tema untuk ditampilkan: sub-kegiatan, budget line, dan jumlah per bulan (IDR). */
    public function forecastTema(Tema $tema): array
    {
        $subIds = $tema->baris()->with('subKegiatan:id,awp_baris_id,nama')->get()->flatMap->subKegiatan;
        $data = ForecastAnggaran::whereIn('sub_kegiatan_id', $subIds->pluck('id'))->get()
            ->groupBy(fn ($f) => $f->sub_kegiatan_id.'|'.$f->budget_line_id);

        return $data->map(fn ($grup) => [
            'sub' => $grup->first()->sub_kegiatan_id,
            'line' => $grup->first()->budget_line_id,
            'bulan' => $grup->mapWithKeys(fn ($f) => [$f->bulan->format('Y-m') => (float) $f->jumlah_idr])->all(),
        ])->values()->all();
    }
}
