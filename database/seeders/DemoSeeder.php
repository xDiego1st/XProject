<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Seed demo/development accounts, sample dynamic forms, service catalog, and letter formats.
     * Guarded against production execution unless explicitly forced.
     */
    public function run(): void
    {
        $allowInProduction = (bool) config('app.allow_demo_seeder', false)
            || ($this->command?->hasOption('force') && (bool) $this->command?->option('force'));

        if (app()->isProduction() && ! $allowInProduction) {
            $this->command?->warn('DemoSeeder dilewati di environment production demi keamanan data.');

            return;
        }

        $this->call([
            UsersSeeder::class,
            FormSeeder::class,
            DinamisFormStatusSeeder::class,
            ServiceCatalogSeeder::class,
            LetterFormatSeeder::class,
        ]);
    }
}
