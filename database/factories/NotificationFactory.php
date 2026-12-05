<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => 'user',
            'category' => 'system_info',
            'title' => fake()->sentence(4),
            'body' => fake()->sentence(12),
            'action_url' => '/dashboard',
            'is_read' => false,
            'read_at' => null,
        ];
    }
}
