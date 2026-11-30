<?php

namespace App\Http\Controllers;

use App\Models\Laboratorium;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LaboratoriumController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Laboratorium::withCount('komputer')->orderBy('nama_laboratorium')->get()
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

        $laboratorium = Laboratorium::create($validated);

        return response()->json($laboratorium, 201);
    }

    public function show(Laboratorium $laboratorium): JsonResponse
    {
        return response()->json($laboratorium->load('komputer'));
    }

    public function update(Request $request, Laboratorium $laboratorium): JsonResponse
    {
        $this->normalizeLaboratoriumName($request);

        $validated = $request->validate([
            'nama_laboratorium' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('laboratorium', 'nama_laboratorium')->ignore($laboratorium),
            ],
            'lokasi' => ['sometimes', 'nullable', 'string', 'max:255'],
            'kapasitas' => ['sometimes', 'integer', 'min:0'],
        ]);

        $laboratorium->update($validated);

        return response()->json($laboratorium);
    }

    public function destroy(Laboratorium $laboratorium): JsonResponse
    {

        if ($laboratorium->jadwalPenggunaan()->exists()) {
            return response()->json([
                'message' => 'Laboratorium tidak dapat dihapus karena memiliki jadwal penggunaan.',
            ], 409);
        }


        $laboratorium->delete();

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
