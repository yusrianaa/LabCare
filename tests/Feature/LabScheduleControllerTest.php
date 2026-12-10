<?php

namespace Tests\Feature;

use App\Models\LabSchedule;
use App\Models\Laboratory;
use App\Models\Reservation;
use App\Models\UsageSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LabScheduleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_weekly_schedule_api_uses_weekly_schedule_model_for_crud(): void
    {
        $laboratory = Laboratory::create([
            'nama_laboratorium' => 'Laboratorium Mingguan',
            'kapasitas' => 20,
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']), 'sanctum');

        $this->postJson('/api/lab-schedules', [
            'lab_id' => $laboratory->id,
            'hari' => 'senin',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'kegiatan' => 'Praktikum rutin',
            'penanggung_jawab' => 'Dosen Pengampu',
        ])
            ->assertCreated()
            ->assertJsonPath('data.laboratory.id', $laboratory->id)
            ->assertJsonPath('data.hari', 'senin');

        $schedule = LabSchedule::firstOrFail();
        $this->assertDatabaseCount('jadwal_penggunaan', 0);

        $this->getJson('/api/lab-schedules')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $schedule->id);

        $this->getJson("/api/lab-schedules/{$schedule->id}")
            ->assertOk()
            ->assertJsonPath('data.kegiatan', 'Praktikum rutin');

        $this->putJson("/api/lab-schedules/{$schedule->id}", [
            'kegiatan' => 'Praktikum lanjutan',
        ])
            ->assertOk()
            ->assertJsonPath('data.kegiatan', 'Praktikum lanjutan');

        $this->deleteJson("/api/lab-schedules/{$schedule->id}")
            ->assertOk();

        $this->assertDatabaseMissing('lab_schedules', ['id' => $schedule->id]);
    }

    public function test_weekly_schedule_update_rejects_a_start_time_after_the_existing_end_time(): void
    {
        $laboratory = Laboratory::create([
            'nama_laboratorium' => 'Laboratorium Waktu',
            'kapasitas' => 20,
        ]);
        $schedule = LabSchedule::create([
            'lab_id' => $laboratory->id,
            'hari' => 'selasa',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'kegiatan' => 'Praktikum rutin',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']), 'sanctum');

        $this->patchJson("/api/lab-schedules/{$schedule->id}", [
            'jam_mulai' => '10:30',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('jam_selesai');

        $this->assertDatabaseHas('lab_schedules', [
            'id' => $schedule->id,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
        ]);
    }

    public function test_weekly_schedule_creation_rejects_overlapping_weekly_slots_but_allows_adjacent_times(): void
    {
        $laboratory = Laboratory::create([
            'nama_laboratorium' => 'Laboratorium Slot Mingguan',
            'kapasitas' => 20,
        ]);
        LabSchedule::create([
            'lab_id' => $laboratory->id,
            'hari' => 'selasa',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'kegiatan' => 'Praktikum pertama',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']), 'sanctum');

        $this->postJson('/api/lab-schedules', [
            'lab_id' => $laboratory->id,
            'hari' => 'selasa',
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'kegiatan' => 'Praktikum bertabrakan',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('jam_mulai');

        $this->postJson('/api/lab-schedules', [
            'lab_id' => $laboratory->id,
            'hari' => 'selasa',
            'jam_mulai' => '11:00',
            'jam_selesai' => '12:00',
            'kegiatan' => 'Praktikum setelahnya',
        ])->assertCreated();
    }

    public function test_weekly_schedule_creation_rejects_overlapping_future_reservations_and_usage(): void
    {
        $laboratory = Laboratory::create([
            'nama_laboratorium' => 'Laboratorium Jadwal Tanggal',
            'kapasitas' => 20,
        ]);
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $date = now()->next(Carbon::MONDAY)->toDateString();

        Reservation::create([
            'user_id' => $user->id,
            'lab_id' => $laboratory->id,
            'tanggal_pakai' => $date,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'keperluan' => 'Reservasi mendatang',
            'jumlah_peserta' => 5,
            'status' => 'pending',
        ]);
        UsageSchedule::create([
            'laboratorium_id' => $laboratory->id,
            'user_id' => $user->id,
            'tanggal_penggunaan' => $date,
            'waktu_mulai' => '11:00',
            'waktu_selesai' => '12:00',
            'keperluan' => 'Penggunaan mendatang',
            'status' => 'menunggu',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']), 'sanctum');

        $this->postJson('/api/lab-schedules', [
            'lab_id' => $laboratory->id,
            'hari' => 'senin',
            'jam_mulai' => '09:30',
            'jam_selesai' => '10:30',
            'kegiatan' => 'Jadwal bentrok reservasi',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('jam_mulai');

        $this->postJson('/api/lab-schedules', [
            'lab_id' => $laboratory->id,
            'hari' => 'senin',
            'jam_mulai' => '11:30',
            'jam_selesai' => '12:30',
            'kegiatan' => 'Jadwal bentrok penggunaan',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('jam_mulai');
    }

    public function test_weekly_schedule_update_rejects_conflicts_with_future_bookings(): void
    {
        $laboratory = Laboratory::create([
            'nama_laboratorium' => 'Laboratorium Update',
            'kapasitas' => 20,
        ]);
        $schedule = LabSchedule::create([
            'lab_id' => $laboratory->id,
            'hari' => 'senin',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'kegiatan' => 'Praktikum rutin',
        ]);
        $user = User::factory()->create(['role' => 'mahasiswa']);
        Reservation::create([
            'user_id' => $user->id,
            'lab_id' => $laboratory->id,
            'tanggal_pakai' => now()->next(Carbon::MONDAY)->toDateString(),
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Reservasi mendatang',
            'jumlah_peserta' => 5,
            'status' => 'approved',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']), 'sanctum');

        $this->patchJson("/api/lab-schedules/{$schedule->id}", [
            'jam_selesai' => '10:30',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('jam_mulai');

        $this->assertDatabaseHas('lab_schedules', [
            'id' => $schedule->id,
            'jam_selesai' => '10:00',
        ]);
    }
}
