<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class ValidPortalImage implements ValidationRule
{
    /**
     * Allowed image MIME types mapped to safe IMAGETYPE constants.
     */
    private const ALLOWED_TYPES = [
        'image/jpeg' => IMAGETYPE_JPEG,
        'image/png' => IMAGETYPE_PNG,
        'image/webp' => IMAGETYPE_WEBP,
    ];

    public static function effectiveMaxBytes(): int
    {
        return min(5 * 1024 * 1024, ValidPdfDocument::effectiveMaxBytes());
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('Berkas gambar gagal diunggah atau tidak valid.');
            return;
        }

        $maxBytes = self::effectiveMaxBytes();
        $size = $value->getSize();
        if (! is_int($size) || $size <= 0 || $size > $maxBytes) {
            $maxMb = number_format($maxBytes / (1024 * 1024), 2);
            $fail("Ukuran gambar melebihi batas maksimal ({$maxMb} MB).");
            return;
        }

        $realPath = $value->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            $fail('Berkas gambar sementara tidak dapat dibaca.');
            return;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower((string) $finfo->file($realPath));

        if (! isset(self::ALLOWED_TYPES[$detectedMime])) {
            $fail('Format gambar harus JPG, PNG, atau WebP. SVG atau skrip tidak diizinkan.');
            return;
        }

        $head = (string) file_get_contents($realPath, false, null, 0, 4096);
        if ($head === '' || preg_match('/<\?php|<\s*svg|<\s*script/i', $head) === 1) {
            $fail('Berkas gambar mengandung tanda konten aktif yang tidak valid.');
            return;
        }

        $imageInfo = @getimagesize($realPath);
        if (
            ! is_array($imageInfo)
            || ($imageInfo[0] ?? 0) <= 0
            || ($imageInfo[1] ?? 0) <= 0
            || ($imageInfo[2] ?? null) !== self::ALLOWED_TYPES[$detectedMime]
        ) {
            $fail('Struktur berkas gambar JPG, PNG, atau WebP tidak valid.');
        }
    }
}
