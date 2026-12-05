<?php

declare(strict_types=1);

namespace App\Policies;

use App\Extensions\Webhooks\Models\WebhookEndpoint;
use App\Extensions\Webhooks\Services\WebhookDispatcherService;
use App\Models\User;

class WebhookPolicy
{
    public function viewAny(User $user): bool
    {
        if (! app(WebhookDispatcherService::class)->isEnabled($user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN')
            || $user->can('webhooks.view')
            || $user->can('webhooks.manage');
    }

    public function view(User $user, WebhookEndpoint $endpoint): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        if (! app(WebhookDispatcherService::class)->isEnabled($user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN') || $user->can('webhooks.manage');
    }

    public function update(User $user, WebhookEndpoint $endpoint): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, WebhookEndpoint $endpoint): bool
    {
        return $this->create($user);
    }
}
