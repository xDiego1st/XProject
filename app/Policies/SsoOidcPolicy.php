<?php

declare(strict_types=1);

namespace App\Policies;

use App\Extensions\SsoOidc\Models\SsoOidcProvider;
use App\Extensions\SsoOidc\Services\OidcClientService;
use App\Models\User;

class SsoOidcPolicy
{
    public function viewAny(User $user): bool
    {
        if (! app(OidcClientService::class)->isEnabled($user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN') || $user->can('sso_oidc.manage');
    }

    public function manage(User $user, ?SsoOidcProvider $provider = null): bool
    {
        return $this->viewAny($user);
    }
}
