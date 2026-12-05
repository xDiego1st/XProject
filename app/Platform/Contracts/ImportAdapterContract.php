<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

interface ImportAdapterContract
{
    public function key(): string;

    public function label(): string;

    /**
     * @return array<string, array<string, mixed>>
     */
    public function targetColumns(): array;

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function validationRules(array $row = []): array;

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $context
     * @return array{inserted: int, updated: int, skipped: int, errors: array<int, array<string, mixed>>}
     */
    public function upsertBatch(array $rows, array $context = []): array;
}
