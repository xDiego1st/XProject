<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DatabaseSeeder diblokir di environment production demi keamanan data.');

            return;
        }

        if (! app()->runningUnitTests()) {
            $this->command?->warn('Clearing queue jobs...');
            Artisan::call('queue:clear', ['--force' => true], $this->command?->getOutput());
            Artisan::call('storage:clear', [], $this->command?->getOutput());
        }

        $this->call([
            RolesAndPermissionsSeeder::class,
            IamDefaultSeeder::class,
            UsersSeeder::class,
            WebSettingsSeeder::class,
            StorageRetentionRuleSeeder::class,
            NotificationTemplateSeeder::class,
            FormSeeder::class,
            DinamisFormStatusSeeder::class,
            ServiceCatalogSeeder::class,
            LetterFormatSeeder::class,
        ]);

        $this->command?->info('Seeding completed!');
    }
}
