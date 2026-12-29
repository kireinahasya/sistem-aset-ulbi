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
        Schema::create('borrowings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->restrictOnDelete();
            $table->uuid('submission_key');
            $table->foreignId('room_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('room_manager', 100)->nullable();
            $table->string('borrower_name');
            $table->string('unit');
            $table->string('email');
            $table->string('phone', 30);
            $table->string('event_name');
            $table->text('purpose');
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedSmallInteger('jumlah_peserta')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('sarpras_letter_path')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('menunggu');
            $table->timestamps();

            $table->unique(['mahasiswa_id', 'submission_key']);
            $table->index(['mahasiswa_id', 'id']);
            $table->index(['tanggal', 'status', 'room_id']);
        });

        Schema::create('borrowing_equipment', function (Blueprint $table) {
            $table->foreignId('borrowing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->unsignedInteger('jumlah');
            $table->primary(['borrowing_id', 'equipment_id']);
            $table->index('equipment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('borrowing_equipment');
        Schema::dropIfExists('borrowings');
    }
};
