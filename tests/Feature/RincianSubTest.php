<?php

namespace Tests\Feature;

use App\Awp\AwpService;
use App\Models\KategoriKegiatan;
use App\Models\SubKegiatan;
use App\Models\TahunFiskal;
use App\Models\Tema;
use App\Models\User;
use Database\Seeders\AcuanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RincianSubTest extends TestCase
{
    use RefreshDatabase;

    private Tema $kepemimpinan;

    private User $spesialis;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AcuanSeeder::class);
        $this->kepemimpinan = Tema::where('kode', 'kepemimpinan')->firstOrFail();
        $this->spesialis = User::factory()->create(['tema_id' => $this->kepemimpinan->id]);
    }

    private function kat(): int
    {
        return KategoriKegiatan::where('kode', 'implementasi')->value('id');
    }

    /** @return array<string, mixed> */
    private function sub(array $ekstra = []): array
    {
        return ['id' => null, 'k' => 'a', 'nama' => 'Workshop literasi'] + $ekstra;
    }

    private function simpan(array $sub): array
    {
        return $this->actingAs($this->spesialis)->postJson("/susun/tema/{$this->kepemimpinan->id}", ['baris' => [[
            'kategori' => $this->kat(), 'strategi' => [], 'sub' => $sub,
        ]]])->assertOk()->json();
    }

    private function muatSub(): array
    {
        $baris = $this->actingAs($this->spesialis)->getJson("/susun/tema/{$this->kepemimpinan->id}")->json('baris');

        return collect($baris)->firstWhere('kategori', $this->kat())['sub'][0];
    }

    public function test_pilihan_bulan_mengikuti_tahun_fiskal(): void
    {
        $p = AwpService::pilihanSub(TahunFiskal::where('kode', 'FY3')->firstOrFail());
        $this->assertCount(12, $p['bulan']);
        $this->assertSame('2026-07', $p['bulan'][0]['nilai']);
        $this->assertSame('2027-06', $p['bulan'][11]['nilai']);
        $this->assertArrayHasKey('workshop', $p['tipe']);
        $this->assertArrayHasKey('berjalan', $p['status']);
    }

    public function test_rincian_tersimpan_dan_dibaca_kembali(): void
    {
        $r = $this->simpan([$this->sub(['tipe' => 'workshop', 'status' => 'berjalan', 'rencana' => '2026-09', 'realisasi' => '2026-10'])]);
        $this->assertSame(1, $r['jumlah']);

        $row = SubKegiatan::firstOrFail();
        $this->assertSame('workshop', $row->tipe);
        $this->assertSame('berjalan', $row->status);
        $this->assertSame('2026-09-01', substr((string) $row->bulan_rencana, 0, 10));

        $muat = $this->muatSub();
        $this->assertSame('workshop', $muat['tipe']);
        $this->assertSame('berjalan', $muat['status']);
        $this->assertSame('2026-09', $muat['rencana']);
        $this->assertSame('2026-10', $muat['realisasi']);
    }

    public function test_nilai_di_luar_pilihan_dibuang_dan_nama_tetap_sah(): void
    {
        $this->simpan([$this->sub(['tipe' => 'tidak_ada', 'status' => 'x', 'rencana' => '2030-01', 'realisasi' => 'bukan-bulan'])]);

        $muat = $this->muatSub();
        $this->assertSame('Workshop literasi', $muat['nama']);
        $this->assertNull($muat['tipe']);
        $this->assertNull($muat['status']);
        $this->assertNull($muat['rencana']);
        $this->assertNull($muat['realisasi']);
    }

    public function test_rincian_dikosongkan_bisa_dan_tidak_memaksa_nama_ulang(): void
    {
        $this->simpan([$this->sub(['tipe' => 'diskusi', 'status' => 'selesai'])]);
        $id = SubKegiatan::firstOrFail()->id;

        $this->simpan([['id' => $id, 'k' => null, 'nama' => 'Workshop literasi', 'tipe' => null, 'status' => null, 'rencana' => null, 'realisasi' => null]]);
        $row = SubKegiatan::findOrFail($id);
        $this->assertSame('Workshop literasi', $row->nama);
        $this->assertNull($row->tipe);
        $this->assertNull($row->status);
    }

    public function test_susun_mengirim_pilihan_rincian_ke_peramban(): void
    {
        $this->actingAs($this->spesialis)->get('/susun')->assertOk()->assertSee('"tipe"', false)->assertSee('"bulan"', false);
    }
}
