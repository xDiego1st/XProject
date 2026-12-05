<?php

declare(strict_types=1);

namespace App\Traits;

use App\Platform\Audit\AuditableModel;

/**
 * Backward-compatible proxy for \App\Platform\Audit\AuditableModel.
 */
trait Auditable
{
    use AuditableModel;
}
