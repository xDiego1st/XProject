<?php

declare(strict_types=1);

namespace App\Models\Iam;

use App\Platform\Iam\IamPermissionGroupItem as PlatformIamPermissionGroupItem;

class IamPermissionGroupItem extends PlatformIamPermissionGroupItem
{
    protected $table = 'iam_permission_group_items';
}
