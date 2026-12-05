<?php

declare(strict_types=1);

namespace App\Models\Iam;

use App\Platform\Iam\IamUserOverride as PlatformIamUserOverride;

class IamUserOverride extends PlatformIamUserOverride
{
    protected $table = 'iam_user_overrides';
}
