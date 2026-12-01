<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tahap 4: anggaran. Sumber angka forecast dan aktual dalam IDR (PAB dan TR); ringkasan dalam AUD memakai kurs terkini.
 * - kurs: IDR per AUD, berlaku mulai tanggal tertentu, bisa diubah Super Admin;
 * - budget line: kode anggaran yang dipegang SED atau unit lain, ada PIC, bisa dinonaktifkan;
 * - pagu unit (tahun fiskal) dan pagu tema (tema), keduanya dalam AUD;
 * - forecast per sub-kegiatan, per budget line, per bulan; aktual per budget line per bulan laporan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kurs', function (Blueprint $table) {
            $table->id();
            $table->date('berlaku_mulai');
            $table->decimal('idr_per_aud', 12, 2);
            $table->string('catatan', 255)->nullable();
            $table->timestamps();
            $table->unique('berlaku_mulai');
        });

        Schema::create('budget_line', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fy_id')->constrained('tahun_fiskal');
            $table->string('nama', 150);
            $table->string('kode', 40)->nullable();
            $table->string('pemilik', 10)->default('sed');       // sed | lain
            $table->decimal('anggaran_aud', 14, 2)->nullable();
            $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->unique(['fy_id', 'nama']);
        });

        Schema::table('tahun_fiskal', function (Blueprint $table) {
            $table->decimal('pagu_unit_aud', 14, 2)->nullable()->after('aktif');
        });
        Schema::table('tema', function (Blueprint $table) {
            $table->decimal('pagu_aud', 14, 2)->nullable()->after('judul_awp');
        });

        Schema::create('forecast_anggaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_kegiatan_id')->constrained('sub_kegiatan')->cascadeOnDelete();
            $table->foreignId('budget_line_id')->constrained('budget_line');
            $table->date('bulan');                                // tanggal 1 pada bulan itu
            $table->decimal('jumlah_idr', 18, 2)->default(0);
            $table->timestamps();
            $table->unique(['sub_kegiatan_id', 'budget_line_id', 'bulan']);
        });

        Schema::create('aktual_anggaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_line_id')->constrained('budget_line')->cascadeOnDelete();
            $table->date('bulan');                                // bulan laporan, bukan bulan kegiatan
            $table->decimal('jumlah_idr', 18, 2)->default(0);
            $table->timestamps();
            $table->unique(['budget_line_id', 'bulan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aktual_anggaran');
        Schema::dropIfExists('forecast_anggaran');
        Schema::table('tema', fn (Blueprint $t) => $t->dropColumn('pagu_aud'));
        Schema::table('tahun_fiskal', fn (Blueprint $t) => $t->dropColumn('pagu_unit_aud'));
        Schema::dropIfExists('budget_line');
        Schema::dropIfExists('kurs');
    }
};
