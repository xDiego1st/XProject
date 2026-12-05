<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Notification;
use App\Models\NotificationUserRead;
use App\Traits\WithSweetAlert;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationComponent extends Component
{
    use WithSweetAlert;

    public $notifications = [];

    public int $unreadCount = 0;

    public ?int $previousUnreadCount = null;

    public string $filterCategory = 'all';

    public function mount(): void
    {
        $this->loadNotifications(true);
    }

    public function loadNotifications(bool $isInitial = false): void
    {
        if (! Auth::check()) {
            return;
        }

        $user = Auth::user();

        $baseQuery = Notification::query()->visibleFor($user);

        if ($this->filterCategory === 'unread') {
            $baseQuery->whereDoesntHave('reads', function ($q) use ($user): void {
                $q->where('user_id', $user->id);
            });
        }

        $this->notifications = (clone $baseQuery)
            ->withExists(['reads as is_read' => function ($q) use ($user): void {
                $q->where('user_id', $user->id);
            }])
            ->orderBy('created_at', 'desc')
            ->take(12)
            ->get();

        $currentUnread = Notification::query()
            ->visibleFor($user)
            ->whereDoesntHave('reads', function ($q) use ($user): void {
                $q->where('user_id', $user->id);
            })
            ->count();

        if (! $isInitial && $this->previousUnreadCount !== null && $currentUnread > $this->previousUnreadCount) {
            $this->dispatch('play-notification-sound');
            $this->dispatch('refreshSubmissionList');
            $this->dispatch('reloadTable');
        }

        $this->unreadCount = $currentUnread;
        $this->previousUnreadCount = $currentUnread;
    }

    public function filterBy(string $category): void
    {
        $this->filterCategory = $category;
        $this->loadNotifications();
    }

    public function openNotification(int $notificationId): mixed
    {
        if (! Auth::check()) {
            return null;
        }

        $notification = Notification::query()
            ->visibleFor(Auth::user())
            ->find($notificationId);

        if (! $notification) {
            return null;
        }

        $this->markAsRead($notificationId);

        $rawUrl = $notification->action_url ?? $notification->url;
        $safeUrl = Notification::resolveSafeRedirectUrl(is_string($rawUrl) ? $rawUrl : null, '/dashboard');

        if ($safeUrl !== '#') {
            return redirect($safeUrl);
        }

        return null;
    }

    public function markAsRead(int $notificationId): void
    {
        if (! Auth::check()) {
            return;
        }

        $notification = Notification::query()
            ->visibleFor(Auth::user())
            ->find($notificationId);

        if (! $notification) {
            return;
        }

        NotificationUserRead::updateOrCreate(
            [
                'notification_id' => $notification->id,
                'user_id' => Auth::id(),
            ],
            [
                'read_at' => now(),
            ]
        );

        $this->loadNotifications();
    }

    public function markAllAsRead(): void
    {
        if (! Auth::check()) {
            return;
        }

        $user = Auth::user();
        $now = now()->toDateTimeString();

        Notification::query()
            ->visibleFor($user)
            ->whereDoesntHave('reads', function ($q) use ($user): void {
                $q->where('user_id', $user->id);
            })
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($user, $now): void {
                $inserts = [];
                foreach ($rows as $row) {
                    $inserts[] = [
                        'notification_id' => $row->id,
                        'user_id' => $user->id,
                        'read_at' => $now,
                    ];
                }

                if ($inserts !== []) {
                    NotificationUserRead::insertOrIgnore($inserts);
                }
            });

        $this->loadNotifications();
        $this->dispatch('update-notif-count');
        $this->alertMessage('success', 'Berhasil', 'Semua notifikasi telah ditandai dibaca.');
    }

    /**
     * Setup private user channel listeners for Reverb / Echo and Livewire events.
     *
     * @return array<string, string>
     */
    public function getListeners(): array
    {
        $userId = Auth::id();
        $listeners = [
            'notificationReceived' => 'handleNewNotification',
            'refreshNotifications' => 'handleNewNotification',
        ];

        if ($userId) {
            $listeners["echo-private:App.Models.User.{$userId},.notification.received"] = 'handleNewNotification';
            $listeners["echo-private:user.{$userId},.notification.received"] = 'handleNewNotification';
        }

        return $listeners;
    }

    public function handleNewNotification(): void
    {
        $this->loadNotifications();
        $this->dispatch('play-notification-sound');
        $this->dispatch('refreshSubmissionList');
        $this->dispatch('reloadTable');
    }

    public function render()
    {
        return view('livewire.notification-component');
    }
}
