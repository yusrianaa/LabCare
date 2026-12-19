<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'message' => 'Daftar akun berhasil diambil.',
            'data' => User::query()->orderBy('name')->get([
                'id', 'name', 'email', 'nim_nidn', 'role', 'active',
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'nim_nidn' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(['admin', 'petugas_lab', 'dosen', 'mahasiswa'])],
            'password' => ['required', 'confirmed', Password::min(8)],
            'active' => ['sometimes', 'boolean'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'nim_nidn' => $validated['nim_nidn'] ?? null,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
            'active' => $validated['active'] ?? true,
        ]);

        return response()->json([
            'message' => 'Akun berhasil dibuat.',
            'data' => $user->only(['id', 'name', 'email', 'nim_nidn', 'role', 'active']),
        ], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'nim_nidn' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(['admin', 'petugas_lab', 'dosen', 'mahasiswa'])],
            'active' => ['required', 'boolean'],
        ]);

        if ($request->user()->id === $user->id && $validated['role'] !== 'admin') {
            return response()->json(['message' => 'Anda tidak dapat menghapus role admin pada akun sendiri.'], 422);
        }
        if ($request->user()->id === $user->id && ! $validated['active']) {
            return response()->json(['message' => 'Anda tidak dapat menonaktifkan akun sendiri.'], 422);
        }

        $user->update($validated);
        $user->tokens()->delete();

        return response()->json([
            'message' => 'Akun berhasil diperbarui.',
            'data' => $user->only(['id', 'name', 'email', 'nim_nidn', 'role', 'active']),
        ]);
    }

    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user->forceFill(['password' => Hash::make($validated['password'])])->save();
        $user->tokens()->delete();

        return response()->json(['message' => "Password akun {$user->email} berhasil direset."]);
    }
}
