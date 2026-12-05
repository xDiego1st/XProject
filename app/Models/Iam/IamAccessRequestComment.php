<?php

declare(strict_types=1);

namespace App\Models\Iam;

use App\Platform\Iam\IamAccessRequestComment as PlatformIamAccessRequestComment;

class IamAccessRequestComment extends PlatformIamAccessRequestComment
{
    protected $table = 'iam_access_request_comments';
}
