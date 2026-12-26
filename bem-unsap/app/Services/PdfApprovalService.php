<?php

namespace App\Services;

use App\Models\SuratOrmawa;
use App\Models\User;
use Carbon\CarbonInterface;
use DomainException;
use setasign\Fpdi\Fpdi;

class PdfApprovalService
{
    public const DEMONSTRATION_DISCLAIMER = 'VALIDASI DEMONSTRASI — BUKAN DOKUMEN RESMI';

    /**
     * Combine every original/revised source PDF page verbatim (preserving page size & orientation)
     * with a readable internal administrative validation page.
     */
    public function generateApprovedPdfBytes(
        string $sourceFullPath,
        SuratOrmawa $letter,
        User $approvingAdmin,
        CarbonInterface $approvedAtUtc
    ): string {
        if (! is_file($sourceFullPath) || ! is_readable($sourceFullPath)) {
            throw new DomainException('Berkas PDF sumber tidak dapat dibaca untuk validasi.');
        }

        $sourceSha256 = @hash_file('sha256', $sourceFullPath);
        if (! is_string($sourceSha256) || $sourceSha256 === '') {
            throw new DomainException('Gagal menghitung integritas berkas PDF sumber.');
        }

        try {
            $pdf = new Fpdi();
            $pdf->SetAutoPageBreak(false);
            $pdf->SetCreator('Sistem Informasi Layanan Terpadu BEM UNSAP', true);
            $pdf->SetTitle("Surat Tervalidasi - {$letter->nomor_surat}", true);

            $pageCount = $pdf->setSourceFile($sourceFullPath);
            if ($pageCount < 1) {
                throw new DomainException('Berkas PDF sumber tidak memiliki halaman yang valid.');
            }

            for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                $templateId = $pdf->importPage($pageNo);
                $size = $pdf->getTemplateSize($templateId);

                $width = (float) ($size['width'] ?? 210);
                $height = (float) ($size['height'] ?? 297);
                $orientation = (string) ($size['orientation'] ?? ($width > $height ? 'L' : 'P'));

                $pdf->AddPage($orientation, [$width, $height]);
                $pdf->useTemplate($templateId, 0, 0, $width, $height, true);
            }

            $this->appendValidationPage($pdf, $letter, $approvingAdmin, $approvedAtUtc, $pageCount, $sourceSha256);

            $bytes = $pdf->Output('S');
        } catch (DomainException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new DomainException(
                'Dokumen PDF tidak dapat diproses oleh validator internal (pastikan berkas valid, tidak terkunci, dan format kompatibel). Status surat tetap Dalam Peninjauan.',
                0,
                $e
            );
        }

        if (! is_string($bytes) || ! str_starts_with($bytes, '%PDF-') || ! str_contains($bytes, '%%EOF')) {
            throw new DomainException('Hasil salinan PDF tervalidasi tidak lengkap. Status surat tetap Dalam Peninjauan.');
        }

        return $bytes;
    }

    private function appendValidationPage(
        Fpdi $pdf,
        SuratOrmawa $letter,
        User $approvingAdmin,
        CarbonInterface $approvedAtUtc,
        int $sourcePageCount,
        string $sourceSha256
    ): void {
        $pdf->AddPage('P', 'A4');

        // Header Banner
        $pdf->SetFillColor(15, 39, 74);
        $pdf->Rect(15, 15, 180, 24, 'F');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Helvetica', 'B', 13);
        $pdf->SetXY(20, 19);
        $pdf->Cell(170, 7, $this->encodeText('LEMBAR VALIDASI INTERNAL E-SURAT BEM UNSAP'), 0, 1, 'L');
        $pdf->SetFont('Helvetica', '', 9.5);
        $pdf->SetX(20);
        $pdf->Cell(170, 6, $this->encodeText('Badan Eksekutif Mahasiswa Universitas Sebelas April'), 0, 1, 'L');

        // Status Box
        $pdf->SetFillColor(236, 253, 245);
        $pdf->SetDrawColor(16, 185, 129);
        $pdf->Rect(15, 45, 180, 22, 'DF');
        $pdf->SetTextColor(6, 95, 70);
        $pdf->SetFont('Helvetica', 'B', 12);
        $pdf->SetXY(20, 49);
        $pdf->Cell(170, 7, $this->encodeText('STATUS: DISETUJUI'), 0, 1, 'L');
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->SetX(20);
        $pdf->Cell(
            170,
            6,
            $this->encodeText('Validasi internal oleh BEM UNSAP (validasi administratif internal, bukan sertifikat elektronik).'),
            0,
            1,
            'L'
        );

        // Synthetic Environment Disclaimer Box
        $pdf->SetFillColor(255, 251, 235);
        $pdf->SetDrawColor(217, 119, 6);
        $pdf->Rect(15, 72, 180, 14, 'DF');
        $pdf->SetTextColor(146, 64, 14);
        $pdf->SetFont('Helvetica', 'B', 10.5);
        $pdf->SetXY(20, 75.5);
        $pdf->Cell(170, 7, $this->encodeText(self::DEMONSTRATION_DISCLAIMER), 0, 1, 'C');

        // Metadata Rows
        $approvedWib = $approvedAtUtc->copy()->setTimezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB';
        $submittedWib = $letter->tgl_pengajuan
            ? $letter->tgl_pengajuan->copy()->setTimezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB'
            : '-';

        $rows = [
            ['Nomor Surat', (string) $letter->nomor_surat],
            ['Jenis Surat', (string) ($letter->jenis_surat?->value ?? $letter->jenis_surat)],
            ['Perihal', (string) $letter->perihal],
            ['Organisasi Pengaju', (string) ($letter->user?->asal_organisasi ?? '-')],
            ['Tanggal Pengajuan', $submittedWib],
            ['Versi Dokumen Disetujui', "Versi {$letter->current_version}"],
            ['Tanggal Persetujuan', $approvedWib],
            ['Admin BEM Penyetuju', "{$approvingAdmin->nama_lengkap} ({$approvingAdmin->email})"],
            ['Halaman Sumber', "{$sourcePageCount} halaman dipertahankan utuh sebelum halaman validasi ini"],
            ['SHA-256 Sumber', $sourceSha256],
        ];

        $y = 93.0;
        $labelWidth = 54.0;
        $valueWidth = 126.0;

        foreach ($rows as [$label, $value]) {
            $pdf->SetXY(15, $y);
            $pdf->SetTextColor(71, 85, 105);
            $pdf->SetFont('Helvetica', 'B', 9.5);
            $pdf->Cell($labelWidth, 7, $this->encodeText($label), 0, 0, 'L');

            $pdf->SetTextColor(15, 23, 42);
            $pdf->SetFont('Helvetica', '', 9.5);
            $pdf->SetXY(15 + $labelWidth, $y);
            $pdf->MultiCell($valueWidth, 6, $this->encodeText(': ' . $value), 0, 'L');
            $nextY = max($y + 8.0, (float) $pdf->GetY() + 2.0);

            $pdf->SetDrawColor(226, 232, 240);
            $pdf->Line(15, $nextY - 1.0, 195, $nextY - 1.0);
            $y = $nextY;
        }

        // Footer Note
        $pdf->SetXY(15, max($y + 6.0, 250.0));
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetFont('Helvetica', 'I', 8.5);
        $pdf->MultiCell(
            180,
            5,
            $this->encodeText(
                'Catatan: Salinan tervalidasi ini menggabungkan berkas PDF resmi versi terakhir tanpa mengubah atau menimpa arsip asli.'
            ),
            0,
            'L'
        );
    }

    private function encodeText(string $text): string
    {
        $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $text);

        return is_string($converted) && $converted !== '' ? $converted : $text;
    }
}
