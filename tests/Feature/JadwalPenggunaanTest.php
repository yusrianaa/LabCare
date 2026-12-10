<?php

namespace Tests\Feature;

use App\Models\Laboratory;
use App\Models\LabSchedule;
use App\Models\User;
use App\Models\UsageSchedule;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalPenggunaanTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_crud_relationships_and_usage_history_api(): void
    {
        $laboratorium = Laboratory::create([
            'nama_laboratorium' => 'Laboratorium Biologi',
            'kapasitas' => 25,
        ]);
        $pengguna = User::factory()->create(['role' => 'petugas_lab']);
        $this->actingAs($pengguna, 'sanctum');

        $create = $this->postJson('/api/jadwal-penggunaan', [
            'laboratorium_id' => $laboratorium->id,
            'tanggal_penggunaan' => now()->addDay()->toDateString(),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '11:00',
            'keperluan' => 'Praktikum',
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.laboratorium.id', $laboratorium->id)
            ->assertJsonPath('data.pengguna.id', $pengguna->id)
            ->assertJsonPath('data.status', 'menunggu');

        $jadwal = UsageSchedule::firstOrFail();

        $this->getJson("/api/jadwal-penggunaan/{$jadwal->id}")
            ->assertOk()
            ->assertJsonPath('data.keperluan', 'Praktikum');

        $this->putJson("/api/jadwal-penggunaan/{$jadwal->id}", [
            'status' => 'selesai',
        ])->assertOk()->assertJsonPath('data.status', 'selesai');

        $this->getJson('/api/jadwal-penggunaan/riwayat')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $jadwal->id);

        $this->deleteJson("/api/jadwal-penggunaan/{$jadwal->id}")
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_overlapping_active_schedules_are_rejected_but_adjacent_times_are_allowed(): void
    {
        $laboratorium = Laboratory::create([
            'nama_laboratorium' => 'Laboratorium Kimia',
            'kapasitas' => 20,
        ]);
        $pengguna = User::factory()->create(['role' => 'mahasiswa']);
        $this->actingAs($pengguna, 'sanctum');
        $tanggal = now()->addDay()->toDateString();
        $data = [
            'laboratorium_id' => $laboratorium->id,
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

    public function test_invalid_time_ranges_are_rejected(): void
    {
        $laboratorium = Laboratory::create([
            'nama_laboratorium' => 'Laboratorium Fisika',
            'kapasitas' => 15,
        ]);
        $this->actingAs(User::factory()->create(['role' => 'mahasiswa']), 'sanctum');

        $this->postJson('/api/jadwal-penggunaan', [
            'laboratorium_id' => $laboratorium->id,
            'tanggal_penggunaan' => now()->addDay()->toDateString(),
            'waktu_mulai' => '13:00',
            'waktu_selesai' => '12:00',
            'keperluan' => 'Praktikum',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('waktu_selesai');
    }

    public function test_request_cannot_choose_schedule_owner_or_initial_status(): void
    {
        $laboratorium = Laboratory::create([
            'nama_laboratorium' => 'Laboratorium Keamanan',
            'kapasitas' => 15,
        ]);
        $pengguna = User::factory()->create(['role' => 'mahasiswa']);
        $otherUser = User::factory()->create(['role' => 'dosen']);
        $this->actingAs($pengguna, 'sanctum');

        $this->postJson('/api/jadwal-penggunaan', [
            'laboratorium_id' => $laboratorium->id,
            'user_id' => $otherUser->id,
            'tanggal_penggunaan' => now()->addDay()->toDateString(),
            'waktu_mulai' => '13:00',
            'waktu_selesai' => '14:00',
            'keperluan' => 'Praktikum',
            'status' => 'disetujui',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['user_id', 'status']);

        $this->assertDatabaseCount('jadwal_penggunaan', 0);

        $schedule = UsageSchedule::create([
            'laboratorium_id' => $laboratorium->id,
            'user_id' => $pengguna->id,
            'tanggal_penggunaan' => now()->addDay()->toDateString(),
            'waktu_mulai' => '15:00',
            'waktu_selesai' => '16:00',
            'keperluan' => 'Praktikum',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/jadwal-penggunaan/{$schedule->id}", [
                'user_id' => $otherUser->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');

        $this->assertDatabaseHas('jadwal_penggunaan', [
            'id' => $schedule->id,
            'user_id' => $pengguna->id,
            'status' => 'menunggu',
        ]);
    }

    public function test_usage_schedules_cannot_overlap_a_recurring_weekly_schedule(): void
    {
        $laboratorium = Laboratory::create([
            'nama_laboratorium' => 'Laboratorium Jadwal Tetap',
            'kapasitas' => 20,
        ]);
        $tanggal = now()->next(Carbon::MONDAY)->toDateString();

        LabSchedule::create([
            'lab_id' => $laboratorium->id,
            'hari' => 'senin',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'kegiatan' => 'Praktikum rutin',
        ]);

        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        $this->actingAs($mahasiswa, 'sanctum');

        $this->postJson('/api/jadwal-penggunaan', [
            'laboratorium_id' => $laboratorium->id,
            'tanggal_penggunaan' => $tanggal,
            'waktu_mulai' => '10:00',
            'waktu_selesai' => '12:00',
            'keperluan' => 'Praktikum tambahan',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('waktu_mulai');

        $rejectedSchedule = UsageSchedule::create([
            'laboratorium_id' => $laboratorium->id,
            'user_id' => $mahasiswa->id,
            'tanggal_penggunaan' => $tanggal,
            'waktu_mulai' => '10:00',
            'waktu_selesai' => '12:00',
            'keperluan' => 'Pengajuan lama',
            'status' => 'ditolak',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/jadwal-penggunaan/{$rejectedSchedule->id}", [
                'status' => 'disetujui',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('waktu_mulai');

        $this->assertDatabaseHas('jadwal_penggunaan', [
            'id' => $rejectedSchedule->id,
            'status' => 'ditolak',
        ]);

        $this->actingAs($mahasiswa, 'sanctum')
            ->postJson('/api/jadwal-penggunaan', [
                'laboratorium_id' => $laboratorium->id,
                'tanggal_penggunaan' => $tanggal,
                'waktu_mulai' => '11:00',
                'waktu_selesai' => '12:00',
                'keperluan' => 'Praktikum setelah jadwal rutin',
            ])
            ->assertCreated();
    }

    public function test_laboratorium_with_usage_schedule_cannot_be_deleted(): void
    {
        $laboratorium = Laboratory::create([
            'nama_laboratorium' => 'Laboratorium Komputer',
            'kapasitas' => 30,
        ]);
        $pengguna = User::factory()->create(['role' => 'admin']);
        $this->actingAs($pengguna, 'sanctum');

        UsageSchedule::create([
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

    public function test_schedule_reads_hide_private_details_from_non_owners(): void
    {
        $laboratorium = Laboratory::create([
            'nama_laboratorium' => 'Laboratorium Privat',
            'kapasitas' => 20,
        ]);
        $owner = User::factory()->create(['role' => 'mahasiswa']);
        $otherUser = User::factory()->create(['role' => 'dosen']);
        $viewer = User::factory()->create(['role' => 'mahasiswa']);
        $ownedSchedule = UsageSchedule::create([
            'laboratorium_id' => $laboratorium->id,
            'user_id' => $owner->id,
            'tanggal_penggunaan' => now()->addDay()->toDateString(),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:00',
            'keperluan' => 'Keperluan milik sendiri',
        ]);
        $otherSchedule = UsageSchedule::create([
            'laboratorium_id' => $laboratorium->id,
            'user_id' => $otherUser->id,
            'tanggal_penggunaan' => now()->addDay()->toDateString(),
            'waktu_mulai' => '11:00',
            'waktu_selesai' => '12:00',
            'keperluan' => 'Keperluan rahasia',
        ]);
        $historySchedule = UsageSchedule::create([
            'laboratorium_id' => $laboratorium->id,
            'user_id' => $otherUser->id,
            'tanggal_penggunaan' => now()->subDay()->toDateString(),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:00',
            'keperluan' => 'Riwayat rahasia',
            'status' => 'selesai',
        ]);

        $this->actingAs($viewer, 'sanctum');

        $index = $this->getJson('/api/jadwal-penggunaan')->assertOk()->json('data');
        $otherRecord = collect($index)->firstWhere('id', $otherSchedule->id);
        $this->assertArrayNotHasKey('user_id', $otherRecord);
        $this->assertArrayNotHasKey('keperluan', $otherRecord);
        $this->assertArrayNotHasKey('pengguna', $otherRecord);
        $this->assertArrayHasKey('laboratorium', $otherRecord);

        $this->actingAs($owner, 'sanctum');
        $this->getJson("/api/jadwal-penggunaan/{$ownedSchedule->id}")
            ->assertOk()
            ->assertJsonPath('data.user_id', $owner->id)
            ->assertJsonPath('data.keperluan', 'Keperluan milik sendiri')
            ->assertJsonPath('data.pengguna.id', $owner->id);

        $this->actingAs($viewer, 'sanctum');
        $otherDetail = $this->getJson("/api/jadwal-penggunaan/{$otherSchedule->id}")
            ->assertOk()
            ->json('data');
        $this->assertArrayNotHasKey('user_id', $otherDetail);
        $this->assertArrayNotHasKey('keperluan', $otherDetail);
        $this->assertArrayNotHasKey('pengguna', $otherDetail);

        $history = $this->getJson('/api/jadwal-penggunaan/riwayat')
            ->assertOk()
            ->json('data');
        $historyRecord = collect($history)->firstWhere('id', $historySchedule->id);
        $this->assertArrayNotHasKey('user_id', $historyRecord);
        $this->assertArrayNotHasKey('keperluan', $historyRecord);
        $this->assertArrayNotHasKey('pengguna', $historyRecord);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/jadwal-penggunaan/{$otherSchedule->id}")
            ->assertOk()
            ->assertJsonPath('data.user_id', $otherUser->id)
            ->assertJsonPath('data.keperluan', 'Keperluan rahasia')
            ->assertJsonPath('data.pengguna.id', $otherUser->id);
    }
}
