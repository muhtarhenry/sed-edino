<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pengguna didaftarkan Super Admin (nama, email Gmail, peran, tema).
     * Masuk hanya lewat Google; tidak ada kata sandi aplikasi.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 191)->unique();        // disimpan huruf kecil
            $table->string('peran', 20)->default('spesialis'); // super_admin | spesialis
            $table->foreignId('tema_id')->nullable()->constrained('tema');
            $table->boolean('aktif')->default(true);
            $table->string('google_id', 64)->nullable()->unique(); // diisi saat pertama kali masuk
            $table->timestamp('terakhir_masuk_pada')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
