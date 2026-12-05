<?php

declare(strict_types=1);

namespace App\Services\Iam;

if (! class_exists(\App\Services\Iam\SimulationResult::class, false)) {
    class_alias(\App\Platform\Iam\Dto\SimulationResult::class, \App\Services\Iam\SimulationResult::class);
}
