<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class ValidRoomTemplate implements ValidationRule
{
    private const DOCX_MIME = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    private const ALLOWED_DOCX_FINFO_MIMES = [
        self::DOCX_MIME,
        'application/zip',
        'application/x-zip-compressed',
        'application/octet-stream',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('Berkas template surat gagal diunggah atau tidak valid.');
            return;
        }

        $maxBytes = ValidPdfDocument::effectiveMaxBytes();
        $size = $value->getSize();
        if (! is_int($size) || $size <= 0 || $size > $maxBytes) {
            $maxMb = number_format($maxBytes / (1024 * 1024), 2);
            $fail("Ukuran template surat melebihi batas maksimal ({$maxMb} MB).");
            return;
        }

        $realPath = $value->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            $fail('Berkas template sementara tidak dapat dibaca.');
            return;
        }

        $ext = strtolower($value->getClientOriginalExtension());
        if ($ext === 'pdf') {
            (new ValidPdfDocument())->validate($attribute, $value, $fail);
            return;
        }

        if ($ext !== 'docx') {
            $fail('Template surat hanya mendukung format .docx (tanpa makro) atau .pdf.');
            return;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower((string) $finfo->file($realPath));
        if (! in_array($detectedMime, self::ALLOWED_DOCX_FINFO_MIMES, true)) {
            $fail('Tipe konten berkas tidak sesuai dengan dokumen DOCX.');
            return;
        }

        if (! $this->isValidMacroFreeDocx($realPath)) {
            $fail('Berkas DOCX tidak valid atau mengandung makro / berkas terlarang.');
        }
    }

    private function isValidMacroFreeDocx(string $realPath): bool
    {
        $entries = $this->extractZipEntryNames($realPath);
        if ($entries === null || $entries === []) {
            return false;
        }

        $normalized = array_map('strtolower', $entries);
        if (! in_array('[content_types].xml', $normalized, true) || ! in_array('word/document.xml', $normalized, true)) {
            return false;
        }

        foreach ($normalized as $name) {
            if (str_contains($name, 'vbaproject') || preg_match('/\.(bin|exe|dll|bat|cmd|sh|ps1|php|js)$/', $name) === 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * Extract entry filenames using ZipArchive when available, falling back to binary ZIP central directory parsing.
     *
     * @return list<string>|null
     */
    private function extractZipEntryNames(string $realPath): ?array
    {
        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($realPath) !== true) {
                return null;
            }

            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (is_string($name)) {
                    $names[] = $name;
                }
            }
            $zip->close();

            return $names;
        }

        $bytes = @file_get_contents($realPath);
        if (! is_string($bytes) || strlen($bytes) < 22 || ! str_starts_with($bytes, "PK\x03\x04")) {
            return null;
        }

        $eocdPos = strrpos($bytes, "PK\x05\x06");
        if ($eocdPos === false || $eocdPos + 22 > strlen($bytes)) {
            return null;
        }

        $eocd = unpack('vtotal/VcdSize/VcdOffset', substr($bytes, $eocdPos + 10, 10));
        if (! is_array($eocd)) {
            return null;
        }

        $offset = (int) $eocd['cdOffset'];
        $total = (int) $eocd['total'];
        $length = strlen($bytes);
        $names = [];

        for ($i = 0; $i < $total && $offset + 46 <= $length; $i++) {
            if (substr($bytes, $offset, 4) !== "PK\x01\x02") {
                return null;
            }

            $lens = unpack('vnameLen/vextraLen/vcommentLen', substr($bytes, $offset + 28, 6));
            if (! is_array($lens)) {
                return null;
            }

            $nameLen = (int) $lens['nameLen'];
            $extraLen = (int) $lens['extraLen'];
            $commentLen = (int) $lens['commentLen'];

            if ($offset + 46 + $nameLen > $length) {
                return null;
            }

            $names[] = substr($bytes, $offset + 46, $nameLen);
            $offset += 46 + $nameLen + $extraLen + $commentLen;
        }

        return $names;
    }
}
