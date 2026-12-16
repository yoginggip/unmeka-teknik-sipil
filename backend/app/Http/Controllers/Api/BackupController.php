<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AlbumGaleri;
use App\Models\Berita;
use App\Models\DokumenUnduhan;
use App\Models\Dosen;
use App\Models\HalamanCms;
use App\Models\Lowongan;
use App\Models\MataKuliahRps;
use App\Models\Pengumuman;
use App\Models\PesanMasuk;
use App\Models\Prestasi;
use App\Models\SiteConfig;
use App\Models\StrukturOrganisasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BackupController extends Controller
{
    public function download(Request $request): JsonResponse
    {
        ActivityLog::record($request->user()->name, 'Mengunduh', 'Keamanan', 'Backup JSON data website');

        return response()->json([
            'exported_at' => now()->toIso8601String(),
            'app' => 'Program Studi S1 Teknik Sipil UNMEKA',
            'version' => 1,
            'exported_by' => $request->user()->email,
            'data' => [
                'berita' => Berita::orderBy('id')->get(),
                'pengumuman' => Pengumuman::orderBy('id')->get(),
                'lowongan' => Lowongan::orderBy('id')->get(),
                'galeri' => AlbumGaleri::orderBy('id')->get(),
                'dosen' => Dosen::orderBy('id')->get(),
                'struktur' => StrukturOrganisasi::orderBy('urutan')->orderBy('id')->get(),
                'rps' => MataKuliahRps::orderBy('semester')->orderBy('id')->get()->map->toFrontendArray()->values(),
                'unduhan' => DokumenUnduhan::orderBy('id')->get()->map->toFrontendArray()->values(),
                'prestasi' => Prestasi::orderBy('id')->get(),
                'halaman' => HalamanCms::orderBy('id')->get(),
                'pesan' => PesanMasuk::orderBy('id')->get()->map->toFrontendArray()->values(),
                'configs' => SiteConfig::all()->pluck('value', 'key'),
            ],
        ]);
    }
}
