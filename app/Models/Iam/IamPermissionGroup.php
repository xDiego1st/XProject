<?php

declare(strict_types=1);

namespace App\Models\Iam;

use App\Platform\Iam\IamPermissionGroup as PlatformIamPermissionGroup;

class IamPermissionGroup extends PlatformIamPermissionGroup
{
    protected $table = 'iam_permission_groups';
}
