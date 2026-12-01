<?php

namespace App\Http\Controllers;

use App\Anggaran\AnggaranService;
use App\Models\AktualAnggaran;
use App\Models\BudgetLine;
use App\Models\ForecastAnggaran;
use App\Models\Kurs;
use App\Models\TahunFiskal;
use App\Models\Tema;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Anggaran (Tahap 4): ringkasan dan pengaturan untuk Super Admin; forecast per tema untuk Super Admin dan spesialis tema. */
class AnggaranController extends Controller
{
    public function __construct(private AnggaranService $anggaran) {}

    public function index(): View
    {
        $fy = TahunFiskal::aktif();

        return view('anggaran.index', ['fy' => $fy] + $this->anggaran->ringkasan($fy));
    }

    public function pengaturan(): View
    {
        $fy = TahunFiskal::aktif();

        return view('anggaran.pengaturan', [
            'fy' => $fy,
            'kurs' => Kurs::orderByDesc('berlaku_mulai')->get(),
            'kursTerkini' => Kurs::terkini(),
            'lines' => BudgetLine::where('fy_id', $fy->id)->with('pic')->orderBy('nama')->get(),
            'spesialis' => User::where('peran', User::SPESIALIS)->orderBy('name')->get(),
            'tema' => Tema::where('fy_id', $fy->id)->orderBy('urutan')->get(),
        ]);
    }

    public function kursSimpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'berlaku_mulai' => ['required', 'date'],
            'idr_per_aud' => ['required', 'numeric', 'gt:0'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);
        Kurs::updateOrCreate(['berlaku_mulai' => $data['berlaku_mulai']], $data);

        return $this->kembali('kurs')->with('pesan', 'Kurs disimpan.');
    }

    public function budgetLineSimpan(Request $request, ?BudgetLine $line = null): RedirectResponse
    {
        $fy = TahunFiskal::aktif();
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150', Rule::unique('budget_line', 'nama')->where('fy_id', $fy->id)->ignore($line?->id)],
            'kode' => ['nullable', 'string', 'max:40'],
            'pemilik' => ['required', Rule::in(array_keys(BudgetLine::PEMILIK))],
            'anggaran_aud' => ['nullable', 'numeric', 'min:0'],
            'pic_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('peran', User::SPESIALIS)],
        ]);
        $data['aktif'] = $request->boolean('aktif', true);
        $data['fy_id'] = $fy->id;

        if ($line) {
            $line->update($data);
        } else {
            BudgetLine::create($data);
        }

        return $this->kembali('budget-line')->with('pesan', 'Budget line disimpan.');
    }

    public function paguUnit(Request $request): RedirectResponse
    {
        $data = $request->validate(['pagu_unit_aud' => ['nullable', 'numeric', 'min:0']]);
        TahunFiskal::aktif()->update(['pagu_unit_aud' => $data['pagu_unit_aud'] ?: null]);

        return $this->kembali('pagu')->with('pesan', 'Pagu unit disimpan.');
    }

    public function paguTema(Request $request, Tema $tema): RedirectResponse
    {
        abort_unless($tema->fy_id === TahunFiskal::aktif()->id, 403);
        $data = $request->validate(['pagu_aud' => ['nullable', 'numeric', 'min:0']]);
        $tema->update(['pagu_aud' => $data['pagu_aud'] ?: null]);

        return $this->kembali('pagu')->with('pesan', "Pagu {$tema->label} disimpan.");
    }

    /** Forecast satu tema: Super Admin atau spesialis yang memegang tema ini. */
    public function forecast(Request $request, Tema $tema): View
    {
        $fy = $this->izinkan($request, $tema);
        $baris = $this->anggaran->forecastTema($tema);
        $subs = $tema->baris()->with('subKegiatan')->get()->flatMap->subKegiatan->values();
        $dipakai = ForecastAnggaran::whereIn('sub_kegiatan_id', $subs->pluck('id'))->pluck('budget_line_id');
        $lines = BudgetLine::where('fy_id', $fy->id)
            ->where(fn ($q) => $q->where('aktif', true)->orWhereIn('id', $dipakai))
            ->orderBy('nama')->get();

        return view('anggaran.forecast', [
            'fy' => $fy, 'tema' => $tema, 'subs' => $subs, 'lines' => $lines,
            'bulan' => AnggaranService::bulanFy($fy), 'baris' => array_merge($baris, [['sub' => null, 'line' => null, 'bulan' => []]]),
            'kurs' => Kurs::terkini(),
        ]);
    }

    public function forecastSimpan(Request $request, Tema $tema): RedirectResponse
    {
        $this->izinkan($request, $tema);
        $data = $request->validate(['baris' => ['present', 'array']]);
        $baris = collect($data['baris'])->filter(fn ($r) => ! empty($r['sub']) && ! empty($r['line']))
            ->map(fn ($r) => ['sub' => (int) $r['sub'], 'line' => (int) $r['line'], 'bulan' => $r['bulan'] ?? []])->values()->all();
        $this->anggaran->simpanForecast($tema, $baris);

        return back()->with('pesan', 'Forecast tersimpan.');
    }

    public function aktual(): View
    {
        $fy = TahunFiskal::aktif();
        $lines = BudgetLine::where('fy_id', $fy->id)->orderBy('nama')->get();
        $nilai = AktualAnggaran::whereIn('budget_line_id', $lines->pluck('id'))->get()
            ->mapWithKeys(fn ($a) => [$a->budget_line_id.'|'.$a->bulan->format('Y-m') => (float) $a->jumlah_aud]);

        return view('anggaran.aktual', ['fy' => $fy, 'lines' => $lines, 'bulan' => AnggaranService::bulanFy($fy), 'nilai' => $nilai]);
    }

    public function aktualSimpan(Request $request): RedirectResponse
    {
        $fy = TahunFiskal::aktif();
        $data = $request->validate(['aktual' => ['present', 'array']]);
        $lineSah = BudgetLine::where('fy_id', $fy->id)->pluck('id')->all();
        $bulanSah = AnggaranService::bulanFy($fy);

        DB::transaction(function () use ($data, $lineSah, $bulanSah) {
            foreach ($data['aktual'] as $line => $per) {
                if (! in_array((int) $line, $lineSah, true)) {
                    abort(422, 'Budget line tidak sah.');
                }
                foreach ($per as $b => $jumlah) {
                    if (! in_array($b, $bulanSah, true)) {
                        abort(422, 'Bulan di luar tahun fiskal.');
                    }
                    if ($jumlah === null || $jumlah === '') {
                        AktualAnggaran::where(['budget_line_id' => (int) $line, 'bulan' => $b.'-01'])->delete();

                        continue;
                    }
                    if (! is_numeric($jumlah) || (float) $jumlah < 0) {
                        abort(422, 'Jumlah harus angka nol atau lebih.');
                    }
                    AktualAnggaran::updateOrCreate(
                        ['budget_line_id' => (int) $line, 'bulan' => $b.'-01'],
                        ['jumlah_aud' => round((float) $jumlah, 2)]
                    );
                }
            }
        });

        return $this->kembali('aktual')->with('pesan', 'Aktual tersimpan.');
    }

    /** Hanya Super Admin atau spesialis yang memegang tema; tema harus dari tahun fiskal aktif. */
    private function izinkan(Request $request, Tema $tema): TahunFiskal
    {
        abort_unless($request->user()->bolehMenyusun($tema), 403);
        $fy = TahunFiskal::aktif();
        abort_unless($tema->fy_id === $fy->id, 403);

        return $fy;
    }

    private function kembali(string $bagian): RedirectResponse
    {
        return redirect()->to(route('anggaran.pengaturan').'#'.$bagian);
    }
}
