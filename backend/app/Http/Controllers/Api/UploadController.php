<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UploadController extends Controller
{
    public function __construct(private readonly MediaService $media) {}

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'folder' => ['nullable', 'regex:/^[a-z0-9_-]{1,30}$/'],
        ]);

        $res = $this->media->storeUploadedFile(
            $request->file('file'),
            $request->input('folder', 'misc')
        );

        return response()->json(['data' => $res], 201);
    }
}
