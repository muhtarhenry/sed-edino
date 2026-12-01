<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi Amat: setiap kode budget (budget line) langsung punya PIC, tidak dipetakan ke tema.
 * Tema dari sebuah kode budget diturunkan dari tema PIC-nya. Kolom tema_id pada budget line dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budget_line', function (Blueprint $table) {
            $table->foreignId('pic_user_id')->nullable()->after('anggaran_aud')->constrained('users')->nullOnDelete();
        });

        // Kode budget yang sudah masuk tema mendapat PIC spesialis tema itu.
        foreach (DB::table('budget_line')->whereNotNull('tema_id')->get() as $line) {
            $pic = DB::table('users')->where('tema_id', $line->tema_id)->where('peran', 'spesialis')->orderBy('id')->value('id');
            if ($pic) {
                DB::table('budget_line')->where('id', $line->id)->update(['pic_user_id' => $pic]);
            }
        }

        Schema::table('budget_line', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tema_id');
        });
    }

    public function down(): void
    {
        Schema::table('budget_line', function (Blueprint $table) {
            $table->foreignId('tema_id')->nullable()->after('fy_id')->constrained('tema')->nullOnDelete();
            $table->dropConstrainedForeignId('pic_user_id');
        });
    }
};
