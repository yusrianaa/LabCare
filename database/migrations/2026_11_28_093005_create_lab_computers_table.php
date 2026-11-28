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
        Schema::create('lab_computers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_id')->constrained('labs')->cascadeOnDelete();
            $table->string('nomor_unit', 30);
            $table->string('spesifikasi', 255);
            $table->enum('kondisi', ['baik', 'perbaikan', 'rusak'])->default('baik');
            $table->timestamps();

            $table->unique(['lab_id', 'nomor_unit']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_computers');
    }
};
