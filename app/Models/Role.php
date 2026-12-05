<?php

declare(strict_types=1);

namespace App\Models;

use App\Platform\Iam\Role as PlatformRole;

class Role extends PlatformRole
{
    protected $table = 'roles';
}
