<?php

namespace App\Http\Controllers;

use App\Models\JadwalPenggunaan;
use App\Models\Laboratorium;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class JadwalPenggunaanController extends Controller
{
    private const STATUSES = ['menunggu', 'disetujui', 'ditolak', 'selesai', 'dibatalkan'];

    private const BLOCKING_STATUSES = ['menunggu', 'disetujui', 'selesai'];

    public function index(): JsonResponse
    {
        return response()->json(
            JadwalPenggunaan::with(['laboratorium', 'pengguna'])
                ->orderBy('tanggal_penggunaan')
                ->orderBy('waktu_mulai')
                ->get()
        );
    }

    public function history(): JsonResponse
    {
        $today = now()->toDateString();
        $time = now()->format('H:i:s');

        return response()->json(
            JadwalPenggunaan::with(['laboratorium', 'pengguna'])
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
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'laboratorium_id' => ['required', 'integer', 'exists:laboratorium,id'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'tanggal_penggunaan' => ['required', 'date', 'after_or_equal:today'],
            'waktu_mulai' => ['required', 'date_format:H:i'],
            'waktu_selesai' => ['required', 'date_format:H:i', 'after:waktu_mulai'],
            'keperluan' => ['required', 'string', 'max:1000'],
            'status' => ['sometimes', Rule::in(self::STATUSES)],
        ]);

        $jadwal = DB::transaction(function () use ($validated): JadwalPenggunaan {
            Laboratorium::query()
                ->whereKey($validated['laboratorium_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureNoConflict(
                (int) $validated['laboratorium_id'],
                $validated['tanggal_penggunaan'],
                $validated['waktu_mulai'],
                $validated['waktu_selesai'],
                $validated['status'] ?? 'menunggu'
            );

            return JadwalPenggunaan::create($validated);
        });

        return response()->json($jadwal->load(['laboratorium', 'pengguna']), 201);
    }

    public function show(JadwalPenggunaan $jadwalPenggunaan): JsonResponse
    {
        return response()->json($jadwalPenggunaan->load(['laboratorium', 'pengguna']));
    }

    public function update(Request $request, JadwalPenggunaan $jadwalPenggunaan): JsonResponse
    {
        $validated = $request->validate([
            'laboratorium_id' => ['sometimes', 'required', 'integer', 'exists:laboratorium,id'],
            'user_id' => ['sometimes', 'required', 'integer', 'exists:users,id'],
            'tanggal_penggunaan' => ['sometimes', 'required', 'date', 'after_or_equal:today'],
            'waktu_mulai' => ['sometimes', 'required', 'date_format:H:i'],
            'waktu_selesai' => ['sometimes', 'required', 'date_format:H:i'],
            'keperluan' => ['sometimes', 'required', 'string', 'max:1000'],
            'status' => ['sometimes', 'required', Rule::in(self::STATUSES)],
        ]);

        $laboratoriumId = (int) ($validated['laboratorium_id'] ?? $jadwalPenggunaan->getRawOriginal('laboratorium_id'));
        $tanggal = $validated['tanggal_penggunaan']
            ?? (string) $jadwalPenggunaan->getRawOriginal('tanggal_penggunaan');
        $waktuMulai = $validated['waktu_mulai']
            ?? substr((string) $jadwalPenggunaan->getRawOriginal('waktu_mulai'), 0, 5);
        $waktuSelesai = $validated['waktu_selesai']
            ?? substr((string) $jadwalPenggunaan->getRawOriginal('waktu_selesai'), 0, 5);
        $status = $validated['status'] ?? (string) $jadwalPenggunaan->getAttribute('status');
        $jadwalId = (int) $jadwalPenggunaan->getKey();

        if (! Carbon::createFromFormat('H:i', $waktuSelesai)->greaterThan(
            Carbon::createFromFormat('H:i', $waktuMulai)
        )) {
            throw ValidationException::withMessages([
                'waktu_selesai' => ['Waktu selesai harus setelah waktu mulai.'],
            ]);
        }

        $jadwal = DB::transaction(function () use (
            $jadwalPenggunaan,
            $validated,
            $laboratoriumId,
            $tanggal,
            $waktuMulai,
            $waktuSelesai,
            $status,
            $jadwalId
        ): JadwalPenggunaan {
            Laboratorium::query()
                ->whereKey($laboratoriumId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureNoConflict(
                $laboratoriumId,
                $tanggal,
                $waktuMulai,
                $waktuSelesai,
                $status,
                $jadwalId
            );

            $jadwalPenggunaan->update($validated);

            return $jadwalPenggunaan;
        });

        return response()->json($jadwal->load(['laboratorium', 'pengguna']));
    }

    public function destroy(JadwalPenggunaan $jadwalPenggunaan): JsonResponse
    {
        $jadwalPenggunaan->delete();

        return response()->json(null, 204);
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

        $conflict = JadwalPenggunaan::query()
            ->where('laboratorium_id', $laboratoriumId)
            ->whereDate('tanggal_penggunaan', $tanggal)
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->where('waktu_mulai', '<', $waktuSelesai)
            ->where('waktu_selesai', '>', $waktuMulai)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'waktu_mulai' => ['Jadwal penggunaan laboratorium bertabrakan dengan jadwal lain.'],
            ]);
        }
    }
}
