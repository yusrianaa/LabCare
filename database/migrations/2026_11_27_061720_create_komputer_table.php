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
        Schema::create('komputer', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratorium_id')
                ->constrained('laboratorium')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('kode_komputer')->unique();
            $table->string('nama_komputer')->nullable();
            $table->string('merk')->nullable();
            $table->text('spesifikasi')->nullable();
            $table->enum('kondisi', ['baik', 'rusak', 'perbaikan'])->default('baik');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('komputer');
    }
};
