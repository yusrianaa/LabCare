<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLabComputerRequest;
use App\Http\Requests\UpdateLabComputerRequest;
use App\Models\Komputer;
use Illuminate\Http\JsonResponse;

class LabComputerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $computers = Komputer::query()->latest()->get();

        return response()->json([
            'message' => 'Daftar unit komputer lab berhasil diambil',
            'data' => $computers,
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreLabComputerRequest $request): JsonResponse
    {
        $computer = Komputer::create($request->validated());

        return response()->json([
            'message' => 'Unit komputer lab berhasil ditambahkan',
            'data' => $computer,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $computer = Komputer::find($id);

        if (! $computer) {
            return response()->json([
                'message' => 'Unit komputer lab tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'message' => 'Detail unit komputer lab berhasil diambil',
            'data' => $computer,
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateLabComputerRequest $request, string $id): JsonResponse
    {
        $computer = Komputer::find($id);

        if (! $computer) {
            return response()->json([
                'message' => 'Unit komputer lab tidak ditemukan',
            ], 404);
        }

        $computer->update($request->validated());

        return response()->json([
            'message' => 'Unit komputer lab berhasil diperbarui',
            'data' => $computer->fresh(),
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $computer = Komputer::find($id);

        if (! $computer) {
            return response()->json([
                'message' => 'Unit komputer lab tidak ditemukan',
            ], 404);
        }

        $computer->delete();

        return response()->json([
            'message' => 'Unit komputer lab berhasil dihapus',
        ], 200);
    }
}