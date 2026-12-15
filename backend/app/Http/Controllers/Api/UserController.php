<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => User::orderBy('id')->get()->map->toAdminPayload()->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $v = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'peran' => ['required', 'in:Admin,Super Admin'],
            'status' => ['nullable', 'in:Aktif,Nonaktif'],
            'sandi' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create([
            'name' => trim($v['nama']),
            'email' => strtolower(trim($v['email'])),
            'peran' => $v['peran'],
            'status' => $v['status'] ?? 'Aktif',
            'password' => $v['sandi'],
        ]);

        ActivityLog::record($request->user()->name, 'Menambah', 'Akun', $user->name);

        return response()->json(['data' => $user->toAdminPayload()], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $v = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'peran' => ['required', 'in:Admin,Super Admin'],
            'status' => ['nullable', 'in:Aktif,Nonaktif'],
            'sandi' => ['nullable', 'string', 'min:6'],
        ]);

        if ($user->id === $request->user()->id && ($v['status'] ?? $user->status) === 'Nonaktif') {
            return response()->json(['message' => 'Tidak dapat menonaktifkan akun yang sedang digunakan.'], 422);
        }

        $upd = [
            'name' => trim($v['nama']),
            'email' => strtolower(trim($v['email'])),
            'peran' => $v['peran'],
            'status' => $v['status'] ?? $user->status,
        ];
        if (! empty($v['sandi'])) {
            $upd['password'] = $v['sandi'];
        }

        $user->update($upd);
        if ($user->status === 'Nonaktif') {
            $user->tokens()->delete();
        }

        ActivityLog::record($request->user()->name, 'Mengubah', 'Akun', $user->name);

        return response()->json(['data' => $user->fresh()->toAdminPayload()]);
    }

    public function toggleStatus(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Tidak dapat menonaktifkan akun yang sedang digunakan.'], 422);
        }

        $next = $user->status === 'Nonaktif' ? 'Aktif' : 'Nonaktif';
        $user->status = $next;
        $user->save();

        if ($next === 'Nonaktif') {
            $user->tokens()->delete();
        }

        ActivityLog::record(
            $request->user()->name,
            $next === 'Nonaktif' ? 'Menonaktifkan' : 'Mengaktifkan',
            'Akun',
            $user->name
        );

        return response()->json(['data' => $user->toAdminPayload()]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Tidak dapat menghapus akun yang sedang digunakan.'], 422);
        }

        $name = $user->name;
        $user->tokens()->delete();
        $user->delete();

        ActivityLog::record($request->user()->name, 'Menghapus', 'Akun', $name);

        return response()->json(['message' => 'Akun dihapus.']);
    }
}
