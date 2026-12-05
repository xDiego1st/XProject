<?php

declare(strict_types=1);

namespace App\Models\Iam;

use App\Platform\Iam\IamSetting as PlatformIamSetting;

class IamSetting extends PlatformIamSetting
{
    protected $table = 'iam_settings';
}
