<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baris AWP = satu kombinasi tema x sub-kegiatan x strategi. Pusat logika aplikasi:
 * kegiatan, anggaran, dan bukti di tahap berikutnya menempel pada id baris ini, jadi id dijaga tetap
 * (baris diperbarui di tempat, tidak dihapus lalu dibuat ulang).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tema', function (Blueprint $table) {
            $table->foreign('awp_diubah_oleh')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('awp_baris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tema_id')->constrained('tema');
            $table->foreignId('sub_kegiatan_id')->constrained('sub_kegiatan');
            $table->foreignId('strategi_id')->constrained('strategi');
            $table->json('mitra');                     // daftar nama mitra eksternal
            $table->boolean('g')->default(false);      // Gender Equality
            $table->boolean('d')->default(false);      // Disability
            $table->boolean('si')->default(false);     // Social Inclusion
            $table->boolean('c')->default(false);      // Climate Change
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['tema_id', 'sub_kegiatan_id', 'strategi_id']);
        });

        Schema::create('awp_baris_marker', function (Blueprint $table) {
            $table->foreignId('awp_baris_id')->constrained('awp_baris')->cascadeOnDelete();
            $table->foreignId('marker_id')->constrained('marker');
            $table->primary(['awp_baris_id', 'marker_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('awp_baris_marker');
        Schema::dropIfExists('awp_baris');
        Schema::table('tema', function (Blueprint $table) {
            $table->dropForeign(['awp_diubah_oleh']);
        });
    }
};
