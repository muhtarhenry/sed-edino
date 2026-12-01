<?php

namespace App\Support;

use App\Models\AwpBaris;
use App\Models\EopoIo;
use App\Models\KategoriKegiatan;
use App\Models\Marker;
use App\Models\MarkerKelompok;
use App\Models\MarkerLevel;
use App\Models\Strategi;
use App\Models\TahunFiskal;
use App\Models\Tema;
use Illuminate\Support\Facades\DB;

/**
 * Memuat data acuan dari database/data/acuan.json. Dipakai seeder dan migrasi.
 * Hanya menambah yang belum ada; suntingan Super Admin tidak ditimpa.
 * Marker dicocokkan menurut teksnya di dalam satu tahun fiskal, sehingga marker lama tetap memakai id yang sama.
 */
class MuatAcuan
{
    public static function teks(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    public function jalankan(): void
    {
        $data = json_decode(file_get_contents(database_path('data/acuan.json')), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data) {
            foreach ($data['program']['strategi'] as $s) {
                Strategi::firstOrCreate(['kode' => $s['kode']], $s);
            }
            foreach ($data['program']['level'] as $l) {
                MarkerLevel::firstOrCreate(['kode' => $l['kode']], $l);
            }
            foreach ($data['program']['eopo_io'] as $e) {
                EopoIo::firstOrCreate(['kode' => $e['kode']], $e);
            }
            foreach ($data['program']['tahun_fiskal'] as $f) {
                TahunFiskal::firstOrCreate(['kode' => $f['kode']], $f);
            }
            if (! TahunFiskal::where('aktif', true)->exists()) {
                TahunFiskal::orderByDesc('mulai')->first()?->update(['aktif' => true]);
            }
            $level = MarkerLevel::pluck('id', 'kode');

            foreach ($data['fy'] as $kodeFy => $isi) {
                $fy = TahunFiskal::where('kode', $kodeFy)->firstOrFail();
                $strategi = Strategi::pluck('id', 'kode');
                foreach ($isi['kategori'] as $k) {
                    $kategori = KategoriKegiatan::firstOrCreate(['fy_id' => $fy->id, 'kode' => $k['kode']], collect($k)->except('strategi')->all());
                    if (! $kategori->strategi()->exists()) {   // batas strategi yang sudah diatur tidak disentuh
                        $kategori->strategi()->sync($strategi->only($k['strategi'])->values());
                    }
                }
                $this->muatArea($fy, $isi['area'], $level->all());
                $this->muatTema($fy, $isi['tema'], $level->all());
                // Area lama yang sudah kosong dan tidak ada di berkas (kelompok sebelum Outcome Area) dibuang.
                MarkerKelompok::where('fy_id', $fy->id)->whereNotIn('kode', array_column($isi['area'], 'kode'))
                    ->whereDoesntHave('marker')->delete();
                self::pastikanBaris($fy);
            }
        });
    }

    /** Setiap tema wajib punya satu baris untuk tiap kategori kegiatan tahun fiskalnya. */
    public static function pastikanBaris(TahunFiskal $fy): void
    {
        $kategori = KategoriKegiatan::where('fy_id', $fy->id)->pluck('id');
        foreach (Tema::where('fy_id', $fy->id)->pluck('id') as $tema) {
            foreach ($kategori as $k) {
                AwpBaris::firstOrCreate(['tema_id' => $tema, 'kategori_kegiatan_id' => $k]);
            }
        }
    }

    /** @param array<string, int> $level */
    private function muatArea(TahunFiskal $fy, array $daftar, array $level): void
    {
        $semua = Marker::whereHas('kelompok', fn ($q) => $q->where('fy_id', $fy->id))->with('kelompok')->get()
            ->keyBy(fn ($m) => self::teks($m->teks));
        $kodeBerkas = array_column($daftar, 'kode');

        foreach ($daftar as $a) {
            $area = MarkerKelompok::firstOrCreate(['fy_id' => $fy->id, 'kode' => $a['kode']], ['judul' => $a['judul'], 'urutan' => $a['urutan']]);
            foreach ($a['marker'] as $i => $m) {
                $ada = $semua->get(self::teks($m['teks']));
                $nilai = ['marker_kelompok_id' => $area->id, 'marker_level_id' => $level[$m['level']], 'periode' => $m['periode'], 'urutan' => $i + 1];
                if (! $ada) {
                    Marker::create($nilai + ['teks' => $m['teks'], 'aktif' => true]);
                } elseif (! in_array($ada->kelompok->kode, $kodeBerkas, true)) {
                    $ada->update($nilai); // marker dari kelompok lama dipindah ke area dan levelnya
                }
            }
        }
    }

    /** @param array<string, int> $level */
    private function muatTema(TahunFiskal $fy, array $daftar, array $level): void
    {
        foreach ($daftar as $t) {
            $tema = Tema::firstOrCreate(['fy_id' => $fy->id, 'kode' => $t['kode']], [
                'label' => $t['label'], 'frasa' => $t['frasa'], 'judul_awp' => $t['judul_awp'], 'urutan' => $t['urutan'],
            ]);
            if (! $tema->judul_awp) {
                $tema->update(['judul_awp' => $t['judul_awp']]);
            }
            if ($tema->marker()->exists()) {
                continue; // pemetaan sudah diatur, tidak disentuh
            }
            $ids = collect($t['marker_awal'])->flatMap(function ($sel) use ($fy, $level) {
                [$area, $lvl] = explode('|', $sel);

                return Marker::where('marker_level_id', $level[$lvl])
                    ->whereHas('kelompok', fn ($q) => $q->where('fy_id', $fy->id)->where('kode', $area))->pluck('id');
            });
            $tema->marker()->sync($ids->unique()->values());
        }
    }
}
