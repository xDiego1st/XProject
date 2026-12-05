<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Clean proxy model delegating typed bulk caching and persistence to App\Platform\Settings\WebSettings
 * and TypedWebSettingsRepository.
 */
class WebSettings extends \App\Platform\Settings\WebSettings
{
    public function getMorphClass(): string
    {
        return self::class;
    }
}
