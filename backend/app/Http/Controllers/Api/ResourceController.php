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
use App\Models\Prestasi;
use App\Models\StrukturOrganisasi;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResourceController extends Controller
{
    public function __construct(private readonly MediaService $media) {}

    private const MAP = [
        'berita' => ['model' => Berita::class, 'noun' => 'Berita', 'title' => 'judul', 'toggle' => true],
        'pengumuman' => ['model' => Pengumuman::class, 'noun' => 'Pengumuman', 'title' => 'judul', 'toggle' => true],
        'lowongan' => ['model' => Lowongan::class, 'noun' => 'Lowongan', 'title' => 'posisi', 'toggle' => true],
        'galeri' => ['model' => AlbumGaleri::class, 'noun' => 'Album', 'title' => 'judul', 'toggle' => true],
        'dosen' => ['model' => Dosen::class, 'noun' => 'Dosen', 'title' => 'nama', 'toggle' => true],
        'struktur' => ['model' => StrukturOrganisasi::class, 'noun' => 'Anggota struktur', 'title' => 'nama', 'toggle' => false],
        'rps' => ['model' => MataKuliahRps::class, 'noun' => 'Mata kuliah', 'title' => 'nama', 'toggle' => false],
        'unduhan' => ['model' => DokumenUnduhan::class, 'noun' => 'Dokumen', 'title' => 'judul', 'toggle' => false],
        'prestasi' => ['model' => Prestasi::class, 'noun' => 'Prestasi', 'title' => 'juara', 'toggle' => false],
        'halaman' => ['model' => HalamanCms::class, 'noun' => 'Halaman', 'title' => 'judul', 'toggle' => false],
    ];

    private function meta(string $resource): array
    {
        abort_unless(isset(self::MAP[$resource]), 404, 'Modul tidak ditemukan.');

        return self::MAP[$resource];
    }

    private function serialize(string $resource, Model $item): array
    {
        if ($item instanceof MataKuliahRps || $item instanceof DokumenUnduhan) {
            return $item->toFrontendArray();
        }

        return $item->toArray();
    }

    /**
     * Kumpulkan seluruh path/URL media unggahan pada satu record untuk pembersihan file yatim.
     */
    private function extractMediaRefs(Model $item): array
    {
        $refs = [];
        foreach (['gambar', 'thumb', 'logo', 'poster', 'file_path'] as $col) {
            if (! empty($item->{$col}) && is_string($item->{$col})) {
                $refs[] = $item->{$col};
            }
        }
        if (! empty($item->foto)) {
            if (is_string($item->foto)) {
                $refs[] = $item->foto;
            } elseif (is_array($item->foto)) {
                foreach ($item->foto as $p) {
                    if (is_array($p) && ! empty($p[0])) {
                        $refs[] = (string) $p[0];
                    }
                }
            }
        }
        if (! empty($item->galeri) && is_array($item->galeri)) {
            foreach ($item->galeri as $p) {
                if (is_array($p) && ! empty($p[0])) {
                    $refs[] = (string) $p[0];
                }
            }
        }

        return $refs;
    }

    private function safeUrlRule(bool $allowLocalAssets = false): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($allowLocalAssets): void {
            $u = trim((string) ($value ?? ''));
            if ($u === '') {
                return;
            }
            if (preg_match('/[<>"\'\x00-\x1F]/', $u) || str_contains($u, '..')) {
                $fail("Tautan {$attribute} mengandung karakter tidak aman.");

                return;
            }
            if ($allowLocalAssets && preg_match('#^assets/[a-zA-Z0-9_./-]+$#', $u)) {
                return;
            }
            if (! preg_match('#^https?://#i', $u) || ! filter_var($u, FILTER_VALIDATE_URL)) {
                $fail("Tautan {$attribute} harus diawali http:// atau https:// yang valid.");
            }
        };
    }

    private function preparePayload(string $resource, Request $request, ?Model $existing = null): array
    {
        return match ($resource) {
            'berita' => (function () use ($request) {
                $v = $request->validate([
                    'judul' => ['required', 'string', 'max:255'],
                    'kategori' => ['nullable', 'string', 'max:60'],
                    'tanggal' => ['required', 'date'],
                    'ringkas' => ['required', 'string'],
                    'isi' => ['required', 'string'],
                    'gambar' => ['nullable', 'string'],
                    'thumb' => ['nullable', 'string'],
                    'galeri' => ['nullable', 'array'],
                    'status' => ['nullable', 'in:Aktif,Nonaktif'],
                ]);
                $v['kategori'] = ($v['kategori'] ?? '') ?: 'Kegiatan';
                $v['status'] = $v['status'] ?? 'Aktif';
                $v['gambar'] = $this->media->persistImageIfDataUrl($v['gambar'] ?? null, 'berita');
                $v['thumb'] = $this->media->persistImageIfDataUrl($v['thumb'] ?? null, 'berita');
                $v['galeri'] = $this->media->persistGalleryPairs($v['galeri'] ?? [], 'berita');

                return $v;
            })(),
            'pengumuman' => (function () use ($request) {
                $v = $request->validate([
                    'judul' => ['required', 'string', 'max:255'],
                    'kategori' => ['nullable', 'string', 'max:60'],
                    'tanggal' => ['required', 'date'],
                    'penting' => ['nullable'],
                    'isi' => ['required', 'string'],
                    'status' => ['nullable', 'in:Aktif,Nonaktif'],
                ]);
                $v['kategori'] = ($v['kategori'] ?? '') ?: 'Akademik';
                $v['penting'] = filter_var($v['penting'] ?? false, FILTER_VALIDATE_BOOLEAN) || ($v['penting'] ?? null) === 'Ya';
                $v['status'] = $v['status'] ?? 'Aktif';
                $v['contoh'] = false;

                return $v;
            })(),
            'lowongan' => (function () use ($request) {
                $v = $request->validate([
                    'posisi' => ['required', 'string', 'max:255'],
                    'instansi' => ['required', 'string', 'max:255'],
                    'jenis' => ['nullable', 'in:Kerja,Magang'],
                    'lokasi' => ['required', 'string', 'max:120'],
                    'batas' => ['nullable', 'date'],
                    'tanggal' => ['nullable', 'date'],
                    'ringkas' => ['required', 'string'],
                    'syarat' => ['nullable', 'string'],
                    'tautan' => ['nullable', 'string', 'max:500', $this->safeUrlRule(false)],
                    'logo' => ['nullable', 'string'],
                    'poster' => ['nullable', 'string'],
                    'status' => ['nullable', 'in:Aktif,Nonaktif'],
                ]);
                $v['jenis'] = ($v['jenis'] ?? '') ?: 'Kerja';
                $v['tanggal'] = ($v['tanggal'] ?? '') ?: now()->toDateString();
                $v['status'] = $v['status'] ?? 'Aktif';
                $v['contoh'] = false;
                $v['logo'] = $this->media->persistImageIfDataUrl($v['logo'] ?? null, 'lowongan');
                $v['poster'] = $this->media->persistImageIfDataUrl($v['poster'] ?? null, 'lowongan');

                return $v;
            })(),
            'galeri' => (function () use ($request) {
                $v = $request->validate([
                    'judul' => ['required', 'string', 'max:255'],
                    'kategori' => ['nullable', 'in:Kegiatan,Fasilitas'],
                    'tanggal' => ['nullable', 'date'],
                    'ket' => ['nullable', 'string'],
                    'foto' => ['required', 'array', 'min:1'],
                    'status' => ['nullable', 'in:Aktif,Nonaktif'],
                ]);
                $v['kategori'] = $v['kategori'] ?? 'Kegiatan';
                $v['tanggal'] = ! empty($v['tanggal']) ? $v['tanggal'] : null;
                $v['status'] = $v['status'] ?? 'Aktif';
                $v['foto'] = $this->media->persistGalleryPairs($v['foto'], 'galeri');

                return $v;
            })(),
            'dosen' => (function () use ($request) {
                $v = $request->validate([
                    'nama' => ['required', 'string', 'max:255'],
                    'jabatan' => ['nullable', 'string', 'max:100'],
                    'bidang' => ['nullable', 'string', 'max:100'],
                    'nidn' => ['nullable', 'string', 'max:40'],
                    'pendidikan' => ['nullable', 'string', 'max:150'],
                    'email' => ['nullable', 'email', 'max:150'],
                    'fokus' => ['nullable', 'string'],
                    'foto' => ['nullable', 'string'],
                    'status' => ['nullable', 'in:Aktif,Nonaktif'],
                ]);
                $v['jabatan'] = ($v['jabatan'] ?? '') ?: 'Dosen Tetap';
                $v['bidang'] = ($v['bidang'] ?? '') ?: 'Teknik Sipil';
                $v['status'] = $v['status'] ?? 'Aktif';
                $v['foto'] = $this->media->persistImageIfDataUrl($v['foto'] ?? null, 'dosen');

                return $v;
            })(),
            'struktur' => (function () use ($request) {
                $v = $request->validate([
                    'nama' => ['required', 'string', 'max:255'],
                    'jabatan' => ['required', 'string', 'max:150'],
                    'level' => ['nullable', 'string', 'max:80'],
                    'utama' => ['nullable'],
                    'foto' => ['nullable', 'string'],
                    'urutan' => ['nullable', 'integer'],
                ]);
                $v['level'] = ($v['level'] ?? '') ?: '5 - Dosen & Laboratorium';
                $v['utama'] = filter_var($v['utama'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $v['foto'] = $this->media->persistImageIfDataUrl($v['foto'] ?? null, 'struktur');

                return $v;
            })(),
            'rps' => (function () use ($request) {
                $v = $request->validate([
                    'nama' => ['required', 'string', 'max:255'],
                    'kode' => ['nullable', 'string', 'max:30'],
                    'semester' => ['required', 'integer', 'min:1', 'max:8'],
                    'sks' => ['required', 'integer', 'min:1', 'max:12'],
                    'bidang' => ['nullable', 'string', 'max:80'],
                    'jenis' => ['nullable', 'in:Wajib,Pilihan'],
                    'prasyarat' => ['nullable', 'string', 'max:255'],
                    'url' => ['nullable', 'string', 'max:500', $this->safeUrlRule(true)],
                    'file' => ['nullable', 'array'],
                ]);
                [$fn, $fs, $fp] = $this->media->persistDocObject($v['file'] ?? null, 'rps');
                unset($v['file']);
                $v['file_nama'] = $fn;
                $v['file_ukuran'] = $fs;
                $v['file_path'] = $fp;
                $v['bidang'] = ($v['bidang'] ?? '') ?: 'Umum';
                $v['jenis'] = ($v['jenis'] ?? '') ?: 'Wajib';
                $v['contoh'] = false;

                return $v;
            })(),
            'unduhan' => (function () use ($request) {
                $v = $request->validate([
                    'judul' => ['required', 'string', 'max:255'],
                    'kat' => ['nullable', 'string', 'max:60'],
                    'jenis' => ['nullable', 'string', 'max:30'],
                    'ket' => ['nullable', 'string'],
                    'url' => ['nullable', 'string', 'max:500', $this->safeUrlRule(true)],
                    'file' => ['nullable', 'array'],
                ]);
                [$fn, $fs, $fp] = $this->media->persistDocObject($v['file'] ?? null, 'unduhan');
                unset($v['file']);
                $v['file_nama'] = $fn;
                $v['file_ukuran'] = $fs;
                $v['file_path'] = $fp;
                $v['kat'] = ($v['kat'] ?? '') ?: 'Akademik';
                $v['jenis'] = ($v['jenis'] ?? '') ?: 'PDF';
                $v['contoh'] = false;

                return $v;
            })(),
            'prestasi' => (function () use ($request) {
                $v = $request->validate([
                    'juara' => ['required', 'string', 'max:120'],
                    'tahun' => ['required', 'integer', 'min:1990', 'max:2100'],
                    'lomba' => ['required', 'string', 'max:255'],
                    'tim' => ['required', 'string', 'max:255'],
                    'foto' => ['nullable', 'string'],
                ]);
                $v['foto'] = $this->media->persistImageIfDataUrl($v['foto'] ?? null, 'prestasi');

                return $v;
            })(),
            'halaman' => (function () use ($request, $existing) {
                $v = $request->validate([
                    'judul' => ['required', 'string', 'max:255'],
                    'bagian' => ['nullable', 'string', 'max:60'],
                    'status' => ['nullable', 'in:Terbit,Draf'],
                    'ringkas' => ['nullable', 'string', 'max:1000'],
                    'isi' => ['nullable', 'string', 'max:60000'],
                ]);
                $v['bagian'] = ($v['bagian'] ?? '') ?: 'Informasi';
                $v['status'] = ($v['status'] ?? '') ?: 'Terbit';
                $v['diubah'] = now()->toDateString();
                // Pertahankan flag bawaan & tujuan asli dari DB; cegah spoofing URL tujuan pada halaman baru
                if ($existing instanceof HalamanCms) {
                    $v['bawaan'] = (bool) $existing->bawaan;
                    $v['tujuan'] = $existing->tujuan;
                } else {
                    $v['bawaan'] = false;
                    $v['tujuan'] = null;
                }

                return $v;
            })(),
        };
    }

    public function index(string $resource): JsonResponse
    {
        $meta = $this->meta($resource);
        /** @var class-string<Model> $cls */
        $cls = $meta['model'];

        $items = $cls::query()->orderByDesc('id')->get()->map(fn ($m) => $this->serialize($resource, $m));

        return response()->json(['data' => $items]);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $meta = $this->meta($resource);
        $data = $this->preparePayload($resource, $request, null);
        /** @var class-string<Model> $cls */
        $cls = $meta['model'];

        $item = $cls::create($data);
        ActivityLog::record($request->user()->name, 'Menambah', $meta['noun'], $item->{$meta['title']} ?? '');

        return response()->json(['data' => $this->serialize($resource, $item)], 201);
    }

    public function update(Request $request, string $resource, int $id): JsonResponse
    {
        $meta = $this->meta($resource);
        /** @var class-string<Model> $cls */
        $cls = $meta['model'];
        $item = $cls::findOrFail($id);
        $oldMedia = $this->extractMediaRefs($item);

        $data = $this->preparePayload($resource, $request, $item);
        $item->update($data);
        $fresh = $item->fresh();

        $this->media->cleanupReplacedMedia($oldMedia, $this->extractMediaRefs($fresh));
        ActivityLog::record($request->user()->name, 'Mengubah', $meta['noun'], $fresh->{$meta['title']} ?? '');

        return response()->json(['data' => $this->serialize($resource, $fresh)]);
    }

    public function toggleStatus(Request $request, string $resource, int $id): JsonResponse
    {
        $meta = $this->meta($resource);
        abort_unless($meta['toggle'], 422, 'Modul ini tidak mendukung toggle status.');
        /** @var class-string<Model> $cls */
        $cls = $meta['model'];
        $item = $cls::findOrFail($id);

        $next = ($item->status === 'Nonaktif') ? 'Aktif' : 'Nonaktif';
        $item->status = $next;
        $item->save();

        ActivityLog::record(
            $request->user()->name,
            $next === 'Nonaktif' ? 'Menonaktifkan' : 'Mengaktifkan',
            $meta['noun'],
            $item->{$meta['title']} ?? ''
        );

        return response()->json(['data' => $this->serialize($resource, $item)]);
    }

    public function destroy(Request $request, string $resource, int $id): JsonResponse
    {
        $meta = $this->meta($resource);
        /** @var class-string<Model> $cls */
        $cls = $meta['model'];
        $item = $cls::findOrFail($id);

        if ($item instanceof HalamanCms && $item->bawaan) {
            return response()->json(['message' => 'Halaman bawaan tidak dapat dihapus.'], 422);
        }

        $oldMedia = $this->extractMediaRefs($item);
        $title = $item->{$meta['title']} ?? '';
        $item->delete();
        $this->media->cleanupReplacedMedia($oldMedia, []);

        ActivityLog::record($request->user()->name, 'Menghapus', $meta['noun'], $title);

        return response()->json(['message' => "{$meta['noun']} dihapus."]);
    }
}
