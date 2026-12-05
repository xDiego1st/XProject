<?php

declare(strict_types=1);

namespace App\Models\Iam;

use App\Platform\Iam\IamFeatureFlag as PlatformIamFeatureFlag;

class IamFeatureFlag extends PlatformIamFeatureFlag
{
    protected $table = 'iam_feature_flags';
}
