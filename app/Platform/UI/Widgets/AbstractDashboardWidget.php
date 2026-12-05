<?php

declare(strict_types=1);

namespace App\Platform\UI\Widgets;

use App\Models\User;
use App\Platform\Contracts\DashboardWidgetContract;
use Illuminate\Contracts\Auth\Authenticatable;

abstract class AbstractDashboardWidget implements DashboardWidgetContract
{
    /**
     * @return array<int, string>
     */
    abstract public function requiredPermissions(): array;

    public function canView(?Authenticatable $user = null): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if ($user->hasRole('SUPER-ADMIN') || $user->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100)) {
            return true;
        }

        $permissions = $this->requiredPermissions();
        if ($permissions === []) {
            return true;
        }

        foreach ($permissions as $permission) {
            if ($user->can($permission)) {
                return true;
            }
        }

        return false;
    }

    public function view(): string
    {
        return 'platform.widgets.stat-summary-widget';
    }
}
