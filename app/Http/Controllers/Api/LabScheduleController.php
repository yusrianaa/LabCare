<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLabScheduleRequest;
use App\Http\Requests\UpdateLabScheduleRequest;
use App\Models\JadwalPenggunaan;
use Illuminate\Http\JsonResponse;

class LabScheduleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $schedules = JadwalPenggunaan::query()->latest()->get();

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
        $schedule = JadwalPenggunaan::create($request->validated());

        return response()->json([
            'message' => 'Jadwal lab berhasil ditambahkan',
            'data' => $schedule,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $schedule = JadwalPenggunaan::find($id);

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
        $schedule = JadwalPenggunaan::find($id);

        if (! $schedule) {
            return response()->json([
                'message' => 'Jadwal lab tidak ditemukan',
            ], 404);
        }

        $schedule->update($request->validated());

        return response()->json([
            'message' => 'Jadwal lab berhasil diperbarui',
            'data' => $schedule->fresh(),
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $schedule = JadwalPenggunaan::find($id);

        if (! $schedule) {
            return response()->json([
                'message' => 'Jadwal lab tidak ditemukan',
            ], 404);
        }

        $schedule->delete();

        return response()->json([
            'message' => 'Jadwal lab berhasil dihapus',
        ], 200);
    }
}