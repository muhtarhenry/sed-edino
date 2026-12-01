<?php

namespace Tests\Feature;

use App\Models\AwpBaris;
use App\Models\Strategi;
use App\Models\Tema;
use App\Models\User;
use Database\Seeders\AcuanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class PengelolaanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AcuanSeeder::class);
    }

    private function google(string $email, string $id = 'g-1', bool $terverifikasi = true): void
    {
        $g = (new GoogleUser)->setRaw(['email_verified' => $terverifikasi])->map(['id' => $id, 'email' => $email, 'name' => 'X']);
        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($g);
        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);
    }

    public function test_email_google_tidak_terdaftar_ditolak(): void
    {
        $this->google('orang.lain@gmail.com');
        $this->get('/masuk/google/kembali')->assertRedirect('/masuk')->assertSessionHas('galat');
        $this->assertGuest();
    }

    public function test_email_terdaftar_masuk_dan_terikat_ke_akun_google(): void
    {
        $u = User::factory()->create(['email' => 'spesialis@gmail.com']);
        $this->google('Spesialis@Gmail.com', 'g-123');
        $this->get('/masuk/google/kembali')->assertRedirect('/susun');
        $this->assertAuthenticatedAs($u);
        $this->assertSame('g-123', $u->fresh()->google_id);
    }

    public function test_akun_google_lain_dengan_email_sama_ditolak(): void
    {
        User::factory()->create(['email' => 'spesialis@gmail.com'])->forceFill(['google_id' => 'g-asli'])->save();
        $this->google('spesialis@gmail.com', 'g-palsu');
        $this->get('/masuk/google/kembali')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_email_belum_terverifikasi_ditolak(): void
    {
        User::factory()->create(['email' => 'a@gmail.com']);
        $this->google('a@gmail.com', 'g-1', false);
        $this->get('/masuk/google/kembali')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_masuk_google(): void
    {
        User::factory()->create(['email' => 'b@gmail.com', 'aktif' => false]);
        $this->google('b@gmail.com');
        $this->get('/masuk/google/kembali')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_masuk_lokal_mati_di_luar_laptop(): void
    {
        $u = User::factory()->create();
        $this->post('/masuk/lokal', ['user_id' => $u->id])->assertNotFound();
        $this->assertGuest();
    }

    public function test_super_admin_mendaftarkan_spesialis(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $tema = Tema::where('kode', 'numerasi')->first();
        $this->actingAs($admin)->post('/pengguna', ['name' => 'Rina', 'email' => ' Rina@Gmail.com ', 'peran' => 'spesialis', 'tema_id' => $tema->id])
            ->assertSessionHas('pesan');
        $this->assertDatabaseHas('users', ['email' => 'rina@gmail.com', 'tema_id' => $tema->id, 'peran' => 'spesialis']);

        $this->actingAs($admin)->post('/pengguna', ['name' => 'Tanpa tema', 'email' => 'tt@gmail.com', 'peran' => 'spesialis'])
            ->assertSessionHasErrors('tema_id');
    }

    public function test_super_admin_tidak_bisa_menurunkan_atau_menonaktifkan_diri(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $tema = Tema::first();
        $this->actingAs($admin)->put("/pengguna/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'peran' => 'spesialis', 'tema_id' => $tema->id, 'aktif' => 1])
            ->assertSessionHas('galat');
        $this->actingAs($admin)->put("/pengguna/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'peran' => 'super_admin'])
            ->assertSessionHas('galat');
        $this->assertTrue($admin->fresh()->aktif);
        $this->assertTrue($admin->fresh()->isSuperAdmin());
    }

    public function test_strategi_yang_dipakai_tidak_bisa_dinonaktifkan_tetapi_label_bisa_diganti(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $st = Strategi::where('kode', 'pilot')->first();
        AwpBaris::where('tema_id', Tema::first()->id)->first()->strategi()->attach($st->id);

        $this->actingAs($admin)->put("/acuan/strategi/{$st->id}", ['label' => 'Pilot', 'urutan' => 3])->assertSessionHas('galat');
        $this->assertTrue($st->fresh()->aktif);

        $this->actingAs($admin)->put("/acuan/strategi/{$st->id}", ['label' => 'Uji Coba', 'urutan' => 3, 'aktif' => 1])->assertSessionHas('pesan');
        $this->assertSame('Uji Coba', $st->fresh()->label);
    }

    public function test_seeder_tidak_menimpa_suntingan(): void
    {
        Strategi::where('kode', 'pilot')->update(['label' => 'Uji Coba']);
        $this->seed(AcuanSeeder::class);
        $this->assertSame('Uji Coba', Strategi::where('kode', 'pilot')->value('label'));
        $this->assertSame(4, Strategi::count());
    }
}
