<?php

declare(strict_types=1);

namespace Database\Factories\Platform\Settings;

use App\Platform\Settings\WebSettings;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WebSettings>
 */
class WebSettingsFactory extends Factory
{
    protected $model = WebSettings::class;

    public function definition(): array
    {
        return [
            'key' => 'setting_'.strtolower(Str::random(8)),
            'group' => 'system',
            'value' => fake()->words(3, true),
            'value_type' => 'string',
            'is_public_safe' => false,
            'updated_by' => null,
        ];
    }
}
