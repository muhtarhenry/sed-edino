<?php

namespace App\Awp;

use App\Models\AwpBaris;
use App\Models\EopoIo;
use App\Models\KategoriKegiatan;
use App\Models\Marker;
use App\Models\MarkerKelompok;
use App\Models\MarkerLevel;
use App\Models\Mitra;
use App\Models\Strategi;
use App\Models\SubKegiatan;
use App\Models\TahunFiskal;
use App\Models\Tema;
use App\Models\User;
use App\Support\MuatAcuan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika baris AWP (tema x kategori kegiatan): data untuk layar Susun, penyimpanan, dan tabel AWP SED.
 * Setiap tema selalu punya satu baris per kategori; isian di dalam baris bisa kosong.
 */
class AwpService
{
    public const MITRA_MAKS = 20;

    public const SUB_MAKS = 30;

    public const SUB_PANJANG = 255;

    public const MT = ['M', 'T'];

    /** Data acuan untuk tampilan Susun AWP (dikirim ke peramban). */
    public function acuanSusun(Collection $temaBoleh): array
    {
        return [
            'strategi' => Strategi::where('aktif', true)->orderBy('urutan')->get(['id', 'label'])->values(),
            'eopo' => EopoIo::where('aktif', true)->orderBy('urutan')->get(['id', 'kode', 'label'])->values(),
            'kategori' => KategoriKegiatan::fyAktif()->with('strategi:id')->orderBy('urutan')->get()->map(fn (KategoriKegiatan $k) => [
                'id' => $k->id, 'label' => $k->label, 'nama_kegiatan' => $k->nama_kegiatan,
                'deskripsi' => $k->deskripsi, 'hasil' => $k->hasil,
                'strategi' => $k->strategi->pluck('id')->values(),
            ])->values(),
            'mitra' => Mitra::orderBy('nama')->pluck('nama')->values(),
            'tema' => $temaBoleh->map(fn (Tema $t) => [
                'id' => $t->id, 'label' => $t->label, 'judul_awp' => $t->judul_awp, 'frasa' => $t->frasa,
                'grup' => $this->grupMarker($t->marker()->where('aktif', true)->get())
                    ->map(fn ($g) => ['judul' => $g['judul'], 'marker' => $g['marker']->map(fn ($m) => ['id' => $m->id, 'periode' => $m->periode, 'teks' => $m->teks])->values()])
                    ->values(),
            ])->values(),
        ];
    }

    /**
     * Marker dikelompokkan "Level (Area)" seperti dokumen Format AWP, terurut level lalu area.
     *
     * @param  Collection<int, Marker>  $marker
     */
    public function grupMarker(Collection $marker): Collection
    {
        if ($marker->isEmpty()) {
            return collect();
        }
        $level = MarkerLevel::orderBy('urutan')->get()->keyBy('id');
        $area = MarkerKelompok::whereIn('id', $marker->pluck('marker_kelompok_id')->unique())->get()->keyBy('id');

        return $marker->groupBy(fn ($m) => $m->marker_level_id.'|'.$m->marker_kelompok_id)
            ->map(function ($isi) use ($level, $area) {
                $m = $isi->first();
                $l = $level[$m->marker_level_id] ?? null;
                $a = $area[$m->marker_kelompok_id];

                return [
                    'urut' => ($l?->urutan ?? 99) * 1000 + $a->urutan,
                    'judul' => ($l?->label ?? '-').' ('.$a->judul.')',
                    'marker' => $isi->sortBy('urutan')->values(),
                ];
            })->sortBy('urut')->values();
    }

    /** Isian tersimpan satu tema, per kategori. */
    public function muat(Tema $tema): array
    {
        $this->pastikanBaris($tema);
        $baris = $tema->baris()->with(['strategi:id', 'eopo:id', 'marker:id', 'mitra', 'subKegiatan'])->get();

        return [
            'baris' => $baris->map(fn (AwpBaris $b) => [
                'kategori' => $b->kategori_kegiatan_id,
                'strategi' => $b->strategi->pluck('id')->values(),
                'eopo' => $b->eopo->pluck('id')->values(),
                'markers' => $b->marker->pluck('id')->values(),
                'mitra' => $b->mitra->pluck('nama')->values()->all() ?: [''],
                'sub' => $b->subKegiatan->map(fn ($s) => [
                    'id' => $s->id, 'nama' => $s->nama, 'tipe' => $s->tipe, 'status' => $s->status,
                    'rencana' => $s->bulan_rencana ? substr((string) $s->bulan_rencana, 0, 7) : null,
                    'realisasi' => $s->bulan_realisasi ? substr((string) $s->bulan_realisasi, 0, 7) : null,
                ])->values(),
                'g' => $b->g, 'd' => $b->d, 'si' => $b->si, 'cc' => $b->cc,
            ])->values(),
            'diubah_pada' => $tema->awp_diubah_pada?->toIso8601String(),
        ];
    }

    public function pastikanBaris(Tema $tema): void
    {
        MuatAcuan::pastikanBaris(TahunFiskal::findOrFail($tema->fy_id));
    }

    /**
     * Simpan isian satu tema. Baris diperbarui di tempat (id tetap); sub-kegiatan juga diperbarui di tempat menurut id.
     * Sub-kegiatan baru membawa kunci sementara "k" dari peramban dan dibalas dengan id barunya.
     * Simpanan terakhir menang bila dua orang menyusun tema yang sama.
     *
     * @param  array<int, mixed>  $masuk
     * @return array{jumlah:int, sub_baru:array<string,int>}
     */
    public function simpan(Tema $tema, array $masuk, User $oleh): array
    {
        $this->pastikanBaris($tema);
        $fy = TahunFiskal::findOrFail($tema->fy_id);
        $baris = $tema->baris()->with(['kategori.strategi:id', 'strategi:id', 'eopo:id', 'marker:id', 'mitra', 'subKegiatan'])->get()
            ->keyBy('kategori_kegiatan_id');
        $stratAktif = Strategi::where('aktif', true)->pluck('id')->all();
        $eopoAktif = EopoIo::where('aktif', true)->pluck('id')->all();
        $markerBoleh = $tema->marker()->where('aktif', true)->pluck('marker.id')->all();

        if (count($masuk) > $baris->count()) {
            throw ValidationException::withMessages(['baris' => 'Data tidak valid.']);
        }
        $bersih = [];
        foreach ($masuk as $r) {
            $kat = is_array($r) ? ($r['kategori'] ?? null) : null;
            if (! is_int($kat) || ! $baris->has($kat) || isset($bersih[$kat])) {
                throw ValidationException::withMessages(['baris' => 'Kategori kegiatan tidak valid.']);
            }
            $b = $baris[$kat];
            // Pilihan yang dinonaktifkan atau dilepas admin tetap boleh bila sudah tersimpan di baris ini.
            $stBoleh = array_merge(array_intersect($b->kategori->strategi->pluck('id')->all(), $stratAktif), $b->strategi->pluck('id')->all());
            $eoBoleh = array_merge($eopoAktif, $b->eopo->pluck('id')->all());
            $mkBoleh = array_merge($markerBoleh, $b->marker->pluck('id')->all());
            $strategi = $this->idSah($r['strategi'] ?? null, $stBoleh);
            if (count($strategi) !== count(array_unique(array_filter((array) ($r['strategi'] ?? []), 'is_int')))) {
                throw ValidationException::withMessages(['baris' => 'Strategi ini tidak tersedia untuk kategori kegiatan tersebut.']);
            }
            $mt = [];
            foreach (array_keys(AwpBaris::MT) as $f) {
                $v = $r[$f] ?? null;
                $mt[$f] = in_array($v, self::MT, true) ? $v : null;
            }
            $bersih[$kat] = [
                'strategi' => $strategi,
                'eopo' => $this->idSah($r['eopo'] ?? null, $eoBoleh),
                'marker' => $this->idSah($r['markers'] ?? null, $mkBoleh),
                'mitra' => $this->namaMitra($r['mitra'] ?? null),
                'sub' => $this->subBersih($r['sub'] ?? null, $fy),
                'mt' => $mt,
            ];
        }

        return DB::transaction(function () use ($tema, $baris, $bersih, $oleh) {
            $berubah = false;
            $subBaru = [];
            foreach ($bersih as $kat => $r) {
                $b = $baris[$kat];
                $ubah = false;
                $b->fill($r['mt']);
                if ($b->isDirty()) {
                    $ubah = true;
                }
                foreach (['strategi' => 'strategi', 'eopo' => 'eopo', 'marker' => 'marker'] as $kunci => $rel) {
                    if ($b->$rel->pluck('id')->sort()->values()->all() !== $r[$kunci]) {
                        $b->$rel()->sync($r[$kunci]);
                        $ubah = true;
                    }
                }
                $mitraId = [];
                foreach ($r['mitra'] as $i => $nama) {
                    $mitraId[Mitra::firstOrCreate(['nama' => $nama])->id] = ['urutan' => $i + 1];
                }
                $mitraLama = $b->mitra->mapWithKeys(fn ($m) => [$m->id => ['urutan' => $m->pivot->urutan]])->all();
                if ($mitraLama !== $mitraId) {
                    $b->mitra()->sync($mitraId);
                    $ubah = true;
                }
                [$subUbah, $baru] = $this->simpanSub($b, $r['sub'], $oleh);
                $subBaru += $baru;
                if ($ubah || $subUbah) {
                    $b->diubah_oleh = $oleh->id;
                    $b->updated_at = now();
                    $b->save();
                    $berubah = true;
                }
            }
            if ($berubah) {
                $tema->forceFill(['awp_diubah_pada' => now(), 'awp_diubah_oleh' => $oleh->id])->save();
            }

            return ['jumlah' => count($bersih), 'sub_baru' => $subBaru];
        });
    }

    /** @return list<int> id yang sah, unik, terurut */
    private function idSah(mixed $daftar, array $boleh): array
    {
        $ids = array_values(array_unique(array_filter(is_array($daftar) ? $daftar : [], fn ($x) => is_int($x) && in_array($x, $boleh, true))));
        sort($ids);

        return $ids;
    }

    /** @return list<string> */
    private function namaMitra(mixed $daftar): array
    {
        $hasil = [];
        foreach (array_slice(is_array($daftar) ? $daftar : [], 0, self::MITRA_MAKS) as $n) {
            $n = Mitra::rapikan((string) (is_scalar($n) ? $n : ''));
            if ($n !== '' && ! in_array(mb_strtolower($n), array_map('mb_strtolower', $hasil), true)) {
                $hasil[] = $n;
            }
        }

        return $hasil;
    }

    /**
     * Pilihan rincian sub-kegiatan untuk tahun fiskal ini: tipe, status, dan 12 bulan (nilai "Y-m").
     *
     * @return array{tipe:array<string,string>, status:array<string,string>, bulan:list<array{nilai:string, label:string}>}
     */
    public static function pilihanSub(TahunFiskal $fy): array
    {
        $bulan = [];
        $awal = $fy->mulai->copy()->startOfMonth();
        for ($i = 0; $i < 12; $i++) {
            $b = $awal->copy()->addMonths($i);
            $bulan[] = ['nilai' => $b->format('Y-m'), 'label' => $b->translatedFormat('M Y')];
        }

        return ['tipe' => SubKegiatan::TIPE, 'status' => SubKegiatan::STATUS, 'bulan' => $bulan];
    }

    /**
     * @return list<array{id:?int, k:?string, nama:string, tipe:?string, status:?string, rencana:?string, realisasi:?string}>
     */
    private function subBersih(mixed $daftar, TahunFiskal $fy): array
    {
        $bulanSah = array_column(self::pilihanSub($fy)['bulan'], 'nilai');
        $bulan = fn ($v) => is_string($v) && in_array($v, $bulanSah, true) ? $v.'-01' : null;

        $hasil = [];
        foreach (array_slice(is_array($daftar) ? $daftar : [], 0, self::SUB_MAKS) as $s) {
            if (! is_array($s)) {
                continue;
            }
            $tipe = is_string($s['tipe'] ?? null) ? $s['tipe'] : null;
            $status = is_string($s['status'] ?? null) ? $s['status'] : null;
            $hasil[] = [
                'id' => is_int($s['id'] ?? null) ? $s['id'] : null,
                'k' => is_string($s['k'] ?? null) ? mb_substr($s['k'], 0, 40) : null,
                'nama' => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) (is_scalar($s['nama'] ?? null) ? $s['nama'] : ''))), 0, self::SUB_PANJANG),
                'tipe' => array_key_exists($tipe, SubKegiatan::TIPE) ? $tipe : null,
                'status' => array_key_exists($status, SubKegiatan::STATUS) ? $status : null,
                'rencana' => $bulan($s['rencana'] ?? null),
                'realisasi' => $bulan($s['realisasi'] ?? null),
            ];
        }

        return $hasil;
    }

    /** @return array{tipe:?string, status:?string, bulan_rencana:?string, bulan_realisasi:?string} */
    private function rincianSub(array $s): array
    {
        return [
            'tipe' => $s['tipe'], 'status' => $s['status'],
            'bulan_rencana' => $s['rencana'], 'bulan_realisasi' => $s['realisasi'],
        ];
    }

    /**
     * Sub-kegiatan satu baris: yang ber-id diperbarui di tempat, yang baru dibuat (nama kosong tetap disimpan agar
     * tidak hilang saat sedang diketik), yang tidak dikirim lagi dihapus.
     *
     * @return array{0:bool, 1:array<string,int>}
     */
    private function simpanSub(AwpBaris $b, array $daftar, User $oleh): array
    {
        $lama = $b->subKegiatan->keyBy('id');
        $dipakai = [];
        $baru = [];
        $ubah = false;
        foreach ($daftar as $i => $s) {
            $sub = $s['id'] !== null ? $lama->get($s['id']) : null;
            if ($sub) {
                $sub->fill(['nama' => $s['nama'], 'urutan' => $i + 1] + $this->rincianSub($s));
                if ($sub->isDirty()) {
                    $sub->diubah_oleh = $oleh->id;
                    $sub->save();
                    $ubah = true;
                }
                $dipakai[] = $sub->id;

                continue;
            }
            $sub = SubKegiatan::create(['awp_baris_id' => $b->id, 'nama' => $s['nama'], 'urutan' => $i + 1, 'diubah_oleh' => $oleh->id] + $this->rincianSub($s));
            $dipakai[] = $sub->id;
            if ($s['k'] !== null) {
                $baru[$s['k']] = $sub->id;
            }
            $ubah = true;
        }
        $hapus = $lama->keys()->diff($dipakai);
        if ($hapus->isNotEmpty()) {
            SubKegiatan::whereIn('id', $hapus)->delete();
            $ubah = true;
        }

        return [$ubah, $baru];
    }

    /**
     * Tabel AWP SED: keempat tema berurutan, tiga baris per tema, hanya pilihan yang dipilih.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function tabelSed(): Collection
    {
        $fy = TahunFiskal::aktif();
        MuatAcuan::pastikanBaris($fy);
        $kategori = KategoriKegiatan::fyAktif()->orderBy('urutan')->get();
        $tema = Tema::fyAktif()->with([
            'spesialis', 'pengubahAwp', 'baris.strategi', 'baris.eopo', 'baris.marker', 'baris.mitra', 'baris.subKegiatan',
        ])->orderBy('urutan')->get();

        return $tema->map(function (Tema $t) use ($kategori) {
            $baris = $kategori->values()->map(function (KategoriKegiatan $k, $i) use ($t) {
                $b = $t->baris->firstWhere('kategori_kegiatan_id', $k->id);

                return [
                    'no' => $i + 1,
                    'kategori' => $k->label,
                    'nama' => $t->isi($k->nama_kegiatan),
                    'deskripsi' => $t->isi($k->deskripsi),
                    'hasil' => $t->isi($k->hasil),
                    'strategi' => $b->strategi->sortBy('urutan')->pluck('label')->values()->all(),
                    'sub' => $b->subKegiatan->pluck('nama')->filter(fn ($n) => $n !== '')->values()->all(),
                    'eopo' => $b->eopo->sortBy('urutan')->map(fn ($e) => $e->teks())->values()->all(),
                    'grup' => $this->grupMarker($b->marker),
                    'mitra' => $b->mitra->pluck('nama')->all(),
                    'g' => $b->g, 'd' => $b->d, 'si' => $b->si, 'cc' => $b->cc,
                ];
            });

            return [
                'tema' => $t,
                'pic' => $t->spesialis->pluck('name')->all(),
                'baris' => $baris,
                'belum' => $baris->filter(fn ($b) => ! $b['strategi'])->count(),
            ];
        });
    }

    /**
     * Bentuk teks biasa dari tabelSed() untuk disimpan sebagai snapshot dan dibandingkan.
     *
     * @param  Collection<int, array<string, mixed>>  $tabel
     * @return list<array<string, mixed>>
     */
    public function ringkas(Collection $tabel): array
    {
        return $tabel->map(fn (array $t) => [
            'label' => $t['tema']->label,
            'judul_awp' => $t['tema']->judul_awp,
            'pic' => $t['pic'],
            'diubah_pada' => $t['tema']->awp_diubah_pada?->toIso8601String(),
            'diubah_oleh' => $t['tema']->pengubahAwp?->name,
            'belum' => $t['belum'],
            'baris' => $t['baris']->map(fn (array $r) => [
                'no' => $r['no'],
                'kategori' => $r['kategori'],
                'nama' => $r['nama'],
                'deskripsi' => $r['deskripsi'],
                'hasil' => $r['hasil'],
                'strategi' => $r['strategi'],
                'sub' => $r['sub'],
                'eopo' => $r['eopo'],
                'grup' => $r['grup']->map(fn ($g) => [
                    'judul' => $g['judul'],
                    'marker' => $g['marker']->map(fn ($m) => ['periode' => $m->periode, 'teks' => $m->teks])->values()->all(),
                ])->values()->all(),
                'mitra' => $r['mitra'],
                'g' => $r['g'], 'd' => $r['d'], 'si' => $r['si'], 'cc' => $r['cc'],
            ])->values()->all(),
        ])->values()->all();
    }

    /** Kolom yang dibandingkan dan label tampilannya. */
    public const KOLOM_BANDING = [
        'nama' => 'Activity Name', 'deskripsi' => 'Activity Description', 'hasil' => 'Hasil yang diharapkan',
        'strategi' => 'Strategi', 'sub' => 'Daftar Sub-Kegiatan', 'eopo' => 'EOPO & IO', 'grup' => 'Progress Markers',
        'mitra' => 'External Partners', 'g' => 'G', 'd' => 'D', 'si' => 'SI', 'cc' => 'CC',
    ];

    /**
     * Perbedaan antara dua hasil ringkas(): per tema dan kategori, kolom mana yang berubah (lama -> baru).
     *
     * @param  list<array<string, mixed>>  $lama
     * @param  list<array<string, mixed>>  $baru
     * @return list<array{tema:string, baris:list<array{no:int, kategori:string, beda:list<array{kolom:string, lama:string, baru:string}>}>}>
     */
    public function bandingkan(array $lama, array $baru): array
    {
        $hasil = [];
        foreach ($baru as $i => $tb) {
            $ta = $lama[$i] ?? ['baris' => []];
            $barisBeda = [];
            foreach ($tb['baris'] as $j => $rb) {
                $ra = $ta['baris'][$j] ?? null;
                $beda = [];
                foreach (self::KOLOM_BANDING as $kunci => $label) {
                    $va = $this->teksKolom($ra[$kunci] ?? null, $kunci);
                    $vb = $this->teksKolom($rb[$kunci], $kunci);
                    if ($va !== $vb) {
                        $beda[] = ['kolom' => $label, 'lama' => $va, 'baru' => $vb];
                    }
                }
                if ($beda) {
                    $barisBeda[] = ['no' => $rb['no'], 'kategori' => $rb['kategori'], 'beda' => $beda];
                }
            }
            if ($barisBeda) {
                $hasil[] = ['tema' => $tb['label'], 'baris' => $barisBeda];
            }
        }

        return $hasil;
    }

    private function teksKolom(mixed $nilai, string $kunci): string
    {
        return match ($kunci) {
            'grup' => collect($nilai ?? [])->map(fn ($g) => $g['judul'].': '.collect($g['marker'])
                ->map(fn ($m) => ($m['periode'] ? $m['periode'].': ' : '').$m['teks'])->implode(' | '))->implode(' || ') ?: '-',
            'g', 'd', 'si', 'cc' => $nilai ? 'M/T: '.$nilai : '-',
            default => is_array($nilai) ? (implode('; ', $nilai) ?: '-') : ((string) $nilai ?: '-'),
        };
    }

    /** Label marker untuk CSV: "Periode: teks". */
    public static function teksMarker(Marker $m): string
    {
        return ($m->periode ? $m->periode.': ' : '').$m->teks;
    }
}
