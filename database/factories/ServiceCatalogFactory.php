<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ServiceCatalog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceCatalog>
 */
class ServiceCatalogFactory extends Factory
{
    protected $model = ServiceCatalog::class;

    public function definition(): array
    {
        return [
            'parent_id' => null,
            'form_id' => null,
            'name' => 'Layanan '.fake()->words(3, true),
            'type' => 'service',
            'is_active' => true,
        ];
    }
}
