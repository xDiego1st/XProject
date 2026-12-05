<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SystemBootstrapSeeder::class,
        ]);

        if (! app()->isProduction()) {
            $this->call([
                DemoSeeder::class,
            ]);
        } else {
            $this->command?->warn('DemoSeeder dilewati otomatis di environment production.');
        }

        $this->command?->info('Seeding completed!');
    }
}
