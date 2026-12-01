<?php

use App\Models\Kurs;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kurs disimpan per baris forecast dan aktual, supaya angka AUD laporan lama tidak berubah ketika kurs baru berlaku.
 * Baris yang sudah ada diberi kurs terkini (kurs yang dipakai saat itu tidak tercatat sebelumnya).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['forecast_anggaran', 'aktual_anggaran'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->decimal('kurs_idr_per_aud', 12, 2)->nullable()->after('jumlah_idr');
            });
        }
        $kurs = Kurs::terkini()?->idr_per_aud;
        if ($kurs) {
            DB::table('forecast_anggaran')->whereNull('kurs_idr_per_aud')->update(['kurs_idr_per_aud' => $kurs]);
            DB::table('aktual_anggaran')->whereNull('kurs_idr_per_aud')->update(['kurs_idr_per_aud' => $kurs]);
        }
        foreach (['forecast_anggaran', 'aktual_anggaran'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->decimal('kurs_idr_per_aud', 12, 2)->nullable(false)->change();
            });
        }
    }

    public function down(): void
    {
        foreach (['forecast_anggaran', 'aktual_anggaran'] as $tabel) {
            Schema::table($tabel, fn (Blueprint $t) => $t->dropColumn('kurs_idr_per_aud'));
        }
    }
};
