<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->string('npm', 9)->unique();
            $table->string('nama_mahasiswa');
            $table->string('email')->unique();
            $table->string('program_studi');
            $table->string('kode_prodi', 10)->nullable();
            $table->unsignedSmallInteger('angkatan')->nullable();
            $table->string('status_mahasiswa', 30)->default('aktif');
            $table->string('organisasi')->nullable();
            $table->unsignedTinyInteger('jumlah_organisasi')->default(0);
            $table->string('kategori_keikutsertaan', 60)->nullable();
            $table->string('school', 120)->nullable();
            $table->string('status_data', 60)->nullable();

            // Kolom auth disiapkan nullable untuk tahap login/autentikasi berikutnya.
            $table->string('password')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();

            $table->timestamps();

            $table->index('program_studi');
            $table->index('angkatan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mahasiswa');
    }
};
