<?php

namespace Tests\Feature;

use App\Anggaran\AnggaranService;
use App\Models\AktualAnggaran;
use App\Models\BudgetLine;
use App\Models\ForecastAnggaran;
use App\Models\Kurs;
use App\Models\SubKegiatan;
use App\Models\TahunFiskal;
use App\Models\Tema;
use App\Models\User;
use Database\Seeders\AcuanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnggaranTest extends TestCase
{
    use RefreshDatabase;

    private Tema $kepemimpinan;

    private Tema $literasi;

    private User $spesialis;

    private User $admin;

    private BudgetLine $line;

    private SubKegiatan $sub;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AcuanSeeder::class);
        TahunFiskal::lupakan();
        $fy = TahunFiskal::where('kode', 'FY3')->firstOrFail();
        $this->kepemimpinan = Tema::where('kode', 'kepemimpinan')->firstOrFail();
        $this->literasi = Tema::where('kode', 'literasi')->firstOrFail();
        $this->spesialis = User::factory()->create(['tema_id' => $this->kepemimpinan->id]);
        $this->admin = User::factory()->superAdmin()->create();
        Kurs::create(['berlaku_mulai' => '2020-01-01', 'idr_per_aud' => 12500]);
        $this->line = BudgetLine::create([
            'fy_id' => $fy->id, 'nama' => 'Pemahaman Bacaan', 'kode' => 'BL-1', 'pemilik' => 'sed',
            'anggaran_aud' => 1000, 'pic_user_id' => $this->spesialis->id, 'aktif' => true,
        ]);
        $baris = $this->kepemimpinan->baris()->firstOrFail();
        $this->sub = SubKegiatan::create(['awp_baris_id' => $baris->id, 'nama' => 'Workshop', 'urutan' => 1]);
    }

    private function forecast(array $baris, ?User $oleh = null, ?Tema $tema = null)
    {
        return $this->actingAs($oleh ?? $this->spesialis)->post('/anggaran/forecast/'.($tema ?? $this->kepemimpinan)->id, ['baris' => $baris]);
    }

    public function test_forecast_idr_tersimpan_dan_dikonversi_ke_aud(): void
    {
        $this->forecast([['sub' => $this->sub->id, 'line' => $this->line->id, 'bulan' => ['2026-09' => '1250000']]])->assertRedirect();

        $this->assertSame(1, ForecastAnggaran::count());
        $this->assertSame(1250000.0, (float) ForecastAnggaran::first()->jumlah_idr);

        $r = app(AnggaranService::class)->ringkasan(TahunFiskal::aktif());
        $this->assertSame(100.0, $r['budget_line'][0]['forecast_aud']);
        $this->assertSame(900.0, $r['budget_line'][0]['belum_direncanakan_aud']);
    }

    public function test_kurs_baru_tidak_mengubah_angka_aud_baris_lama(): void
    {
        $this->forecast([['sub' => $this->sub->id, 'line' => $this->line->id, 'bulan' => ['2026-09' => '1250000']]]);
        Kurs::create(['berlaku_mulai' => '2026-10-01', 'idr_per_aud' => 13000]);

        $r = app(AnggaranService::class)->ringkasan(TahunFiskal::aktif());
        $this->assertSame(100.0, $r['budget_line'][0]['forecast_aud']);

        // Mengubah jumlah memakai kurs terkini; baris yang tidak berubah tetap pada kursnya.
        $this->forecast([['sub' => $this->sub->id, 'line' => $this->line->id, 'bulan' => ['2026-09' => '1300000', '2026-10' => '130000']]]);
        $r = app(AnggaranService::class)->ringkasan(TahunFiskal::aktif());
        $this->assertSame(round(1300000 / 13000 + 130000 / 13000, 2), $r['budget_line'][0]['forecast_aud']);
    }

    public function test_spesialis_hanya_bisa_forecast_temanya_sendiri(): void
    {
        $this->actingAs($this->spesialis)->get('/anggaran/forecast/'.$this->literasi->id)->assertForbidden();
        $this->actingAs($this->spesialis)->get('/anggaran/forecast/'.$this->kepemimpinan->id)->assertOk();
    }

    public function test_bulan_di_luar_tahun_fiskal_ditolak(): void
    {
        $this->forecast([['sub' => $this->sub->id, 'line' => $this->line->id, 'bulan' => ['2030-01' => '100']]])
            ->assertSessionHasErrors();
        $this->assertSame(0, ForecastAnggaran::count());
    }

    public function test_budget_line_nonaktif_tidak_bisa_dipilih_untuk_forecast_baru(): void
    {
        $this->line->update(['aktif' => false]);
        $this->forecast([['sub' => $this->sub->id, 'line' => $this->line->id, 'bulan' => ['2026-09' => '100']]])
            ->assertSessionHasErrors();
        $this->assertSame(0, ForecastAnggaran::count());
    }

    public function test_budget_line_nonaktif_yang_sudah_dipakai_tetap_dipertahankan(): void
    {
        $this->forecast([['sub' => $this->sub->id, 'line' => $this->line->id, 'bulan' => ['2026-09' => '100']]]);
        $this->line->update(['aktif' => false]);

        $this->forecast([['sub' => $this->sub->id, 'line' => $this->line->id, 'bulan' => ['2026-10' => '200']]])->assertRedirect();
        $this->assertSame(1, ForecastAnggaran::count());
        $this->assertSame('2026-10-01', ForecastAnggaran::first()->bulan->format('Y-m-d'));
    }

    public function test_super_admin_mengatur_kurs_pagu_dan_aktual(): void
    {
        $this->actingAs($this->admin)->post('/anggaran/kurs', ['berlaku_mulai' => '2026-10-01', 'idr_per_aud' => 13000])->assertRedirect();
        $this->assertSame(13000.0, (float) Kurs::terkini()->idr_per_aud);

        $this->actingAs($this->admin)->put("/anggaran/pagu-tema/{$this->kepemimpinan->id}", ['pagu_aud' => 50000])->assertRedirect();
        $this->assertSame(50000.0, (float) $this->kepemimpinan->fresh()->pagu_aud);

        $this->actingAs($this->admin)->put('/anggaran/aktual', ['aktual' => [$this->line->id => ['2026-09' => '6500']]])->assertRedirect();
        $this->assertSame(6500.0, (float) AktualAnggaran::first()->jumlah_aud);

        $this->actingAs($this->admin)->put('/anggaran/aktual', ['aktual' => [$this->line->id => ['2026-09' => '']]])->assertRedirect();
        $this->assertSame(0, AktualAnggaran::count());
    }

    public function test_spesialis_tidak_bisa_membuka_pengaturan_dan_ringkasan(): void
    {
        $this->actingAs($this->spesialis)->get('/anggaran')->assertForbidden();
        $this->actingAs($this->spesialis)->get('/anggaran/pengaturan')->assertForbidden();
        $this->actingAs($this->spesialis)->put('/anggaran/pagu-unit', ['pagu_unit_aud' => 1])->assertForbidden();
        $this->actingAs($this->spesialis)->post('/anggaran/kurs', ['berlaku_mulai' => '2026-10-01', 'idr_per_aud' => 1])->assertForbidden();
    }

    public function test_ringkasan_menghitung_sisa_pagu_tema_dan_unit(): void
    {
        $this->actingAs($this->admin)->put('/anggaran/pagu-unit', ['pagu_unit_aud' => 428481]);
        $this->actingAs($this->admin)->put("/anggaran/pagu-tema/{$this->kepemimpinan->id}", ['pagu_aud' => 100000]);
        $this->forecast([['sub' => $this->sub->id, 'line' => $this->line->id, 'bulan' => ['2026-09' => '2500000']]]);

        $r = app(AnggaranService::class)->ringkasan(TahunFiskal::aktif());
        $this->assertSame(428481.0, (float) $r['pagu_unit_aud']);
        $this->assertSame(100000.0, (float) $r['jumlah_pagu_tema_aud']);
        $tema = collect($r['tema'])->firstWhere('tema', $this->kepemimpinan->label);
        $this->assertSame(200.0, $tema['forecast_aud']);
        $this->assertSame(99800.0, $tema['selisih_aud']);
    }
}
