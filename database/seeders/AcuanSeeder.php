<?php

namespace Database\Seeders;

use App\Models\TahunFiskal;
use App\Support\MuatAcuan;
use Illuminate\Database\Seeder;

/** Memuat data acuan dari database/data/acuan.json; aman dijalankan berulang. */
class AcuanSeeder extends Seeder
{
    public function run(): void
    {
        (new MuatAcuan)->jalankan();
        TahunFiskal::lupakan();
    }
}
