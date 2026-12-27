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
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->string('kode_logistik', 50)->unique();
            $table->string('slug', 80)->unique();
            $table->string('nama_logistik');
            $table->string('kategori', 60)->nullable();
            $table->string('satuan', 30)->default('unit');
            $table->string('isi_set', 150)->nullable();
            $table->string('pengelola', 100)->nullable();
            $table->string('lokasi_simpan', 150)->nullable();
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('layak_pakai')->default(0);
            $table->unsignedInteger('rusak')->default(0);
            $table->unsignedInteger('dalam_perbaikan')->default(0);
            $table->unsignedInteger('minimum_contoh')->default(0);
            $table->unsignedInteger('sedang_dipinjam')->default(0);
            $table->unsignedInteger('siap_pinjam')->default(0);
            $table->date('tanggal_update')->nullable();
            $table->string('status_data', 60)->nullable();
            $table->timestamps();

            $table->index('kategori');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};
