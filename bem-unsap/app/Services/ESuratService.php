<?php

namespace App\Services;

use App\Enums\LetterCategory;
use App\Enums\LetterStatus;
use App\Enums\RoleName;
use App\Models\SuratOrmawa;
use App\Models\TrackingSurat;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ESuratService
{
    public function __construct(
        private readonly PdfApprovalService $pdfApprovalService
    ) {}
    /**
     * Submit a new letter in Terkirim status with initial immutable PDF and tracking entry.
     *
     * @param  array{nomor_surat: string, jenis_surat: string, perihal: string}  $payload
     */
    public function submitLetter(User $actor, array $payload, UploadedFile $pdf): SuratOrmawa
    {
        if (! (bool) $actor->is_active || ! $actor->hasRole(RoleName::ORMAWA)) {
            throw new AuthorizationException('Hanya Pengurus Ormawa aktif yang berwenang mengajukan surat.');
        }

        $category = LetterCategory::from($payload['jenis_surat']);
        $diskName = $this->diskName();
        $timestamp = now('UTC');
        $storedPath = null;

        try {
            return DB::transaction(function () use ($actor, $payload, $category, $pdf, $diskName, $timestamp, &$storedPath): SuratOrmawa {
                $storedPath = $this->storePrivatePdf($pdf, (int) $actor->id_user, 1, $diskName);

                $letter = SuratOrmawa::query()->create([
                    'id_user' => $actor->id_user,
                    'nomor_surat' => trim($payload['nomor_surat']),
                    'jenis_surat' => $category->value,
                    'perihal' => trim($payload['perihal']),
                    'file_surat_pdf' => $storedPath,
                    'status_terkini' => LetterStatus::TERKIRIM->value,
                    'tgl_pengajuan' => $timestamp,
                    'file_tervalidasi_pdf' => null,
                    'current_version' => 1,
                    'approved_at' => null,
                    'approved_by' => null,
                ]);

                TrackingSurat::query()->create([
                    'id_surat' => $letter->id_surat,
                    'status_tahapan' => LetterStatus::TERKIRIM->value,
                    'catatan_revisi' => null,
                    'file_revisi_pdf' => null,
                    'waktu_update' => $timestamp,
                    'id_aktor' => $actor->id_user,
                    'versi' => 1,
                    'aksi' => 'Pengurus Ormawa mengajukan surat awal (versi 1)',
                ]);

                return $letter->refresh();
            });
        } catch (\Throwable $e) {
            $this->cleanupOrphanedFile($diskName, $storedPath);
            throw $e;
        }
    }

    /**
     * Transition an incoming Terkirim letter into Dalam Peninjauan using row locking.
     */
    public function startReview(SuratOrmawa $letter, User $admin): SuratOrmawa
    {
        if (! (bool) $admin->is_active || ! $admin->hasRole(RoleName::ADMIN)) {
            throw new AuthorizationException('Hanya Admin BEM aktif yang berwenang memulai peninjauan.');
        }

        $timestamp = now('UTC');

        return DB::transaction(function () use ($letter, $admin, $timestamp): SuratOrmawa {
            $locked = SuratOrmawa::query()
                ->where('id_surat', $letter->id_surat)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status_terkini !== LetterStatus::TERKIRIM) {
                throw new DomainException(
                    "Peninjauan hanya dapat dimulai saat status Terkirim (status terkini: {$locked->status_terkini->value})."
                );
            }

            $locked->status_terkini = LetterStatus::DALAM_PENINJAUAN;
            $locked->save();

            TrackingSurat::query()->create([
                'id_surat' => $locked->id_surat,
                'status_tahapan' => LetterStatus::DALAM_PENINJAUAN->value,
                'catatan_revisi' => null,
                'file_revisi_pdf' => null,
                'waktu_update' => $timestamp,
                'id_aktor' => $admin->id_user,
                'versi' => (int) $locked->current_version,
                'aksi' => "Admin BEM memulai peninjauan dokumen versi {$locked->current_version}",
            ]);

            return $locked->refresh();
        });
    }

    /**
     * Return a Dalam Peninjauan letter to Perlu Revisi with mandatory non-empty revision notes.
     */
    public function requestRevision(SuratOrmawa $letter, User $admin, string $note): SuratOrmawa
    {
        if (! (bool) $admin->is_active || ! $admin->hasRole(RoleName::ADMIN)) {
            throw new AuthorizationException('Hanya Admin BEM aktif yang berwenang meminta revisi.');
        }

        $cleanNote = trim($note);
        if ($cleanNote === '') {
            throw new DomainException('Catatan revisi wajib diisi.');
        }

        $timestamp = now('UTC');

        return DB::transaction(function () use ($letter, $admin, $cleanNote, $timestamp): SuratOrmawa {
            $locked = SuratOrmawa::query()
                ->where('id_surat', $letter->id_surat)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status_terkini !== LetterStatus::DALAM_PENINJAUAN) {
                throw new DomainException(
                    "Permintaan revisi hanya diperbolehkan saat status Dalam Peninjauan (status terkini: {$locked->status_terkini->value})."
                );
            }

            $locked->status_terkini = LetterStatus::PERLU_REVISI;
            $locked->save();

            TrackingSurat::query()->create([
                'id_surat' => $locked->id_surat,
                'status_tahapan' => LetterStatus::PERLU_REVISI->value,
                'catatan_revisi' => $cleanNote,
                'file_revisi_pdf' => null,
                'waktu_update' => $timestamp,
                'id_aktor' => $admin->id_user,
                'versi' => (int) $locked->current_version,
                'aksi' => "Admin BEM meminta revisi pada dokumen versi {$locked->current_version}",
            ]);

            return $locked->refresh();
        });
    }

    /**
     * Resubmit a revised PDF for an owned letter in Perlu Revisi status, incrementing version
     * without overwriting earlier PDF versions or tgl_pengajuan.
     */
    public function resubmitRevision(SuratOrmawa $letter, User $actor, UploadedFile $pdf): SuratOrmawa
    {
        if (! (bool) $actor->is_active || ! $actor->hasRole(RoleName::ORMAWA)) {
            throw new AuthorizationException('Hanya Pengurus Ormawa aktif yang berwenang mengunggah revisi.');
        }

        $diskName = $this->diskName();
        $timestamp = now('UTC');
        $storedPath = null;

        try {
            return DB::transaction(function () use ($letter, $actor, $pdf, $diskName, $timestamp, &$storedPath): SuratOrmawa {
                $locked = SuratOrmawa::query()
                    ->where('id_surat', $letter->id_surat)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $locked->id_user !== (int) $actor->id_user) {
                    throw new AuthorizationException('Anda tidak berwenang merevisi surat milik organisasi lain.');
                }

                if ($locked->status_terkini !== LetterStatus::PERLU_REVISI) {
                    throw new DomainException(
                        "Unggah revisi hanya diperbolehkan saat status Perlu Revisi (status terkini: {$locked->status_terkini->value})."
                    );
                }

                $nextVersion = ((int) $locked->current_version) + 1;
                $storedPath = $this->storePrivatePdf($pdf, (int) $actor->id_user, $nextVersion, $diskName);

                $locked->current_version = $nextVersion;
                $locked->status_terkini = LetterStatus::TERKIRIM;
                $locked->save();

                TrackingSurat::query()->create([
                    'id_surat' => $locked->id_surat,
                    'status_tahapan' => LetterStatus::TERKIRIM->value,
                    'catatan_revisi' => null,
                    'file_revisi_pdf' => $storedPath,
                    'waktu_update' => $timestamp,
                    'id_aktor' => $actor->id_user,
                    'versi' => $nextVersion,
                    'aksi' => "Pengurus Ormawa mengunggah dokumen revisi (versi {$nextVersion})",
                ]);

                return $locked->refresh();
            });
        } catch (\Throwable $e) {
            $this->cleanupOrphanedFile($diskName, $storedPath);
            throw $e;
        }
    }

    /**
     * Build an ordered, unambiguous mapping from document version number to stored relative PDF path.
     *
     * @return list<array{version: int, label: string, timestamp: \Illuminate\Support\Carbon|null, available: bool}>
     */
    public function getVersionDocuments(SuratOrmawa $letter): array
    {
        $letter->loadMissing('trackingSurat');
        $disk = Storage::disk($this->diskName());

        $versions = [];
        $v1Path = $this->sanitizeRelativePath($letter->file_surat_pdf);
        $versions[] = [
            'version' => 1,
            'label' => 'Dokumen Awal (v1)',
            'timestamp' => $letter->tgl_pengajuan,
            'available' => $v1Path !== null && $disk->exists($v1Path),
        ];

        $revisionEntries = $letter->trackingSurat
            ->filter(fn (TrackingSurat $tr): bool => (int) $tr->versi >= 2 && is_string($tr->file_revisi_pdf) && $tr->file_revisi_pdf !== '')
            ->sortBy('versi');

        $seenVersions = [1 => true];
        foreach ($revisionEntries as $entry) {
            $v = (int) $entry->versi;
            if (isset($seenVersions[$v])) {
                continue;
            }
            $seenVersions[$v] = true;
            $revPath = $this->sanitizeRelativePath($entry->file_revisi_pdf);
            $versions[] = [
                'version' => $v,
                'label' => "Dokumen Revisi (v{$v})",
                'timestamp' => $entry->waktu_update,
                'available' => $revPath !== null && $disk->exists($revPath),
            ];
        }

        return $versions;
    }

    /**
     * Resolve relative PDF path for a requested version strictly from persisted DB records.
     */
    public function resolveRelativePathForVersion(SuratOrmawa $letter, int $version): ?string
    {
        if ($version < 1 || $version > (int) $letter->current_version) {
            return null;
        }

        if ($version === 1) {
            return $this->sanitizeRelativePath($letter->file_surat_pdf);
        }

        $rawPath = $letter->trackingSurat()
            ->where('versi', $version)
            ->whereNotNull('file_revisi_pdf')
            ->orderByDesc('id_tracking')
            ->value('file_revisi_pdf');

        return is_string($rawPath) ? $this->sanitizeRelativePath($rawPath) : null;
    }

    /**
     * Stream an authorized private PDF document inline or as attachment download without leaking physical paths.
     */
    public function streamDocument(SuratOrmawa $letter, int $version, bool $download = false): BinaryFileResponse
    {
        $relativePath = $this->resolveRelativePathForVersion($letter, $version);
        $safeFilename = sprintf('esurat-%d-v%d.pdf', (int) $letter->id_surat, $version);

        return $this->streamPrivatePdfPath($relativePath, $safeFilename, $download, 'Berkas dokumen PDF tidak ditemukan.');
    }

    /**
     * Atomically approve the current reviewed PDF version, generating an immutable validated PDF copy
     * and recording a single TrackingSurat approval event inside a locked database transaction.
     */
    public function approveLetter(
        SuratOrmawa $letter,
        User $admin,
        ?int $expectedVersion = null,
        ?string $catatanBem = null,
        ?UploadedFile $replyPdf = null
    ): SuratOrmawa {
        if (! (bool) $admin->is_active || ! $admin->hasRole(RoleName::ADMIN)) {
            throw new AuthorizationException('Hanya Admin BEM aktif yang berwenang menyetujui surat.');
        }

        $diskName = $this->diskName();
        $disk = Storage::disk($diskName);
        $timestamp = now('UTC');
        $storedApprovedPath = null;
        $storedReplyPath = null;

        try {
            return DB::transaction(function () use ($letter, $admin, $expectedVersion, $catatanBem, $replyPdf, $disk, $timestamp, &$storedApprovedPath, &$storedReplyPath): SuratOrmawa {
                $locked = SuratOrmawa::query()
                    ->with('user:id_user,nama_lengkap,asal_organisasi,email')
                    ->where('id_surat', $letter->id_surat)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status_terkini === LetterStatus::DISETUJUI) {
                    throw new DomainException('Surat ini sudah berstatus Disetujui dan tidak dapat disetujui ulang.');
                }

                if ($locked->status_terkini !== LetterStatus::DALAM_PENINJAUAN) {
                    throw new DomainException(
                        "Persetujuan hanya diperbolehkan saat status Dalam Peninjauan (status terkini: {$locked->status_terkini->value})."
                    );
                }

                $currentVersion = (int) $locked->current_version;
                if ($expectedVersion !== null && $expectedVersion !== $currentVersion) {
                    throw new DomainException(
                        'Versi dokumen telah berubah sebelum persetujuan disimpan. Muat ulang halaman untuk meninjau versi terbaru.'
                    );
                }

                $sourceRelativePath = $this->resolveRelativePathForVersion($locked, $currentVersion);
                $sourceFullPath = $this->resolveExistingRealPath($disk, $sourceRelativePath);

                if ($sourceFullPath === null) {
                    throw new DomainException(
                        "Berkas PDF versi terakhir (v{$currentVersion}) tidak ditemukan pada penyimpanan privat. Status tetap Dalam Peninjauan."
                    );
                }

                $approvedPdfBytes = $this->pdfApprovalService->generateApprovedPdfBytes(
                    $sourceFullPath,
                    $locked,
                    $admin,
                    $timestamp
                );

                $storedApprovedPath = sprintf(
                    'approved/surat-%d-v%d-%s.pdf',
                    (int) $locked->id_surat,
                    $currentVersion,
                    Str::uuid()->toString()
                );

                if (! $disk->put($storedApprovedPath, $approvedPdfBytes) || ! $disk->exists($storedApprovedPath)) {
                    throw new RuntimeException('Gagal menyimpan salinan PDF tervalidasi ke penyimpanan privat.');
                }

                if ($replyPdf !== null) {
                    $replyFilename = sprintf(
                        'balasan-%d-%s.pdf',
                        (int) $locked->id_surat,
                        Str::uuid()->toString()
                    );
                    $storedReply = $disk->putFileAs('balasan', $replyPdf, $replyFilename);
                    if (! is_string($storedReply) || $storedReply === '' || ! $disk->exists($storedReply)) {
                        throw new RuntimeException('Gagal menyimpan berkas surat balasan ke penyimpanan privat.');
                    }
                    $storedReplyPath = $storedReply;
                }

                $locked->status_terkini = LetterStatus::DISETUJUI;
                $locked->approved_at = $timestamp;
                $locked->approved_by = $admin->id_user;
                $locked->file_tervalidasi_pdf = $storedApprovedPath;
                $locked->catatan_bem = ($catatanBem !== null && trim($catatanBem) !== '') ? trim($catatanBem) : null;
                $locked->file_surat_balasan = $storedReplyPath;
                $locked->save();

                TrackingSurat::query()->create([
                    'id_surat' => $locked->id_surat,
                    'status_tahapan' => LetterStatus::DISETUJUI->value,
                    'catatan_revisi' => null,
                    'file_revisi_pdf' => null,
                    'waktu_update' => $timestamp,
                    'id_aktor' => $admin->id_user,
                    'versi' => $currentVersion,
                    'aksi' => "Admin BEM menyetujui versi {$currentVersion} dan menerbitkan salinan PDF tervalidasi internal",
                ]);

                return $locked->refresh();
            });
        } catch (\Throwable $e) {
            $this->cleanupOrphanedFile($diskName, $storedApprovedPath);
            $this->cleanupOrphanedFile($diskName, $storedReplyPath);
            throw $e;
        }
    }

    /**
     * Stream an authorized approved validated PDF copy inline or as attachment download.
     */
    public function streamApprovedDocument(SuratOrmawa $letter, bool $download = false): BinaryFileResponse
    {
        if ($letter->status_terkini !== LetterStatus::DISETUJUI) {
            abort(404, 'Salinan tervalidasi hanya tersedia untuk surat berstatus Disetujui.');
        }

        $relativePath = $this->sanitizeRelativePath($letter->file_tervalidasi_pdf);
        $safeFilename = sprintf('surat-tervalidasi-%d-v%d.pdf', (int) $letter->id_surat, (int) $letter->current_version);

        return $this->streamPrivatePdfPath($relativePath, $safeFilename, $download, 'Salinan PDF tervalidasi tidak ditemukan.');
    }

    /**
     * Stream an authorized BEM reply PDF attached during approval.
     */
    public function streamReplyDocument(SuratOrmawa $letter, bool $download = true): BinaryFileResponse
    {
        $relativePath = $this->sanitizeRelativePath($letter->file_surat_balasan);
        $safeFilename = sprintf('surat-balasan-%d.pdf', (int) $letter->id_surat);

        return $this->streamPrivatePdfPath($relativePath, $safeFilename, $download, 'Berkas surat balasan tidak ditemukan.');
    }

    /**
     * Build parameterized Admin archive query matching filter criteria.
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildArchiveQuery(array $filters): Builder
    {
        $search = trim((string) ($filters['q'] ?? ''));
        $org = trim((string) ($filters['org'] ?? ''));
        $jenis = (string) ($filters['jenis'] ?? '');
        $status = (string) ($filters['status'] ?? '');
        $dateFrom = (string) ($filters['date_from'] ?? '');
        $dateTo = (string) ($filters['date_to'] ?? '');
        $sort = (string) ($filters['sort'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return SuratOrmawa::query()
            ->with([
                'user:id_user,nama_lengkap,asal_organisasi,email',
                'approver:id_user,nama_lengkap',
            ])
            ->where('is_archived', true)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
                $like = '%' . $escaped . '%';
                $query->where(function (Builder $sub) use ($like): void {
                    $sub->where('nomor_surat', 'like', $like)
                        ->orWhere('perihal', 'like', $like)
                        ->orWhereHas('user', fn (Builder $uq) => $uq->where('asal_organisasi', 'like', $like));
                });
            })
            ->when($org !== '', function (Builder $query) use ($org): void {
                $query->whereHas('user', fn (Builder $uq) => $uq->where('asal_organisasi', $org));
            })
            ->when($jenis !== '', fn (Builder $query) => $query->where('jenis_surat', $jenis))
            ->when($status !== '', fn (Builder $query) => $query->where('status_terkini', $status))
            ->when($dateFrom !== '', function (Builder $query) use ($dateFrom): void {
                $startUtc = Carbon::createFromFormat('Y-m-d', $dateFrom, 'Asia/Jakarta')->startOfDay()->utc();
                $query->where('tgl_pengajuan', '>=', $startUtc);
            })
            ->when($dateTo !== '', function (Builder $query) use ($dateTo): void {
                $endUtc = Carbon::createFromFormat('Y-m-d', $dateTo, 'Asia/Jakarta')->endOfDay()->utc();
                $query->where('tgl_pengajuan', '<=', $endUtc);
            })
            ->orderBy('tgl_pengajuan', $sort)
            ->orderBy('id_surat', $sort);
    }

    /**
     * Format one archive letter row for CSV export with spreadsheet formula-injection neutralization
     * and zero sensitive credentials or filesystem paths.
     *
     * @return list<string>
     */
    public function formatArchiveCsvRow(SuratOrmawa $letter): array
    {
        $statusValue = $letter->status_terkini?->value ?? (string) $letter->status_terkini;
        $jenisValue = $letter->jenis_surat?->value ?? (string) $letter->jenis_surat;
        $hasApprovedCopy = $letter->status_terkini === LetterStatus::DISETUJUI
            && is_string($letter->file_tervalidasi_pdf)
            && $letter->file_tervalidasi_pdf !== '';

        $rawCols = [
            (string) $letter->id_surat,
            $this->normalizeCsvWhitespace((string) $letter->nomor_surat),
            $jenisValue,
            $this->normalizeCsvWhitespace((string) $letter->perihal),
            $this->normalizeCsvWhitespace((string) ($letter->user?->asal_organisasi ?? '-')),
            $this->normalizeCsvWhitespace((string) ($letter->user?->nama_lengkap ?? '-')),
            $letter->tgl_pengajuan ? $letter->tgl_pengajuan->setTimezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB' : '-',
            'v' . (int) $letter->current_version,
            $statusValue,
            (bool) $letter->is_archived ? 'Diarsipkan' : 'Aktif',
            $letter->approved_at ? $letter->approved_at->setTimezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB' : '-',
            $this->normalizeCsvWhitespace((string) ($letter->catatan_bem ?: '-')),
            $hasApprovedCopy ? 'Tersedia (Validasi Internal)' : 'Belum Diterbitkan',
        ];

        return array_map($this->neutralizeCsvCell(...), $rawCols);
    }

    private function normalizeCsvWhitespace(string $value): string
    {
        return trim((string) preg_replace('/[\r\n]+/', ' ', $value));
    }

    private function neutralizeCsvCell(string $value): string
    {
        if ($value === '-') {
            return '-';
        }

        $trimmedLeft = ltrim($value, " \t\r\n\0\x0B");
        if (preg_match('/^[=+\-@]/', $trimmedLeft) === 1 || preg_match('/^[\t\r\n]/', $value) === 1) {
            return "'" . $value;
        }

        return $value;
    }

    private function streamPrivatePdfPath(?string $relativePath, string $safeFilename, bool $download, string $notFoundMsg): BinaryFileResponse
    {
        $disk = Storage::disk($this->diskName());
        $fullPath = $this->resolveExistingRealPath($disk, $relativePath);

        if ($fullPath === null) {
            abort(404, $notFoundMsg);
        }

        $disposition = $download ? 'attachment' : 'inline';

        return response()->file($fullPath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$safeFilename}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }

    private function resolveExistingRealPath(\Illuminate\Contracts\Filesystem\Filesystem $disk, ?string $relativePath): ?string
    {
        if ($relativePath === null || ! $disk->exists($relativePath)) {
            return null;
        }

        $diskRoot = realpath($disk->path(''));
        $fullPath = realpath($disk->path($relativePath));

        if ($diskRoot === false || $fullPath === false || ! str_starts_with($fullPath, $diskRoot . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $fullPath;
    }

    private function diskName(): string
    {
        return (string) config('esurat.disk', 'esurat');
    }

    private function storePrivatePdf(UploadedFile $pdf, int $userId, int $version, string $diskName): string
    {
        $directory = sprintf('user-%d', $userId);
        $filename = sprintf('%s-v%d-%s.pdf', now('UTC')->format('YmdHis'), $version, Str::uuid()->toString());
        $stored = Storage::disk($diskName)->putFileAs($directory, $pdf, $filename);

        if (! is_string($stored) || $stored === '') {
            throw new RuntimeException('Gagal menyimpan berkas PDF secara privat.');
        }

        return $stored;
    }

    private function cleanupOrphanedFile(string $diskName, ?string $relativePath): void
    {
        if (! is_string($relativePath) || $relativePath === '') {
            return;
        }

        try {
            $disk = Storage::disk($diskName);
            if ($disk->exists($relativePath)) {
                $disk->delete($relativePath);
            }
        } catch (\Throwable) {
            // Swallow secondary cleanup failure so primary exception surfaces cleanly.
        }
    }

    private function sanitizeRelativePath(?string $path): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        $clean = str_replace('\\', '/', trim($path));
        if (
            str_contains($clean, "\0") ||
            str_contains($clean, '..') ||
            str_starts_with($clean, '/') ||
            preg_match('/^[A-Za-z]:/', $clean) === 1
        ) {
            return null;
        }

        return $clean;
    }
}