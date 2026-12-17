<?php

namespace Tests\Feature;

use App\Models\Computer;
use App\Models\LabSchedule;
use App\Models\Laboratory;
use App\Models\Reservation;
use App\Models\ReservationDetail;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_data_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $countsAfterFirstRun = $this->seededRecordCounts();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($countsAfterFirstRun, $this->seededRecordCounts());
    }

    public function test_demo_seeder_cannot_run_outside_local_or_testing(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'production');

        $this->expectException(\LogicException::class);

        (new DatabaseSeeder())->run();
    }

    private function seededRecordCounts(): array
    {
        return [
            User::count(),
            Laboratory::count(),
            Computer::count(),
            LabSchedule::count(),
            Reservation::count(),
            ReservationDetail::count(),
        ];
    }
}
