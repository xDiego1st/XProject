<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\DTO;

use App\Extensions\ImportExport\Enums\ImportStrategy;
use App\Extensions\ImportExport\Models\ImportJob;
use App\Models\User;

class ImportContext
{
    /**
     * @param  array<string, array<string, mixed>>  $lookupOverrides
     * @param  array<string, mixed>  $options
     * @param  array<int, string>  $mappedFieldKeys
     */
    public function __construct(
        public readonly ImportJob $job,
        public readonly ?User $actor,
        public readonly string $scopeKey,
        public readonly ImportStrategy $strategy,
        public readonly bool $isDryRun = false,
        public readonly array $lookupOverrides = [],
        public readonly array $options = [],
        public readonly array $mappedFieldKeys = [],
    ) {}

    public function isFieldMapped(string $fieldKey): bool
    {
        return in_array($fieldKey, $this->mappedFieldKeys, true);
    }
}
