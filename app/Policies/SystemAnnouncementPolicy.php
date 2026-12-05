<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Platform\Announcements\SystemAnnouncement;

class SystemAnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('announcements.view')
            || $user->can('announcements.manage')
            || $user->can('menu.web_settings');
    }

    public function view(User $user, SystemAnnouncement $announcement): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('announcements.manage')
            || $user->can('menu.web_settings');
    }

    public function update(User $user, SystemAnnouncement $announcement): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, SystemAnnouncement $announcement): bool
    {
        return $this->create($user);
    }
}
