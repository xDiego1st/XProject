<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\DTO;

class BatchPersistResult
{
    /**
     * @param  array<int, array{status: string, record_id?: int|null, error?: string|null}>  $outcomesByStagingId
     */
    public function __construct(
        public array $outcomesByStagingId = [],
        public int $insertedCount = 0,
        public int $updatedCount = 0,
        public int $skippedCount = 0,
        public int $failedCount = 0,
    ) {}
}
