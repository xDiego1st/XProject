<?php

declare(strict_types=1);

namespace App\Models\Iam;

use App\Platform\Iam\IamRoutePermission as PlatformIamRoutePermission;

class IamRoutePermission extends PlatformIamRoutePermission
{
    protected $table = 'iam_route_permissions';
}
