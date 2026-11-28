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
        Schema::create('jadwal_penggunaan', function (Blueprint $table) {
            $table->id();

            $table->timestamps();

            $table->foreignId('laboratorium_id')
                ->constrained('laboratorium')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->date('tanggal_penggunaan');
            $table->time('waktu_mulai');
            $table->time('waktu_selesai');
            $table->string('keperluan', 1000);
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak', 'selesai', 'dibatalkan'])
                ->default('menunggu');
            $table->timestamps();

            $table->index(['laboratorium_id', 'tanggal_penggunaan', 'status']);

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_penggunaan');
    }
};
