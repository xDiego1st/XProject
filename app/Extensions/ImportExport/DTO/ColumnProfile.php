<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\DTO;

class ColumnProfile
{
    /**
     * @param  array<int, string>  $sampleValues
     */
    public function __construct(
        public readonly int $columnIndex,
        public readonly string $columnLetter,
        public readonly string $rawHeader,
        public readonly string $normalizedHeader,
        public readonly int $nonNullCount,
        public readonly int $totalSampled,
        public readonly float $emptyRate,
        public readonly float $uniqueRate,
        public readonly string $inferredType,
        public readonly bool $hasLeadingZero = false,
        public readonly bool $hasScientificNotationWarning = false,
        public readonly bool $hasFormulaCells = false,
        public readonly bool $hasFormulaErrors = false,
        public readonly bool $isHiddenColumn = false,
        public readonly bool $isSequentialNumber = false,
        public readonly array $sampleValues = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'column_index' => $this->columnIndex,
            'column_letter' => $this->columnLetter,
            'raw_header' => $this->rawHeader,
            'normalized_header' => $this->normalizedHeader,
            'non_null_count' => $this->nonNullCount,
            'total_sampled' => $this->totalSampled,
            'empty_rate' => $this->emptyRate,
            'unique_rate' => $this->uniqueRate,
            'inferred_type' => $this->inferredType,
            'has_leading_zero' => $this->hasLeadingZero,
            'has_scientific_notation_warning' => $this->hasScientificNotationWarning,
            'has_formula_cells' => $this->hasFormulaCells,
            'has_formula_errors' => $this->hasFormulaErrors,
            'is_hidden_column' => $this->isHiddenColumn,
            'is_sequential_number' => $this->isSequentialNumber,
            'sample_values' => $this->sampleValues,
        ];
    }
}
