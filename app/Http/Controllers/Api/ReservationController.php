<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReservationRequest;
use App\Models\Computer;
use App\Models\LabSchedule;
use App\Models\Laboratory;
use App\Models\Reservation;
use App\Models\UsageSchedule;
use App\Notifications\ReservationStatusNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class ReservationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = $this->visibleReservations($request)
            ->with(['user', 'lab', 'approver', 'details.labComputer'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('lab_id')) {
            $query->where('lab_id', $request->lab_id);
        }

        if ($request->filled('tanggal_pakai')) {
            $query->whereDate('tanggal_pakai', $request->tanggal_pakai);
        }

        return response()->json([
            'message' => 'Daftar reservasi berhasil diambil.',
            'data' => $query->get(),
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $reservation = $this->visibleReservations($request)
            ->with(['user', 'lab', 'approver', 'details.labComputer'])
            ->find($id);

        if (! $reservation) {
            return response()->json(['message' => 'Data reservasi tidak ditemukan.'], 404);
        }

        return response()->json([
            'message' => 'Detail reservasi berhasil diambil.',
            'data' => $reservation,
        ]);
    }

    public function store(StoreReservationRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $computersInput = $validated['computers'] ?? [];
        $userId = (int) $request->user()->getAuthIdentifier();

        $reservation = DB::transaction(function () use ($validated, $computersInput, $userId) {
            $laboratory = Laboratory::query()
                ->whereKey($validated['lab_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($laboratory->status !== 'aktif') {
                throw new HttpResponseException(response()->json([
                    'message' => 'Laboratorium tidak aktif dan tidak dapat menerima reservasi.',
                ], 409));
            }

            if ($validated['jumlah_peserta'] > $laboratory->kapasitas) {
                throw ValidationException::withMessages([
                    'jumlah_peserta' => ["Jumlah peserta ({$validated['jumlah_peserta']}) melebihi kapasitas laboratorium ({$laboratory->kapasitas})."],
                ]);
            }

            if ($this->hasLabConflict(
                (int) $validated['lab_id'],
                $validated['tanggal_pakai'],
                $validated['jam_mulai'],
                $validated['jam_selesai']
            )) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Laboratorium sudah dipesan atau sedang diajukan pada tanggal dan rentang jam tersebut.',
                    'errors' => [
                        'jam_mulai' => ['Laboratorium sudah dipesan atau sedang diajukan pada tanggal dan rentang jam tersebut.'],
                    ],
                ], 409));
            }

            if ($this->hasUsageScheduleConflict(
                (int) $validated['lab_id'],
                $validated['tanggal_pakai'],
                $validated['jam_mulai'],
                $validated['jam_selesai']
            )) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Laboratorium sudah memiliki jadwal penggunaan pada tanggal dan rentang jam tersebut.',
                    'errors' => [
                        'jam_mulai' => ['Laboratorium sudah memiliki jadwal penggunaan pada tanggal dan rentang jam tersebut.'],
                    ],
                ], 409));
            }

            if (LabSchedule::conflictsWith(
                (int) $validated['lab_id'],
                $validated['tanggal_pakai'],
                $validated['jam_mulai'],
                $validated['jam_selesai']
            )) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Waktu reservasi bertabrakan dengan jadwal mingguan laboratorium.',
                    'errors' => [
                        'jam_mulai' => ['Waktu reservasi bertabrakan dengan jadwal mingguan laboratorium.'],
                    ],
                ], 409));
            }

            $computerIds = collect($computersInput)->pluck('lab_computer_id')->all();
            if (count($computerIds) !== count(array_unique($computerIds))) {
                throw ValidationException::withMessages([
                    'computers' => ['Terdapat unit komputer yang dipilih lebih dari sekali dalam satu reservasi.'],
                ]);
            }

            $computers = Computer::query()
                ->whereIn('id', $computerIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($computerIds as $computerId) {
                $computer = $computers->get($computerId);

                if (! $computer || (int) $computer->laboratorium_id !== (int) $validated['lab_id']) {
                    throw ValidationException::withMessages([
                        'computers' => ["Komputer ID {$computerId} bukan milik laboratorium yang dipilih."],
                    ]);
                }

                if (in_array($computer->kondisi, ['rusak', 'perbaikan'], true)) {
                    throw ValidationException::withMessages([
                        'computers' => ["Komputer ID {$computerId} sedang tidak tersedia (kondisi: {$computer->kondisi})."],
                    ]);
                }

                if ($this->hasComputerConflict(
                    (int) $computerId,
                    $validated['tanggal_pakai'],
                    $validated['jam_mulai'],
                    $validated['jam_selesai']
                )) {
                    throw new HttpResponseException(response()->json([
                        'message' => "Komputer ID {$computerId} sudah dipesan pada tanggal dan jam tersebut.",
                        'errors' => [
                            'computers' => ["Komputer ID {$computerId} sudah dipesan pada tanggal dan jam tersebut."],
                        ],
                    ], 409));
                }
            }

            $reservation = Reservation::create([
                'user_id' => $userId,
                'lab_id' => $validated['lab_id'],
                'tanggal_pakai' => $validated['tanggal_pakai'],
                'jam_mulai' => $validated['jam_mulai'],
                'jam_selesai' => $validated['jam_selesai'],
                'keperluan' => $validated['keperluan'],
                'jumlah_peserta' => $validated['jumlah_peserta'],
                'status' => 'pending',
                'approved_by' => null,
            ]);

            foreach ($computersInput as $item) {
                $reservation->details()->create([
                    'lab_computer_id' => $item['lab_computer_id'],
                    'catatan_kondisi' => $item['catatan_kondisi'] ?? null,
                ]);
            }

            return $reservation->load(['user', 'lab', 'details.labComputer']);
        });

        return response()->json([
            'message' => 'Pengajuan reservasi berhasil dibuat dengan status pending.',
            'data' => $reservation,
        ], 201);
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id): JsonResponse {
            $reservation = $this->lockReservation($id);
            if (! $reservation) {
                return response()->json(['message' => 'Data reservasi tidak ditemukan.'], 404);
            }

            if ($reservation->status !== 'pending') {
                return response()->json([
                    'message' => "Reservasi tidak dapat disetujui karena status saat ini adalah '{$reservation->status}'.",
                ], 422);
            }

            if ($this->hasLabConflict(
                (int) $reservation->lab_id,
                (string) $reservation->tanggal_pakai,
                (string) $reservation->jam_mulai,
                (string) $reservation->jam_selesai,
                (int) $reservation->id
            )) {
                return response()->json([
                    'message' => 'Gagal menyetujui: sudah ada reservasi lain pada jadwal yang bertabrakan.',
                ], 409);
            }

            if ($this->hasUsageScheduleConflict(
                (int) $reservation->lab_id,
                (string) $reservation->tanggal_pakai,
                (string) $reservation->jam_mulai,
                (string) $reservation->jam_selesai
            )) {
                return response()->json([
                    'message' => 'Gagal menyetujui: sudah ada jadwal penggunaan lain pada jadwal yang bertabrakan.',
                ], 409);
            }

            if (LabSchedule::conflictsWith(
                (int) $reservation->lab_id,
                (string) $reservation->tanggal_pakai,
                (string) $reservation->jam_mulai,
                (string) $reservation->jam_selesai
            )) {
                return response()->json([
                    'message' => 'Gagal menyetujui: waktu reservasi bertabrakan dengan jadwal mingguan laboratorium.',
                ], 409);
            }

            foreach ($reservation->details as $detail) {
                if ($this->hasComputerConflict(
                    (int) $detail->lab_computer_id,
                    (string) $reservation->tanggal_pakai,
                    (string) $reservation->jam_mulai,
                    (string) $reservation->jam_selesai,
                    (int) $reservation->id
                )) {
                    return response()->json([
                        'message' => "Gagal menyetujui: Komputer ID {$detail->lab_computer_id} sudah dipakai pada jadwal tersebut.",
                    ], 422);
                }
            }

            $reservation->update([
                'status' => 'approved',
                'approved_by' => $request->user()->getAuthIdentifier(),
            ]);
            $reservation->user->notify(new ReservationStatusNotification($reservation, 'approved'));

            return response()->json([
                'message' => 'Reservasi berhasil disetujui.',
                'data' => $reservation->fresh(['user', 'lab', 'approver', 'details.labComputer']),
            ]);
        });
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id): JsonResponse {
            $reservation = $this->lockReservation($id);
            if (! $reservation) {
                return response()->json(['message' => 'Data reservasi tidak ditemukan.'], 404);
            }

            if ($reservation->status !== 'pending') {
                return response()->json([
                    'message' => "Reservasi tidak dapat ditolak karena status saat ini adalah '{$reservation->status}'.",
                ], 422);
            }

            $reservation->update([
                'status' => 'rejected',
                'approved_by' => $request->user()->getAuthIdentifier(),
            ]);
            $reservation->user->notify(new ReservationStatusNotification($reservation, 'rejected'));

            return response()->json([
                'message' => 'Reservasi berhasil ditolak.',
                'data' => $reservation->fresh(['user', 'lab', 'approver', 'details.labComputer']),
            ]);
        });
    }

    public function complete(int $id): JsonResponse
    {
        return DB::transaction(function () use ($id): JsonResponse {
            $reservation = $this->lockReservation($id);
            if (! $reservation) {
                return response()->json(['message' => 'Data reservasi tidak ditemukan.'], 404);
            }

            if ($reservation->status !== 'approved') {
                return response()->json([
                    'message' => "Hanya reservasi berstatus 'approved' yang dapat diselesaikan.",
                ], 422);
            }

            $reservation->update([
                'status' => 'completed',
            ]);
            $reservation->user->notify(new ReservationStatusNotification($reservation, 'completed'));

            return response()->json([
                'message' => 'Reservasi telah ditandai selesai (completed).',
                'data' => $reservation->fresh(['user', 'lab', 'approver', 'details.labComputer']),
            ]);
        });
    }

    private function visibleReservations(Request $request): Builder
    {
        $user = $request->user();
        $query = Reservation::query();

        if (! in_array($user->role, ['admin', 'petugas_lab'], true)) {
            $query->where('user_id', $user->getAuthIdentifier());
        }

        return $query;
    }

    private function lockReservation(int $id): ?Reservation
    {
        $reservation = Reservation::query()->find($id);
        if (! $reservation) {
            return null;
        }

        Laboratory::query()
            ->whereKey($reservation->lab_id)
            ->lockForUpdate()
            ->firstOrFail();

        return Reservation::query()
            ->with('details')
            ->whereKey($id)
            ->lockForUpdate()
            ->first();
    }

    private function hasLabConflict(
        int $labId,
        string $tanggalPakai,
        string $jamMulai,
        string $jamSelesai,
        ?int $ignoreReservationId = null
    ): bool
    {
        return Reservation::where('lab_id', $labId)
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('tanggal_pakai', $tanggalPakai)
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->when($ignoreReservationId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreReservationId))
            ->exists();
    }

    private function hasComputerConflict(
        int $computerId,
        string $tanggalPakai,
        string $jamMulai,
        string $jamSelesai,
        ?int $ignoreReservationId = null
    ): bool {
        return Reservation::whereIn('status', ['pending', 'approved'])
            ->when($ignoreReservationId !== null, fn ($q) => $q->where('id', '!=', $ignoreReservationId))
            ->whereDate('tanggal_pakai', $tanggalPakai)
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->whereHas('details', fn ($q) => $q->where('lab_computer_id', $computerId))
            ->exists();
    }

    private function hasUsageScheduleConflict(
        int $labId,
        string $tanggalPakai,
        string $jamMulai,
        string $jamSelesai
    ): bool {
        return UsageSchedule::query()
            ->where('laboratorium_id', $labId)
            ->whereDate('tanggal_penggunaan', $tanggalPakai)
            ->whereIn('status', ['menunggu', 'disetujui', 'selesai'])
            ->where('waktu_mulai', '<', $jamSelesai)
            ->where('waktu_selesai', '>', $jamMulai)
            ->exists();
    }
}