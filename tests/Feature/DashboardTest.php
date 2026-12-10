<?php

namespace Tests\Feature;

use App\Models\Computer;
use App\Models\Laboratory;
use App\Models\User;
use App\Models\UsageSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_statistics_and_reports_apply_date_status_and_lab_filters(): void
    {
        $laboratorium = Laboratory::create([
            'nama_laboratorium' => 'Lab Statistik',
            'kapasitas' => 20,
        ]);
        $otherLaboratorium = Laboratory::create([
            'nama_laboratorium' => 'Lab Lain',
            'kapasitas' => 10,
        ]);

        Computer::create([
            'laboratorium_id' => $laboratorium->id,
            'kode_komputer' => 'PC-BAIK',
            'kondisi' => 'baik',
        ]);
        Computer::create([
            'laboratorium_id' => $laboratorium->id,
            'kode_komputer' => 'PC-RUSAK',
            'kondisi' => 'rusak',
        ]);
        $outsidePeriod = Computer::create([
            'laboratorium_id' => $laboratorium->id,
            'kode_komputer' => 'PC-PERBAIKAN',
            'kondisi' => 'perbaikan',
        ]);
        $outsidePeriod->timestamps = false;
        $outsidePeriod->updated_at = now()->subDay();
        $outsidePeriod->save();
        Computer::create([
            'laboratorium_id' => $otherLaboratorium->id,
            'kode_komputer' => 'PC-LAIN',
            'kondisi' => 'rusak',
        ]);

        $pengguna = User::factory()->create(['role' => 'mahasiswa']);
        UsageSchedule::create([
            'laboratorium_id' => $laboratorium->id,
            'user_id' => $pengguna->id,
            'tanggal_penggunaan' => now()->toDateString(),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:00',
            'keperluan' => 'Praktikum statistik',
            'status' => 'selesai',
        ]);
        UsageSchedule::create([
            'laboratorium_id' => $laboratorium->id,
            'user_id' => $pengguna->id,
            'tanggal_penggunaan' => now()->subDay()->toDateString(),
            'waktu_mulai' => '11:00',
            'waktu_selesai' => '12:00',
            'keperluan' => 'Praktikum lama',
            'status' => 'menunggu',
        ]);

        $filters = [
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->toDateString(),
            'laboratorium_id' => $laboratorium->id,
        ];

        $this->actingAs($pengguna, 'sanctum');

        $this->getJson('/api/dashboard/statistik?'.http_build_query($filters))
            ->assertOk()
            ->assertJsonPath('laboratorium.total', 1)
            ->assertJsonPath('komputer.total', 2)
            ->assertJsonPath('kerusakan.total', 1)
            ->assertJsonPath('kerusakan.per_status.0.status', 'rusak')
            ->assertJsonPath('kerusakan.per_status.0.total', 1)
            ->assertJsonPath('penggunaan.total', 1)
            ->assertJsonPath('penggunaan.per_status.0.status', 'selesai');

        $this->getJson('/api/dashboard/rekap?'.http_build_query([
            ...$filters,
            'status_penggunaan' => 'selesai',
        ]))
            ->assertOk()
            ->assertJsonPath('rekap.kondisi_komputer.0.kondisi', 'baik')
            ->assertJsonPath('rekap.penggunaan_laboratorium.0.laboratorium_id', $laboratorium->id)
            ->assertJsonPath('rekap.penggunaan_laboratorium.0.total', 1)
            ->assertJsonPath('rekap.status_penggunaan.0.status', 'selesai');

        $this->getJson('/api/dashboard/statistik?q=PC-RUSAK')
            ->assertOk()
            ->assertJsonPath('komputer.total', 1)
            ->assertJsonPath('kerusakan.total', 1)
            ->assertJsonPath('penggunaan.total', 0);
    }

    public function test_dashboard_rejects_invalid_report_filters(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'mahasiswa']), 'sanctum');

        $this->getJson('/api/dashboard/rekap?'.http_build_query([
            'tanggal_mulai' => '2026-11-20',
            'tanggal_selesai' => '2026-11-19',
            'kondisi' => 'tidak-valid',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tanggal_selesai', 'kondisi']);
    }
}
