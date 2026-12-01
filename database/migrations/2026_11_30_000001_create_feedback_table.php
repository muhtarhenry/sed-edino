<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Masukan pengguna tentang aplikasi (alat pengembangan, bukan fitur program; pengecualian prinsip baris AWP).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('jenis', 20);                  // tampilan | proses | data
            $table->text('isi');
            $table->string('status', 20)->default('baru'); // baru | dikerjakan | selesai
            $table->string('url', 500);
            $table->string('route', 100)->nullable();
            $table->string('selector', 500)->nullable();   // kosong = catatan bebas
            $table->string('teks_elemen', 150)->nullable();
            $table->foreignId('tema_id')->nullable()->constrained('tema')->nullOnDelete();
            $table->string('layar', 20)->nullable();       // "1366x768"
            $table->timestamps();
            $table->index(['status', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback');
    }
};
