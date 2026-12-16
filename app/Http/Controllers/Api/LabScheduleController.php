<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLabScheduleRequest;
use App\Http\Requests\UpdateLabScheduleRequest;
use App\Models\LabSchedule;
use App\Models\Laboratory;
use App\Models\Reservation;
use App\Models\UsageSchedule;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class LabScheduleController extends Controller
{
    private const WEEKDAYS = ['minggu', 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];

    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $schedules = LabSchedule::query()
            ->with('laboratory')
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get();

        return response()->json([
            'message' => 'Daftar jadwal lab berhasil diambil',
            'data' => $schedules,
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreLabScheduleRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $schedule = DB::transaction(function () use ($validated): LabSchedule {
            Laboratory::query()
                ->whereKey($validated['lab_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureNoConflict(
                (int) $validated['lab_id'],
                $validated['hari'],
                $validated['jam_mulai'],
                $validated['jam_selesai']
            );

            return LabSchedule::create($validated);
        });

        return response()->json([
            'message' => 'Jadwal lab berhasil ditambahkan',
            'data' => $schedule->load('laboratory'),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $schedule = LabSchedule::with('laboratory')->find($id);

        if (! $schedule) {
            return response()->json([
                'message' => 'Jadwal lab tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'message' => 'Detail jadwal lab berhasil diambil',
            'data' => $schedule,
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateLabScheduleRequest $request, string $id): JsonResponse
    {
        $schedule = LabSchedule::find($id);

        if (! $schedule) {
            return response()->json([
                'message' => 'Jadwal lab tidak ditemukan',
            ], 404);
        }

        $validated = $request->validated();
        $labId = (int) ($validated['lab_id'] ?? $schedule->lab_id);
        $hari = $validated['hari'] ?? $schedule->hari;
        $jamMulai = $validated['jam_mulai'] ?? substr((string) $schedule->getRawOriginal('jam_mulai'), 0, 5);
        $jamSelesai = $validated['jam_selesai'] ?? substr((string) $schedule->getRawOriginal('jam_selesai'), 0, 5);

        if (! Carbon::createFromFormat('H:i', $jamSelesai)->greaterThan(
            Carbon::createFromFormat('H:i', $jamMulai)
        )) {
            throw ValidationException::withMessages([
                'jam_selesai' => ['Jam selesai harus setelah jam mulai.'],
            ]);
        }

        $schedule = DB::transaction(function () use (
            $schedule,
            $validated,
            $labId,
            $hari,
            $jamMulai,
            $jamSelesai,
            $id
        ): LabSchedule {
            Laboratory::query()
                ->whereKey($labId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureNoConflict(
                $labId,
                $hari,
                $jamMulai,
                $jamSelesai,
                (int) $id
            );

            $schedule->update($validated);

            return $schedule->fresh('laboratory');
        });

        return response()->json([
            'message' => 'Jadwal lab berhasil diperbarui',
            'data' => $schedule,
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $schedule = LabSchedule::find($id);

        if (! $schedule) {
            return response()->json([
                'message' => 'Jadwal lab tidak ditemukan',
            ], 404);
        }

        $schedule->delete();

        return response()->json([
            'message' => 'Jadwal lab berhasil dihapus',
            'data' => null,
        ]);
    }

    private function ensureNoConflict(
        int $labId,
        string $hari,
        string $jamMulai,
        string $jamSelesai,
        ?int $ignoreId = null
    ): void {
        $jamMulai = Carbon::parse($jamMulai)->format('H:i:s');
        $jamSelesai = Carbon::parse($jamSelesai)->format('H:i:s');

        $conflict = LabSchedule::query()
            ->where('lab_id', $labId)
            ->where('hari', $hari)
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if (! $conflict) {
            $conflict = Reservation::query()
                ->where('lab_id', $labId)
                ->whereDate('tanggal_pakai', '>=', now()->toDateString())
                ->whereIn('status', ['pending', 'approved'])
                ->where('jam_mulai', '<', $jamSelesai)
                ->where('jam_selesai', '>', $jamMulai)
                ->pluck('tanggal_pakai')
                ->contains(fn ($date) => self::WEEKDAYS[Carbon::parse($date)->dayOfWeek] === $hari);
        }

        if (! $conflict) {
            $conflict = UsageSchedule::query()
                ->where('laboratorium_id', $labId)
                ->whereDate('tanggal_penggunaan', '>=', now()->toDateString())
                ->whereIn('status', ['menunggu', 'disetujui', 'selesai'])
                ->where('waktu_mulai', '<', $jamSelesai)
                ->where('waktu_selesai', '>', $jamMulai)
                ->pluck('tanggal_penggunaan')
                ->contains(fn ($date) => self::WEEKDAYS[Carbon::parse($date)->dayOfWeek] === $hari);
        }

        if ($conflict) {
            throw new HttpResponseException(response()->json([
                'message' => 'Jadwal mingguan berbenturan dengan jadwal lain di laboratorium.',
                'errors' => [
                    'jam_mulai' => ['Jadwal mingguan berbenturan dengan jadwal lain di laboratorium.'],
                ],
            ], 409));
        }
    }
}