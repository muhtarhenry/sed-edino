<?php

namespace App\Console\Commands;

use App\Support\EksporMasukan;
use Illuminate\Console\Command;

class EksporMasukanCommand extends Command
{
    protected $signature = 'edino:masukan {--berkas=docs/masukan-baru.md : Lokasi berkas hasil, relatif ke folder aplikasi}';

    protected $description = 'Ekspor masukan berstatus Baru sebagai daftar tugas Markdown (status tidak diubah)';

    public function handle(EksporMasukan $ekspor): int
    {
        $isi = $ekspor->markdown();
        $berkas = base_path((string) $this->option('berkas'));
        if (! is_dir(dirname($berkas))) {
            mkdir(dirname($berkas), 0775, true);
        }
        file_put_contents($berkas, $isi);
        $this->line($isi);
        $this->info('Tersimpan di '.$berkas);

        return self::SUCCESS;
    }
}
