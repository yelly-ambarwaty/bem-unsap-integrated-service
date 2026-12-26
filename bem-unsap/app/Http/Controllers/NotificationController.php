<?php

namespace App\Http\Controllers;

use App\Models\TrackingSurat;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService
    ) {}

    /**
     * Return bounded/paginated eligible notifications with per-user read state.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $data = $this->notificationService->getNotifications(
            $request->user(),
            (int) ($validated['per_page'] ?? 12),
            (int) ($validated['page'] ?? 1)
        );

        return $this->noStoreJson([
            'ok' => true,
            'items' => $data['items'],
            'unread_count' => $data['unread_count'],
            'snapshot_max_id' => $data['snapshot_max_id'],
            'pagination' => $data['pagination'],
        ]);
    }

    /**
     * Return total eligible unread notification count for lightweight 5-second polling.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $unreadCount = $this->notificationService->getUnreadCount($request->user());

        return $this->noStoreJson([
            'ok' => true,
            'unread_count' => $unreadCount,
            'checked_at_wib' => now('Asia/Jakarta')->format('H:i:s') . ' WIB',
        ]);
    }

    /**
     * Mark a single eligible notification as read for the authenticated user.
     */
    public function markRead(Request $request, TrackingSurat $tracking): JsonResponse
    {
        $result = $this->notificationService->markAsRead($request->user(), $tracking);

        return $this->noStoreJson([
            'ok' => true,
            'id_tracking' => $result['id_tracking'],
            'id_surat' => $result['id_surat'],
            'detail_url' => $result['detail_url'],
            'unread_count' => $result['unread_count'],
        ]);
    }

    /**
     * Mark all eligible existing notifications up to a bounded snapshot as read.
     */
    public function markAllRead(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'max_id_tracking' => ['nullable', 'integer', 'min:1'],
        ]);

        $maxId = isset($validated['max_id_tracking']) ? (int) $validated['max_id_tracking'] : null;
        $result = $this->notificationService->markAllAsRead($request->user(), $maxId);

        return $this->noStoreJson([
            'ok' => true,
            'marked_count' => $result['marked_count'],
            'unread_count' => $result['unread_count'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function noStoreJson(array $payload, int $status = 200): JsonResponse
    {
        return response()->json($payload, $status, [
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
