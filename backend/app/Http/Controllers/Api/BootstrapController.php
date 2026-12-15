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
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BootstrapController extends Controller
{
    public function publicData(): JsonResponse
    {
        $configs = SiteConfig::whereIn('key', [
            'admin_pengaturan',
            'admin_profil_misi',
            'admin_ta',
            'admin_lulusan',
            'admin_lab',
            'admin_pmb',
            'admin_struktur_bagan',
        ])->get()->pluck('value', 'key');

        return response()->json([
            'admin_berita' => Berita::where('status', '!=', 'Nonaktif')->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'admin_pengumuman' => Pengumuman::where('status', '!=', 'Nonaktif')->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'admin_lowongan' => Lowongan::where('status', '!=', 'Nonaktif')->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'admin_galeri' => AlbumGaleri::where('status', '!=', 'Nonaktif')->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'admin_dosen' => Dosen::where('status', '!=', 'Nonaktif')->orderBy('id')->get(),
            'admin_struktur' => StrukturOrganisasi::orderBy('urutan')->orderBy('id')->get(),
            'admin_rps' => MataKuliahRps::orderBy('semester')->orderBy('nama')->get()->map->toFrontendArray()->values(),
            'admin_unduhan' => DokumenUnduhan::orderBy('id')->get()->map->toFrontendArray()->values(),
            'admin_prestasi' => Prestasi::orderByDesc('tahun')->orderByDesc('id')->get(),
            'admin_halaman' => HalamanCms::orderBy('id')->get(),
            'configs' => $configs,
        ]);
    }

    public function adminData(Request $request): JsonResponse
    {
        $user = $request->user();
        $configs = SiteConfig::all()->pluck('value', 'key');

        $payload = [
            'user' => $user->toAdminPayload(),
            'admin_berita' => Berita::orderByDesc('tanggal')->orderByDesc('id')->get(),
            'admin_pengumuman' => Pengumuman::orderByDesc('tanggal')->orderByDesc('id')->get(),
            'admin_lowongan' => Lowongan::orderByDesc('tanggal')->orderByDesc('id')->get(),
            'admin_galeri' => AlbumGaleri::orderByDesc('id')->get(),
            'admin_dosen' => Dosen::orderBy('id')->get(),
            'admin_struktur' => StrukturOrganisasi::orderBy('urutan')->orderBy('id')->get(),
            'admin_rps' => MataKuliahRps::orderBy('semester')->orderBy('nama')->get()->map->toFrontendArray()->values(),
            'admin_unduhan' => DokumenUnduhan::orderBy('id')->get()->map->toFrontendArray()->values(),
            'admin_prestasi' => Prestasi::orderByDesc('tahun')->orderByDesc('id')->get(),
            'admin_halaman' => HalamanCms::orderBy('id')->get(),
            'admin_pesan' => PesanMasuk::orderByDesc('id')->get()->map->toFrontendArray()->values(),
            'configs' => $configs,
        ];

        if ($user->isSuperAdmin()) {
            $payload['admin_akun'] = User::orderBy('id')->get()->map->toAdminPayload()->values();
            $payload['admin_log'] = ActivityLog::orderByDesc('id')->limit(300)->get();
        }

        return response()->json($payload);
    }
}
