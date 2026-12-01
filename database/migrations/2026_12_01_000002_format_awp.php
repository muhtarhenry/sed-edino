<?php

use App\Support\MuatAcuan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keputusan 1 Des 2026 (dokumen "Format AWP"):
 * - baris AWP = tema x kategori kegiatan (Pengembangan, Implementasi, Dokumentasi Bukti), tiga baris per tema;
 * - strategi, EOPO/IO, marker, mitra, dan M/T (G/D/SI/CC) menjadi isian di dalam baris;
 * - strategi dibatasi per kategori; daftar mitra dan EOPO/IO menjadi acuan;
 * - "sub-kegiatan" kini isian singkat PIC di bawah baris (tabel lama sub_kegiatan menjadi kategori_kegiatan).
 * Baris lama pada pasangan tema x kategori yang sama digabung ke baris ber-id terkecil.
 */
return new class extends Migration
{
    /** kode sub-kegiatan lama => kode kategori baru */
    private const PETA = ['ecosystem' => 'pengembangan', 'practice' => 'implementasi', 'system_policy' => 'dokumentasi_bukti'];

    public function up(): void
    {
        $data = json_decode(file_get_contents(database_path('data/acuan.json')), true, 512, JSON_THROW_ON_ERROR);
        $adaData = DB::table('tema')->exists();

        /* ---------- acuan: kategori kegiatan, strategi per kategori, EOPO/IO, mitra ---------- */
        Schema::rename('sub_kegiatan', 'kategori_kegiatan');
        Schema::table('kategori_kegiatan', function (Blueprint $table) {
            $table->renameColumn('rumusan', 'deskripsi');
            $table->renameColumn('hasil_unit', 'hasil');
        });
        Schema::table('kategori_kegiatan', function (Blueprint $table) {
            $table->string('label', 100)->nullable()->after('kode');
            $table->text('nama_kegiatan')->nullable()->after('label');
        });

        Schema::create('kategori_strategi', function (Blueprint $table) {
            $table->foreignId('kategori_kegiatan_id')->constrained('kategori_kegiatan')->cascadeOnDelete();
            $table->foreignId('strategi_id')->constrained('strategi')->cascadeOnDelete();
            $table->primary(['kategori_kegiatan_id', 'strategi_id']);
        });

        Schema::create('eopo_io', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();      // EOPO1, IO1
            $table->string('label', 150);              // Policy, Curriculum & Assessment
            $table->unsignedTinyInteger('urutan');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('mitra', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120)->unique();     // berlaku lintas tahun fiskal
            $table->timestamps();
        });

        Schema::table('tema', function (Blueprint $table) {
            $table->string('judul_awp', 100)->nullable()->after('frasa');
        });

        /* ---------- baris AWP ---------- */
        Schema::table('awp_baris', function (Blueprint $table) {
            $table->foreignId('kategori_kegiatan_id')->nullable()->after('tema_id')->constrained('kategori_kegiatan');
            foreach (['g', 'd', 'si', 'cc'] as $f) {
                $table->char('mt_'.$f, 1)->nullable();  // M = Mainstreaming, T = Targeting
            }
        });
        DB::table('awp_baris')->update(['kategori_kegiatan_id' => DB::raw('sub_kegiatan_id')]);

        Schema::create('awp_baris_strategi', function (Blueprint $table) {
            $table->foreignId('awp_baris_id')->constrained('awp_baris')->cascadeOnDelete();
            $table->foreignId('strategi_id')->constrained('strategi');
            $table->primary(['awp_baris_id', 'strategi_id']);
        });
        Schema::create('awp_baris_eopo', function (Blueprint $table) {
            $table->foreignId('awp_baris_id')->constrained('awp_baris')->cascadeOnDelete();
            $table->foreignId('eopo_io_id')->constrained('eopo_io');
            $table->primary(['awp_baris_id', 'eopo_io_id']);
        });
        Schema::create('awp_baris_mitra', function (Blueprint $table) {
            $table->foreignId('awp_baris_id')->constrained('awp_baris')->cascadeOnDelete();
            $table->foreignId('mitra_id')->constrained('mitra');
            $table->unsignedTinyInteger('urutan');
            $table->primary(['awp_baris_id', 'mitra_id']);
        });
        Schema::create('sub_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('awp_baris_id')->constrained('awp_baris')->cascadeOnDelete();
            $table->string('nama', 255);
            $table->unsignedSmallInteger('urutan');
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $this->gabungBaris();

        Schema::table('awp_baris', function (Blueprint $table) {
            $table->dropForeign(['sub_kegiatan_id']);
            $table->dropForeign(['strategi_id']);
        });
        Schema::table('awp_baris', function (Blueprint $table) {
            $table->unique(['tema_id', 'kategori_kegiatan_id']);
        });
        Schema::table('awp_baris', function (Blueprint $table) {
            $table->dropUnique(['tema_id', 'sub_kegiatan_id', 'strategi_id']);
        });
        Schema::table('awp_baris', function (Blueprint $table) {
            $table->dropColumn(['sub_kegiatan_id', 'strategi_id', 'mitra', 'g', 'd', 'si', 'c']);
        });
        Schema::table('awp_baris', function (Blueprint $table) {
            foreach (['g', 'd', 'si', 'cc'] as $f) {
                $table->renameColumn('mt_'.$f, $f);
            }
            $table->foreignId('kategori_kegiatan_id')->nullable(false)->change();
        });

        /* ---------- isi acuan baru pada database yang sudah berisi ---------- */
        if ($adaData) {
            $this->perbaruiAcuan($data);
        }
        Schema::table('kategori_kegiatan', function (Blueprint $table) {
            $table->dropColumn('area');
        });
        Schema::table('tema', function (Blueprint $table) {
            $table->dropColumn('nama_kegiatan');
        });
        if ($adaData) {
            (new MuatAcuan)->jalankan();   // EOPO/IO, strategi per kategori, judul AWP, baris tiap tema
        }
    }

    /** Gabungkan baris lama per tema x kategori: strategi, marker, dan mitra disatukan; centang G/D/SI/C menjadi M. */
    private function gabungBaris(): void
    {
        $sekarang = now();
        $kelompok = DB::table('awp_baris')->orderBy('id')->get()->groupBy(fn ($b) => $b->tema_id.'|'.$b->kategori_kegiatan_id);
        foreach ($kelompok as $baris) {
            $induk = $baris->first();
            $ids = $baris->pluck('id')->all();

            foreach ($baris->pluck('strategi_id')->unique() as $st) {
                DB::table('awp_baris_strategi')->insert(['awp_baris_id' => $induk->id, 'strategi_id' => $st]);
            }
            $marker = DB::table('awp_baris_marker')->whereIn('awp_baris_id', $ids)->distinct()->pluck('marker_id');
            $urutan = 0;
            $mitraDipakai = [];
            foreach ($baris as $b) {
                foreach (json_decode($b->mitra ?? '[]', true) ?: [] as $nama) {
                    $nama = mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $nama)), 0, 120);
                    if ($nama === '') {
                        continue;
                    }
                    $mitraId = DB::table('mitra')->where('nama', $nama)->value('id')
                        ?? DB::table('mitra')->insertGetId(['nama' => $nama, 'created_at' => $sekarang, 'updated_at' => $sekarang]);
                    if (! isset($mitraDipakai[$mitraId])) {
                        $mitraDipakai[$mitraId] = true;
                        DB::table('awp_baris_mitra')->insert(['awp_baris_id' => $induk->id, 'mitra_id' => $mitraId, 'urutan' => ++$urutan]);
                    }
                }
            }
            $mt = [];
            foreach (['g' => 'g', 'd' => 'd', 'si' => 'si', 'c' => 'cc'] as $lama => $baru) {
                $mt['mt_'.$baru] = $baris->contains(fn ($b) => (bool) $b->$lama) ? 'M' : null;
            }
            DB::table('awp_baris')->where('id', $induk->id)->update($mt);

            DB::table('awp_baris')->whereIn('id', array_slice($ids, 1))->delete();   // marker ikut terhapus (cascade)
            DB::table('awp_baris_marker')->where('awp_baris_id', $induk->id)->delete();
            DB::table('awp_baris_marker')->insert($marker->map(fn ($m) => ['awp_baris_id' => $induk->id, 'marker_id' => $m])->all());
        }
    }

    /** Teks kategori, frasa dan judul tema, urutan strategi, serta pemetaan marker mengikuti dokumen Format AWP. */
    private function perbaruiAcuan(array $data): void
    {
        foreach ($data['program']['strategi'] as $s) {
            DB::table('strategi')->where('kode', $s['kode'])->update(['urutan' => $s['urutan']]);
        }
        foreach ($data['fy'] as $kodeFy => $isi) {
            $fyId = DB::table('tahun_fiskal')->where('kode', $kodeFy)->value('id');
            if (! $fyId) {
                continue;
            }
            foreach (self::PETA as $lama => $baru) {
                DB::table('kategori_kegiatan')->where('fy_id', $fyId)->where('kode', $lama)->update(['kode' => $baru]);
            }
            foreach ($isi['kategori'] as $k) {
                DB::table('kategori_kegiatan')->where('fy_id', $fyId)->where('kode', $k['kode'])->update([
                    'label' => $k['label'], 'nama_kegiatan' => $k['nama_kegiatan'], 'deskripsi' => $k['deskripsi'],
                    'hasil' => $k['hasil'], 'kode_hasil' => $k['kode_hasil'], 'urutan' => $k['urutan'],
                ]);
            }
            foreach ($isi['tema'] as $t) {
                $tema = DB::table('tema')->where('fy_id', $fyId)->where('kode', $t['kode'])->first();
                if (! $tema) {
                    continue;
                }
                DB::table('tema')->where('id', $tema->id)->update(['frasa' => $t['frasa'], 'judul_awp' => $t['judul_awp']]);

                // Pemetaan yang masih bawaan awal (belum diubah Amat) diganti sesuai dokumen; marker yang dipakai tetap.
                $sekarang = DB::table('tema_marker')->where('tema_id', $tema->id)->pluck('marker_id')->sort()->values()->all();
                $awalLama = $this->markerSel($fyId, $this->awalLama($t['kode']));
                if ($sekarang !== $awalLama) {
                    continue;
                }
                $dipakai = DB::table('awp_baris_marker')->join('awp_baris', 'awp_baris.id', '=', 'awp_baris_marker.awp_baris_id')
                    ->where('awp_baris.tema_id', $tema->id)->pluck('marker_id')->all();
                $baru = array_values(array_unique(array_merge($this->markerSel($fyId, $t['marker_awal']), $dipakai)));
                DB::table('tema_marker')->where('tema_id', $tema->id)->delete();
                DB::table('tema_marker')->insert(array_map(fn ($m) => ['tema_id' => $tema->id, 'marker_id' => $m], $baru));
            }
        }
    }

    /** Pemetaan bawaan sebelum keputusan ini (dari acuan.json lama). */
    private function awalLama(string $tema): array
    {
        $umum = ['common_enabler|system_policy', 'common_enabler|district_ecosystem'];

        return match ($tema) {
            'kepemimpinan' => [...$umum, 'common_enabler|school_leadership'],
            'karakter' => [...$umum, 'io2_teaching_practice|teaching_practice', 'character_education|teaching_practice'],
            'literasi' => [...$umum, 'io2_teaching_practice|teaching_practice', 'literacy|teaching_practice'],
            'numerasi' => [...$umum, 'io2_teaching_practice|teaching_practice', 'numeracy|teaching_practice'],
            default => [],
        };
    }

    /** @return list<int> id marker pada sel "area|level", terurut */
    private function markerSel(int $fyId, array $sel): array
    {
        $ids = [];
        foreach ($sel as $s) {
            [$area, $level] = explode('|', $s);
            $ids = array_merge($ids, DB::table('marker')
                ->join('marker_kelompok', 'marker_kelompok.id', '=', 'marker.marker_kelompok_id')
                ->join('marker_level', 'marker_level.id', '=', 'marker.marker_level_id')
                ->where('marker_kelompok.fy_id', $fyId)->where('marker_kelompok.kode', $area)->where('marker_level.kode', $level)
                ->pluck('marker.id')->all());
        }
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        return $ids;
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi ini tidak bisa dibatalkan; pulihkan dari cadangan database.');
    }
};
