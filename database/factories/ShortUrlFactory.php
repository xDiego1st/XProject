<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ShortUrl;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ShortUrl>
 */
class ShortUrlFactory extends Factory
{
    protected $model = ShortUrl::class;

    public function definition(): array
    {
        return [
            'code' => strtolower(Str::random(7)),
            'original_url' => '/dashboard',
            'clicks_count' => fake()->numberBetween(0, 200),
            'created_by' => null,
            'expires_at' => null,
        ];
    }
}
