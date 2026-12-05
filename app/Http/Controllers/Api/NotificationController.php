<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use App\Models\NotificationUserRead;
use App\Traits\ApiResponder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class NotificationController extends Controller
{
    use ApiResponder;

    // ======================================
    // BASE QUERY (SCOPING USER NOTIFICATION)
    // ======================================
    private function baseQuery($user)
    {
        return Notification::where(function ($q) use ($user) {
            $q
                ->where('type', 'all')
                ->orWhere('type', 'system')
                ->orWhere(function ($qq) use ($user) {
                    $qq
                        ->where('type', 'user')
                        ->where('user_id', $user->id);
                });
        });
    }

    // ======================================
    // LIST NOTIFICATIONS
    // ======================================
    public function index(Request $request)
    {
        $user = $request->user();

        $baseQuery = Notification::visibleFor($user);

        $totalRead = (clone $baseQuery)
            ->whereHas('reads', fn ($q) => $q->where('user_id', $user->id))
            ->count();

        $totalUnread = (clone $baseQuery)
            ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $user->id))
            ->count();

        $perPage = max(1, min((int) $request->get('per_page', 15), 100));

        $paginator = $baseQuery
            ->withExists([
                'reads as is_read' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        // 🔥 Ambil default meta lalu merge
        $defaultMeta = $this->meta($request);

        $request->attributes->set('api_meta', array_merge(
            $defaultMeta,
            [
                'total_dibaca' => $totalRead,
                'total_belum_dibaca' => $totalUnread,
            ]
        ));

        return $this->okPaginated(
            $request,
            $paginator,
            NotificationResource::collection($paginator),
            'Daftar notifikasi berhasil diambil'
        );
    }

    // ======================================
    // CREATE NOTIFICATION
    // ======================================
    public function store(Request $request)
    {
        $user = $request->user();
        if (! $user || ! $user->hasAnyRole(['SUPER-ADMIN', 'ADMIN'])) {
            return $this->fail($request, 'Tidak memiliki akses untuk membuat notifikasi.', [], 403);
        }

        try {
            $validated = $request->validate([
                'user_id' => 'nullable|exists:users,id',
                'title' => 'nullable|string',
                'url' => 'nullable|string',
                'keterangan' => 'required|string',
                'type' => 'required|in:user,all,system',
            ]);
        } catch (ValidationException $e) {
            return $this->failValidation($request, $e->errors());
        }

        $notification = Notification::create($validated);

        return $this->ok(
            $request,
            new NotificationResource($notification),
            'Notification berhasil dibuat',
            201
        );
    }

    // ======================================
    // MARK AS READ (PER USER)
    // ======================================
    public function markAsRead(Request $request, Notification $notification)
    {
        $user = $request->user();

        // cek visibility
        $visible = $this
            ->baseQuery($user)
            ->where('notifications.id', $notification->id)
            ->exists();

        if (! $visible) {
            return $this->fail($request, 'Tidak memiliki akses', [], 403);
        }

        NotificationUserRead::updateOrCreate(
            [
                'notification_id' => $notification->id,
                'user_id' => $user->id,
            ],
            [
                'read_at' => now(),
            ]
        );

        return $this->ok(
            $request,
            new NotificationResource($notification),
            'Notification berhasil ditandai sebagai dibaca'
        );
    }

    // ======================================
    // MARK ALL AS READ (PER USER)
    // ======================================
    public function markAllAsRead(Request $request)
    {
        $user = $request->user();

        $notificationIds = $this->baseQuery($user)
            ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $user->id))
            ->pluck('id');

        $now = now();
        $rows = [];
        foreach ($notificationIds as $notificationId) {
            $rows[] = [
                'notification_id' => (int) $notificationId,
                'user_id' => $user->id,
                'read_at' => $now,
            ];
        }

        if ($rows !== []) {
            foreach (array_chunk($rows, 200) as $chunk) {
                NotificationUserRead::insertOrIgnore($chunk);
            }
        }

        return $this->ok(
            $request,
            null,
            'Semua notifikasi berhasil ditandai sebagai dibaca'
        );
    }

    // ======================================
    // DELETE
    // ======================================
    public function destroy(Request $request, Notification $notification)
    {
        $user = $request->user();
        $isAdmin = $user->hasAnyRole(['SUPER-ADMIN', 'ADMIN']);

        if ($notification->type === 'user') {
            if (! $isAdmin && (int) $notification->user_id !== (int) $user->id) {
                return $this->fail($request, 'Tidak memiliki akses', [], 403);
            }
        } elseif (! $isAdmin) {
            return $this->fail($request, 'Hanya administrator yang dapat menghapus notifikasi global atau sistem.', [], 403);
        }

        $notification->delete();

        return $this->ok(
            $request,
            null,
            'Notification berhasil dihapus'
        );
    }

    // ======================================
    // UNREAD COUNT
    // ======================================
    public function unreadCount(Request $request)
    {
        $user = $request->user();

        $count = $this
            ->baseQuery($user)
            ->whereDoesntHave('reads', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->count();

        return $this->ok(
            $request,
            ['unread' => $count],
            'Jumlah notifikasi unread'
        );
    }
}
