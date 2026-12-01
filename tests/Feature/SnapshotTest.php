<?php

namespace Tests\Feature;

use App\Awp\AwpService;
use App\Models\AwpSnapshot;
use App\Models\KategoriKegiatan;
use App\Models\Strategi;
use App\Models\TahunFiskal;
use App\Models\Tema;
use App\Models\User;
use Database\Seeders\AcuanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SnapshotTest extends TestCase
{
    use RefreshDatabase;

    private Tema $kepemimpinan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AcuanSeeder::class);
        $this->kepemimpinan = Tema::where('kode', 'kepemimpinan')->first();
    }

    private function kat(string $kode): int
    {
        return KategoriKegiatan::where('kode', $kode)->value('id');
    }

    public function test_semester_mengikuti_bulan_tahun_fiskal(): void
    {
        $this->assertSame(1, TahunFiskal::semesterDari(\Illuminate\Support\Carbon::parse('2026-07-01')));
        $this->assertSame(1, TahunFiskal::semesterDari(\Illuminate\Support\Carbon::parse('2026-12-31')));
        $this->assertSame(2, TahunFiskal::semesterDari(\Illuminate\Support\Carbon::parse('2027-01-01')));
        $this->assertSame(2, TahunFiskal::semesterDari(\Illuminate\Support\Carbon::parse('2027-06-30')));
        $this->assertStringContainsString('Semester 1 FY3', TahunFiskal::aktif()->labelSemester(\Illuminate\Support\Carbon::parse('2026-08-15')));
    }

    public function test_super_admin_menyimpan_snapshot_dan_spesialis_tidak_bisa(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->post('/awp/snapshot', ['catatan' => 'Sebelum masukan Direktur'])->assertRedirect();

        $s = AwpSnapshot::first();
        $this->assertNotNull($s);
        $this->assertSame('Sebelum masukan Direktur', $s->catatan);
        $this->assertSame('FY3', $s->fy->kode);
        $this->assertNotEmpty($s->isi);

        $spesialis = User::factory()->create(['tema_id' => $this->kepemimpinan->id]);
        $this->actingAs($spesialis)->get('/awp/snapshot')->assertForbidden();
        $this->actingAs($spesialis)->get("/awp/snapshot/{$s->id}")->assertForbidden();
        $this->actingAs($spesialis)->post('/awp/snapshot', [])->assertForbidden();
        $this->assertSame(1, AwpSnapshot::count());
    }

    public function test_banding_menunjukkan_kolom_yang_berubah(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->post('/awp/snapshot', ['catatan' => 'awal']);
        $snapshot = AwpSnapshot::firstOrFail();

        $spesialis = User::factory()->create(['tema_id' => $this->kepemimpinan->id]);
        $pilot = Strategi::where('kode', 'pilot')->firstOrFail();
        $this->actingAs($spesialis)->postJson("/susun/tema/{$this->kepemimpinan->id}", ['baris' => [[
            'kategori' => $this->kat('implementasi'),
            'strategi' => [$pilot->id],
            'mitra' => ['UNICEF'],
        ]]])->assertOk();

        $this->actingAs($admin)->get("/awp/snapshot/banding?a={$snapshot->id}&b=sekarang")->assertOk()
            ->assertSee('Strategi')
            ->assertSee($pilot->label)
            ->assertSee('External Partners');
    }

    public function test_banding_tanpa_perbedaan(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->post('/awp/snapshot', []);
        $snapshot = AwpSnapshot::firstOrFail();

        $this->actingAs($admin)->get("/awp/snapshot/banding?a={$snapshot->id}&b=sekarang")->assertOk()
            ->assertSee('Tidak ada perbedaan isian');
    }

    public function test_awp_sed_menampilkan_semester_dan_tombol_snapshot_hanya_untuk_admin(): void
    {
        $spesialis = User::factory()->create(['tema_id' => $this->kepemimpinan->id]);
        $this->actingAs($spesialis)->get('/awp')->assertOk()
            ->assertSee('Semester 1 FY3')
            ->assertDontSee('Simpan snapshot');

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->get('/awp')->assertOk()->assertSee('Simpan snapshot');
    }

    public function test_ringkas_dan_bandingkan_sama_untuk_isi_yang_sama(): void
    {
        $awp = app(AwpService::class);
        $isi = $awp->ringkas($awp->tabelSed());
        $this->assertSame([], $awp->bandingkan($isi, $isi));
    }
}
