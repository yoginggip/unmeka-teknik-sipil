<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->status === 'Nonaktif') {
            $user?->currentAccessToken()?->delete();

            return response()->json([
                'message' => 'Akun Anda sedang dinonaktifkan oleh Super Admin.',
            ], 403);
        }

        return $next($request);
    }
}
