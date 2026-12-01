<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Laporan actual dari manajemen per budget line dalam AUD, jadi tidak perlu kurs. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aktual_anggaran', function (Blueprint $table) {
            $table->dropColumn('kurs_idr_per_aud');
            $table->renameColumn('jumlah_idr', 'jumlah_aud');
        });
    }

    public function down(): void
    {
        Schema::table('aktual_anggaran', function (Blueprint $table) {
            $table->renameColumn('jumlah_aud', 'jumlah_idr');
            $table->decimal('kurs_idr_per_aud', 12, 2)->nullable();
        });
    }
};
