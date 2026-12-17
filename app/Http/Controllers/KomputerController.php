<?php

namespace App\Http\Controllers;

use App\Models\Computer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KomputerController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Computer::with('laboratory')->orderBy('kode_komputer')->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $this->normalizeFields($request);

        $validated = $request->validate([
            'laboratorium_id' => ['required', 'integer', 'exists:laboratorium,id'],
            'kode_komputer' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9_-]+$/',
                'unique:komputer,kode_komputer',
            ],
            'nama_komputer' => ['nullable', 'string', 'max:255'],
            'merk' => ['nullable', 'string', 'max:255'],
            'spesifikasi' => ['nullable', 'string'],
            'kondisi' => ['required', Rule::in(['baik', 'rusak', 'perbaikan'])],
        ]);

        $computer = Computer::create($validated);

        return response()->json($computer->load('laboratory'), 201);
    }

    public function show(Computer $computer): JsonResponse
    {
        return response()->json($computer->load('laboratory'));
    }

    public function update(Request $request, Computer $computer): JsonResponse
    {
        $this->normalizeFields($request);

        $validated = $request->validate([
            'laboratorium_id' => ['sometimes', 'required', 'integer', 'exists:laboratorium,id'],
            'kode_komputer' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('komputer', 'kode_komputer')->ignore($computer),
            ],
            'nama_komputer' => ['sometimes', 'nullable', 'string', 'max:255'],
            'merk' => ['sometimes', 'nullable', 'string', 'max:255'],
            'spesifikasi' => ['sometimes', 'nullable', 'string'],
            'kondisi' => ['sometimes', 'required', Rule::in(['baik', 'rusak', 'perbaikan'])],
        ]);

        $computer->update($validated);

        return response()->json($computer->load('laboratory'));
    }

    public function destroy(Computer $computer): JsonResponse
    {
        $computer->delete();

        return response()->json(null, 204);
    }

    private function normalizeFields(Request $request): void
    {
        if (! $request->has('nama_komputer') && $request->has('nama')) {
            $request->merge(['nama_komputer' => $request->input('nama')]);
        }

        if (! $request->has('laboratorium_id') && $request->has('laboratorium')) {
            $laboratorium = $request->input('laboratorium');
            if (is_array($laboratorium) && isset($laboratorium['id'])) {
                $request->merge(['laboratorium_id' => $laboratorium['id']]);
            } elseif (is_numeric($laboratorium)) {
                $request->merge(['laboratorium_id' => $laboratorium]);
            }
        }
    }
}
