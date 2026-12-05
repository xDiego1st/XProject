<?php

declare(strict_types=1);

namespace App\Models;

use App\Platform\Iam\Permission as PlatformPermission;

class Permission extends PlatformPermission
{
    protected $table = 'permissions';
}
