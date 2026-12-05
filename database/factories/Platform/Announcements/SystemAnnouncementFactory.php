<?php

declare(strict_types=1);

namespace Database\Factories\Platform\Announcements;

use App\Platform\Announcements\SystemAnnouncement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SystemAnnouncement>
 */
class SystemAnnouncementFactory extends Factory
{
    protected $model = SystemAnnouncement::class;

    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'body' => '<p>'.fake()->sentence(12).'</p>',
            'severity' => 'info',
            'target_roles' => null,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDays(7),
            'is_dismissible' => true,
            'is_active' => true,
            'action_label' => null,
            'action_url' => null,
            'created_by' => null,
        ];
    }
}
