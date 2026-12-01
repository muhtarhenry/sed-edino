<?php

namespace App\Http\Controllers;

use App\Awp\AwpService;
use App\Models\TahunFiskal;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Menu AWP SED: gabungan keempat tema, hanya baca, untuk semua pengguna. */
class AwpSedController extends Controller
{
    public function __construct(private AwpService $awp) {}

    public function index(): View
    {
        $fy = TahunFiskal::aktif();

        return view('awp', [
            'tabel' => $this->awp->ringkas($this->awp->tabelSed()),
            'semester' => $fy->labelSemester(now()->timezone(config('app.zona_tampil'))),
        ]);
    }

    public function csv(): StreamedResponse
    {
        $tabel = $this->awp->tabelSed();
        $nama = 'AWP_SED_'.now()->timezone(config('app.zona_tampil'))->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($tabel) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($f, ['Tema', 'No', 'Kategori', 'Activity Name', 'Strategi', 'Activity Description', 'Hasil yang diharapkan', 'Daftar Sub-Kegiatan',
                'EOPO & IO', 'Progress Markers', 'External Partners', 'G', 'D', 'SI', 'CC']);
            foreach ($tabel as $t) {
                foreach ($t['baris'] as $r) {
                    fputcsv($f, [
                        $t['tema']->label, $r['no'], $r['kategori'], $r['nama'], implode('; ', $r['strategi']), $r['deskripsi'], $r['hasil'],
                        implode('; ', $r['sub']), implode('; ', $r['eopo']),
                        $r['grup']->map(fn ($g) => $g['judul'].': '.$g['marker']->map(fn ($m) => AwpService::teksMarker($m))->implode(' | '))->implode(' || '),
                        implode('; ', $r['mitra']), $r['g'], $r['d'], $r['si'], $r['cc'],
                    ]);
                }
            }
            fclose($f);
        }, $nama, ['Content-Type' => 'text/csv; charset=utf-8']);
    }
}
