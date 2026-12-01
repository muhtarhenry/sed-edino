<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Koreksi Tahap 4 (dari Amat): pagu unit dibagi ke kode budget (budget line), bukan ke tema.
 * Setiap budget line masuk satu tema; satu tema bisa punya lebih dari satu budget line.
 * PIC budget line diwarisi dari PIC tema, sehingga kolom pic_user_id dihapus.
 */
return new class extends Migration
{
    /** nama budget line => kode tema (yang jelas dari nama) */
    private const TEMA_AWAL = [
        'Educational Leadership' => 'kepemimpinan',
        'Character Education' => 'karakter',
        'Literacy' => 'literasi',
        'Numeracy' => 'numerasi',
    ];

    public function up(): void
    {
        Schema::table('budget_line', function (Blueprint $table) {
            $table->foreignId('tema_id')->nullable()->after('fy_id')->constrained('tema')->nullOnDelete();
            $table->dropConstrainedForeignId('pic_user_id');
        });

        foreach (self::TEMA_AWAL as $nama => $kodeTema) {
            $temaId = DB::table('tema')->where('kode', $kodeTema)->value('id');
            if ($temaId) {
                DB::table('budget_line')->where('nama', $nama)->update(['tema_id' => $temaId]);
            }
        }

        Schema::table('tema', function (Blueprint $table) {
            $table->dropColumn('pagu_aud');
        });
    }

    public function down(): void
    {
        Schema::table('tema', function (Blueprint $table) {
            $table->decimal('pagu_aud', 14, 2)->nullable()->after('judul_awp');
        });
        Schema::table('budget_line', function (Blueprint $table) {
            $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dropConstrainedForeignId('tema_id');
        });
    }
};
