<?php

namespace App\Http\Controllers;

use App\Anggaran\AnggaranService;
use App\Anggaran\BacaAktualXlsx;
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
            'lines' => BudgetLine::where('fy_id', $fy->id)->with('pic.tema')->urutKode()->get(),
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
            'pic_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ]);
        $data['aktif'] = $request->boolean('aktif', true);
        $data['fy_id'] = $fy->id;

        if ($line) {
            $line->update($data);
        } else {
            BudgetLine::create($data);
        }

        return $this->kembali('budget-line')->with('pesan', 'Kode budget disimpan.');
    }

    public function paguUnit(Request $request): RedirectResponse
    {
        $data = $request->validate(['pagu_unit_aud' => ['nullable', 'numeric', 'min:0']]);
        TahunFiskal::aktif()->update(['pagu_unit_aud' => $data['pagu_unit_aud'] ?: null]);

        return $this->kembali('pagu')->with('pesan', 'Pagu unit disimpan.');
    }

    /** Daftar kode budget untuk forecast: Super Admin melihat semua, spesialis hanya kode yang PIC-nya dia. */
    public function forecastIndex(Request $request): View
    {
        $fy = TahunFiskal::aktif();
        $user = $request->user();
        $lines = BudgetLine::where('fy_id', $fy->id)->with('pic.tema')->urutKode()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('pic_user_id', $user->id))
            ->get();

        return view('anggaran.forecast_index', ['fy' => $fy, 'lines' => $lines]);
    }

    /** Forecast satu kode budget: baris per sub-kegiatan di tema PIC, kolom per bulan (IDR). */
    public function forecast(Request $request, BudgetLine $line): View
    {
        $fy = $this->izinkanKode($request, $line);
        $data = $this->anggaran->forecastKode($line);

        return view('anggaran.forecast', [
            'fy' => $fy, 'line' => $line, 'subs' => $data['subs'], 'nilai' => $data['nilai'],
            'bulan' => AnggaranService::bulanFy($fy), 'kurs' => Kurs::terkini(),
        ]);
    }

    public function forecastSimpan(Request $request, BudgetLine $line): RedirectResponse
    {
        $this->izinkanKode($request, $line);
        $data = $request->validate(['nilai' => ['present', 'array']]);
        $this->anggaran->simpanForecastKode($line, $data['nilai']);

        return back()->with('pesan', 'Forecast kode budget tersimpan.');
    }

    /** Super Admin, atau PIC kode budget itu, pada tahun fiskal aktif. */
    private function izinkanKode(Request $request, BudgetLine $line): TahunFiskal
    {
        $fy = TahunFiskal::aktif();
        abort_unless($line->fy_id === $fy->id, 403);
        abort_unless($request->user()->isSuperAdmin() || $line->pic_user_id === $request->user()->id, 403);

        return $fy;
    }

    public function aktual(): View
    {
        $fy = TahunFiskal::aktif();
        $lines = BudgetLine::where('fy_id', $fy->id)->urutKode()->get();
        $nilai = AktualAnggaran::whereIn('budget_line_id', $lines->pluck('id'))->get()
            ->mapWithKeys(fn ($a) => [$a->budget_line_id.'|'.$a->bulan->format('Y-m') => (float) $a->jumlah_aud]);

        return view('anggaran.aktual', [
            'fy' => $fy, 'lines' => $lines, 'bulan' => AnggaranService::bulanFy($fy), 'nilai' => $nilai,
            'pratinjau' => session('aktual_pratinjau'),
        ]);
    }

    /** Unggah .xlsx: hanya pratinjau. Tidak ada yang disimpan sebelum Super Admin mengonfirmasi. */
    public function aktualUnggah(Request $request): RedirectResponse
    {
        $request->validate(['berkas' => ['required', 'file', 'extensions:xlsx', 'max:5120']]);
        try {
            $hasil = (new BacaAktualXlsx)->baca($request->file('berkas')->getRealPath(), TahunFiskal::aktif());
        } catch (\RuntimeException $e) {
            return $this->kembaliAktual()->with('galat', $e->getMessage());
        }
        if (! $hasil['baris']) {
            return $this->kembaliAktual()->with('galat', 'Tidak ada baris aktual yang bisa dibaca.')->with('aktual_galat', $hasil['galat']);
        }

        return $this->kembaliAktual()->with('aktual_pratinjau', $hasil)
            ->with('pesan', 'Pratinjau siap. Periksa dulu, lalu konfirmasi untuk menyimpan.');
    }

    public function aktualBatal(): RedirectResponse
    {
        session()->forget('aktual_pratinjau');

        return $this->kembaliAktual()->with('pesan', 'Pratinjau dibatalkan. Tidak ada yang disimpan.');
    }

    private function kembaliAktual(): RedirectResponse
    {
        return redirect()->route('anggaran.aktual');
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

        session()->forget('aktual_pratinjau');

        return $this->kembali('aktual')->with('pesan', 'Aktual tersimpan.');
    }

    private function kembali(string $bagian): RedirectResponse
    {
        return redirect()->to(route('anggaran.pengaturan').'#'.$bagian);
    }
}
