<?php

namespace Tests\Feature;

use App\Models\JadwalPenggunaan;
use App\Models\Laboratorium;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalPenggunaanTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_crud_relationships_and_usage_history_api(): void
    {
        $laboratorium = Laboratorium::create([
            'nama_laboratorium' => 'Laboratorium Biologi',
            'kapasitas' => 25,
        ]);
        $pengguna = User::factory()->create();

        $create = $this->postJson('/api/jadwal-penggunaan', [
            'laboratorium_id' => $laboratorium->id,
            'user_id' => $pengguna->id,
            'tanggal_penggunaan' => now()->addDay()->toDateString(),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '11:00',
            'keperluan' => 'Praktikum',
        ]);

        $create->assertCreated()
            ->assertJsonPath('laboratorium.id', $laboratorium->id)
            ->assertJsonPath('pengguna.id', $pengguna->id)
            ->assertJsonPath('status', 'menunggu');

        $jadwal = JadwalPenggunaan::firstOrFail();

        $this->getJson("/api/jadwal-penggunaan/{$jadwal->id}")
            ->assertOk()
            ->assertJsonPath('keperluan', 'Praktikum');

        $this->putJson("/api/jadwal-penggunaan/{$jadwal->id}", [
            'status' => 'selesai',
        ])->assertOk()->assertJsonPath('status', 'selesai');

        $this->getJson('/api/jadwal-penggunaan/riwayat')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $jadwal->id);

        $this->deleteJson("/api/jadwal-penggunaan/{$jadwal->id}")
            ->assertNoContent();
    }

    public function test_overlapping_active_schedules_are_rejected_but_adjacent_times_are_allowed(): void
    {
        $laboratorium = Laboratorium::create([
            'nama_laboratorium' => 'Laboratorium Kimia',
            'kapasitas' => 20,
        ]);
        $pengguna = User::factory()->create();
        $tanggal = now()->addDay()->toDateString();
        $data = [
            'laboratorium_id' => $laboratorium->id,
            'user_id' => $pengguna->id,
            'tanggal_penggunaan' => $tanggal,
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '11:00',
            'keperluan' => 'Praktikum awal',
        ];

        $this->postJson('/api/jadwal-penggunaan', $data)->assertCreated();

        $this->postJson('/api/jadwal-penggunaan', [
            ...$data,
            'waktu_mulai' => '10:30',
            'waktu_selesai' => '12:00',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('waktu_mulai');

        $this->postJson('/api/jadwal-penggunaan', [
            ...$data,
            'waktu_mulai' => '11:00',
            'waktu_selesai' => '12:00',
        ])->assertCreated();
    }

    public function test_invalid_relations_and_time_ranges_are_rejected(): void
    {
        $laboratorium = Laboratorium::create([
            'nama_laboratorium' => 'Laboratorium Fisika',
            'kapasitas' => 15,
        ]);

        $this->postJson('/api/jadwal-penggunaan', [
            'laboratorium_id' => $laboratorium->id,
            'user_id' => 999,
            'tanggal_penggunaan' => now()->addDay()->toDateString(),
            'waktu_mulai' => '13:00',
            'waktu_selesai' => '12:00',
            'keperluan' => 'Praktikum',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['user_id', 'waktu_selesai']);
    }

    public function test_laboratorium_with_usage_schedule_cannot_be_deleted(): void
    {
        $laboratorium = Laboratorium::create([
            'nama_laboratorium' => 'Laboratorium Komputer',
            'kapasitas' => 30,
        ]);
        $pengguna = User::factory()->create();

        JadwalPenggunaan::create([
            'laboratorium_id' => $laboratorium->id,
            'user_id' => $pengguna->id,
            'tanggal_penggunaan' => now()->addDay()->toDateString(),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:00',
            'keperluan' => 'Kelas pemrograman',
        ]);

        $this->deleteJson("/api/laboratorium/{$laboratorium->id}")
            ->assertConflict()
            ->assertJsonPath('message', 'Laboratorium tidak dapat dihapus karena memiliki jadwal penggunaan.');
    }
}
