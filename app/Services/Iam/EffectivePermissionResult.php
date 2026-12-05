<?php

declare(strict_types=1);

namespace App\Services\Iam;

if (! class_exists(\App\Services\Iam\EffectivePermissionResult::class, false)) {
    class_alias(\App\Platform\Iam\Dto\EffectivePermissionResult::class, \App\Services\Iam\EffectivePermissionResult::class);
}
