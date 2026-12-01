<?php

namespace Tests\Feature;

use App\Models\AwpBaris;
use App\Models\EopoIo;
use App\Models\KategoriKegiatan;
use App\Models\Marker;
use App\Models\Mitra;
use App\Models\Strategi;
use App\Models\SubKegiatan;
use App\Models\Tema;
use App\Models\User;
use Database\Seeders\AcuanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AwpTest extends TestCase
{
    use RefreshDatabase;

    private Tema $kepemimpinan;

    private Tema $literasi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AcuanSeeder::class);
        $this->kepemimpinan = Tema::where('kode', 'kepemimpinan')->first();
        $this->literasi = Tema::where('kode', 'literasi')->first();
    }

    /** id marker di satu sel Outcome Area x Level. */
    private function sel(string $area, string $level): array
    {
        return Marker::whereHas('kelompok', fn ($q) => $q->where('kode', $area))
            ->whereHas('level', fn ($q) => $q->where('kode', $level))->orderBy('urutan')->pluck('id')->all();
    }

    private function spesialis(Tema $tema): User
    {
        return User::factory()->create(['tema_id' => $tema->id]);
    }

    private function kat(string $kode): int
    {
        return KategoriKegiatan::where('kode', $kode)->value('id');
    }

    private function st(string $kode): int
    {
        return Strategi::where('kode', $kode)->value('id');
    }

    private function baris(string $kategori, array $strategi, array $ekstra = []): array
    {
        return $ekstra + ['kategori' => $this->kat($kategori), 'strategi' => array_map(fn ($s) => $this->st($s), $strategi), 'mitra' => ['UNICEF', '']];
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/susun')->assertRedirect('/masuk');
        $this->get('/awp')->assertRedirect('/masuk');
    }

    public function test_setiap_tema_selalu_punya_tiga_baris_kategori(): void
    {
        $this->assertSame(['pengembangan', 'implementasi', 'dokumentasi_bukti'], KategoriKegiatan::orderBy('urutan')->pluck('kode')->all());
        $this->assertSame(12, AwpBaris::count());
        $u = $this->spesialis($this->kepemimpinan);
        $this->actingAs($u)->getJson("/susun/tema/{$this->kepemimpinan->id}")->assertOk()->assertJsonCount(3, 'baris');
    }

    public function test_spesialis_tidak_bisa_memuat_atau_menyimpan_tema_lain(): void
    {
        $u = $this->spesialis($this->kepemimpinan);
        $this->actingAs($u)->getJson("/susun/tema/{$this->literasi->id}")->assertForbidden();
        $this->actingAs($u)->postJson("/susun/tema/{$this->literasi->id}", ['baris' => [$this->baris('implementasi', ['pilot'])]])->assertForbidden();
        $this->assertSame(0, $this->literasi->baris()->has('strategi')->count());
    }

    public function test_spesialis_tanpa_tema_tidak_bisa_menyusun(): void
    {
        $u = User::factory()->create(['tema_id' => null]);
        $this->actingAs($u)->get('/susun')->assertOk()->assertSee('belum dihubungkan ke tema');
        $this->actingAs($u)->postJson("/susun/tema/{$this->kepemimpinan->id}", ['baris' => []])->assertForbidden();
    }

    public function test_simpan_isian_baris_dengan_id_tetap(): void
    {
        $u = $this->spesialis($this->kepemimpinan);
        $mk = $this->sel('common_enabler', 'system_policy');
        $eopo = EopoIo::where('kode', 'EOPO1')->value('id');
        $url = "/susun/tema/{$this->kepemimpinan->id}";
        $id = AwpBaris::where('tema_id', $this->kepemimpinan->id)->where('kategori_kegiatan_id', $this->kat('dokumentasi_bukti'))->value('id');

        $r = $this->actingAs($u)->postJson($url, ['baris' => [
            $this->baris('dokumentasi_bukti', ['evidence_knowledge', 'pilot'], [
                'markers' => [$mk[0]], 'eopo' => [$eopo], 'g' => 'M', 'cc' => 'T', 'd' => 'X',
                'sub' => [['id' => null, 'k' => 'a1', 'nama' => 'Kajian praktik baik'], ['id' => null, 'k' => 'a2', 'nama' => '']],
            ]),
        ]])->assertOk()->json();

        $b = AwpBaris::find($id);
        $this->assertSame('M', $b->g);
        $this->assertSame('T', $b->cc);
        $this->assertNull($b->d, 'nilai selain M/T diabaikan');
        $this->assertEqualsCanonicalizing([$this->st('evidence_knowledge'), $this->st('pilot')], $b->strategi->pluck('id')->all());
        $this->assertSame([$eopo], $b->eopo->pluck('id')->all());
        $this->assertSame(['UNICEF'], $b->mitra->pluck('nama')->all());
        $this->assertSame(['Kajian praktik baik', ''], $b->subKegiatan->pluck('nama')->all());
        $subId = $r['sub_baru']['a1'];

        // simpan ulang: sub-kegiatan pertama diganti nama (id tetap), yang kosong dibuang, strategi dikurangi
        $this->actingAs($u)->postJson($url, ['baris' => [
            $this->baris('dokumentasi_bukti', ['pilot'], ['markers' => $mk, 'sub' => [['id' => $subId, 'nama' => 'Kajian praktik baik 2']]]),
        ]])->assertOk();
        $b = AwpBaris::find($id);
        $this->assertSame([$this->st('pilot')], $b->strategi->pluck('id')->all());
        $this->assertCount(2, $b->marker);
        $this->assertSame([$subId], $b->subKegiatan->pluck('id')->all());
        $this->assertSame('Kajian praktik baik 2', SubKegiatan::find($subId)->nama);
        $this->assertSame(12, AwpBaris::count(), 'baris tidak bertambah atau berkurang');
        $this->assertNotNull($this->kepemimpinan->fresh()->awp_diubah_pada);
    }

    public function test_strategi_di_luar_batas_kategori_ditolak(): void
    {
        $u = $this->spesialis($this->kepemimpinan);
        // Implementasi tidak membuka Evidence & Knowledge.
        $this->actingAs($u)->postJson("/susun/tema/{$this->kepemimpinan->id}", ['baris' => [$this->baris('implementasi', ['evidence_knowledge'])]])
            ->assertStatus(422);
        $this->actingAs($u)->postJson("/susun/tema/{$this->kepemimpinan->id}", ['baris' => [['kategori' => 999]]])->assertStatus(422);
        $this->actingAs($u)->postJson("/susun/tema/{$this->kepemimpinan->id}", ['baris' => [['kategori' => (string) $this->kat('implementasi')]]])->assertStatus(422);
    }

    public function test_hanya_marker_yang_dipetakan_menjadi_pilihan(): void
    {
        $u = $this->spesialis($this->kepemimpinan);
        $html = $this->actingAs($u)->get('/susun')->assertOk()->assertSee('tema-judul', false)->assertDontSee('id="theme"', false)->getContent();
        $this->assertStringContainsString('Common Enabler', $html);
        $this->assertStringNotContainsString('Teachers in 15 districts', $html, 'marker Literacy tidak dipetakan untuk Kepemimpinan');

        $lit = $this->sel('literacy', 'teaching_practice')[0];
        $this->actingAs($u)->postJson("/susun/tema/{$this->kepemimpinan->id}", ['baris' => [$this->baris('implementasi', ['pilot'], ['markers' => [$lit]])]])->assertOk();
        $b = AwpBaris::where('tema_id', $this->kepemimpinan->id)->where('kategori_kegiatan_id', $this->kat('implementasi'))->first();
        $this->assertCount(0, $b->marker, 'marker di luar pemetaan diabaikan');

        $this->kepemimpinan->marker()->attach($lit);
        $this->actingAs($u)->postJson("/susun/tema/{$this->kepemimpinan->id}", ['baris' => [$this->baris('implementasi', ['pilot'], ['markers' => [$lit]])]])->assertOk();
        $this->assertSame([$lit], $b->fresh()->marker->pluck('id')->all());
    }

    public function test_mitra_baru_masuk_daftar_dan_tidak_digandakan(): void
    {
        $u = $this->spesialis($this->kepemimpinan);
        $this->actingAs($u)->postJson("/susun/tema/{$this->kepemimpinan->id}", ['baris' => [
            $this->baris('pengembangan', ['pilot'], ['mitra' => ['Tanoto Foundation', 'tanoto foundation', ' ']]),
            $this->baris('implementasi', ['pilot'], ['mitra' => ['TANOTO FOUNDATION']]),
        ]])->assertOk();
        $this->assertSame(1, Mitra::count());
        $this->assertSame(['Tanoto Foundation'], Mitra::pluck('nama')->all());
        $this->assertStringContainsString('Tanoto Foundation', $this->actingAs($u)->get('/susun')->getContent());
    }

    public function test_super_admin_menyusun_semua_tema(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->postJson("/susun/tema/{$this->literasi->id}", ['baris' => [$this->baris('pengembangan', ['partnership'])]])->assertOk();
        $this->assertSame(1, $this->literasi->baris()->has('strategi')->count());
    }

    public function test_awp_sed_dan_csv_untuk_semua_pengguna(): void
    {
        $u = $this->spesialis($this->kepemimpinan);
        $this->actingAs($u)->postJson("/susun/tema/{$this->kepemimpinan->id}", ['baris' => [
            $this->baris('implementasi', ['pilot'], ['g' => 'M', 'sub' => [['k' => 'x', 'nama' => 'Pendampingan KKG']]]),
        ]])->assertOk();

        $lain = $this->spesialis($this->literasi);
        $this->actingAs($lain)->get('/awp')->assertOk()
            ->assertSee('AWP: School Leadership, SED')
            ->assertSee('2. Dukungan implementasi penguatan kepemimpinan sekolah/madrasah untuk peningkatan mutu berkelanjutan')
            ->assertSee('Pendampingan KKG')
            ->assertSee('2 kegiatan belum punya strategi')
            ->assertSee('Belum ada isian')
            ->assertDontSee('Technical Support'); // strategi yang tidak dipilih tidak muncul

        $csv = $this->actingAs($lain)->get('/awp/csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('UNICEF', $csv);
        $this->assertStringContainsString('Pendampingan KKG', $csv);
        $this->assertStringContainsString('Implementasi', $csv);
    }

    public function test_spesialis_tidak_membuka_pengguna_dan_data_acuan(): void
    {
        $u = $this->spesialis($this->kepemimpinan);
        $this->actingAs($u)->get('/pengguna')->assertForbidden();
        $this->actingAs($u)->get('/acuan')->assertForbidden();
        $this->actingAs($u)->post('/pengguna', ['name' => 'X', 'email' => 'x@gmail.com', 'peran' => 'super_admin'])->assertForbidden();
    }

    public function test_akun_nonaktif_dikeluarkan(): void
    {
        $u = $this->spesialis($this->kepemimpinan);
        $u->update(['aktif' => false]);
        $this->actingAs($u)->get('/susun')->assertRedirect('/masuk');
        $this->assertGuest();
    }
}
