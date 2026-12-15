<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PesanMasuk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PesanController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => PesanMasuk::orderByDesc('id')->get()->map->toFrontendArray()->values(),
        ]);
    }

    public function markRead(int $id): JsonResponse
    {
        $msg = PesanMasuk::findOrFail($id);
        if (! $msg->baca) {
            $msg->update(['baca' => true]);
        }

        return response()->json(['data' => $msg->fresh()->toFrontendArray()]);
    }

    public function reply(Request $request, int $id): JsonResponse
    {
        $v = $request->validate([
            'balasan' => ['required', 'string', 'min:5', 'max:5000'],
        ]);

        $msg = PesanMasuk::findOrFail($id);
        $msg->update([
            'baca' => true,
            'dibalas' => true,
            'balasan' => trim($v['balasan']),
            'tgl_balas' => now()->toDateString(),
            'oleh_balas' => $request->user()->name,
        ]);

        ActivityLog::record($request->user()->name, 'Membalas', 'Pesan', "{$msg->nama} ({$msg->topik})");

        return response()->json(['data' => $msg->fresh()->toFrontendArray()]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $msg = PesanMasuk::findOrFail($id);
        $label = "{$msg->nama} ({$msg->topik})";
        $msg->delete();

        ActivityLog::record($request->user()->name, 'Menghapus', 'Pesan', $label);

        return response()->json(['message' => 'Pesan dihapus.']);
    }
}
