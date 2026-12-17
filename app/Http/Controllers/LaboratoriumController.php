<?php

namespace App\Http\Controllers;

use App\Models\Laboratory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LaboratoriumController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Laboratory::withCount(['computers as komputer_count'])->orderBy('nama_laboratorium')->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $this->normalizeLaboratoriumName($request);

        $validated = $request->validate([
            'nama_laboratorium' => ['required', 'string', 'max:255', 'unique:laboratorium,nama_laboratorium'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'kapasitas' => ['sometimes', 'integer', 'min:0'],
        ]);

        $laboratory = Laboratory::create($validated);

        return response()->json($laboratory, 201);
    }

    public function show(Laboratory $laboratory): JsonResponse
    {
        return response()->json($laboratory->load('computers'));
    }

    public function update(Request $request, Laboratory $laboratory): JsonResponse
    {
        $this->normalizeLaboratoriumName($request);

        $validated = $request->validate([
            'nama_laboratorium' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('laboratorium', 'nama_laboratorium')->ignore($laboratory),
            ],
            'lokasi' => ['sometimes', 'nullable', 'string', 'max:255'],
            'kapasitas' => ['sometimes', 'integer', 'min:0'],
        ]);

        $laboratory->update($validated);

        return response()->json($laboratory);
    }

    public function destroy(Laboratory $laboratory): JsonResponse
    {
        if ($laboratory->usageSchedules()->exists()) {
            return response()->json([
                'message' => 'Laboratorium tidak dapat dihapus karena memiliki jadwal penggunaan.',
            ], 409);
        }


        $laboratory->delete();

        return response()->json(null, 204);
    }

    private function normalizeLaboratoriumName(Request $request): void
    {
        if (! $request->has('nama_laboratorium')) {
            if ($request->has('nama_lab')) {
                $request->merge(['nama_laboratorium' => $request->input('nama_lab')]);
            } elseif ($request->has('nama')) {
                $request->merge(['nama_laboratorium' => $request->input('nama')]);
            }
        }
    }
}
