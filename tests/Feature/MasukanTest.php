<?php

namespace Tests\Feature;

use App\Models\Masukan;
use App\Models\Tema;
use App\Models\User;
use Database\Seeders\AcuanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasukanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AcuanSeeder::class);
    }

    private function data(array $lain = []): array
    {
        return $lain + [
            'jenis' => 'tampilan', 'isi' => 'Tombol terlalu kecil', 'url' => 'http://localhost/susun?x=1',
            'selector' => '#cards > div:nth-of-type(2)', 'teks_elemen' => "  Ecosystem\n  Pilih strategi ", 'layar' => '1366x768',
        ];
    }

    public function test_tamu_tidak_bisa_mengirim(): void
    {
        $this->postJson('/masukan', $this->data())->assertUnauthorized();
        $this->assertSame(0, Masukan::count());
    }

    public function test_spesialis_mengirim_dan_konteks_tersimpan(): void
    {
        $tema = Tema::where('kode', 'literasi')->first();
        $u = User::factory()->create(['tema_id' => $tema->id]);
        $this->actingAs($u)->postJson('/masukan', $this->data(['tema_id' => $tema->id]))->assertOk();

        $m = Masukan::first();
        $this->assertSame('baru', $m->status);
        $this->assertSame('/susun?x=1', $m->url);
        $this->assertSame('susun', $m->route, 'route ditentukan server');
        $this->assertSame('Ecosystem Pilih strategi', $m->teks_elemen);
        $this->assertSame($tema->id, $m->tema_id);
        $this->assertSame($u->id, $m->user_id);
    }

    public function test_catatan_bebas_tanpa_elemen(): void
    {
        $u = User::factory()->create(['tema_id' => Tema::first()->id]);
        $this->actingAs($u)->postJson('/masukan', ['jenis' => 'proses', 'isi' => 'Alur terlalu panjang', 'url' => '/awp'])->assertOk();
        $this->assertNull(Masukan::first()->selector);
        $this->assertSame('awp', Masukan::first()->route);
    }

    public function test_tema_yang_tidak_boleh_dibuka_dikosongkan(): void
    {
        $u = User::factory()->create(['tema_id' => Tema::where('kode', 'literasi')->value('id')]);
        $lain = Tema::where('kode', 'numerasi')->value('id');
        $this->actingAs($u)->postJson('/masukan', $this->data(['tema_id' => $lain]))->assertOk();
        $this->assertNull(Masukan::first()->tema_id);
    }

    public function test_isian_tidak_valid_ditolak(): void
    {
        $u = User::factory()->create(['tema_id' => Tema::first()->id]);
        $this->actingAs($u)->postJson('/masukan', $this->data(['jenis' => 'lain']))->assertStatus(422);
        $this->actingAs($u)->postJson('/masukan', $this->data(['isi' => '']))->assertStatus(422);
        $this->actingAs($u)->postJson('/masukan', $this->data(['layar' => '<script>']))->assertStatus(422);
        $this->actingAs($u)->postJson('/masukan', $this->data(['url' => 'https://situs-lain.com/x']))->assertStatus(422);
        $this->assertSame(0, Masukan::count());
    }

    public function test_hanya_super_admin_membuka_dan_mengubah_status(): void
    {
        $u = User::factory()->create(['tema_id' => Tema::first()->id]);
        $this->actingAs($u)->postJson('/masukan', $this->data())->assertOk();
        $m = Masukan::first();

        $this->actingAs($u)->get('/masukan')->assertForbidden();
        $this->actingAs($u)->put("/masukan/{$m->id}", ['status' => 'selesai'])->assertForbidden();
        $this->actingAs($u)->get('/masukan/ekspor')->assertForbidden();

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->get('/masukan?jenis=tampilan&status=baru')->assertOk()->assertSee('Tombol terlalu kecil');
        $this->actingAs($admin)->get('/masukan?jenis=data')->assertOk()->assertDontSee('Tombol terlalu kecil');
        $this->actingAs($admin)->put("/masukan/{$m->id}", ['status' => 'dikerjakan'])->assertSessionHas('pesan');
        $this->assertSame('dikerjakan', $m->fresh()->status);
        $this->actingAs($admin)->put("/masukan/{$m->id}", ['status' => 'hilang'])->assertSessionHasErrors('status');
    }

    public function test_ekspor_hanya_masukan_baru_dan_tidak_mengubah_status(): void
    {
        $u = User::factory()->create(['tema_id' => Tema::first()->id]);
        $this->actingAs($u)->postJson('/masukan', $this->data(['isi' => 'Masih baru']))->assertOk();
        $this->actingAs($u)->postJson('/masukan', $this->data(['isi' => 'Sudah beres']))->assertOk();
        Masukan::where('isi', 'Sudah beres')->update(['status' => 'selesai']);

        $berkas = 'storage/framework/testing/masukan-uji.md';
        $this->artisan('edino:masukan', ['--berkas' => $berkas])->assertSuccessful();
        $isi = file_get_contents(base_path($berkas));
        @unlink(base_path($berkas));

        $this->assertStringContainsString('- [ ] **#', $isi);
        $this->assertStringContainsString('Masih baru', $isi);
        $this->assertStringNotContainsString('Sudah beres', $isi);
        $this->assertSame(1, Masukan::where('status', 'baru')->count());
    }
}
