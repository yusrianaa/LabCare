<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laboratorium', function (Blueprint $table): void {
            $table->string('kode_lab', 20)->nullable()->unique();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
        });

        $laboratoryIds = [];

        foreach (DB::table('labs')->orderBy('id')->get() as $legacyLab) {
            $legacyName = Str::lower(trim($legacyLab->nama_lab));
            $laboratory = DB::table('laboratorium')->get()->first(
                fn (object $row): bool => Str::lower(trim($row->nama_laboratorium)) === $legacyName
            );
            $laboratoryWithCode = DB::table('laboratorium')
                ->where('kode_lab', $legacyLab->kode_lab)
                ->first();

            if ($laboratoryWithCode && (! $laboratory || $laboratoryWithCode->id !== $laboratory->id)) {
                throw new RuntimeException("Lab code {$legacyLab->kode_lab} maps to different laboratory records.");
            }

            if ($laboratory) {
                if ($laboratory->kode_lab !== null && $laboratory->kode_lab !== $legacyLab->kode_lab) {
                    throw new RuntimeException("Laboratory {$legacyLab->nama_lab} has conflicting lab codes.");
                }

                if ($laboratory->lokasi !== null && $legacyLab->lokasi !== null && $laboratory->lokasi !== $legacyLab->lokasi) {
                    throw new RuntimeException("Laboratory {$legacyLab->nama_lab} has conflicting locations.");
                }

                if ($laboratory->kapasitas > 0 && $laboratory->kapasitas !== $legacyLab->kapasitas) {
                    throw new RuntimeException("Laboratory {$legacyLab->nama_lab} has conflicting capacities.");
                }

                DB::table('laboratorium')->where('id', $laboratory->id)->update([
                    'kode_lab' => $legacyLab->kode_lab,
                    'lokasi' => $laboratory->lokasi ?? $legacyLab->lokasi,
                    'kapasitas' => $laboratory->kapasitas ?: $legacyLab->kapasitas,
                    'status' => $legacyLab->status,
                ]);
                $laboratoryId = (int) $laboratory->id;
            } else {
                $laboratoryId = (int) $legacyLab->id;
                if (DB::table('laboratorium')->where('id', $laboratoryId)->exists()) {
                    $laboratoryId = (int) DB::table('laboratorium')->insertGetId([
                        'nama_laboratorium' => $legacyLab->nama_lab,
                        'lokasi' => $legacyLab->lokasi,
                        'kapasitas' => $legacyLab->kapasitas,
                        'kode_lab' => $legacyLab->kode_lab,
                        'status' => $legacyLab->status,
                        'created_at' => $legacyLab->created_at,
                        'updated_at' => $legacyLab->updated_at,
                    ]);
                } else {
                    DB::table('laboratorium')->insert([
                        'id' => $laboratoryId,
                        'nama_laboratorium' => $legacyLab->nama_lab,
                        'lokasi' => $legacyLab->lokasi,
                        'kapasitas' => $legacyLab->kapasitas,
                        'kode_lab' => $legacyLab->kode_lab,
                        'status' => $legacyLab->status,
                        'created_at' => $legacyLab->created_at,
                        'updated_at' => $legacyLab->updated_at,
                    ]);
                }
            }

            $laboratoryIds[(int) $legacyLab->id] = $laboratoryId;
        }

        $computerIds = [];

        foreach (DB::table('lab_computers')->orderBy('id')->get() as $legacyComputer) {
            $laboratoryId = $laboratoryIds[(int) $legacyComputer->lab_id]
                ?? throw new RuntimeException("Lab computer {$legacyComputer->id} references an unmapped lab.");
            $computer = DB::table('komputer')
                ->where('kode_komputer', $legacyComputer->nomor_unit)
                ->first();

            if ($computer) {
                if ((int) $computer->laboratorium_id !== $laboratoryId) {
                    throw new RuntimeException("Computer code {$legacyComputer->nomor_unit} belongs to different laboratories.");
                }

                if ($computer->spesifikasi !== null && $computer->spesifikasi !== $legacyComputer->spesifikasi) {
                    throw new RuntimeException("Computer {$legacyComputer->nomor_unit} has conflicting specifications.");
                }

                if ($computer->kondisi !== $legacyComputer->kondisi) {
                    throw new RuntimeException("Computer {$legacyComputer->nomor_unit} has conflicting conditions.");
                }

                DB::table('komputer')->where('id', $computer->id)->update([
                    'nama_komputer' => $computer->nama_komputer ?? $legacyComputer->nomor_unit,
                    'spesifikasi' => $computer->spesifikasi ?? $legacyComputer->spesifikasi,
                ]);
                $computerId = (int) $computer->id;
            } else {
                $computerId = (int) $legacyComputer->id;
                $attributes = [
                    'laboratorium_id' => $laboratoryId,
                    'kode_komputer' => $legacyComputer->nomor_unit,
                    'nama_komputer' => $legacyComputer->nomor_unit,
                    'spesifikasi' => $legacyComputer->spesifikasi,
                    'kondisi' => $legacyComputer->kondisi,
                    'created_at' => $legacyComputer->created_at,
                    'updated_at' => $legacyComputer->updated_at,
                ];

                if (DB::table('komputer')->where('id', $computerId)->exists()) {
                    $computerId = (int) DB::table('komputer')->insertGetId($attributes);
                } else {
                    DB::table('komputer')->insert(['id' => $computerId, ...$attributes]);
                }
            }

            $computerIds[(int) $legacyComputer->id] = $computerId;
        }

        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropForeign(['lab_id']);
        });
        Schema::table('reservation_details', function (Blueprint $table): void {
            $table->dropForeign(['lab_computer_id']);
        });
        Schema::table('lab_schedules', function (Blueprint $table): void {
            $table->dropForeign(['lab_id']);
        });

        $this->remapForeignKey('reservations', 'lab_id', $laboratoryIds);
        $this->remapForeignKey('lab_schedules', 'lab_id', $laboratoryIds);
        $this->remapForeignKey('reservation_details', 'lab_computer_id', $computerIds);

        Schema::table('reservations', function (Blueprint $table): void {
            $table->foreign('lab_id')->references('id')->on('laboratorium')->cascadeOnDelete();
        });
        Schema::table('reservation_details', function (Blueprint $table): void {
            $table->foreign('lab_computer_id')->references('id')->on('komputer')->restrictOnDelete();
        });
        Schema::table('lab_schedules', function (Blueprint $table): void {
            $table->foreign('lab_id')->references('id')->on('laboratorium')->cascadeOnDelete();
        });

        Schema::drop('lab_computers');
        Schema::drop('labs');
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropForeign(['lab_id']);
        });
        Schema::table('reservation_details', function (Blueprint $table): void {
            $table->dropForeign(['lab_computer_id']);
        });
        Schema::table('lab_schedules', function (Blueprint $table): void {
            $table->dropForeign(['lab_id']);
        });

        Schema::create('labs', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_lab', 20)->unique();
            $table->string('nama_lab', 100);
            $table->string('lokasi', 100)->nullable();
            $table->unsignedInteger('kapasitas');
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });
        Schema::create('lab_computers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lab_id')->constrained('labs')->cascadeOnDelete();
            $table->string('nomor_unit', 30);
            $table->string('spesifikasi', 255);
            $table->enum('kondisi', ['baik', 'perbaikan', 'rusak'])->default('baik');
            $table->timestamps();
            $table->unique(['lab_id', 'nomor_unit']);
        });

        foreach (DB::table('laboratorium')->orderBy('id')->get() as $laboratory) {
            DB::table('labs')->insert([
                'id' => $laboratory->id,
                'kode_lab' => $laboratory->kode_lab ?? 'LAB-'.$laboratory->id,
                'nama_lab' => $laboratory->nama_laboratorium,
                'lokasi' => $laboratory->lokasi,
                'kapasitas' => $laboratory->kapasitas,
                'status' => $laboratory->status,
                'created_at' => $laboratory->created_at,
                'updated_at' => $laboratory->updated_at,
            ]);
        }

        foreach (DB::table('komputer')->orderBy('id')->get() as $computer) {
            if (Str::length($computer->kode_komputer) > 30) {
                throw new RuntimeException("Computer code {$computer->kode_komputer} cannot fit in the legacy schema.");
            }

            if (Str::length((string) $computer->spesifikasi) > 255) {
                throw new RuntimeException("Computer {$computer->kode_komputer} specification cannot fit in the legacy schema.");
            }

            DB::table('lab_computers')->insert([
                'id' => $computer->id,
                'lab_id' => $computer->laboratorium_id,
                'nomor_unit' => $computer->kode_komputer,
                'spesifikasi' => $computer->spesifikasi ?? '',
                'kondisi' => $computer->kondisi,
                'created_at' => $computer->created_at,
                'updated_at' => $computer->updated_at,
            ]);
        }

        Schema::table('reservations', function (Blueprint $table): void {
            $table->foreign('lab_id')->references('id')->on('labs')->cascadeOnDelete();
        });
        Schema::table('reservation_details', function (Blueprint $table): void {
            $table->foreign('lab_computer_id')->references('id')->on('lab_computers')->restrictOnDelete();
        });
        Schema::table('lab_schedules', function (Blueprint $table): void {
            $table->foreign('lab_id')->references('id')->on('labs')->cascadeOnDelete();
        });

        Schema::table('laboratorium', function (Blueprint $table): void {
            $table->dropUnique(['kode_lab']);
            $table->dropColumn(['kode_lab', 'status']);
        });
    }

    private function remapForeignKey(string $table, string $column, array $mapping): void
    {
        if ($mapping === []) {
            return;
        }

        $cases = [];
        foreach ($mapping as $from => $to) {
            $cases[] = 'WHEN '.(int) $from.' THEN '.(int) $to;
        }

        $ids = implode(',', array_map('intval', array_keys($mapping)));
        DB::statement(
            "UPDATE {$table} SET {$column} = CASE {$column} ".implode(' ', $cases)
            ." ELSE {$column} END WHERE {$column} IN ({$ids})"
        );
    }
};
