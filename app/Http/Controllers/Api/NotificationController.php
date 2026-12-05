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

        $paginator = $baseQuery
            ->withExists([
                'reads as is_read' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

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

        $notifications = $this->baseQuery($user)->pluck('id');

        foreach ($notifications as $notificationId) {
            NotificationUserRead::updateOrCreate(
                [
                    'notification_id' => $notificationId,
                    'user_id' => $user->id,
                ],
                [
                    'read_at' => now(),
                ]
            );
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

        if ($notification->type === 'user' &&
                $notification->user_id !== $user->id) {
            return $this->fail($request, 'Tidak memiliki akses', [], 403);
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

    public function testStoreDummy(Request $request)
    {
        $user = $request->user();

        $count = (int) $request->input('count', 5);

        $dummyTypes = ['all', 'system', 'user'];

        $created = [];

        for ($i = 1; $i <= $count; $i++) {
            $type = $dummyTypes[array_rand($dummyTypes)];

            $notification = Notification::create([
                'user_id' => $type === 'user' ? $user->id : null,
                'title' => "Dummy Notification #{$i}",
                'url' => $i % 2 === 0 ? "/dummy-url/{$i}" : null,
                'keterangan' => "Ini adalah notifikasi dummy ke-{$i} untuk testing frontend.",
                'type' => $type,
            ]);

            // sebagian dianggap sudah dibaca user saat ini
            if ($i % 3 === 0) {
                NotificationUserRead::create([
                    'notification_id' => $notification->id,
                    'user_id' => $user->id,
                    'read_at' => now(),
                ]);
            }

            $created[] = $notification;
        }

        return $this->ok(
            $request,
            NotificationResource::collection($created),
            "Berhasil membuat {$count} dummy notification"
        );
    }
}
