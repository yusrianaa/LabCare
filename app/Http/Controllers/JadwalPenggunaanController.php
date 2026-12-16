<?php

namespace App\Http\Controllers;

use App\Models\Laboratory;
use App\Models\LabSchedule;
use App\Models\Reservation;
use App\Models\UsageSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class JadwalPenggunaanController extends Controller
{
    private const STATUSES = ['menunggu', 'disetujui', 'ditolak', 'selesai', 'dibatalkan'];

    private const BLOCKING_STATUSES = ['menunggu', 'disetujui', 'selesai'];

    public function index(Request $request): JsonResponse
    {
        $viewer = $request->user();
        $schedules = UsageSchedule::with(['laboratory', 'user'])
            ->orderBy('tanggal_penggunaan')
            ->orderBy('waktu_mulai')
            ->get()
            ->map(fn (UsageSchedule $schedule) => $this->applyScheduleVisibility($schedule, $viewer));

        return response()->json([
            'message' => 'Daftar jadwal penggunaan berhasil diambil.',
            'data' => $schedules,
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $today = now()->toDateString();
        $time = now()->format('H:i:s');
        $viewer = $request->user();

        $schedules = UsageSchedule::with(['laboratory', 'user'])
            ->where(function (Builder $query) use ($today, $time): void {
                $query->where('status', 'selesai')
                    ->orWhere(function (Builder $past) use ($today, $time): void {
                        $past->whereNotIn('status', ['ditolak', 'dibatalkan'])
                            ->where(function (Builder $date) use ($today, $time): void {
                                $date->whereDate('tanggal_penggunaan', '<', $today)
                                    ->orWhere(function (Builder $currentDay) use ($today, $time): void {
                                        $currentDay->whereDate('tanggal_penggunaan', $today)
                                            ->where('waktu_selesai', '<=', $time);
                                    });
                            });
                    });
            })
            ->orderByDesc('tanggal_penggunaan')
            ->orderByDesc('waktu_mulai')
            ->get()
            ->map(fn (UsageSchedule $schedule) => $this->applyScheduleVisibility($schedule, $viewer));

        return response()->json([
            'message' => 'Riwayat jadwal penggunaan berhasil diambil.',
            'data' => $schedules,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'laboratorium_id' => ['required', 'integer', 'exists:laboratorium,id'],
            'user_id' => ['prohibited'],
            'tanggal_penggunaan' => ['required', 'date', 'after_or_equal:today'],
            'waktu_mulai' => ['required', 'date_format:H:i'],
            'waktu_selesai' => ['required', 'date_format:H:i', 'after:waktu_mulai'],
            'keperluan' => ['required', 'string', 'max:1000'],
            'status' => ['prohibited'],
        ]);

        $schedule = DB::transaction(function () use ($request, $validated): UsageSchedule {
            Laboratory::query()
                ->whereKey($validated['laboratorium_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureNoConflict(
                (int) $validated['laboratorium_id'],
                $validated['tanggal_penggunaan'],
                $validated['waktu_mulai'],
                $validated['waktu_selesai'],
                'menunggu'
            );

            return UsageSchedule::create([
                'laboratorium_id' => $validated['laboratorium_id'],
                'user_id' => $request->user()->getAuthIdentifier(),
                'tanggal_penggunaan' => $validated['tanggal_penggunaan'],
                'waktu_mulai' => $validated['waktu_mulai'],
                'waktu_selesai' => $validated['waktu_selesai'],
                'keperluan' => $validated['keperluan'],
                'status' => 'menunggu',
            ]);
        });

        return response()->json([
            'message' => 'Pengajuan jadwal penggunaan berhasil dibuat.',
            'data' => $this->applyScheduleVisibility($schedule->load(['laboratory', 'user']), $request->user()),
        ], 201);
    }

    public function show(Request $request, UsageSchedule $usageSchedule): JsonResponse
    {
        $schedule = $usageSchedule->load(['laboratory', 'user']);

        return response()->json([
            'message' => 'Detail jadwal penggunaan berhasil diambil.',
            'data' => $this->applyScheduleVisibility($schedule, $request->user()),
        ]);
    }

    public function update(Request $request, UsageSchedule $usageSchedule): JsonResponse
    {
        $validated = $request->validate([
            'laboratorium_id' => ['sometimes', 'required', 'integer', 'exists:laboratorium,id'],
            'user_id' => ['prohibited'],
            'tanggal_penggunaan' => ['sometimes', 'required', 'date', 'after_or_equal:today'],
            'waktu_mulai' => ['sometimes', 'required', 'date_format:H:i'],
            'waktu_selesai' => ['sometimes', 'required', 'date_format:H:i'],
            'keperluan' => ['sometimes', 'required', 'string', 'max:1000'],
            'status' => ['sometimes', 'required', Rule::in(self::STATUSES)],
        ]);

        $laboratoriumId = (int) ($validated['laboratorium_id'] ?? $usageSchedule->getRawOriginal('laboratorium_id'));
        $tanggal = $validated['tanggal_penggunaan']
            ?? (string) $usageSchedule->getRawOriginal('tanggal_penggunaan');
        $waktuMulai = $validated['waktu_mulai']
            ?? substr((string) $usageSchedule->getRawOriginal('waktu_mulai'), 0, 5);
        $waktuSelesai = $validated['waktu_selesai']
            ?? substr((string) $usageSchedule->getRawOriginal('waktu_selesai'), 0, 5);
        $status = $validated['status'] ?? (string) $usageSchedule->getAttribute('status');
        $scheduleId = (int) $usageSchedule->getKey();

        if (! Carbon::createFromFormat('H:i', $waktuSelesai)->greaterThan(
            Carbon::createFromFormat('H:i', $waktuMulai)
        )) {
            throw ValidationException::withMessages([
                'waktu_selesai' => ['Waktu selesai harus setelah waktu mulai.'],
            ]);
        }

        $schedule = DB::transaction(function () use (
            $usageSchedule,
            $validated,
            $laboratoriumId,
            $tanggal,
            $waktuMulai,
            $waktuSelesai,
            $status,
            $scheduleId
        ): UsageSchedule {
            Laboratory::query()
                ->whereKey($laboratoriumId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureNoConflict(
                $laboratoriumId,
                $tanggal,
                $waktuMulai,
                $waktuSelesai,
                $status,
                $scheduleId
            );

            $usageSchedule->update($validated);

            return $usageSchedule;
        });

        return response()->json([
            'message' => 'Jadwal penggunaan berhasil diperbarui.',
            'data' => $this->applyScheduleVisibility($schedule->load(['laboratory', 'user']), $request->user()),
        ]);
    }

    public function destroy(UsageSchedule $usageSchedule): JsonResponse
    {
        $usageSchedule->delete();

        return response()->json([
            'message' => 'Jadwal penggunaan berhasil dihapus.',
            'data' => null,
        ]);
    }

    private function ensureNoConflict(
        int $laboratoriumId,
        string $tanggal,
        string $waktuMulai,
        string $waktuSelesai,
        string $status,
        ?int $ignoreId = null
    ): void {
        if (! \in_array($status, self::BLOCKING_STATUSES, true)) {
            return;
        }

        $conflict = UsageSchedule::query()
            ->where('laboratorium_id', $laboratoriumId)
            ->whereDate('tanggal_penggunaan', $tanggal)
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->where('waktu_mulai', '<', $waktuSelesai)
            ->where('waktu_selesai', '>', $waktuMulai)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if (! $conflict) {
            $conflict = Reservation::query()
                ->where('lab_id', $laboratoriumId)
                ->whereDate('tanggal_pakai', $tanggal)
                ->whereIn('status', ['pending', 'approved'])
                ->where('jam_mulai', '<', $waktuSelesai)
                ->where('jam_selesai', '>', $waktuMulai)
                ->exists();
        }

        if (! $conflict) {
            $conflict = LabSchedule::conflictsWith(
                $laboratoriumId,
                $tanggal,
                $waktuMulai,
                $waktuSelesai
            );
        }

        if ($conflict) {
            throw new HttpResponseException(response()->json([
                'message' => 'Jadwal penggunaan laboratorium bertabrakan dengan jadwal lain.',
                'errors' => [
                    'waktu_mulai' => ['Jadwal penggunaan laboratorium bertabrakan dengan jadwal lain.'],
                ],
            ], 409));
        }
    }

    private function applyScheduleVisibility(UsageSchedule $schedule, User $viewer): UsageSchedule
    {
        $canViewPrivateDetails = in_array($viewer->role, ['admin', 'petugas_lab'], true)
            || (int) $schedule->user_id === (int) $viewer->getAuthIdentifier();

        if (! $canViewPrivateDetails) {
            $schedule->makeHidden(['user_id', 'keperluan', 'user']);
        }

        return $schedule;
    }
}
