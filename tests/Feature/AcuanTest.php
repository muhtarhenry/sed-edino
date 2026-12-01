<?php

namespace Tests\Feature;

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
use App\Models\User;
use Database\Seeders\AcuanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcuanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AcuanSeeder::class);
        $this->admin = User::factory()->superAdmin()->create();
    }

    public function test_data_acuan_fy3_termuat_dari_dokumen_outcome_area(): void
    {
        $fy = TahunFiskal::aktif();
        $this->assertSame('FY3', $fy->kode);
        $this->assertSame(12, MarkerKelompok::where('fy_id', $fy->id)->count());
        $this->assertSame(54, Marker::count());
        $this->assertSame(0, Marker::whereNull('marker_level_id')->count());
        $this->assertSame(['Pengembangan', 'Implementasi', 'Dokumentasi Bukti'], KategoriKegiatan::orderBy('urutan')->pluck('label')->all());
        $this->assertSame(['UO2', 'UO3', 'UO1'], KategoriKegiatan::orderBy('urutan')->pluck('kode_hasil')->all());
        $this->assertSame(['pilot', 'partnership', 'evidence_knowledge'],
            KategoriKegiatan::where('kode', 'dokumentasi_bukti')->first()->strategi()->orderBy('urutan')->pluck('kode')->all());
        $this->assertSame(['EOPO1 Policy', 'EOPO2 Practice'], EopoIo::orderBy('urutan')->take(2)->get()->map->teks()->all());
        $this->assertSame('School Leadership', Tema::where('kode', 'kepemimpinan')->value('judul_awp'));
        $this->assertSame(4, MarkerLevel::count());
        // Sel tanpa periode dimuat tanpa periode; sel NA tidak dimuat.
        $this->assertTrue(Marker::whereNull('periode')->where('teks', 'like', 'Evidence from implementation increasingly informs teacher%')->exists());
        $this->assertFalse(Marker::where('teks', 'NA')->orWhere('teks', 'like', 'Supported through school%')->exists());
        // Pemetaan awal mengikuti dokumen Format AWP.
        $this->assertSame(6, Tema::where('kode', 'kepemimpinan')->first()->marker()->count());
        $this->assertSame(6, Tema::where('kode', 'karakter')->first()->marker()->count());
        $this->assertTrue(Marker::where('teks', 'like', '%supporting numeracy improvement.')->exists());
    }

    public function test_halaman_acuan_terpilah_dan_tanpa_disarankan(): void
    {
        $this->actingAs($this->admin)->get('/acuan')->assertOk()
            ->assertSee('Acuan program')->assertSee('Acuan FY3')
            ->assertSee('Pemetaan tema ke marker')->assertSee('Simpan area')
            ->assertSee('Kategori kegiatan')->assertSee('EOPO dan IO')->assertSee('Daftar mitra')
            ->assertDontSee('Disarankan');
    }

    public function test_pemetaan_tema_ke_marker(): void
    {
        $tema = Tema::where('kode', 'numerasi')->first();
        $pilih = Marker::whereHas('kelompok', fn ($q) => $q->where('kode', 'numeracy'))->pluck('id')->all();
        $this->actingAs($this->admin)->put("/acuan/pemetaan/{$tema->id}", ['marker' => $pilih])->assertSessionHas('pesan');
        $this->assertEqualsCanonicalizing($pilih, $tema->marker()->pluck('marker.id')->all());
    }

    public function test_marker_yang_dicentang_di_baris_awp_tidak_bisa_dilepas_dari_pemetaan(): void
    {
        $tema = Tema::where('kode', 'kepemimpinan')->first();
        $dipakai = $tema->marker()->first();
        AwpBaris::where('tema_id', $tema->id)->first()->marker()->attach($dipakai->id);

        $this->actingAs($this->admin)->put("/acuan/pemetaan/{$tema->id}", ['marker' => []])->assertSessionHas('galat');
        $this->assertSame(6, $tema->marker()->count(), 'pemetaan tidak berubah');
    }

    public function test_marker_baru_wajib_level_dan_periode_boleh_kosong(): void
    {
        $area = MarkerKelompok::where('kode', 'numeracy')->first();
        $this->actingAs($this->admin)->post("/acuan/kelompok/{$area->id}/marker", ['teks' => 'Uji'])->assertSessionHasErrors('marker_level_id');
        $this->actingAs($this->admin)->post("/acuan/kelompok/{$area->id}/marker", ['teks' => 'Uji', 'marker_level_id' => MarkerLevel::first()->id, 'periode' => ''])
            ->assertSessionHas('pesan');
        $this->assertNull(Marker::where('teks', 'Uji')->value('periode'));
    }

    public function test_spesialis_tidak_bisa_mengubah_acuan(): void
    {
        $u = User::factory()->create(['tema_id' => Tema::first()->id]);
        $this->actingAs($u)->put('/acuan/pemetaan/'.Tema::first()->id, ['marker' => []])->assertForbidden();
        $this->actingAs($u)->put('/acuan/level/'.MarkerLevel::first()->id, ['label' => 'X', 'urutan' => 1])->assertForbidden();
    }

    public function test_strategi_yang_dipakai_tidak_bisa_dilepas_dari_kategori(): void
    {
        $k = KategoriKegiatan::where('kode', 'implementasi')->first();
        $pilot = Strategi::where('kode', 'pilot')->value('id');
        $ts = Strategi::where('kode', 'technical_support')->value('id');
        AwpBaris::where('kategori_kegiatan_id', $k->id)->first()->strategi()->attach($pilot);
        $isi = ['label' => 'Implementasi', 'nama_kegiatan' => $k->nama_kegiatan, 'deskripsi' => $k->deskripsi, 'hasil' => $k->hasil];

        $this->actingAs($this->admin)->put("/acuan/kategori/{$k->id}", $isi + ['strategi' => [$ts]])->assertSessionHas('galat');
        $this->assertSame(3, $k->strategi()->count());
        $this->actingAs($this->admin)->put("/acuan/kategori/{$k->id}", $isi + ['strategi' => [$pilot]])->assertSessionHas('pesan');
        $this->assertSame([$pilot], $k->strategi()->pluck('strategi.id')->all());
    }

    public function test_daftar_mitra_dan_eopo_dikelola_admin(): void
    {
        $this->actingAs($this->admin)->post('/acuan/mitra', ['nama' => '  Yayasan  Uji '])->assertSessionHas('pesan');
        $m = Mitra::where('nama', 'Yayasan Uji')->firstOrFail();
        $this->actingAs($this->admin)->post('/acuan/mitra', ['nama' => 'yayasan uji'])->assertSessionHasErrors('nama');
        AwpBaris::first()->mitra()->attach($m->id, ['urutan' => 1]);
        $this->actingAs($this->admin)->delete("/acuan/mitra/{$m->id}")->assertSessionHas('galat');
        $this->actingAs($this->admin)->put("/acuan/mitra/{$m->id}", ['nama' => 'Yayasan Uji Baru'])->assertSessionHas('pesan');
        $this->assertSame('Yayasan Uji Baru', $m->fresh()->nama);

        $io3 = EopoIo::where('kode', 'IO3')->first();
        AwpBaris::first()->eopo()->attach($io3->id);
        $this->actingAs($this->admin)->put("/acuan/eopo/{$io3->id}", ['kode' => 'IO3', 'label' => 'Education Leadership', 'urutan' => 5])->assertSessionHas('galat');
        $this->assertTrue($io3->fresh()->aktif);
    }
}
