<?php

declare(strict_types=1);

namespace App\Livewire\Platform\Announcements;

use App\Models\User;
use App\Platform\Announcements\AnnouncementService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class AnnouncementBanner extends Component
{
    public function dismiss(int $announcementId): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        app(AnnouncementService::class)->dismiss($user, $announcementId);
    }

    public function render()
    {
        $user = Auth::user();
        $announcements = $user instanceof User
            ? app(AnnouncementService::class)->activeForUser($user)
            : collect();

        return view('livewire.platform.announcements.announcement-banner', [
            'announcements' => $announcements,
        ]);
    }
}
