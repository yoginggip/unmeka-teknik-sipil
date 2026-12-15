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
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'topik' => ['required', 'string', 'max:100'],
            'pesan' => ['required', 'string', 'min:10', 'max:4000'],
        ]);

        $msg = PesanMasuk::create([
            'nama' => trim($data['nama']),
            'email' => trim($data['email']),
            'topik' => trim($data['topik']),
            'pesan' => trim($data['pesan']),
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
