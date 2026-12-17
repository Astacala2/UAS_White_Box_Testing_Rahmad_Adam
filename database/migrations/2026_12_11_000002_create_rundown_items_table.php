<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Baris kegiatan rundown, dikaitkan ke satu acara.
     */
    public function up(): void
    {
        Schema::create('rundown_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('keterangan_hari')->nullable();
            $table->string('waktu_mulai_khusus', 5)->nullable();
            $table->string('kegiatan');
            $table->text('deskripsi_kegiatan');
            $table->unsignedInteger('durasi')->default(1);
            $table->string('pic');
            $table->unsignedInteger('urutan')->default(1);
            $table->timestamps();

            $table->index(['event_id', 'tanggal', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rundown_items');
    }
};
