<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\DTO;

class BatchResolutionResult
{
    /**
     * @param  array<int, array<string, mixed>>  $existingByRowIndex
     * @param  array<int, array<string, array{old: mixed, new: mixed}>>  $diffsByRowIndex
     * @param  array<int, string>  $rowActionsByRowIndex
     * @param  array<int, array<string, array<int, array<string, mixed>>>>  $extraErrorsByRowIndex
     * @param  array<int, array<string, array<int, array<string, mixed>>>>  $extraWarningsByRowIndex
     * @param  array<int, array<string, mixed>>  $normalizedOverridesByRowIndex
     * @param  array<int, bool>  $forceSkipByRowIndex
     * @param  array<int, string>  $statusOverrideByRowIndex
     */
    public function __construct(
        public array $existingByRowIndex = [],
        public array $diffsByRowIndex = [],
        public array $rowActionsByRowIndex = [],
        public array $extraErrorsByRowIndex = [],
        public array $extraWarningsByRowIndex = [],
        public array $normalizedOverridesByRowIndex = [],
        public array $forceSkipByRowIndex = [],
        public array $statusOverrideByRowIndex = [],
    ) {}
}
