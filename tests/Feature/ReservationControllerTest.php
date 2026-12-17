<?php

namespace Tests\Feature;

use App\Models\Laboratory;
use App\Models\LabSchedule;
use App\Models\Reservation;
use App\Models\UsageSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_uses_authenticated_user_and_rejects_overlapping_reservations(): void
    {
        $owner = User::factory()->create(['role' => 'mahasiswa']);
        $otherUser = User::factory()->create(['role' => 'mahasiswa']);
        $laboratory = $this->createLaboratory();
        $payload = $this->reservationPayload($laboratory, $otherUser->id);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/reservations', $payload)
            ->assertCreated()
            ->assertJsonPath('data.user_id', $owner->id)
            ->assertJsonPath('data.user.id', $owner->id);

        $this->postJson('/api/reservations', $payload)
            ->assertConflict()
            ->assertJsonValidationErrors('jam_mulai');
    }

    public function test_protected_reservation_routes_require_authentication(): void
    {
        $laboratory = $this->createLaboratory();

        $this->postJson('/api/reservations', $this->reservationPayload($laboratory, 1))
            ->assertUnauthorized();

        $this->getJson('/api/reservations')
            ->assertUnauthorized();
    }

    public function test_student_cannot_approve_reservation(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $laboratory = $this->createLaboratory();
        $reservation = $this->createReservation($student, $laboratory, '09:00', '10:00');

        $this->actingAs($student, 'sanctum')
            ->patchJson("/api/reservations/{$reservation->id}/approve")
            ->assertForbidden();

        $this->patchJson("/api/reservations/{$reservation->id}/reject")
            ->assertForbidden();
    }

    public function test_staff_approval_persists_for_requester_after_reload(): void
    {
        $requester = User::factory()->create(['role' => 'mahasiswa']);
        $staff = User::factory()->create(['role' => 'petugas_lab']);
        $laboratory = $this->createLaboratory();
        $reservation = $this->createReservation($requester, $laboratory, '09:00', '10:00');

        $this->actingAs($staff, 'sanctum')
            ->patchJson("/api/reservations/{$reservation->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->actingAs($requester, 'sanctum')
            ->getJson("/api/reservations/{$reservation->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->getJson("/api/reservations/{$reservation->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');
    }

    public function test_inactive_laboratory_rejects_reservation(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $laboratory = Laboratory::create([
            'nama_laboratorium' => 'Lab Nonaktif',
            'kapasitas' => 20,
            'status' => 'nonaktif',
        ]);

        $this->actingAs($student, 'sanctum')
            ->postJson('/api/reservations', $this->reservationPayload($laboratory, $student->id))
            ->assertConflict()
            ->assertJsonPath('message', 'Laboratorium tidak aktif dan tidak dapat menerima reservasi.');
    }

    public function test_reservation_interval_boundaries(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $laboratory = $this->createLaboratory();
        $this->createReservation($student, $laboratory, '09:00', '10:00');

        $this->actingAs($student, 'sanctum');

        $this->postJson('/api/reservations', [
            ...$this->reservationPayload($laboratory, $student->id),
            'jam_mulai' => '09:59',
            'jam_selesai' => '11:00',
        ])->assertConflict();

        $this->postJson('/api/reservations', [
            ...$this->reservationPayload($laboratory, $student->id),
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
        ])->assertCreated();

        Reservation::where('jam_mulai', '10:00')
            ->where('jam_selesai', '11:00')
            ->delete();

        $this->postJson('/api/reservations', [
            ...$this->reservationPayload($laboratory, $student->id),
            'jam_mulai' => '10:01',
            'jam_selesai' => '11:00',
        ])->assertCreated();
    }

    public function test_users_only_see_their_reservations_while_staff_can_see_all(): void
    {
        $owner = User::factory()->create(['role' => 'mahasiswa']);
        $otherUser = User::factory()->create(['role' => 'dosen']);
        $laboratory = $this->createLaboratory();
        $ownedReservation = $this->createReservation($owner, $laboratory, '09:00', '10:00');
        $otherReservation = $this->createReservation($otherUser, $laboratory, '10:00', '11:00');

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/reservations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownedReservation->id);

        $this->getJson("/api/reservations/{$otherReservation->id}")
            ->assertNotFound();

        $staff = User::factory()->create(['role' => 'petugas_lab']);
        $this->actingAs($staff, 'sanctum')
            ->getJson('/api/reservations')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_approval_and_rejection_record_the_authenticated_staff_member(): void
    {
        $requester = User::factory()->create(['role' => 'mahasiswa']);
        $staff = User::factory()->create(['role' => 'petugas_lab']);
        $otherUser = User::factory()->create(['role' => 'admin']);
        $laboratory = $this->createLaboratory();
        $first = $this->createReservation($requester, $laboratory, '09:00', '10:00');
        $rejectable = $this->createReservation($requester, $laboratory, '11:00', '12:00');

        $this->actingAs($staff, 'sanctum')
            ->patchJson("/api/reservations/{$first->id}/approve", ['approved_by' => $otherUser->id])
            ->assertOk()
            ->assertJsonPath('data.approved_by', $staff->id);

        $overlapping = $this->createReservation($requester, $laboratory, '09:30', '10:30');
        $this->patchJson("/api/reservations/{$overlapping->id}/approve")
            ->assertConflict();

        $this->patchJson("/api/reservations/{$rejectable->id}/reject", ['approved_by' => $otherUser->id])
            ->assertOk()
            ->assertJsonPath('data.approved_by', $staff->id)
            ->assertJsonPath('data.status', 'rejected');
    }

    public function test_reservations_and_usage_schedules_cannot_overlap_each_other(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $laboratory = $this->createLaboratory();
        $date = now()->addDay()->toDateString();

        UsageSchedule::create([
            'laboratorium_id' => $laboratory->id,
            'user_id' => $user->id,
            'tanggal_penggunaan' => $date,
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:00',
            'keperluan' => 'Praktikum',
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/reservations', [
                ...$this->reservationPayload($laboratory, $user->id),
                'tanggal_pakai' => $date,
                'jam_mulai' => '09:30',
                'jam_selesai' => '10:30',
            ])
            ->assertConflict()
            ->assertJsonValidationErrors('jam_mulai');

        $this->createReservation($user, $laboratory, '12:00', '13:00');

        $this->postJson('/api/jadwal-penggunaan', [
            'laboratorium_id' => $laboratory->id,
            'tanggal_penggunaan' => $date,
            'waktu_mulai' => '12:30',
            'waktu_selesai' => '13:30',
            'keperluan' => 'Praktikum',
        ])
            ->assertConflict()
            ->assertJsonValidationErrors('waktu_mulai');
    }

    public function test_reservations_cannot_overlap_a_recurring_weekly_schedule(): void
    {
        $requester = User::factory()->create(['role' => 'mahasiswa']);
        $staff = User::factory()->create(['role' => 'petugas_lab']);
        $laboratory = $this->createLaboratory();
        $date = now()->next(Carbon::MONDAY)->toDateString();

        LabSchedule::create([
            'lab_id' => $laboratory->id,
            'hari' => 'senin',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'kegiatan' => 'Praktikum rutin',
        ]);

        $this->actingAs($requester, 'sanctum')
            ->postJson('/api/reservations', [
                ...$this->reservationPayload($laboratory, $requester->id),
                'tanggal_pakai' => $date,
                'jam_mulai' => '10:00',
                'jam_selesai' => '12:00',
            ])
            ->assertConflict()
            ->assertJsonValidationErrors('jam_mulai');

        $this->postJson('/api/reservations', [
            ...$this->reservationPayload($laboratory, $requester->id),
            'tanggal_pakai' => $date,
            'jam_mulai' => '11:00',
            'jam_selesai' => '12:00',
        ])->assertCreated();

        $pendingReservation = Reservation::create([
            'user_id' => $requester->id,
            'lab_id' => $laboratory->id,
            'tanggal_pakai' => $date,
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Pengajuan sebelum jadwal rutin',
            'jumlah_peserta' => 5,
            'status' => 'pending',
        ]);

        $this->actingAs($staff, 'sanctum')
            ->patchJson("/api/reservations/{$pendingReservation->id}/approve")
            ->assertConflict();
    }

    private function createLaboratory(): Laboratory
    {
        return Laboratory::create([
            'nama_laboratorium' => 'Lab '.uniqid(),
            'kapasitas' => 20,
            'status' => 'aktif',
        ]);
    }

    private function reservationPayload(Laboratory $laboratory, int $userId): array
    {
        return [
            'user_id' => $userId,
            'lab_id' => $laboratory->id,
            'tanggal_pakai' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'keperluan' => 'Praktikum',
            'jumlah_peserta' => 10,
        ];
    }

    private function createReservation(
        User $user,
        Laboratory $laboratory,
        string $start,
        string $end
    ): Reservation {
        return Reservation::create([
            'user_id' => $user->id,
            'lab_id' => $laboratory->id,
            'tanggal_pakai' => now()->addDay()->toDateString(),
            'jam_mulai' => $start,
            'jam_selesai' => $end,
            'keperluan' => 'Praktikum',
            'jumlah_peserta' => 10,
            'status' => 'pending',
        ]);
    }
}
