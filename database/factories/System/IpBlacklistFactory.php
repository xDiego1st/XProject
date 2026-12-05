<?php

declare(strict_types=1);

namespace Database\Factories\System;

use App\Models\System\IpBlacklist;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IpBlacklist>
 */
class IpBlacklistFactory extends Factory
{
    protected $model = IpBlacklist::class;

    public function definition(): array
    {
        return [
            'ip_address' => fake()->unique()->ipv4(),
            'reason' => fake()->sentence(6),
            'source' => 'manual',
            'strikes' => 1,
            'is_permanent' => false,
            'expires_at' => now()->addHours(24),
            'metadata' => [],
            'created_by' => null,
        ];
    }
}
