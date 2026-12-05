<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\WebSettings;
use Database\Factories\Platform\Settings\WebSettingsFactory as PlatformWebSettingsFactory;

class WebSettingsFactory extends PlatformWebSettingsFactory
{
    protected $model = WebSettings::class;
}
