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
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('kode_ruangan', 50)->unique();
            $table->string('slug', 80)->unique();
            $table->string('nama_ruangan');
            $table->string('pengelola', 100)->nullable();
            $table->string('gedung', 150)->nullable();
            $table->string('lantai', 20)->nullable();
            $table->string('jenis_tempat', 60)->nullable();
            $table->string('lokasi', 200)->nullable();
            $table->unsignedSmallInteger('kapasitas_orang')->default(0);
            $table->text('fasilitas_bawaan')->nullable();
            $table->json('fasilitas')->nullable();
            $table->string('perangkat_presentasi', 30)->nullable();
            $table->string('status_operasional', 30)->default('aktif');
            $table->string('status_peminjaman', 30)->default('boleh_dipinjam');
            $table->text('alasan_blacklist')->nullable();
            $table->string('status_data', 60)->nullable();
            $table->string('status_data_fasilitas', 60)->nullable();
            $table->string('foto_ruangan')->nullable();
            $table->timestamps();

            $table->index(['gedung', 'lantai']);
            $table->index('status_peminjaman');
            $table->index('kapasitas_orang');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
