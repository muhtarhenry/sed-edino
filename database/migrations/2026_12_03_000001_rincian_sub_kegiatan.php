<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tahap 3: rincian sub-kegiatan (tipe, status, bulan rencana dan realisasi). Semua kolom opsional,
 * sehingga sub-kegiatan yang hanya bernama tetap sah (isian dibuat kasar dulu, rincian menyusul).
 * Bulan disimpan sebagai tanggal tanggal 1 pada bulan itu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sub_kegiatan', function (Blueprint $table) {
            $table->string('tipe', 30)->nullable()->after('nama');
            $table->string('status', 20)->nullable()->after('tipe');
            $table->date('bulan_rencana')->nullable()->after('status');
            $table->date('bulan_realisasi')->nullable()->after('bulan_rencana');
        });
    }

    public function down(): void
    {
        Schema::table('sub_kegiatan', function (Blueprint $table) {
            $table->dropColumn(['tipe', 'status', 'bulan_rencana', 'bulan_realisasi']);
        });
    }
};
