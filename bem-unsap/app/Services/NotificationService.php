<?php

namespace App\Services;

use App\Enums\LetterStatus;
use App\Enums\RoleName;
use App\Models\SuratOrmawa;
use App\Models\TrackingSurat;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    /**
     * Build the role- and ownership-scoped base query from tracking_surat without trusting
     * mutable letter current statuses or actor roles.
     */
    public function eligibleBaseQuery(User $user): Builder
    {
        if (! (bool) $user->is_active) {
            throw new AuthorizationException('Akun tidak aktif tidak dapat mengakses notifikasi.');
        }

        $user->loadMissing('role');

        if ($user->hasRole(RoleName::ADMIN)) {
            return TrackingSurat::query()
                ->where('tracking_surat.status_tahapan', LetterStatus::TERKIRIM->value)
                ->where('tracking_surat.id_aktor', '!=', $user->id_user)
                ->whereHas('suratOrmawa');
        }

        if ($user->hasRole(RoleName::ORMAWA)) {
            return TrackingSurat::query()
                ->whereIn('tracking_surat.status_tahapan', [
                    LetterStatus::DALAM_PENINJAUAN->value,
                    LetterStatus::PERLU_REVISI->value,
                    LetterStatus::DISETUJUI->value,
                ])
                ->where('tracking_surat.id_aktor', '!=', $user->id_user)
                ->whereHas('suratOrmawa', function (Builder $query) use ($user): void {
                    $query->where('id_user', $user->id_user);
                });
        }

        throw new AuthorizationException('Peran akun tidak berwenang mengakses notifikasi.');
    }

    /**
     * Count all eligible unread notifications for the authenticated active user.
     */
    public function getUnreadCount(User $user): int
    {
        return (int) $this->eligibleBaseQuery($user)
            ->whereNotExists(function ($sub) use ($user): void {
                $sub->selectRaw('1')
                    ->from('notification_reads')
                    ->whereColumn('notification_reads.id_tracking', 'tracking_surat.id_tracking')
                    ->where('notification_reads.id_user', $user->id_user);
            })
            ->count();
    }

    /**
     * Return paginated recent eligible notifications with per-user read states and total unread count.
     *
     * @return array{
     *     items: list<array<string, mixed>>,
     *     unread_count: int,
     *     snapshot_max_id: int,
     *     pagination: array{current_page: int, last_page: int, per_page: int, total: int, has_more: bool}
     * }
     */
    public function getNotifications(User $user, int $perPage = 12, int $page = 1): array
    {
        $perPage = max(1, min(50, $perPage));
        $page = max(1, $page);

        $baseQuery = $this->eligibleBaseQuery($user);
        $unreadCount = $this->getUnreadCount($user);
        $snapshotMaxId = (int) ((clone $baseQuery)->max('tracking_surat.id_tracking') ?? 0);

        $paginator = (clone $baseQuery)
            ->with([
                'suratOrmawa' => fn ($q) => $q->select([
                    'id_surat',
                    'id_user',
                    'nomor_surat',
                    'jenis_surat',
                    'perihal',
                ]),
                'suratOrmawa.user:id_user,asal_organisasi',
            ])
            ->orderByDesc('tracking_surat.waktu_update')
            ->orderByDesc('tracking_surat.id_tracking')
            ->paginate($perPage, ['tracking_surat.*'], 'page', $page);

        $collection = $paginator->getCollection();
        $trackingIds = $collection->pluck('id_tracking')->map(fn ($id): int => (int) $id)->all();

        $readMap = [];
        if ($trackingIds !== []) {
            $readMap = DB::table('notification_reads')
                ->where('id_user', $user->id_user)
                ->whereIn('id_tracking', $trackingIds)
                ->pluck('read_at', 'id_tracking')
                ->all();
        }

        $isAdmin = $user->hasRole(RoleName::ADMIN);
        $items = [];

        foreach ($collection as $tracking) {
            /** @var TrackingSurat $tracking */
            $surat = $tracking->suratOrmawa;
            if (! $surat instanceof SuratOrmawa) {
                continue;
            }

            $items[] = $this->formatNotificationItem(
                $tracking,
                $surat,
                $isAdmin,
                isset($readMap[(int) $tracking->id_tracking])
            );
        }

        return [
            'items' => $items,
            'unread_count' => $unreadCount,
            'snapshot_max_id' => $snapshotMaxId,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'has_more' => $paginator->hasMorePages(),
            ],
        ];
    }

    /**
     * Idempotently mark a single eligible tracking event as read for the current user,
     * preserving existing read_at on repeated requests.
     *
     * @return array{id_tracking: int, id_surat: int, detail_url: string, unread_count: int}
     */
    public function markAsRead(User $user, TrackingSurat $tracking): array
    {
        $isEligible = $this->eligibleBaseQuery($user)
            ->where('tracking_surat.id_tracking', $tracking->id_tracking)
            ->exists();

        if (! $isEligible) {
            throw new AuthorizationException('Notifikasi tidak tersedia atau tidak berada dalam wewenang akun ini.');
        }

        DB::table('notification_reads')->insertOrIgnore([
            'id_user' => $user->id_user,
            'id_tracking' => $tracking->id_tracking,
            'read_at' => now('UTC'),
        ]);

        $detailUrl = $user->hasRole(RoleName::ADMIN)
            ? route('admin.surat.show', $tracking->id_surat)
            : route('ormawa.surat.show', $tracking->id_surat);

        return [
            'id_tracking' => (int) $tracking->id_tracking,
            'id_surat' => (int) $tracking->id_surat,
            'detail_url' => $detailUrl,
            'unread_count' => $this->getUnreadCount($user),
        ];
    }

    /**
     * Mark a bounded snapshot of currently eligible unread events as read without touching future events.
     *
     * @return array{marked_count: int, unread_count: int}
     */
    public function markAllAsRead(User $user, ?int $maxTrackingId = null): array
    {
        $baseQuery = $this->eligibleBaseQuery($user);
        $eligibleMaxId = (int) ((clone $baseQuery)->max('tracking_surat.id_tracking') ?? 0);

        if ($eligibleMaxId <= 0) {
            return [
                'marked_count' => 0,
                'unread_count' => 0,
            ];
        }

        $snapshotUpperBound = ($maxTrackingId !== null && $maxTrackingId > 0)
            ? min($maxTrackingId, $eligibleMaxId)
            : $eligibleMaxId;

        $nowUtc = now('UTC');
        $markedCount = 0;

        (clone $baseQuery)
            ->where('tracking_surat.id_tracking', '<=', $snapshotUpperBound)
            ->whereNotExists(function ($sub) use ($user): void {
                $sub->selectRaw('1')
                    ->from('notification_reads')
                    ->whereColumn('notification_reads.id_tracking', 'tracking_surat.id_tracking')
                    ->where('notification_reads.id_user', $user->id_user);
            })
            ->select(['tracking_surat.id_tracking'])
            ->orderBy('tracking_surat.id_tracking')
            ->chunkById(500, function ($rows) use ($user, $nowUtc, &$markedCount): void {
                $inserts = [];
                foreach ($rows as $row) {
                    $inserts[] = [
                        'id_user' => $user->id_user,
                        'id_tracking' => (int) $row->id_tracking,
                        'read_at' => $nowUtc,
                    ];
                }

                if ($inserts !== []) {
                    $markedCount += (int) DB::table('notification_reads')->insertOrIgnore($inserts);
                }
            }, 'tracking_surat.id_tracking', 'id_tracking');

        return [
            'marked_count' => $markedCount,
            'unread_count' => $this->getUnreadCount($user),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatNotificationItem(
        TrackingSurat $tracking,
        SuratOrmawa $surat,
        bool $isAdmin,
        bool $isRead
    ): array {
        $statusValue = $tracking->status_tahapan?->value ?? (string) $tracking->status_tahapan;
        $jenisValue = $surat->jenis_surat?->value ?? (string) $surat->jenis_surat;
        $orgName = (string) ($surat->user?->asal_organisasi ?? '-');
        $version = (int) $tracking->versi;

        if ($isAdmin) {
            $isRevisionUpload = $version > 1 || (is_string($tracking->file_revisi_pdf) && $tracking->file_revisi_pdf !== '');
            $title = $isRevisionUpload ? "Revisi Diunggah (v{$version})" : 'Pengajuan Surat Baru';
            $message = $isRevisionUpload
                ? "{$orgName} mengunggah revisi v{$version} untuk surat {$surat->nomor_surat}."
                : "{$orgName} mengajukan surat baru {$surat->nomor_surat}.";
            $detailUrl = route('admin.surat.show', $surat->id_surat);
        } else {
            [$title, $message] = match ($statusValue) {
                LetterStatus::DALAM_PENINJAUAN->value => [
                    'Surat Mulai Ditinjau',
                    "Admin BEM mulai meninjau surat {$surat->nomor_surat} (v{$version}).",
                ],
                LetterStatus::PERLU_REVISI->value => [
                    'Permintaan Revisi',
                    is_string($tracking->catatan_revisi) && trim($tracking->catatan_revisi) !== ''
                        ? 'Catatan revisi: ' . trim($tracking->catatan_revisi)
                        : "Admin BEM meminta revisi untuk surat {$surat->nomor_surat} (v{$version}).",
                ],
                LetterStatus::DISETUJUI->value => [
                    'Surat Disetujui',
                    "Surat {$surat->nomor_surat} (v{$version}) telah disetujui.",
                ],
                default => [
                    'Pembaruan Status Surat',
                    "Status surat {$surat->nomor_surat} diperbarui menjadi {$statusValue}.",
                ],
            };
            $detailUrl = route('ormawa.surat.show', $surat->id_surat);
        }

        return [
            'id_tracking' => (int) $tracking->id_tracking,
            'id_surat' => (int) $surat->id_surat,
            'title' => $title,
            'message' => $message,
            'nomor_surat' => (string) $surat->nomor_surat,
            'perihal' => (string) $surat->perihal,
            'jenis_surat' => $jenisValue,
            'organisasi' => $isAdmin ? $orgName : null,
            'status_tahapan' => $statusValue,
            'versi' => $version,
            'waktu_update' => $tracking->waktu_update
                ? $tracking->waktu_update->copy()->setTimezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB'
                : '-',
            'waktu_update_iso' => $tracking->waktu_update
                ? $tracking->waktu_update->copy()->utc()->toIso8601String()
                : null,
            'is_read' => $isRead,
            'detail_url' => $detailUrl,
        ];
    }
}
