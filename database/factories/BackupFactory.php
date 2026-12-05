<?php

namespace Database\Factories;

use App\Platform\System\Backup\Backup;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Backup>
 */
class BackupFactory extends Factory
{
    protected $model = Backup::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'backup_type' => 'database',
            'strategy' => 'scheduled',
            'filename' => 'backup_'.Str::random(10).'.sql',
            'path' => 'backups/database/backup_'.Str::random(10).'.sql',
            'disk' => 'private',
            'status' => 'pending',
        ];
    }
}
