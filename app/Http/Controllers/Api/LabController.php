<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLabRequest;
use App\Http\Requests\UpdateLabRequest;
use App\Models\Laboratorium;
use Illuminate\Http\JsonResponse;

class LabController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $labs = Laboratorium::query()->latest()->get();

        return response()->json([
            'message' => 'Daftar data lab berhasil diambil',
            'data' => $labs,
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreLabRequest $request): JsonResponse
    {
        $lab = Laboratorium::create($request->validated());

        return response()->json([
            'message' => 'Data lab berhasil ditambahkan',
            'data' => $lab,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $lab = Laboratorium::find($id);

        if (! $lab) {
            return response()->json([
                'message' => 'Data lab tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'message' => 'Detail data lab berhasil diambil',
            'data' => $lab,
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateLabRequest $request, string $id): JsonResponse
    {
        $lab = Laboratorium::find($id);

        if (! $lab) {
            return response()->json([
                'message' => 'Data lab tidak ditemukan',
            ], 404);
        }

        $lab->update($request->validated());

        return response()->json([
            'message' => 'Data lab berhasil diperbarui',
            'data' => $lab->fresh(),
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $lab = Laboratorium::find($id);

        if (! $lab) {
            return response()->json([
                'message' => 'Data lab tidak ditemukan',
            ], 404);
        }

        $lab->delete();

        return response()->json([
            'message' => 'Data lab berhasil dihapus',
        ], 200);
    }
}