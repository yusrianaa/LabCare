<?php

namespace App\Http\Controllers;

use App\Models\Komputer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KomputerController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Komputer::with('laboratorium')->orderBy('kode_komputer')->get()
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

        $komputer = Komputer::create($validated);

        return response()->json($komputer->load('laboratorium'), 201);
    }

    public function show(Komputer $komputer): JsonResponse
    {
        return response()->json($komputer->load('laboratorium'));
    }

    public function update(Request $request, Komputer $komputer): JsonResponse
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
                Rule::unique('komputer', 'kode_komputer')->ignore($komputer),
            ],
            'nama_komputer' => ['sometimes', 'nullable', 'string', 'max:255'],
            'merk' => ['sometimes', 'nullable', 'string', 'max:255'],
            'spesifikasi' => ['sometimes', 'nullable', 'string'],
            'kondisi' => ['sometimes', 'required', Rule::in(['baik', 'rusak', 'perbaikan'])],
        ]);

        $komputer->update($validated);

        return response()->json($komputer->load('laboratorium'));
    }

    public function destroy(Komputer $komputer): JsonResponse
    {
        $komputer->delete();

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
