<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PesanMasuk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicPesanController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        // Honeypot anti-bot: field tersembunyi "website" wajib kosong
        if ($request->filled('website')) {
            return response()->json([
                'message' => 'Permintaan terdeteksi sebagai spam otomatis.',
            ], 422);
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'topik' => ['required', 'string', 'max:100'],
            'pesan' => ['required', 'string', 'min:10', 'max:4000'],
        ]);

        $clean = fn (string $s): string => preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', trim($s)) ?? '';

        $msg = PesanMasuk::create([
            'nama' => $clean($data['nama']),
            'email' => strtolower($clean($data['email'])),
            'topik' => $clean($data['topik']),
            'pesan' => $clean($data['pesan']),
            'tanggal' => now()->toDateString(),
            'baca' => false,
            'dibalas' => false,
        ]);

        return response()->json([
            'message' => 'Terima kasih, pesan Anda sudah terkirim.',
            'data' => $msg->toFrontendArray(),
        ], 201);
    }
}
