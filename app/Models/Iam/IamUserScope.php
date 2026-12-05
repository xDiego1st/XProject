<?php

declare(strict_types=1);

namespace App\Models\Iam;

use App\Platform\Iam\IamUserScope as PlatformIamUserScope;

class IamUserScope extends PlatformIamUserScope
{
    protected $table = 'iam_user_scopes';
}
