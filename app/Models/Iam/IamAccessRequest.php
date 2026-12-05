<?php

declare(strict_types=1);

namespace App\Models\Iam;

use App\Platform\Iam\IamAccessRequest as PlatformIamAccessRequest;

class IamAccessRequest extends PlatformIamAccessRequest
{
    protected $table = 'iam_access_requests';
}
