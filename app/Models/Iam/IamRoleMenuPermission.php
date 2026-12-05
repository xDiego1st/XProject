<?php

declare(strict_types=1);

namespace App\Models\Iam;

use App\Platform\Iam\IamRoleMenuPermission as PlatformIamRoleMenuPermission;

class IamRoleMenuPermission extends PlatformIamRoleMenuPermission
{
    protected $table = 'iam_role_menu_permissions';
}
