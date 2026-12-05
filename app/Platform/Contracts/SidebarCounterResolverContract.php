<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

interface SidebarCounterResolverContract
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function resolve(?Authenticatable $user = null, array $context = []): int;
}
