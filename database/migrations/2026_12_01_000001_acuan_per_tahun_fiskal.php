<?php

use App\Support\MuatAcuan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keputusan 1 Des 2026:
 * - acuan dipilah: program (strategi, level) dan per tahun fiskal (tema, sub-kegiatan, Outcome Area, marker, pemetaan);
 * - marker = Outcome Area x Level; pemetaan tema ke marker per marker (bukan per kelompok);
 * - tanda "disarankan" dihapus; hasil unit U1..U3 menjadi UO1..UO3.
 * Data yang sudah ada dipindahkan; id marker dan baris AWP tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahun_fiskal', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();   // FY3
            $table->date('mulai');
            $table->date('selesai');
            $table->boolean('aktif')->default(false);
            $table->timestamps();
        });

        Schema::create('marker_level', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('label', 100);
            $table->unsignedTinyInteger('urutan');
            $table->timestamps();
        });

        $fy3 = DB::table('tahun_fiskal')->insertGetId([
            'kode' => 'FY3', 'mulai' => '2026-07-01', 'selesai' => '2027-06-30', 'aktif' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach (['tema', 'sub_kegiatan', 'marker_kelompok'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->foreignId('fy_id')->nullable()->after('id')->constrained('tahun_fiskal');
            });
            DB::table($tabel)->update(['fy_id' => $fy3]);
            Schema::table($tabel, function (Blueprint $table) use ($tabel) {
                $table->dropUnique($tabel.'_kode_unique');
                $table->unique(['fy_id', 'kode']);
            });
        }

        Schema::table('marker', function (Blueprint $table) {
            $table->foreignId('marker_level_id')->nullable()->after('marker_kelompok_id')->constrained('marker_level');
            $table->string('periode', 30)->nullable()->change();
        });

        Schema::create('tema_marker', function (Blueprint $table) {
            $table->foreignId('tema_id')->constrained('tema')->cascadeOnDelete();
            $table->foreignId('marker_id')->constrained('marker')->cascadeOnDelete();
            $table->primary(['tema_id', 'marker_id']);
        });

        // Pemetaan lama per kelompok menjadi pemetaan per marker (perilaku sekarang dipertahankan).
        DB::statement('INSERT INTO tema_marker (tema_id, marker_id)
            SELECT x.tema_id, m.id FROM tema_marker_kelompok x JOIN marker m ON m.marker_kelompok_id = x.marker_kelompok_id');

        DB::table('sub_kegiatan')->where('kode_hasil', 'like', 'U_')->update(['kode_hasil' => DB::raw("REPLACE(kode_hasil, 'U', 'UO')")]);

        Schema::dropIfExists('saran_marker');
        Schema::dropIfExists('tema_marker_kelompok');

        // Muat Outcome Area dan marker FY3; marker lama dipindah ke area dan levelnya menurut teks.
        if (DB::table('tema')->exists()) {
            (new MuatAcuan)->jalankan();
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi ini tidak bisa dibatalkan; pulihkan dari cadangan database.');
    }
};
