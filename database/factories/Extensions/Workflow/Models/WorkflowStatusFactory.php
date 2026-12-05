<?php

declare(strict_types=1);

namespace Database\Factories\Extensions\Workflow\Models;

use App\Extensions\Workflow\Models\WorkflowStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WorkflowStatus>
 */
class WorkflowStatusFactory extends Factory
{
    protected $model = WorkflowStatus::class;

    public function definition(): array
    {
        return [
            'workflow_definition_id' => WorkflowDefinitionFactory::new(),
            'key' => 'WF_STATUS_'.strtoupper(Str::random(6)),
            'label' => fake()->words(2, true),
            'category' => 'in_progress',
            'color' => 'info',
            'icon' => 'ni ni-activity',
            'is_initial' => false,
            'is_terminal' => false,
            'sla_hours' => 24,
            'allow_revision' => false,
            'notify_applicant' => true,
            'sort_order' => 1,
        ];
    }
}
