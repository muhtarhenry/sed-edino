<?php

namespace App\Http\Controllers;

use App\Models\AwpBaris;
use App\Models\EopoIo;
use App\Models\KategoriKegiatan;
use App\Models\Marker;
use App\Models\MarkerKelompok;
use App\Models\MarkerLevel;
use App\Models\Mitra;
use App\Models\Strategi;
use App\Models\TahunFiskal;
use App\Models\Tema;
use App\Support\SalinTahunFiskal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Data acuan yang diedit Super Admin, dipilah:
 * - acuan program (tetap berlaku): strategi, EOPO dan IO, daftar mitra, level marker;
 * - acuan tahun fiskal aktif: kategori kegiatan (teks dan batas strategi), tema, Outcome Area dan marker, pemetaan tema ke marker.
 * Yang sudah dipakai baris AWP tidak bisa dinonaktifkan atau dilepas, supaya isian spesialis tidak hilang diam-diam.
 */
class AcuanController extends Controller
{
    public function index(Request $request): View
    {
        $fy = TahunFiskal::aktif();
        $tema = Tema::fyAktif()->orderBy('urutan')->get();
        $temaPeta = $tema->firstWhere('id', (int) $request->query('tema')) ?? $tema->first();

        return view('acuan', [
            'fy' => $fy,
            'daftarFy' => TahunFiskal::withCount('tema as tema_count')->orderBy('mulai')->get(),
            'strategi' => Strategi::orderBy('urutan')->get(),
            'strategiDipakai' => DB::table('awp_baris_strategi')->distinct()->pluck('strategi_id')->flip(),
            'eopo' => EopoIo::orderBy('urutan')->get(),
            'eopoDipakai' => DB::table('awp_baris_eopo')->distinct()->pluck('eopo_io_id')->flip(),
            'mitra' => Mitra::orderBy('nama')->get(),
            'mitraDipakai' => DB::table('awp_baris_mitra')->select('mitra_id', DB::raw('count(*) as n'))->groupBy('mitra_id')->pluck('n', 'mitra_id'),
            'level' => MarkerLevel::orderBy('urutan')->get(),
            'kategori' => KategoriKegiatan::fyAktif()->with('strategi:id')->orderBy('urutan')->get(),
            'tema' => $tema,
            'temaPeta' => $temaPeta,
            'terpeta' => $temaPeta ? $temaPeta->marker()->pluck('marker.id')->flip() : collect(),
            'dipakaiTema' => $temaPeta ? $this->markerDipakaiTema($temaPeta)->flip() : collect(),
            'kelompok' => MarkerKelompok::fyAktif()->with('marker')->orderBy('urutan')->get(),
            'markerDipakai' => DB::table('awp_baris_marker')->distinct()->pluck('marker_id')->flip(),
        ]);
    }

    /* ---------- tahun fiskal ---------- */

    public function fyBaru(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:10', 'unique:tahun_fiskal,kode'],
            'mulai' => ['required', 'date'],
            'selesai' => ['required', 'date', 'after:mulai'],
            'salin_dari' => ['nullable', 'integer', 'exists:tahun_fiskal,id'],
        ]);
        $fy = DB::transaction(function () use ($data) {
            $fy = TahunFiskal::create(['kode' => $data['kode'], 'mulai' => $data['mulai'], 'selesai' => $data['selesai'], 'aktif' => false]);
            if (! empty($data['salin_dari'])) {
                (new SalinTahunFiskal)->jalankan(TahunFiskal::findOrFail($data['salin_dari']), $fy);
            }

            return $fy;
        });

        return $this->kembali('fy')->with('pesan', "Tahun fiskal {$fy->kode} dibuat".(! empty($data['salin_dari']) ? ' dengan acuan salinan.' : '. Belum ada tema; salin acuan dari tahun sebelumnya atau isi dulu.'));
    }

    public function fyAktifkan(TahunFiskal $fy): RedirectResponse
    {
        if ($fy->aktif) {
            return $this->kembali('fy')->with('pesan', "{$fy->kode} sudah aktif.");
        }
        if (! Tema::where('fy_id', $fy->id)->exists()) {
            return $this->kembali('fy')->with('galat', "{$fy->kode} belum punya tema. Salin acuan dari tahun sebelumnya dulu.");
        }
        $perlu = DB::transaction(function () use ($fy) {
            TahunFiskal::where('aktif', true)->update(['aktif' => false]);
            $fy->update(['aktif' => true]);
            TahunFiskal::lupakan();

            return SalinTahunFiskal::tugaskanUlang($fy);
        });
        $pesan = "{$fy->kode} sekarang aktif. Spesialis dihubungkan ke tema dengan kode yang sama.";
        if ($perlu) {
            $pesan .= ' Perlu ditugaskan ulang di Pengguna: '.implode(', ', $perlu).'.';
        }

        return $this->kembali('fy')->with('pesan', $pesan);
    }

    /* ---------- acuan program ---------- */

    public function strategi(Request $request, Strategi $strategi): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'urutan' => ['required', 'integer', 'min:1', 'max:99'],
        ]);
        $data['aktif'] = $request->boolean('aktif');
        if (! $data['aktif'] && DB::table('awp_baris_strategi')->where('strategi_id', $strategi->id)->exists()) {
            return $this->kembali('strategi')->with('galat', "Strategi {$strategi->label} masih dipakai baris AWP, jadi tidak bisa dinonaktifkan. Lepas dulu dari baris AWP.");
        }
        $strategi->update($data);

        return $this->kembali('strategi')->with('pesan', 'Strategi disimpan.');
    }

    public function strategiBaru(Request $request): RedirectResponse
    {
        $data = $request->validate(['label' => ['required', 'string', 'max:100'], 'keterangan' => ['nullable', 'string', 'max:255']]);
        Strategi::create($data + [
            'kode' => $this->kodeUnik(Strategi::query(), $data['label']),
            'urutan' => (int) Strategi::max('urutan') + 1,
            'aktif' => true,
        ]);

        return $this->kembali('strategi')->with('pesan', 'Strategi ditambahkan.');
    }

    public function eopo(Request $request, EopoIo $eopo): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('eopo_io', 'kode')->ignore($eopo->id)],
            'label' => ['required', 'string', 'max:150'],
            'urutan' => ['required', 'integer', 'min:1', 'max:99'],
        ]);
        $data['aktif'] = $request->boolean('aktif');
        if (! $data['aktif'] && DB::table('awp_baris_eopo')->where('eopo_io_id', $eopo->id)->exists()) {
            return $this->kembali('eopo')->with('galat', "{$eopo->kode} masih dicentang di baris AWP, jadi tidak bisa dinonaktifkan.");
        }
        $eopo->update($data);

        return $this->kembali('eopo')->with('pesan', "{$eopo->kode} disimpan.");
    }

    public function eopoBaru(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('eopo_io', 'kode')],
            'label' => ['required', 'string', 'max:150'],
        ]);
        EopoIo::create($data + ['urutan' => (int) EopoIo::max('urutan') + 1, 'aktif' => true]);

        return $this->kembali('eopo')->with('pesan', "{$data['kode']} ditambahkan.");
    }

    public function mitra(Request $request, Mitra $mitra): RedirectResponse
    {
        $request->merge(['nama' => Mitra::rapikan((string) $request->input('nama'))]);
        $data = $request->validate(
            ['nama' => ['required', 'string', 'max:'.Mitra::PANJANG, Rule::unique('mitra', 'nama')->ignore($mitra->id)]],
            ['nama.unique' => 'Nama mitra ini sudah ada di daftar.']
        );
        $mitra->update($data);

        return $this->kembali('mitra')->with('pesan', "Mitra {$mitra->nama} disimpan. Nama baru tampil di semua baris yang memakainya.");
    }

    public function mitraBaru(Request $request): RedirectResponse
    {
        $request->merge(['nama' => Mitra::rapikan((string) $request->input('nama'))]);
        $data = $request->validate(
            ['nama' => ['required', 'string', 'max:'.Mitra::PANJANG, Rule::unique('mitra', 'nama')]],
            ['nama.unique' => 'Nama mitra ini sudah ada di daftar.']
        );
        Mitra::create($data);

        return $this->kembali('mitra')->with('pesan', "Mitra {$data['nama']} ditambahkan.");
    }

    public function mitraHapus(Mitra $mitra): RedirectResponse
    {
        if (DB::table('awp_baris_mitra')->where('mitra_id', $mitra->id)->exists()) {
            return $this->kembali('mitra')->with('galat', "Mitra {$mitra->nama} masih dipakai baris AWP, jadi tidak bisa dihapus.");
        }
        $mitra->delete();

        return $this->kembali('mitra')->with('pesan', "Mitra {$mitra->nama} dihapus dari daftar.");
    }

    public function level(Request $request, MarkerLevel $level): RedirectResponse
    {
        $level->update($request->validate([
            'label' => ['required', 'string', 'max:100'],
            'urutan' => ['required', 'integer', 'min:1', 'max:99'],
        ]));

        return $this->kembali('level')->with('pesan', 'Level disimpan.');
    }

    /* ---------- acuan tahun fiskal aktif ---------- */

    public function kategori(Request $request, KategoriKegiatan $kategori): RedirectResponse
    {
        $this->fyAktif($kategori->fy_id);
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'nama_kegiatan' => ['required', 'string', 'max:1000'],
            'deskripsi' => ['required', 'string', 'max:2000'],
            'hasil' => ['required', 'string', 'max:2000'],
            'strategi' => ['array'],
            'strategi.*' => ['integer', Rule::exists('strategi', 'id')],
        ]);
        $pilih = array_values(array_unique(array_map('intval', $data['strategi'] ?? [])));
        if (! $pilih) {
            return $this->kembali('kategori')->with('galat', "Kategori {$kategori->label} harus punya minimal satu strategi.");
        }
        $dipakai = DB::table('awp_baris_strategi')->join('awp_baris', 'awp_baris.id', '=', 'awp_baris_strategi.awp_baris_id')
            ->where('awp_baris.kategori_kegiatan_id', $kategori->id)->distinct()->pluck('awp_baris_strategi.strategi_id');
        $terlepas = $dipakai->diff($pilih);
        if ($terlepas->isNotEmpty()) {
            $nama = Strategi::whereIn('id', $terlepas)->pluck('label')->implode(', ');

            return $this->kembali('kategori')->with('galat', "Strategi {$nama} masih dipilih di baris {$kategori->label}, jadi tidak bisa dilepas dari kategori ini. Perubahan tidak disimpan.");
        }
        $kategori->update(collect($data)->except('strategi')->all());
        $kategori->strategi()->sync($pilih);

        return $this->kembali('kategori')->with('pesan', "Kategori {$kategori->label} disimpan.");
    }

    public function tema(Request $request, Tema $tema): RedirectResponse
    {
        $this->fyAktif($tema->fy_id);
        $tema->update($request->validate([
            'label' => ['required', 'string', 'max:150'],
            'frasa' => ['required', 'string', 'max:150'],
            'judul_awp' => ['required', 'string', 'max:100'],
        ]));

        return $this->kembali('tema')->with('pesan', "Tema {$tema->label} disimpan.");
    }

    /** Pemetaan: marker mana yang menjadi pilihan spesialis tema ini. */
    public function pemetaan(Request $request, Tema $tema): RedirectResponse
    {
        $this->fyAktif($tema->fy_id);
        $data = $request->validate(['marker' => ['array'], 'marker.*' => ['integer']]);
        $sah = Marker::whereHas('kelompok', fn ($q) => $q->where('fy_id', $tema->fy_id))->pluck('id')->all();
        $pilih = array_values(array_intersect(array_map('intval', $data['marker'] ?? []), $sah));

        $terlepas = $this->markerDipakaiTema($tema)->diff($pilih);
        if ($terlepas->isNotEmpty()) {
            return redirect()->to(route('acuan', ['tema' => $tema->id]).'#pemetaan')
                ->with('galat', $terlepas->count()." marker masih dicentang di baris AWP tema {$tema->label}, jadi tidak bisa dilepas dari pemetaan. Pemetaan tidak diubah.");
        }
        $tema->marker()->sync($pilih);

        return redirect()->to(route('acuan', ['tema' => $tema->id]).'#pemetaan')
            ->with('pesan', 'Pemetaan tema '.$tema->label.' disimpan: '.count($pilih).' marker.');
    }

    public function kelompok(Request $request, MarkerKelompok $kelompok): RedirectResponse
    {
        $this->fyAktif($kelompok->fy_id);
        $kelompok->update($request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'urutan' => ['required', 'integer', 'min:1', 'max:99'],
        ]));

        return $this->kembali('marker')->with('pesan', 'Outcome Area disimpan.');
    }

    public function kelompokBaru(Request $request): RedirectResponse
    {
        $data = $request->validate(['judul' => ['required', 'string', 'max:150']]);
        $fy = TahunFiskal::aktif();
        MarkerKelompok::create($data + [
            'fy_id' => $fy->id,
            'kode' => $this->kodeUnik(MarkerKelompok::where('fy_id', $fy->id), $data['judul']),
            'urutan' => (int) MarkerKelompok::where('fy_id', $fy->id)->max('urutan') + 1,
        ]);

        return $this->kembali('marker')->with('pesan', 'Outcome Area ditambahkan.');
    }

    public function marker(Request $request, Marker $marker): RedirectResponse
    {
        $this->fyAktif($marker->kelompok->fy_id);
        $data = $this->validasiMarker($request) + $request->validate(['urutan' => ['required', 'integer', 'min:1', 'max:99']]);
        $data['aktif'] = $request->boolean('aktif');
        if (! $data['aktif'] && DB::table('awp_baris_marker')->where('marker_id', $marker->id)->exists()) {
            return $this->kembali('marker')->with('galat', 'Marker ini masih dicentang di baris AWP, jadi tidak bisa dinonaktifkan.');
        }
        $marker->update($data);

        return $this->kembali('marker')->with('pesan', 'Marker disimpan.');
    }

    public function markerBaru(Request $request, MarkerKelompok $kelompok): RedirectResponse
    {
        $this->fyAktif($kelompok->fy_id);
        $kelompok->marker()->create($this->validasiMarker($request) + ['urutan' => (int) $kelompok->marker()->max('urutan') + 1, 'aktif' => true]);

        return $this->kembali('marker')->with('pesan', 'Marker ditambahkan. Centang di Pemetaan tema agar muncul sebagai pilihan spesialis.');
    }

    /** @return array<string, mixed> */
    private function validasiMarker(Request $request): array
    {
        $data = $request->validate([
            'marker_level_id' => ['required', 'integer', Rule::exists('marker_level', 'id')],
            'periode' => ['nullable', 'string', 'max:30'],
            'teks' => ['required', 'string', 'max:2000'],
        ], ['marker_level_id.required' => 'Pilih level marker.']);
        $data['periode'] = filled($data['periode'] ?? null) ? trim($data['periode']) : null;

        return $data;
    }

    /** Marker yang sudah dicentang di baris AWP tema ini. */
    private function markerDipakaiTema(Tema $tema)
    {
        return DB::table('awp_baris_marker')->join('awp_baris', 'awp_baris.id', '=', 'awp_baris_marker.awp_baris_id')
            ->where('awp_baris.tema_id', $tema->id)->distinct()->pluck('awp_baris_marker.marker_id');
    }

    private function fyAktif(?int $fyId): void
    {
        abort_unless($fyId === TahunFiskal::aktif()->id, 403, 'Hanya acuan tahun fiskal aktif yang bisa diubah.');
    }

    private function kembali(string $bagian): RedirectResponse
    {
        return redirect()->to(route('acuan').'#'.$bagian);
    }

    private function kodeUnik($query, string $dasar): string
    {
        $kode = Str::limit(Str::slug($dasar, '_'), 24, '') ?: 'baru';
        $calon = $kode;
        for ($i = 2; (clone $query)->where('kode', $calon)->exists(); $i++) {
            $calon = $kode.'_'.$i;
        }

        return $calon;
    }
}
