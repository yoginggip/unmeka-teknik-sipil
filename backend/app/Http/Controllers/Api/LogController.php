<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;

class LogController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => ActivityLog::orderByDesc('id')->limit(300)->get(),
        ]);
    }
}
