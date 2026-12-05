<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\DTO;

use App\Extensions\ImportExport\Enums\MappingConfidenceTier;

class MappingSuggestion
{
    /**
     * @param  array<int, string>  $sampleValues
     * @param  array<int, string>  $warnings
     */
    public function __construct(
        public readonly int $columnIndex,
        public readonly string $columnLetter,
        public readonly string $sourceHeader,
        public readonly string $normalizedHeader,
        public readonly string $action,
        public readonly ?string $targetFieldKey,
        public readonly ?string $suggestedFieldKey,
        public readonly int $confidenceScore,
        public readonly MappingConfidenceTier $confidenceTier,
        public readonly string $matchReason,
        public readonly string $inferredType = 'text',
        public readonly array $sampleValues = [],
        public readonly array $warnings = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'column_index' => $this->columnIndex,
            'column_letter' => $this->columnLetter,
            'source_header' => $this->sourceHeader,
            'normalized_header' => $this->normalizedHeader,
            'action' => $this->action,
            'target_field_key' => $this->targetFieldKey,
            'suggested_field_key' => $this->suggestedFieldKey,
            'confidence_score' => $this->confidenceScore,
            'confidence_tier' => $this->confidenceTier->value,
            'match_reason' => $this->matchReason,
            'inferred_data_type' => $this->inferredType,
            'sample_values' => $this->sampleValues,
            'warnings' => $this->warnings,
        ];
    }
}
