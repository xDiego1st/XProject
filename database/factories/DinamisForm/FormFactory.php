<?php

declare(strict_types=1);

namespace Database\Factories\DinamisForm;

use App\Models\DinamisForm\Form;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Form>
 */
class FormFactory extends Factory
{
    protected $model = Form::class;

    public function definition(): array
    {
        $name = 'Form '.fake()->words(3, true);

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.strtolower(Str::random(5)),
            'description' => fake()->sentence(8),
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
        ];
    }
}
