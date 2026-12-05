<?php

declare(strict_types=1);

namespace Database\Factories\DinamisForm;

use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FormStatus>
 */
class FormStatusFactory extends Factory
{
    protected $model = FormStatus::class;

    public function definition(): array
    {
        return [
            'form_id' => Form::factory(),
            'key' => 'STATUS_'.strtoupper(Str::random(6)),
            'category' => 'diproses',
            'label' => fake()->words(2, true),
            'desc' => fake()->sentence(8),
            'color' => 'info',
            'icon' => 'fas fa-spinner',
            'order' => 1,
            'sla_hours' => 24,
            'allowed_roles' => ['ADMIN', 'MANAGER'],
            'allowed_from_keys' => ['DIAJUKAN'],
            'requires_note' => false,
            'allow_requester' => false,
            'allow_revision' => false,
            'notify_applicant' => true,
        ];
    }
}
