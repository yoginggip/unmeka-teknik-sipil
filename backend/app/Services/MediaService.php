<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaService
{
    private const IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const DOC_MIMES = [
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    ];

    public function storeUploadedFile(UploadedFile $file, string $folder = 'misc'): array
    {
        $mime = $file->getMimeType() ?? '';
        $isImg = isset(self::IMAGE_MIMES[$mime]);
        $isDoc = isset(self::DOC_MIMES[$mime]);
        if (! $isImg && ! $isDoc) {
            throw ValidationException::withMessages(['file' => ['Format berkas tidak didukung.']]);
        }

        $ext = $isImg ? self::IMAGE_MIMES[$mime] : self::DOC_MIMES[$mime];
        $name = now()->format('Ymd_His').'_'.Str::random(8).'.'.$ext;
        $path = $file->storeAs("uploads/{$folder}", $name, 'public');

        return [
            'nama' => $file->getClientOriginalName(),
            'ukuran' => $file->getSize(),
            'path' => $path,
            'url' => url('storage/'.$path),
        ];
    }

    /**
     * Jika nilai adalah data URL base64, simpan ke disk storage/app/public/uploads/{folder}
     * dan kembalikan URL publiknya. Jika sudah path/URL biasa, kembalikan apa adanya.
     */
    public function persistImageIfDataUrl(?string $value, string $folder = 'images'): ?string
    {
        if (! $value || ! str_starts_with($value, 'data:')) {
            return $value;
        }

        if (! preg_match('#^data:(image/(?:jpeg|png|webp));base64,(.+)$#s', $value, $m)) {
            throw ValidationException::withMessages(['gambar' => ['Format gambar harus JPG, PNG, atau WebP.']]);
        }

        $bin = base64_decode($m[2], true);
        if ($bin === false || strlen($bin) > 8 * 1024 * 1024) {
            throw ValidationException::withMessages(['gambar' => ['Gambar tidak valid atau melebihi 8 MB.']]);
        }

        $ext = self::IMAGE_MIMES[$m[1]];
        $rel = "uploads/{$folder}/".now()->format('Ymd_His').'_'.Str::random(8).'.'.$ext;
        Storage::disk('public')->put($rel, $bin);

        return url('storage/'.$rel);
    }

    /**
     * Proses array pasangan [src, caption] (untuk galeri album & foto tambahan berita).
     */
    public function persistGalleryPairs(?array $pairs, string $folder = 'galeri'): array
    {
        if (! is_array($pairs)) {
            return [];
        }

        $out = [];
        foreach ($pairs as $pair) {
            if (! is_array($pair) || empty($pair[0])) {
                continue;
            }
            $src = $this->persistImageIfDataUrl((string) $pair[0], $folder);
            $cap = (string) ($pair[1] ?? '');
            if ($src) {
                $out[] = [$src, $cap];
            }
        }

        return $out;
    }

    /**
     * Proses objek berkas { nama, ukuran, data } untuk dokumen PDF/DOC/DOCX.
     * Mengembalikan [file_nama, file_ukuran, file_path].
     */
    public function persistDocObject(?array $fileObj, string $folder = 'docs'): array
    {
        if (! $fileObj || empty($fileObj['data'])) {
            return [null, null, null];
        }

        $nama = Str::limit((string) ($fileObj['nama'] ?? 'dokumen.pdf'), 200, '');
        $ukuran = isset($fileObj['ukuran']) ? (int) $fileObj['ukuran'] : null;
        $data = (string) $fileObj['data'];

        if (! str_starts_with($data, 'data:')) {
            return [$nama, $ukuran, $data];
        }

        if (! preg_match('#^data:([^;]+);base64,(.+)$#s', $data, $m)) {
            throw ValidationException::withMessages(['file' => ['Format berkas tidak valid.']]);
        }

        $mime = strtolower(trim($m[1]));
        $ext = self::DOC_MIMES[$mime] ?? strtolower(pathinfo($nama, PATHINFO_EXTENSION));
        if (! in_array($ext, ['pdf', 'doc', 'docx'], true)) {
            throw ValidationException::withMessages(['file' => ['Format berkas harus PDF, DOC, atau DOCX.']]);
        }

        $bin = base64_decode($m[2], true);
        if ($bin === false || strlen($bin) > 10 * 1024 * 1024) {
            throw ValidationException::withMessages(['file' => ['Berkas tidak valid atau melebihi 10 MB.']]);
        }

        $rel = "uploads/{$folder}/".now()->format('Ymd_His').'_'.Str::random(8).'.'.$ext;
        Storage::disk('public')->put($rel, $bin);

        return [$nama, strlen($bin), url('storage/'.$rel)];
    }
}
