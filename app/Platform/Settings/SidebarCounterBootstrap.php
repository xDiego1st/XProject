<?php

declare(strict_types=1);

namespace App\Platform\Settings;

use App\Platform\Contracts\SidebarCounterRegistry;
use App\Platform\Settings\Resolvers\GenericModelCounterResolver;
use App\Platform\Settings\Resolvers\UserCounterResolver;

class SidebarCounterBootstrap
{
    public static function ensureRegistered(SidebarCounterRegistry $registry): void
    {
        if (! $registry->has('users.total')) {
            $registry->register('users.total', UserCounterResolver::class);
        }

        if (! $registry->has('users.by_role')) {
            $registry->register('users.by_role', UserCounterResolver::class);
        }

        if (! $registry->has('model.generic')) {
            $registry->register('model.generic', GenericModelCounterResolver::class);
        }
    }
}
