<?php

namespace App\Services;

use App\Models\InformasiRuangan;
use App\Models\ProfilBem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

class PortalStorageService
{
    public const DISK = 'portal_assets';

    public const CONTENT_MEDIA_PREFIX = 'konten-media';

    public const TEMPLATE_PREFIX = 'templates';

    private const IMAGE_EXT_BY_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Store a verified JPG/PNG/WebP content image with an unpredictable server-side filename.
     */
    public function storeContentImage(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string) $finfo->file((string) $realPath));
        $ext = self::IMAGE_EXT_BY_MIME[$mime] ?? 'jpg';

        $filename = Str::uuid()->toString() . '.' . $ext;
        $stored = Storage::disk(self::DISK)->putFileAs(self::CONTENT_MEDIA_PREFIX, $file, $filename);

        if (! is_string($stored) || $stored === '') {
            throw new \RuntimeException('Gagal menyimpan berkas media konten.');
        }

        return $stored;
    }

    /**
     * Store a verified PDF or DOCX room template with an unpredictable server-side filename.
     */
    public function storeRoomTemplate(UploadedFile $file): string
    {
        $clientExt = strtolower($file->getClientOriginalExtension());
        $ext = $clientExt === 'pdf' ? 'pdf' : 'docx';

        $filename = Str::uuid()->toString() . '.' . $ext;
        $stored = Storage::disk(self::DISK)->putFileAs(self::TEMPLATE_PREFIX, $file, $filename);

        if (! is_string($stored) || $stored === '') {
            throw new \RuntimeException('Gagal menyimpan berkas template ruangan.');
        }

        return $stored;
    }

    /**
     * Delete a content media file only when no ProfilBem rows still reference it.
     */
    public function deleteContentImageIfUnreferenced(?string $relativePath): void
    {
        if (! $this->isSafeRelativePath($relativePath, self::CONTENT_MEDIA_PREFIX)) {
            return;
        }

        if (ProfilBem::query()->where('lampiran_media', $relativePath)->exists()) {
            return;
        }

        $disk = Storage::disk(self::DISK);
        if ($disk->exists($relativePath)) {
            $disk->delete($relativePath);
        }
    }

    /**
     * Delete a room template file only when no InformasiRuangan rows still reference it.
     */
    public function deleteRoomTemplateIfUnreferenced(?string $relativePath): void
    {
        if (! $this->isSafeRelativePath($relativePath, self::TEMPLATE_PREFIX)) {
            return;
        }

        if (InformasiRuangan::query()->where('file_template_surat', $relativePath)->exists()) {
            return;
        }

        $disk = Storage::disk(self::DISK);
        if ($disk->exists($relativePath)) {
            $disk->delete($relativePath);
        }
    }

    /**
     * Force-remove a newly uploaded file during error rollback before DB commit.
     */
    public function deleteOrphanedPath(?string $relativePath, string $expectedPrefix): void
    {
        if (! $this->isSafeRelativePath($relativePath, $expectedPrefix)) {
            return;
        }

        $disk = Storage::disk(self::DISK);
        if ($disk->exists($relativePath)) {
            $disk->delete($relativePath);
        }
    }

    /**
     * Serve an authorized JPG/PNG/WebP content image from isolated portal storage.
     */
    public function inlineImageResponse(?string $relativePath): BinaryFileResponse
    {
        if (! $this->isSafeRelativePath($relativePath, self::CONTENT_MEDIA_PREFIX)) {
            abort(404);
        }

        $disk = Storage::disk(self::DISK);
        if (! $disk->exists($relativePath)) {
            abort(404);
        }

        $absolutePath = $disk->path($relativePath);
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string) $finfo->file($absolutePath));

        if (! isset(self::IMAGE_EXT_BY_MIME[$mime])) {
            abort(404);
        }

        return response()->file($absolutePath, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * Stream a room template download with hardened Content-Type and Content-Disposition headers.
     */
    public function downloadRoomTemplateResponse(?string $relativePath, string $baseFilename): BinaryFileResponse
    {
        if (! $this->isSafeRelativePath($relativePath, self::TEMPLATE_PREFIX)) {
            abort(404);
        }

        $disk = Storage::disk(self::DISK);
        if (! $disk->exists($relativePath)) {
            abort(404);
        }

        $ext = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'pdf' => 'application/pdf',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            default => abort(404),
        };

        $safeSlug = Str::slug($baseFilename) ?: 'template-ruangan';
        $downloadName = $safeSlug . '.' . $ext;
        $absolutePath = $disk->path($relativePath);

        return response()
            ->download($absolutePath, $downloadName, [
                'Content-Type' => $mime,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ], ResponseHeaderBag::DISPOSITION_ATTACHMENT);
    }

    public function isSafeRelativePath(?string $path, string $expectedPrefix): bool
    {
        if (! is_string($path) || $path === '') {
            return false;
        }

        if (str_contains($path, '..') || str_contains($path, '\\') || str_contains($path, "\0")) {
            return false;
        }

        return str_starts_with($path, $expectedPrefix . '/')
            && preg_match('/^' . preg_quote($expectedPrefix, '/') . '\/[A-Za-z0-9._-]+$/', $path) === 1;
    }
}
