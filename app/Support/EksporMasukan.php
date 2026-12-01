<?php

namespace App\Support;

use App\Models\Masukan;

/** Masukan berstatus Baru sebagai daftar tugas Markdown, untuk dibaca di sesi Claude Code berikutnya. */
class EksporMasukan
{
    public function markdown(): string
    {
        $daftar = Masukan::with(['user', 'tema'])->where('status', 'baru')->oldest()->get();
        $baris = [
            '# Masukan berstatus Baru',
            '',
            'Diekspor '.Waktu::tampil(now()).'. Jumlah: '.$daftar->count().'.',
            'Status tidak berubah karena ekspor; ubah di halaman Masukan (/masukan) setelah dikerjakan.',
            '',
        ];
        if ($daftar->isEmpty()) {
            $baris[] = 'Tidak ada masukan baru.';
        }
        foreach ($daftar as $m) {
            $baris[] = "- [ ] **#{$m->id} · ".Masukan::JENIS[$m->jenis]."** · `{$m->url}`".($m->route ? " (route `{$m->route}`)" : '');
            $baris[] = '  - Elemen: '.($m->selector ? "`{$m->selector}`".($m->teks_elemen ? " — teks: \"{$m->teks_elemen}\"" : '') : 'catatan bebas');
            $baris[] = '  - Dari: '.($m->user?->name ?? '-').($m->tema ? " · tema {$m->tema->label}" : '').($m->layar ? " · layar {$m->layar}" : '').' · '.Waktu::tampil($m->created_at);
            foreach (preg_split('/\R/u', trim($m->isi)) as $i => $l) {
                $baris[] = ($i === 0 ? '  - Isi: ' : '    ').$l;
            }
            $baris[] = '';
        }

        return implode("\n", $baris)."\n";
    }
}
