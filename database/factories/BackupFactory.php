<?php

namespace Database\Factories;

use App\Models\Backup;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Backup>
 */
class BackupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'database',
            'strategy' => 'scheduled',
            'filename' => 'backup_'.Str::random(10).'.sql',
            'path' => 'backups/database/backup_'.Str::random(10).'.sql',
            'disk' => 'local',
            'status' => 'pending',
        ];
    }
}
