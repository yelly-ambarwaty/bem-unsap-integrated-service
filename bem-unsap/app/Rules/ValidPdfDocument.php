<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class ValidPdfDocument implements ValidationRule
{
    /**
     * Run the validation rule against uploaded PDF binary, MIME type, extension, and size limits.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('Berkas PDF tidak valid atau gagal diunggah.');

            return;
        }

        if (strtolower((string) $value->getClientOriginalExtension()) !== 'pdf') {
            $fail('Berkas harus berekstensi .pdf.');

            return;
        }

        $maxBytes = self::effectiveMaxBytes();
        $size = $value->getSize();
        if (! is_int($size) || $size <= 0) {
            $fail('Berkas PDF kosong atau tidak terbaca.');

            return;
        }

        if ($size > $maxBytes) {
            $maxMb = round($maxBytes / (1024 * 1024), 2);
            $fail("Ukuran berkas PDF melebihi batas maksimal ({$maxMb} MB).");

            return;
        }

        $realPath = $value->getRealPath();
        if (! is_string($realPath) || $realPath === '' || ! is_readable($realPath)) {
            $fail('Berkas PDF unggahan tidak dapat dibaca server.');

            return;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($realPath);
        if ($detectedMime !== 'application/pdf') {
            $fail('Tipe konten berkas harus application/pdf yang valid.');

            return;
        }

        $handle = @fopen($realPath, 'rb');
        if ($handle === false) {
            $fail('Gagal memverifikasi isi berkas PDF.');

            return;
        }

        try {
            $header = (string) fread($handle, 64);
            if (! str_starts_with(ltrim($header), '%PDF-')) {
                $fail('Signature header PDF (%PDF-) tidak valid.');

                return;
            }

            if (stripos($header, '<?php') !== false || stripos($header, '<html') !== false || stripos($header, '<script') !== false) {
                $fail('Konten berkas tidak diizinkan.');

                return;
            }

            $tailOffset = max(0, $size - 2048);
            fseek($handle, $tailOffset);
            $tail = (string) fread($handle, 2048);
            if (! str_contains($tail, '%%EOF')) {
                $fail('Struktur akhir dokumen PDF (%%EOF) tidak lengkap atau rusak.');

                return;
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * Compute effective byte limit honoring both config limit and PHP ini upload/post limits.
     */
    public static function effectiveMaxBytes(): int
    {
        $configKb = max(1, (int) config('esurat.max_upload_kb', 10240));
        $limits = [$configKb * 1024];

        foreach (['upload_max_filesize', 'post_max_size'] as $iniKey) {
            $raw = trim((string) ini_get($iniKey));
            $parsed = self::parseIniSizeBytes($raw);
            if ($parsed > 0) {
                $limits[] = $parsed;
            }
        }

        return min($limits);
    }

    private static function parseIniSizeBytes(string $val): int
    {
        if ($val === '' || $val === '0' || $val === '-1') {
            return 0;
        }

        $unit = strtolower(substr($val, -1));
        $num = (int) $val;

        return match ($unit) {
            'g' => $num * 1024 * 1024 * 1024,
            'm' => $num * 1024 * 1024,
            'k' => $num * 1024,
            default => $num,
        };
    }
}
