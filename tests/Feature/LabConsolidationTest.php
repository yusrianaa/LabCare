<?php

namespace Tests\Feature;

use App\Models\Computer;
use App\Models\LabSchedule;
use App\Models\Laboratory;
use App\Models\Reservation;
use App\Models\ReservationDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LabConsolidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_lab_tables_are_replaced_by_the_canonical_tables(): void
    {
        $this->assertFalse(Schema::hasTable('labs'));
        $this->assertFalse(Schema::hasTable('lab_computers'));
        $this->assertTrue(Schema::hasTable('laboratorium'));
        $this->assertTrue(Schema::hasTable('komputer'));
        $this->assertTrue(Schema::hasColumns('laboratorium', ['kode_lab', 'status']));
    }

    public function test_reservations_and_weekly_schedules_use_canonical_lab_models(): void
    {
        $user = User::factory()->create();
        $laboratory = Laboratory::create([
            'kode_lab' => 'LAB-TEST',
            'nama_laboratorium' => 'Laboratorium Uji',
            'kapasitas' => 20,
            'status' => 'aktif',
        ]);
        $computer = Computer::create([
            'laboratorium_id' => $laboratory->id,
            'kode_komputer' => 'PC-TEST',
            'nama_komputer' => 'PC Uji',
            'kondisi' => 'baik',
        ]);
        $reservation = Reservation::create([
            'user_id' => $user->id,
            'lab_id' => $laboratory->id,
            'tanggal_pakai' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'keperluan' => 'Uji reservasi',
            'jumlah_peserta' => 1,
        ]);
        $detail = ReservationDetail::create([
            'reservation_id' => $reservation->id,
            'lab_computer_id' => $computer->id,
        ]);
        $weeklySchedule = LabSchedule::create([
            'lab_id' => $laboratory->id,
            'hari' => 'senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:00',
            'kegiatan' => 'Praktikum',
        ]);

        $this->assertSame($laboratory->id, $reservation->fresh()->lab->id);
        $this->assertSame($computer->id, $detail->fresh()->labComputer->id);
        $this->assertSame($laboratory->id, $weeklySchedule->fresh()->laboratory->id);
    }
}
