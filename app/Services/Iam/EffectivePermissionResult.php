<?php

declare(strict_types=1);

namespace App\Services\Iam;

if (! class_exists(EffectivePermissionResult::class, false)) {
    class_alias(\App\Platform\Iam\Dto\EffectivePermissionResult::class, EffectivePermissionResult::class);
}
