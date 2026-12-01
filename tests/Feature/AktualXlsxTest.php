<?php

namespace Tests\Feature;

use App\Models\AktualAnggaran;
use App\Models\BudgetLine;
use App\Models\TahunFiskal;
use App\Models\User;
use Database\Seeders\AcuanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class AktualXlsxTest extends TestCase
{
    use RefreshDatabase;

    private BudgetLine $line;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AcuanSeeder::class);
        TahunFiskal::lupakan();
        $fy = TahunFiskal::where('kode', 'FY3')->firstOrFail();
        $this->line = BudgetLine::create(['fy_id' => $fy->id, 'nama' => 'Pemahaman Bacaan', 'kode' => 'BL-1', 'pemilik' => 'sed', 'anggaran_aud' => 1000, 'aktif' => true]);
        $this->admin = User::factory()->superAdmin()->create();
    }

    /** @param array<int, array<int, array{0:string, 1:string}>> $baris */
    private function berkas(array $baris): string
    {
        $sheet = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        foreach ($baris as $nomor => $sel) {
            $sheet .= '<row r="'.$nomor.'">';
            foreach ($sel as $kolom => [$tipe, $nilai]) {
                $ref = chr(64 + $kolom).$nomor;
                $sheet .= $tipe === 'str'
                    ? '<c r="'.$ref.'" t="inlineStr"><is><t>'.$nilai.'</t></is></c>'
                    : '<c r="'.$ref.'"><v>'.$nilai.'</v></c>';
            }
            $sheet .= '</row>';
        }
        $sheet .= '</sheetData></worksheet>';

        $path = tempnam(sys_get_temp_dir(), 'xlsx').'.xlsx';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();

        return $path;
    }

    public function test_unggah_aktual_xlsx_hanya_pratinjau_sampai_dikonfirmasi(): void
    {
        $path = $this->berkas([
            1 => [1 => ['str', 'Budget line'], 2 => ['str', '2026-09'], 3 => ['str', '2026-10']],
            2 => [1 => ['str', 'BL-1'], 2 => ['n', '6500.5'], 3 => ['n', '120']],
            3 => [1 => ['str', 'Tidak ada'], 2 => ['n', '1']],
        ]);
        $file = new UploadedFile($path, 'aktual.xlsx', null, null, true);

        $this->actingAs($this->admin)->post('/anggaran/aktual/unggah', ['berkas' => $file])->assertRedirect('/anggaran/aktual');
        $this->assertSame(0, AktualAnggaran::count());

        $pratinjau = session('aktual_pratinjau');
        $this->assertNotNull($pratinjau);
        $this->assertSame(['2026-09' => 6500.5, '2026-10' => 120.0], $pratinjau['baris'][0]['bulan']);
        $this->assertNotEmpty($pratinjau['galat']);

        $this->actingAs($this->admin)->put('/anggaran/aktual', [
            'aktual' => [$this->line->id => ['2026-09' => '6500.5', '2026-10' => '120']],
        ])->assertRedirect();
        $this->assertSame(2, AktualAnggaran::count());
        $this->assertSame(6500.5, (float) AktualAnggaran::where('bulan', '2026-09-01')->value('jumlah_aud'));
    }
}
