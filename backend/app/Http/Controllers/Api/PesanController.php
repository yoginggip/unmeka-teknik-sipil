<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\PesanBalasanMail;
use App\Models\ActivityLog;
use App\Models\PesanMasuk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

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
            'send_email' => ['nullable', 'boolean'],
        ]);

        $msg = PesanMasuk::findOrFail($id);
        $balasan = trim($v['balasan']);
        $adminNama = $request->user()->name;

        $msg->update([
            'baca' => true,
            'dibalas' => true,
            'balasan' => $balasan,
            'tgl_balas' => now()->toDateString(),
            'oleh_balas' => $adminNama,
        ]);

        $mailStatus = 'skipped';
        if ($request->boolean('send_email')) {
            try {
                Mail::to($msg->email)->send(new PesanBalasanMail($msg, $balasan, $adminNama));
                $mailer = (string) config('mail.default', 'log');
                $mailStatus = in_array($mailer, ['log', 'array'], true) ? 'logged' : 'sent';
            } catch (Throwable) {
                $mailStatus = 'failed';
            }
        }

        ActivityLog::record($adminNama, 'Membalas', 'Pesan', "{$msg->nama} ({$msg->topik})");

        return response()->json([
            'data' => $msg->fresh()->toFrontendArray(),
            'mail_status' => $mailStatus,
        ]);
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
