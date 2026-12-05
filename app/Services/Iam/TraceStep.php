<?php

declare(strict_types=1);

namespace App\Services\Iam;

if (! class_exists(TraceStep::class, false)) {
    class_alias(\App\Platform\Iam\Dto\TraceStep::class, TraceStep::class);
}
