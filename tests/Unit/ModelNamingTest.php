<?php

namespace Tests\Unit;

use App\Models\Computer;
use App\Models\Laboratory;
use App\Models\LabSchedule;
use App\Models\Reservation;
use App\Models\ReservationDetail;
use App\Models\UsageSchedule;
use App\Models\User;
use Tests\TestCase;

class ModelNamingTest extends TestCase
{
    public function test_english_models_keep_database_tables_and_legacy_api_relation_keys(): void
    {
        $this->assertSame('laboratorium', (new Laboratory())->getTable());
        $this->assertSame('komputer', (new Computer())->getTable());
        $this->assertSame('jadwal_penggunaan', (new UsageSchedule())->getTable());

        $laboratory = new Laboratory(['nama_laboratorium' => 'Lab A']);
        $laboratory->setRelation('computers', collect([
            new Computer(['kode_komputer' => 'PC-01']),
        ]));
        $laboratory->setRelation('usageSchedules', collect([
            new UsageSchedule(['keperluan' => 'Praktikum']),
        ]));

        $this->assertArrayHasKey('komputer', $laboratory->toArray());
        $this->assertArrayHasKey('jadwal_penggunaan', $laboratory->toArray());
        $this->assertArrayNotHasKey('computers', $laboratory->toArray());
        $this->assertArrayNotHasKey('usage_schedules', $laboratory->toArray());

        $computer = new Computer([
            'kode_komputer' => 'PC-01',
            'laboratorium_id' => 1,
        ]);
        $computer->setRelation('laboratory', $laboratory);

        $computerAttributes = $computer->toArray();
        $this->assertArrayHasKey('laboratorium', $computerAttributes);
        $this->assertArrayNotHasKey('laboratory', $computerAttributes);
        $this->assertSame('PC-01', $computerAttributes['nomor_unit']);
        $this->assertArrayHasKey('lab_id', $computerAttributes);

        $schedule = new UsageSchedule();
        $schedule->setRelation('laboratory', $laboratory);
        $schedule->setRelation('user', new User(['name' => 'A']));

        $this->assertArrayHasKey('laboratorium', $schedule->toArray());
        $this->assertArrayHasKey('pengguna', $schedule->toArray());
        $this->assertArrayNotHasKey('user', $schedule->toArray());

        $reservationDetail = new ReservationDetail();
        $reservationDetail->setRelation('labComputer', $computer);
        $reservation = new Reservation();
        $reservation->setRelation('lab', $laboratory);
        $reservation->setRelation('details', collect([$reservationDetail]));
        $reservationAttributes = $reservation->toArray();

        $this->assertArrayHasKey('nama_lab', $reservationAttributes['lab']);
        $this->assertSame(
            'PC-01',
            $reservationAttributes['details'][0]['lab_computer']['nomor_unit']
        );
    }

    public function test_user_keeps_the_legacy_schedule_relation_key_when_serialized(): void
    {
        $user = new User(['name' => 'A']);
        $user->setRelation('usageSchedules', collect([
            new UsageSchedule(['keperluan' => 'Praktikum']),
        ]));

        $this->assertArrayHasKey('jadwal_penggunaan', $user->toArray());
        $this->assertArrayNotHasKey('usage_schedules', $user->toArray());
    }

    public function test_reservations_and_weekly_schedules_use_the_canonical_models(): void
    {
        $this->assertInstanceOf(Laboratory::class, (new Reservation())->lab()->getRelated());
        $this->assertInstanceOf(Computer::class, (new ReservationDetail())->labComputer()->getRelated());
        $this->assertInstanceOf(Laboratory::class, (new LabSchedule())->laboratory()->getRelated());
        $this->assertInstanceOf(Reservation::class, (new Laboratory())->reservations()->getRelated());
        $this->assertInstanceOf(LabSchedule::class, (new Laboratory())->weeklySchedules()->getRelated());
    }
}
