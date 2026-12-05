<?php

declare(strict_types=1);

namespace App\Models\Iam;

use App\Platform\Iam\IamRoleMetadata as PlatformIamRoleMetadata;

class IamRoleMetadata extends PlatformIamRoleMetadata
{
    protected $table = 'iam_role_metadata';
}
