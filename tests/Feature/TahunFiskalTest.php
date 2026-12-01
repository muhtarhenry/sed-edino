<?php

namespace Tests\Feature;

use App\Models\KategoriKegiatan;
use App\Models\Marker;
use App\Models\MarkerKelompok;
use App\Models\TahunFiskal;
use App\Models\Tema;
use App\Models\User;
use Database\Seeders\AcuanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TahunFiskalTest extends TestCase
{
    use RefreshDatabase;

    private TahunFiskal $fy3;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AcuanSeeder::class);
        TahunFiskal::lupakan();
        $this->fy3 = TahunFiskal::where('kode', 'FY3')->firstOrFail();
    }

    private function tambahFy(array $data): TahunFiskal
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->post('/acuan/fy', $data + ['mulai' => '2027-07-01', 'selesai' => '2028-06-30'])->assertRedirect();

        return TahunFiskal::where('kode', $data['kode'])->firstOrFail();
    }

    public function test_salin_acuan_menyalin_seluruh_isi_tahun_sebelumnya(): void
    {
        $fy4 = $this->tambahFy(['kode' => 'FY4', 'salin_dari' => $this->fy3->id]);

        $this->assertFalse($fy4->aktif);
        $this->assertSame(Tema::where('fy_id', $this->fy3->id)->count(), Tema::where('fy_id', $fy4->id)->count());
        $this->assertSame(KategoriKegiatan::where('fy_id', $this->fy3->id)->count(), KategoriKegiatan::where('fy_id', $fy4->id)->count());
        $this->assertSame(MarkerKelompok::where('fy_id', $this->fy3->id)->count(), MarkerKelompok::where('fy_id', $fy4->id)->count());

        $marker3 = Marker::whereHas('kelompok', fn ($q) => $q->where('fy_id', $this->fy3->id))->count();
        $marker4 = Marker::whereHas('kelompok', fn ($q) => $q->where('fy_id', $fy4->id))->count();
        $this->assertSame($marker3, $marker4);

        // Pemetaan tema ke marker ikut disalin dan menunjuk marker milik tahun baru.
        $temaBaru = Tema::where('fy_id', $fy4->id)->where('kode', 'kepemimpinan')->firstOrFail();
        $this->assertSame(
            Tema::where('fy_id', $this->fy3->id)->where('kode', 'kepemimpinan')->firstOrFail()->marker()->count(),
            $temaBaru->marker()->count()
        );
        $this->assertTrue($temaBaru->marker()->whereHas('kelompok', fn ($q) => $q->where('fy_id', $fy4->id))->exists());

        // Strategi per kategori ikut disalin.
        $kat3 = KategoriKegiatan::where('fy_id', $this->fy3->id)->where('kode', 'implementasi')->firstOrFail();
        $katBaru = KategoriKegiatan::where('fy_id', $fy4->id)->where('kode', 'implementasi')->firstOrFail();
        $this->assertSame($kat3->strategi()->pluck('strategi.id')->sort()->values()->all(), $katBaru->strategi()->pluck('strategi.id')->sort()->values()->all());
    }

    public function test_aktifkan_menghubungkan_spesialis_ke_tema_kode_sama(): void
    {
        $tema3 = Tema::where('fy_id', $this->fy3->id)->where('kode', 'kepemimpinan')->firstOrFail();
        $spesialis = User::factory()->create(['tema_id' => $tema3->id]);
        $fy4 = $this->tambahFy(['kode' => 'FY4', 'salin_dari' => $this->fy3->id]);

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->put("/acuan/fy/{$fy4->id}/aktif")->assertRedirect();

        $this->assertTrue($fy4->fresh()->aktif);
        $this->assertFalse($this->fy3->fresh()->aktif);
        $this->assertSame(1, TahunFiskal::where('aktif', true)->count());
        TahunFiskal::lupakan();
        $this->assertSame($fy4->id, TahunFiskal::aktif()->id);

        $temaBaru = Tema::where('fy_id', $fy4->id)->where('kode', 'kepemimpinan')->firstOrFail();
        $this->assertSame($temaBaru->id, $spesialis->fresh()->tema_id);
    }

    public function test_tahun_tanpa_tema_tidak_bisa_diaktifkan(): void
    {
        $kosong = $this->tambahFy(['kode' => 'FY5']);
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->put("/acuan/fy/{$kosong->id}/aktif")->assertRedirect()->assertSessionHas('galat');

        $this->assertFalse($kosong->fresh()->aktif);
        $this->assertTrue($this->fy3->fresh()->aktif);
    }

    public function test_spesialis_tidak_bisa_mengelola_tahun_fiskal(): void
    {
        $spesialis = User::factory()->create(['tema_id' => Tema::where('fy_id', $this->fy3->id)->value('id')]);
        $this->actingAs($spesialis)->post('/acuan/fy', ['kode' => 'FY9', 'mulai' => '2030-07-01', 'selesai' => '2031-06-30'])->assertForbidden();
        $this->actingAs($spesialis)->put("/acuan/fy/{$this->fy3->id}/aktif")->assertForbidden();
        $this->assertSame(1, TahunFiskal::count());
    }

    public function test_kode_harus_unik_dan_selesai_setelah_mulai(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->post('/acuan/fy', ['kode' => 'FY3', 'mulai' => '2027-07-01', 'selesai' => '2028-06-30'])->assertSessionHasErrors('kode');
        $this->actingAs($admin)->post('/acuan/fy', ['kode' => 'FY6', 'mulai' => '2027-07-01', 'selesai' => '2027-01-01'])->assertSessionHasErrors('selesai');
    }
}
