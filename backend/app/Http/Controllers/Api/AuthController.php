<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $cred = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $user = User::whereRaw('LOWER(email) = ?', [strtolower(trim($cred['email']))])->first();

        if (! $user || ! Hash::check($cred['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau kata sandi tidak sesuai.',
            ], 401);
        }

        if ($user->status === 'Nonaktif') {
            return response()->json([
                'message' => 'Akun ini sedang dinonaktifkan oleh Super Admin.',
            ], 403);
        }

        // Bersihkan token kedaluwarsa & batasi maksimal 5 sesi aktif per akun
        $expMinutes = (int) config('sanctum.expiration', 480);
        if ($expMinutes > 0) {
            $user->tokens()->where('created_at', '<', now()->subMinutes($expMinutes))->delete();
        }
        $keepIds = $user->tokens()->orderByDesc('id')->limit(4)->pluck('id');
        if ($keepIds->isNotEmpty()) {
            $user->tokens()->whereNotIn('id', $keepIds)->delete();
        }

        $token = $user->createToken('admin-panel')->plainTextToken;

        ActivityLog::record($user->name, 'Masuk', 'Autentikasi', 'Login ke panel admin');

        return response()->json([
            'token' => $token,
            'user' => $user->toAdminPayload(),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user()->toAdminPayload(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:200'],
            'new_password' => ['required', 'string', 'min:8', 'max:120', 'confirmed', 'different:current_password'],
        ], [
            'new_password.min' => 'Kata sandi baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'new_password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ]);

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Kata sandi saat ini tidak sesuai.',
            ], 422);
        }

        $user->update([
            'password' => $data['new_password'],
        ]);

        // Cabut seluruh sesi/token lain milik akun ini selain sesi yang sedang dipakai
        $currentTokenId = $user->currentAccessToken()?->id;
        if ($currentTokenId) {
            $user->tokens()->where('id', '!=', $currentTokenId)->delete();
        }

        ActivityLog::record($user->name, 'Mengubah', 'Keamanan', 'Mengganti kata sandi akun');

        return response()->json([
            'message' => 'Kata sandi berhasil diperbarui.',
        ]);
    }
}
