<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReservationRequest;
use App\Models\Lab;
use App\Models\LabComputer;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Reservation::with(['user', 'lab', 'approver', 'details.labComputer'])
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

    public function show(int $id): JsonResponse
    {
        $reservation = Reservation::with(['user', 'lab', 'approver', 'details.labComputer'])->find($id);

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
        $lab = Lab::findOrFail($validated['lab_id']);

        // 1. Validasi kapasitas laboratorium
        $kapasitasLab = $lab->kapasitas ?? $lab->capacity ?? null;
        if ($kapasitasLab !== null && $validated['jumlah_peserta'] > $kapasitasLab) {
            throw ValidationException::withMessages([
                'jumlah_peserta' => ["Jumlah peserta ({$validated['jumlah_peserta']}) melebihi kapasitas laboratorium ({$kapasitasLab})."],
            ]);
        }

        // 2. Deteksi bentrok jadwal laboratorium pada tanggal & rentang jam yang sama
        $labBentrok = $this->hasLabConflict(
            $validated['lab_id'],
            $validated['tanggal_pakai'],
            $validated['jam_mulai'],
            $validated['jam_selesai']
        );

        if ($labBentrok) {
            throw ValidationException::withMessages([
                'jam_mulai' => ['Laboratorium sudah dipesan atau sedang diajukan pada tanggal dan rentang jam tersebut.'],
            ]);
        }

        // 3. Validasi unit komputer yang dipilih (jika ada)
        $computersInput = $validated['computers'] ?? [];
        $computers = collect();

        if (! empty($computersInput)) {
            $computerIds = collect($computersInput)->pluck('lab_computer_id')->all();

            // Tolak lab_computer_id yang dikirim berulang dalam satu request
            if (count($computerIds) !== count(array_unique($computerIds))) {
                throw ValidationException::withMessages([
                    'computers' => ['Terdapat unit komputer yang dipilih lebih dari sekali dalam satu reservasi.'],
                ]);
            }

            $computers = LabComputer::whereIn('id', $computerIds)->get()->keyBy('id');

            foreach ($computerIds as $compId) {
                $comp = $computers->get($compId);

                if (! $comp || (int) $comp->lab_id !== (int) $validated['lab_id']) {
                    throw ValidationException::withMessages([
                        'computers' => ["Komputer ID {$compId} bukan milik laboratorium yang dipilih."],
                    ]);
                }

                $kondisiUnit = strtolower((string) ($comp->kondisi ?? $comp->status ?? 'baik'));
                if (in_array($kondisiUnit, ['rusak', 'perbaikan', 'maintenance', 'broken', 'unavailable'], true)) {
                    throw ValidationException::withMessages([
                        'computers' => ["Komputer ID {$compId} sedang tidak tersedia (kondisi: {$kondisiUnit})."],
                    ]);
                }

                if ($this->hasComputerConflict(
                    $compId,
                    $validated['tanggal_pakai'],
                    $validated['jam_mulai'],
                    $validated['jam_selesai']
                )) {
                    throw ValidationException::withMessages([
                        'computers' => ["Komputer ID {$compId} sudah dipesan pada tanggal dan jam tersebut."],
                    ]);
                }
            }
        }

        // 4. Simpan header reservasi + detail unit komputer secara atomik
        $reservation = DB::transaction(function () use ($validated, $computersInput) {
            $reservation = Reservation::create([
                'user_id' => $validated['user_id'],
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
        $request->validate([
            'approved_by' => ['required', 'integer', 'exists:users,id'],
        ]);

        $reservation = Reservation::with('details')->find($id);
        if (! $reservation) {
            return response()->json(['message' => 'Data reservasi tidak ditemukan.'], 404);
        }

        if ($reservation->status !== 'pending') {
            return response()->json([
                'message' => "Reservasi tidak dapat disetujui karena status saat ini adalah '{$reservation->status}'.",
            ], 422);
        }

        // Pastikan tidak bentrok dengan reservasi lain yang sudah approved
        $conflictApproved = Reservation::where('id', '!=', $reservation->id)
            ->where('lab_id', $reservation->lab_id)
            ->where('status', 'approved')
            ->whereDate('tanggal_pakai', $reservation->tanggal_pakai)
            ->where('jam_mulai', '<', $reservation->jam_selesai)
            ->where('jam_selesai', '>', $reservation->jam_mulai)
            ->exists();

        if ($conflictApproved) {
            return response()->json([
                'message' => 'Gagal menyetujui: sudah ada reservasi lain yang disetujui pada jadwal yang bertabrakan.',
            ], 422);
        }

        // Pastikan unit komputer pada detail reservasi tidak bentrok dengan reservasi approved lain
        $computerIds = $reservation->details->pluck('lab_computer_id')->filter()->unique();
        foreach ($computerIds as $compId) {
            if ($this->hasComputerConflict(
                (int) $compId,
                (string) $reservation->tanggal_pakai,
                (string) $reservation->jam_mulai,
                (string) $reservation->jam_selesai,
                $reservation->id
            )) {
                return response()->json([
                    'message' => "Gagal menyetujui: Komputer ID {$compId} sudah dipakai pada reservasi lain yang disetujui di jadwal tersebut.",
                ], 422);
            }
        }

        $reservation->update([
            'status' => 'approved',
            'approved_by' => $request->approved_by,
        ]);

        return response()->json([
            'message' => 'Reservasi berhasil disetujui.',
            'data' => $reservation->fresh(['user', 'lab', 'approver', 'details.labComputer']),
        ]);
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'approved_by' => ['required', 'integer', 'exists:users,id'],
        ]);

        $reservation = Reservation::find($id);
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
            'approved_by' => $request->approved_by,
        ]);

        return response()->json([
            'message' => 'Reservasi berhasil ditolak.',
            'data' => $reservation->fresh(['user', 'lab', 'approver', 'details.labComputer']),
        ]);
    }

    public function complete(int $id): JsonResponse
    {
        $reservation = Reservation::find($id);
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

        return response()->json([
            'message' => 'Reservasi telah ditandai selesai (completed).',
            'data' => $reservation->fresh(['user', 'lab', 'approver', 'details.labComputer']),
        ]);
    }

    private function hasLabConflict(int $labId, string $tanggalPakai, string $jamMulai, string $jamSelesai): bool
    {
        return Reservation::where('lab_id', $labId)
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('tanggal_pakai', $tanggalPakai)
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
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
}