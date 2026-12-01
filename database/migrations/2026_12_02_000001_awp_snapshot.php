<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tahap 2: snapshot AWP SED agar dapat dibandingkan (mis. sebelum dan sesudah masukan Direktur).
 * Isi disimpan sebagai salinan tampilan (teks, bukan id), sehingga tetap terbaca walau acuan berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('awp_snapshot', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fy_id')->constrained('tahun_fiskal');
            $table->unsignedTinyInteger('semester');          // 1 = Jul-Des, 2 = Jan-Jun
            $table->string('catatan', 255)->nullable();
            $table->json('isi');
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('awp_snapshot');
    }
};
