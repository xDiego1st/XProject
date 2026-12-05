<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\LetterFormat;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LetterFormat>
 */
class LetterFormatFactory extends Factory
{
    protected $model = LetterFormat::class;

    public function definition(): array
    {
        $code = 'FMT_'.strtoupper(Str::random(5));

        return [
            'name' => 'Format Surat '.fake()->words(2, true),
            'code' => $code,
            'pattern' => '{PREFIX}/{SEQ}/{ROMAN_MONTH}/{YEAR}',
            'default_prefix' => $code,
            'padding_length' => 4,
            'reset_frequency' => 'yearly',
            'current_sequence' => 0,
            'last_reset_at' => now()->toDateString(),
            'is_active' => true,
        ];
    }
}
