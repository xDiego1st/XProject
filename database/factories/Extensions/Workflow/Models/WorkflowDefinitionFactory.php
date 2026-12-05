<?php

declare(strict_types=1);

namespace Database\Factories\Extensions\Workflow\Models;

use App\Extensions\Workflow\Models\WorkflowDefinition;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WorkflowDefinition>
 */
class WorkflowDefinitionFactory extends Factory
{
    protected $model = WorkflowDefinition::class;

    public function definition(): array
    {
        $suffix = strtolower(Str::random(6));

        return [
            'key' => 'wf_'.$suffix,
            'name' => 'Workflow '.fake()->words(2, true),
            'description' => fake()->sentence(8),
            'subject_type' => null,
            'is_active' => true,
            'created_by' => null,
        ];
    }
}
