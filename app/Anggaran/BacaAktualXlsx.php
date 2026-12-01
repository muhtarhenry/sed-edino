<?php

namespace App\Anggaran;

use App\Models\BudgetLine;
use App\Models\TahunFiskal;
use DOMDocument;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/**
 * Membaca berkas aktual spending (.xlsx) untuk satu tahun fiskal.
 * Format yang diterima (sheet pertama):
 * - baris pertama: judul; kolom A berisi kode budget atau nama budget line;
 * - kolom berikutnya: bulan dalam format "2026-07" atau tanggal Excel; isi angka AUD.
 * Hasilnya berupa pratinjau; tidak ada yang disimpan sebelum Super Admin mengonfirmasi.
 */
class BacaAktualXlsx
{
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    /**
     * @return array{baris: list<array{line:int, nama:string, bulan:array<string, float>}>, galat: list<string>}
     */
    public function baca(string $berkas, TahunFiskal $fy): array
    {
        $zip = new ZipArchive;
        if ($zip->open($berkas) !== true) {
            throw new RuntimeException('Berkas tidak bisa dibuka sebagai .xlsx.');
        }
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $teks = $this->teksBersama($zip);
        $zip->close();
        if ($sheet === false) {
            throw new RuntimeException('Berkas tidak punya lembar pertama yang terbaca.');
        }

        $dom = new DOMDocument;
        $dom->loadXML($sheet);
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('m', self::NS);

        $grid = [];
        foreach ($xp->query('//m:sheetData/m:row') as $row) {
            foreach ($xp->query('m:c', $row) as $c) {
                [$kolom] = $this->alamat($c->getAttribute('r'));
                $grid[(int) $row->getAttribute('r')][$kolom] = $this->nilai($c, $xp, $teks);
            }
        }

        $bulanSah = AnggaranService::bulanFy($fy);
        $lines = BudgetLine::where('fy_id', $fy->id)->get();
        $galat = [];
        $header = $grid[1] ?? [];
        $bulanKolom = [];
        foreach ($header as $kolom => $_) {
            if ($kolom === 1) {
                continue;
            }
            $bulan = $this->bulan($grid[1][$kolom] ?? null);
            if ($bulan !== null && ! in_array($bulan, $bulanSah, true)) {
                $galat[] = "Bulan {$bulan} di luar tahun fiskal {$fy->kode}; kolom diabaikan.";
            } elseif ($bulan !== null) {
                $bulanKolom[$kolom] = $bulan;
            }
        }
        if (! $bulanKolom) {
            $galat[] = 'Tidak ada kolom bulan yang dikenali di baris pertama (contoh: 2026-07).';
        }

        $baris = [];
        foreach ($grid as $nomor => $cells) {
            if ($nomor === 1) {
                continue;
            }
            $kunci = trim((string) ($cells[1] ?? ''));
            if ($kunci === '') {
                continue;
            }
            $line = $lines->first(fn ($l) => ($l->kode && strcasecmp($l->kode, $kunci) === 0) || strcasecmp($l->nama, $kunci) === 0);
            if (! $line) {
                $galat[] = "Baris {$nomor}: \"{$kunci}\" bukan kode budget atau nama budget line di {$fy->kode}.";

                continue;
            }
            $bulan = [];
            foreach ($bulanKolom as $kolom => $b) {
                $v = $cells[$kolom] ?? null;
                if ($v === null || $v === '') {
                    continue;
                }
                if (! is_numeric($v) || (float) $v < 0) {
                    $galat[] = "Baris {$nomor}, bulan {$b}: nilai \"{$v}\" bukan angka nol atau lebih.";

                    continue;
                }
                $bulan[$b] = round((float) $v, 2);
            }
            if ($bulan) {
                $baris[] = ['line' => $line->id, 'nama' => $line->nama, 'bulan' => $bulan];
            }
        }

        return ['baris' => $baris, 'galat' => $galat];
    }

    /** @return array<int, string> teks bersama (sharedStrings) */
    private function teksBersama(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }
        $dom = new DOMDocument;
        $dom->loadXML($xml);
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('m', self::NS);
        $hasil = [];
        foreach ($xp->query('//m:si') as $si) {
            $hasil[] = implode('', array_map(fn ($t) => $t->textContent, iterator_to_array($xp->query('.//m:t', $si))));
        }

        return $hasil;
    }

    /** @return array{0:int, 1:int} kolom (1-based) dan baris */
    private function alamat(string $ref): array
    {
        preg_match('/^([A-Z]+)(\d+)$/', $ref, $m);
        $kolom = 0;
        foreach (str_split($m[1] ?? 'A') as $huruf) {
            $kolom = $kolom * 26 + (ord($huruf) - 64);
        }

        return [$kolom, (int) ($m[2] ?? 0)];
    }

    private function nilai(\DOMElement $c, DOMXPath $xp, array $teks): mixed
    {
        $tipe = $c->getAttribute('t');
        if ($tipe === 'inlineStr') {
            return trim(implode('', array_map(fn ($t) => $t->textContent, iterator_to_array($xp->query('.//m:t', $c)))));
        }
        $v = $xp->query('m:v', $c)->item(0)?->textContent;
        if ($v === null || $v === '') {
            return null;
        }
        if ($tipe === 's') {
            return trim($teks[(int) $v] ?? '');
        }
        if ($tipe === 'str') {
            return trim($v);
        }

        return is_numeric($v) ? (float) $v : $v;
    }

    /** Bulan dari teks "2026-07" atau nomor seri tanggal Excel; null bila bukan bulan. */
    private function bulan(mixed $v): ?string
    {
        if (is_string($v) && preg_match('/^(\d{4})-(\d{2})$/', trim($v), $m)) {
            return $m[1].'-'.$m[2];
        }
        if (is_float($v) && $v > 40000 && $v < 60000) {
            return gmdate('Y-m', (int) (($v - 25569) * 86400));
        }

        return null;
    }
}
