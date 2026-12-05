<?php

declare(strict_types=1);

namespace App\Models\Iam;

use App\Platform\Iam\IamFeatureFlagTarget as PlatformIamFeatureFlagTarget;

class IamFeatureFlagTarget extends PlatformIamFeatureFlagTarget
{
    protected $table = 'iam_feature_flag_targets';
}
