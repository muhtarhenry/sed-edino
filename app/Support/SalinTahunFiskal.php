<?php

namespace App\Support;

use App\Models\KategoriKegiatan;
use App\Models\Marker;
use App\Models\MarkerKelompok;
use App\Models\TahunFiskal;
use App\Models\Tema;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Menyalin acuan satu tahun fiskal ke tahun fiskal baru: kategori (dan batas strateginya), Outcome Area,
 * marker (dengan level dan periode), tema, dan pemetaan tema ke marker. Isian AWP (baris, sub-kegiatan) tidak disalin.
 * Program-wide (strategi, EOPO/IO, level, mitra) tidak disalin karena berlaku untuk semua tahun.
 */
class SalinTahunFiskal
{
    public function jalankan(TahunFiskal $sumber, TahunFiskal $baru): void
    {
        DB::transaction(function () use ($sumber, $baru) {
            $kategoriMap = [];
            foreach (KategoriKegiatan::where('fy_id', $sumber->id)->with('strategi:id')->get() as $k) {
                $salinan = KategoriKegiatan::create($k->only(['kode', 'label', 'nama_kegiatan', 'deskripsi', 'hasil', 'kode_hasil', 'urutan']) + ['fy_id' => $baru->id]);
                $salinan->strategi()->sync($k->strategi->pluck('id')->all());
                $kategoriMap[$k->id] = $salinan->id;
            }

            $areaMap = [];
            foreach (MarkerKelompok::where('fy_id', $sumber->id)->get() as $a) {
                $areaMap[$a->id] = MarkerKelompok::create($a->only(['kode', 'judul', 'urutan']) + ['fy_id' => $baru->id])->id;
            }

            $markerMap = [];
            foreach (Marker::whereIn('marker_kelompok_id', array_keys($areaMap))->get() as $m) {
                $markerMap[$m->id] = Marker::create([
                    'marker_kelompok_id' => $areaMap[$m->marker_kelompok_id],
                    'marker_level_id' => $m->marker_level_id,
                    'periode' => $m->periode,
                    'teks' => $m->teks,
                    'urutan' => $m->urutan,
                    'aktif' => $m->aktif,
                ])->id;
            }

            foreach (Tema::where('fy_id', $sumber->id)->get() as $t) {
                $temaBaru = Tema::create($t->only(['kode', 'label', 'frasa', 'judul_awp', 'urutan']) + ['fy_id' => $baru->id]);
                $idMarker = $t->marker()->pluck('marker.id')
                    ->map(fn ($id) => $markerMap[$id] ?? null)->filter()->values()->all();
                $temaBaru->marker()->sync($idMarker);
            }
        });
    }

    /**
     * Setelah tahun fiskal aktif berganti, spesialis ditugaskan ke tema dengan kode yang sama di tahun aktif baru.
     * Spesialis yang tidak punya padanan dilepas dari tema, dan Super Admin menugaskan ulang lewat Pengguna.
     *
     * @return list<string> nama spesialis yang perlu ditugaskan ulang
     */
    public static function tugaskanUlang(TahunFiskal $aktifBaru): array
    {
        $perlu = [];
        foreach (User::where('peran', User::SPESIALIS)->with('tema')->get() as $u) {
            if (! $u->tema || $u->tema->fy_id === $aktifBaru->id) {
                continue;
            }
            $padanan = Tema::where('fy_id', $aktifBaru->id)->where('kode', $u->tema->kode)->value('id');
            $u->forceFill(['tema_id' => $padanan])->save();
            if (! $padanan) {
                $perlu[] = $u->name;
            }
        }

        return $perlu;
    }
}
