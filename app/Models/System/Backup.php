<?php

declare(strict_types=1);
use App\Models\System\Backup;

if (! class_exists(Backup::class, false)) {
    class_alias(App\Platform\System\Backup\Backup::class, Backup::class);
}
