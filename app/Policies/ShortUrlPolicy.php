<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ShortUrl;
use App\Models\User;
use App\Services\ShortUrlService;

class ShortUrlPolicy
{
    public function viewAny(User $user): bool
    {
        if (! ShortUrlService::isEnabled($user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN')
            || $user->can('short_urls.view')
            || $user->can('short_urls.manage');
    }

    public function view(User $user, ShortUrl $shortUrl): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        if (! ShortUrlService::isEnabled($user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN') || $user->can('short_urls.manage');
    }

    public function update(User $user, ShortUrl $shortUrl): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, ShortUrl $shortUrl): bool
    {
        return $this->create($user);
    }
}
