<?php

namespace App\Services;

use finfo;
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

    /**
     * Validasi bahwa folder target aman (tanpa path traversal).
     */
    private function safeFolder(string $folder): string
    {
        if (! preg_match('/^[a-z0-9_-]{1,30}$/', $folder)) {
            throw ValidationException::withMessages(['folder' => ['Nama folder penyimpanan tidak valid.']]);
        }

        return $folder;
    }

    /**
     * Validasi path statis atau URL storage yang sudah tersimpan sebelumnya
     * (mencegah injeksi skema berbahaya seperti javascript: atau karakter atribut HTML).
     */
    private function validateExistingMediaRef(string $ref, string $field = 'gambar'): string
    {
        $ref = trim($ref);
        if ($ref === '') {
            return '';
        }

        if (str_contains($ref, '..') || preg_match('/[<>"\'\x00-\x1F]/', $ref)) {
            throw ValidationException::withMessages([$field => ['Referensi berkas mengandung karakter tidak aman.']]);
        }

        // Izinkan URL http(s) ke storage atau path aset relatif seperti "berita/foo.webp" atau "/storage/uploads/..."
        if (preg_match('#^https?://[^\s<>"\']+$#i', $ref)) {
            return $ref;
        }

        if (preg_match('#^/?[a-zA-Z0-9_./-]+$#', $ref) && ! str_starts_with($ref, '//')) {
            return $ref;
        }

        throw ValidationException::withMessages([$field => ['Format referensi berkas tidak diizinkan.']]);
    }

    /**
     * Deteksi MIME asli dari isi binary menggunakan magic bytes (finfo) + verifikasi dimensi gambar.
     */
    private function verifyImageBinary(string $bin, string $field = 'gambar'): string
    {
        if ($bin === '' || strlen($bin) > 8 * 1024 * 1024) {
            throw ValidationException::withMessages([$field => ['Gambar tidak valid atau melebihi batas 8 MB.']]);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower((string) $finfo->buffer($bin));
        if (! isset(self::IMAGE_MIMES[$detectedMime])) {
            throw ValidationException::withMessages([$field => ['Isi berkas bukan gambar JPG, PNG, atau WebP yang valid.']]);
        }

        $imgInfo = @getimagesizefromstring($bin);
        if (! is_array($imgInfo) || ($imgInfo[0] ?? 0) < 1 || ($imgInfo[1] ?? 0) < 1) {
            throw ValidationException::withMessages([$field => ['Struktur dimensi gambar rusak atau tidak valid.']]);
        }

        if (($imgInfo['mime'] ?? '') !== $detectedMime) {
            throw ValidationException::withMessages([$field => ['Tipe header dan isi gambar tidak cocok.']]);
        }

        return self::IMAGE_MIMES[$detectedMime];
    }

    /**
     * Deteksi MIME asli dari isi binary dokumen PDF / DOC / DOCX menggunakan magic bytes.
     */
    private function verifyDocBinary(string $bin, ?string $clientExt = null): string
    {
        if ($bin === '' || strlen($bin) > 10 * 1024 * 1024) {
            throw ValidationException::withMessages(['file' => ['Berkas tidak valid atau melebihi batas 10 MB.']]);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower((string) $finfo->buffer($bin));

        // PDF: magic bytes "%PDF-" + MIME application/pdf
        if ($detectedMime === 'application/pdf' && str_starts_with($bin, '%PDF-')) {
            return 'pdf';
        }

        // Legacy DOC (OLE Compound File): magic bytes D0 CF 11 E0
        if (in_array($detectedMime, ['application/msword', 'application/CDFV2', 'application/cdfv2', 'application/x-ole-storage'], true)
            && str_starts_with($bin, "\xD0\xCF\x11\xE0")) {
            return 'doc';
        }

        // DOCX (OOXML ZIP container): magic bytes PK\x03\x04 + MIME docx atau application/zip dengan word/document.xml
        if (str_starts_with($bin, "PK\x03\x04") && (
            $detectedMime === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            || ($detectedMime === 'application/zip' && $clientExt === 'docx' && str_contains($bin, 'word/'))
        )) {
            return 'docx';
        }

        throw ValidationException::withMessages(['file' => ['Isi berkas bukan dokumen PDF, DOC, atau DOCX yang sah.']]);
    }

    public function storeUploadedFile(UploadedFile $file, string $folder = 'misc'): array
    {
        $folder = $this->safeFolder($folder);
        $bin = (string) file_get_contents($file->getRealPath());
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower((string) $finfo->buffer($bin));

        if (isset(self::IMAGE_MIMES[$detectedMime])) {
            $ext = $this->verifyImageBinary($bin, 'file');
        } else {
            $clientExt = strtolower($file->getClientOriginalExtension());
            $ext = $this->verifyDocBinary($bin, $clientExt);
        }

        $safeOrigName = preg_replace('/[^\w.\- ()]/u', '_', $file->getClientOriginalName()) ?: ("berkas.{$ext}");
        $name = now()->format('Ymd_His').'_'.Str::random(10).'.'.$ext;
        $path = "uploads/{$folder}/{$name}";
        Storage::disk('public')->put($path, $bin);

        return [
            'nama' => Str::limit($safeOrigName, 200, ''),
            'ukuran' => strlen($bin),
            'path' => $path,
            'url' => url('storage/'.$path),
        ];
    }

    /**
     * Jika nilai adalah data URL base64, verifikasi magic bytes & simpan ke storage publik.
     * Jika sudah path/URL yang tersimpan, validasi keamanannya terlebih dahulu.
     */
    public function persistImageIfDataUrl(?string $value, string $folder = 'images'): ?string
    {
        if ($value === null || trim($value) === '') {
            return $value;
        }

        $folder = $this->safeFolder($folder);

        if (! str_starts_with($value, 'data:')) {
            return $this->validateExistingMediaRef($value, 'gambar');
        }

        if (! preg_match('#^data:(image/(?:jpeg|png|webp));base64,([A-Za-z0-9+/=\r\n]+)$#s', $value, $m)) {
            throw ValidationException::withMessages(['gambar' => ['Format data gambar harus JPG, PNG, atau WebP.']]);
        }

        $bin = base64_decode($m[2], true);
        if ($bin === false) {
            throw ValidationException::withMessages(['gambar' => ['Encoding Base64 gambar tidak valid.']]);
        }

        $ext = $this->verifyImageBinary($bin, 'gambar');
        if (self::IMAGE_MIMES[$m[1]] !== $ext) {
            throw ValidationException::withMessages(['gambar' => ['Header MIME gambar tidak sesuai dengan isi berkas sebenarnya.']]);
        }

        $rel = "uploads/{$folder}/".now()->format('Ymd_His').'_'.Str::random(10).'.'.$ext;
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
        foreach (array_slice($pairs, 0, 30) as $pair) {
            if (! is_array($pair) || empty($pair[0])) {
                continue;
            }
            $src = $this->persistImageIfDataUrl((string) $pair[0], $folder);
            $cap = Str::limit(trim((string) ($pair[1] ?? '')), 300, '');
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

        $folder = $this->safeFolder($folder);
        $rawName = (string) ($fileObj['nama'] ?? 'dokumen.pdf');
        $nama = Str::limit(preg_replace('/[^\w.\- ()]/u', '_', basename($rawName)) ?: 'dokumen.pdf', 200, '');
        $ukuran = isset($fileObj['ukuran']) ? max(0, (int) $fileObj['ukuran']) : null;
        $data = (string) $fileObj['data'];

        if (! str_starts_with($data, 'data:')) {
            $safePath = $this->validateExistingMediaRef($data, 'file');

            return [$nama, $ukuran, $safePath];
        }

        if (! preg_match('#^data:([^;]+);base64,([A-Za-z0-9+/=\r\n]+)$#s', $data, $m)) {
            throw ValidationException::withMessages(['file' => ['Format encoding berkas tidak valid.']]);
        }

        $bin = base64_decode($m[2], true);
        if ($bin === false) {
            throw ValidationException::withMessages(['file' => ['Encoding Base64 dokumen tidak valid.']]);
        }

        $clientExt = strtolower(pathinfo($nama, PATHINFO_EXTENSION));
        $ext = $this->verifyDocBinary($bin, $clientExt);

        $rel = "uploads/{$folder}/".now()->format('Ymd_His').'_'.Str::random(10).'.'.$ext;
        Storage::disk('public')->put($rel, $bin);

        return [$nama, strlen($bin), url('storage/'.$rel)];
    }

    /**
     * Hapus berkas di storage/app/public/uploads/* bila memang milik aplikasi ini (bukan aset statis bawaan).
     */
    public function deleteStoredUrlIfOwned(?string $urlOrPath): void
    {
        if (! $urlOrPath) {
            return;
        }
        $s = trim($urlOrPath);
        if (str_contains($s, '..')) {
            return;
        }

        if (preg_match('#(?:^|/storage/)(uploads/[a-z0-9_-]+/[A-Za-z0-9_.-]+)$#', $s, $m)) {
            $rel = $m[1];
            if (Storage::disk('public')->exists($rel)) {
                Storage::disk('public')->delete($rel);
            }
        }
    }

    /**
     * Bandingkan daftar referensi media lama vs baru, lalu hapus berkas unggahan lama yang tidak lagi dipakai.
     */
    public function cleanupReplacedMedia(array $oldRefs, array $newRefs = []): void
    {
        $oldSet = array_unique(array_filter(array_map('strval', $oldRefs)));
        $newSet = array_unique(array_filter(array_map('strval', $newRefs)));
        foreach (array_diff($oldSet, $newSet) as $orphan) {
            $this->deleteStoredUrlIfOwned($orphan);
        }
    }
}
