<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data acuan yang diedit Super Admin: tema, sub-kegiatan, strategi, dan marker.
 * Disimpan di database (bukan di kode) karena template workplan berubah hampir tiap tahun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tema', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('label', 150);              // "Penguatan kepemimpinan sekolah"
            $table->string('frasa', 150);              // pengganti [tema] di rumusan, huruf kecil
            $table->string('nama_kegiatan', 255);      // Activity Name di AWP
            $table->unsignedTinyInteger('urutan');
            $table->timestamp('awp_diubah_pada')->nullable();
            $table->unsignedBigInteger('awp_diubah_oleh')->nullable();
            $table->timestamps();
        });

        Schema::create('sub_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('area', 100);               // "System & Policy"
            $table->string('kode_hasil', 10);          // "U1"
            $table->text('rumusan');                   // rumusan kegiatan, memuat [tema]
            $table->text('hasil_unit');                // memuat [tema]
            $table->unsignedTinyInteger('urutan');
            $table->timestamps();
        });

        Schema::create('strategi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('label', 100);              // bisa diedit Super Admin
            $table->string('keterangan', 255)->nullable();
            $table->unsignedTinyInteger('urutan');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('marker_kelompok', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('judul', 150);              // "IO1 System & Policy"
            $table->unsignedTinyInteger('urutan');
            $table->timestamps();
        });

        Schema::create('marker', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marker_kelompok_id')->constrained('marker_kelompok');
            $table->string('periode', 30);             // "Dec 2026", ditulis apa adanya dari sumber
            $table->text('teks');                      // apa adanya dari Dashboard_Online_FY3, salah ketik dipertahankan
            $table->unsignedTinyInteger('urutan');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        // Kelompok marker yang tampil untuk tema tertentu.
        Schema::create('tema_marker_kelompok', function (Blueprint $table) {
            $table->foreignId('tema_id')->constrained('tema')->cascadeOnDelete();
            $table->foreignId('marker_kelompok_id')->constrained('marker_kelompok')->cascadeOnDelete();
            $table->primary(['tema_id', 'marker_kelompok_id']);
        });

        // Kelompok marker yang disarankan untuk pasangan tema x sub-kegiatan.
        Schema::create('saran_marker', function (Blueprint $table) {
            $table->foreignId('tema_id')->constrained('tema')->cascadeOnDelete();
            $table->foreignId('sub_kegiatan_id')->constrained('sub_kegiatan')->cascadeOnDelete();
            $table->foreignId('marker_kelompok_id')->constrained('marker_kelompok')->cascadeOnDelete();
            $table->primary(['tema_id', 'sub_kegiatan_id', 'marker_kelompok_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saran_marker');
        Schema::dropIfExists('tema_marker_kelompok');
        Schema::dropIfExists('marker');
        Schema::dropIfExists('marker_kelompok');
        Schema::dropIfExists('strategi');
        Schema::dropIfExists('sub_kegiatan');
        Schema::dropIfExists('tema');
    }
};
