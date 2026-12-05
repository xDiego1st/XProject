<?php

declare(strict_types=1);

namespace Database\Factories\Extensions\OrganizationScope\Models;

use App\Extensions\OrganizationScope\Models\OrganizationUnit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<OrganizationUnit>
 */
class OrganizationUnitFactory extends Factory
{
    protected $model = OrganizationUnit::class;

    public function definition(): array
    {
        return [
            'parent_id' => null,
            'code' => 'UNIT_'.strtoupper(Str::random(6)),
            'name' => 'Unit '.fake()->company(),
            'type' => 'unit',
            'is_active' => true,
            'metadata' => [],
            'created_by' => null,
        ];
    }
}
