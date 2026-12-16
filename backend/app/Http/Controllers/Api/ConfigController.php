<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SiteConfig;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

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

        $oldVal = SiteConfig::getValue($key);
        $value = $this->validateAndNormalize($key, $request->input('value'));

        if ($key === 'admin_struktur_bagan') {
            $this->media->cleanupReplacedMedia(is_string($oldVal) ? [$oldVal] : [], is_string($value) ? [$value] : []);
        } elseif ($key === 'admin_lulusan') {
            $oldFotos = collect($oldVal['profil'] ?? [])->pluck('foto')->filter()->all();
            $newFotos = collect($value['profil'] ?? [])->pluck('foto')->filter()->all();
            $this->media->cleanupReplacedMedia($oldFotos, $newFotos);
        }

        SiteConfig::setValue($key, $value);

        if ($key !== 'admin_dash_v2') {
            ActivityLog::record($request->user()->name, 'Mengubah', $key === 'admin_pengaturan' ? 'Pengaturan' : 'Halaman', $meta['label']);
        }

        return response()->json(['key' => $key, 'value' => $value]);
    }

    private function validateAndNormalize(string $key, mixed $value): mixed
    {
        if ($key === 'admin_struktur_bagan') {
            if ($value === null || $value === '') {
                return '';
            }
            if (! is_string($value)) {
                throw ValidationException::withMessages(['value' => ['Data bagan harus berupa teks URL atau gambar.']]);
            }

            return $this->media->persistImageIfDataUrl($value, 'struktur') ?? '';
        }

        if ($key === 'admin_pengaturan') {
            if (! is_array($value)) {
                throw ValidationException::withMessages(['value' => ['Format pengaturan tidak valid.']]);
            }
            $v = Validator::make($value, [
                'prodi' => ['nullable', 'string', 'max:120'],
                'fakultas' => ['nullable', 'string', 'max:150'],
                'kaprodi' => ['nullable', 'string', 'max:150'],
                'akreditasi' => ['nullable', 'string', 'max:60'],
                'telp' => ['nullable', 'string', 'max:50'],
                'email' => ['nullable', 'email', 'max:150'],
                'wa' => ['nullable', 'regex:/^[0-9]{0,20}$/'],
                'daftar' => ['nullable', 'string', 'max:500', function (string $attr, mixed $val, \Closure $fail) {
                    $u = trim((string) ($val ?? ''));
                    if ($u !== '' && (! preg_match('#^https?://#i', $u) || ! filter_var($u, FILTER_VALIDATE_URL) || preg_match('/[<>"\'\x00-\x1F]/', $u))) {
                        $fail('Tautan situs PMB harus diawali http:// atau https:// yang valid.');
                    }
                }],
                'alamat' => ['nullable', 'string', 'max:400'],
            ])->validate();

            return array_map(fn ($x) => is_string($x) ? trim($x) : '', $v);
        }

        if ($key === 'admin_profil_misi') {
            $v = Validator::make(['items' => $value], [
                'items' => ['required', 'array', 'min:1', 'max:25'],
                'items.*' => ['required', 'string', 'max:1200'],
            ])->validate();

            return array_values(array_map('trim', $v['items']));
        }

        if ($key === 'admin_lulusan') {
            if (! is_array($value)) {
                throw ValidationException::withMessages(['value' => ['Format data lulusan tidak valid.']]);
            }
            Validator::make($value, [
                'profil' => ['required', 'array', 'max:12'],
                'profil.*.t' => ['required', 'string', 'max:150'],
                'profil.*.d' => ['required', 'string', 'max:600'],
                'profil.*.foto' => ['nullable', 'string'],
                'profil.*.roles' => ['nullable', 'array', 'max:10'],
                'profil.*.roles.*' => ['string', 'max:100'],
                'cpl' => ['required', 'array', 'max:10'],
                'cpl.*.a' => ['required', 'string', 'max:120'],
                'cpl.*.items' => ['required', 'array', 'max:25'],
                'cpl.*.items.*' => ['string', 'max:1000'],
            ])->validate();

            foreach ($value['profil'] as $idx => $p) {
                if (! empty($p['foto']) && is_string($p['foto'])) {
                    $value['profil'][$idx]['foto'] = $this->media->persistImageIfDataUrl($p['foto'], 'lulusan');
                }
            }

            return $value;
        }

        // Konfigurasi terstruktur lainnya (admin_ta, admin_lab, admin_pmb, admin_dash_v2): wajib array & ukuran wajar
        if (! is_array($value) || strlen(json_encode($value) ?: '') > 100000) {
            throw ValidationException::withMessages(['value' => ['Format atau ukuran konfigurasi melebihi batas aman.']]);
        }

        return $value;
    }
}
