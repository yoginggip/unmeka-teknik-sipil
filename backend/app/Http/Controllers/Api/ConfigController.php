<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SiteConfig;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConfigController extends Controller
{
    private const ALLOWED = [
        'admin_pengaturan' => ['label' => 'Pengaturan website', 'super' => true],
        'admin_profil_misi' => ['label' => 'Misi Program Studi', 'super' => false],
        'admin_ta' => ['label' => 'Kerja Praktik & Tugas Akhir', 'super' => false],
        'admin_lulusan' => ['label' => 'Profil Lulusan & CPL', 'super' => false],
        'admin_lab' => ['label' => 'Fasilitas & Laboratorium', 'super' => false],
        'admin_pmb' => ['label' => 'Biaya & FAQ PMB', 'super' => false],
        'admin_struktur_bagan' => ['label' => 'Bagan Struktur Organisasi', 'super' => false],
        'admin_dash_v2' => ['label' => 'Tata Letak Dasbor', 'super' => false],
    ];

    public function __construct(private readonly MediaService $media) {}

    public function show(string $key): JsonResponse
    {
        abort_unless(isset(self::ALLOWED[$key]), 404, 'Konfigurasi tidak ditemukan.');

        return response()->json(['key' => $key, 'value' => SiteConfig::getValue($key)]);
    }

    public function update(Request $request, string $key): JsonResponse
    {
        abort_unless(isset(self::ALLOWED[$key]), 404, 'Konfigurasi tidak ditemukan.');
        $meta = self::ALLOWED[$key];

        if ($meta['super'] && ! $request->user()->isSuperAdmin()) {
            return response()->json(['message' => 'Hanya Super Admin yang dapat mengubah pengaturan ini.'], 403);
        }

        $value = $request->input('value');

        if ($key === 'admin_struktur_bagan' && is_string($value)) {
            $value = $this->media->persistImageIfDataUrl($value, 'struktur') ?? '';
        }

        if ($key === 'admin_lulusan' && is_array($value) && isset($value['profil']) && is_array($value['profil'])) {
            foreach ($value['profil'] as $idx => $p) {
                if (! empty($p['foto']) && is_string($p['foto'])) {
                    $value['profil'][$idx]['foto'] = $this->media->persistImageIfDataUrl($p['foto'], 'lulusan');
                }
            }
        }

        SiteConfig::setValue($key, $value);

        if ($key !== 'admin_dash_v2') {
            ActivityLog::record($request->user()->name, 'Mengubah', $key === 'admin_pengaturan' ? 'Pengaturan' : 'Halaman', $meta['label']);
        }

        return response()->json(['key' => $key, 'value' => $value]);
    }
}
