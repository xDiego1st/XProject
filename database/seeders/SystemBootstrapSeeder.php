<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class SystemBootstrapSeeder extends Seeder
{
    /**
     * Seed environment-safe, idempotent, non-overwriting system & reference data.
     * Safe to execute in all environments (including production).
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            IamDefaultSeeder::class,
            WebSettingsSeeder::class,
            StorageRetentionRuleSeeder::class,
            NotificationTemplateSeeder::class,
        ]);
    }
}
