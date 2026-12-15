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
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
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
}
