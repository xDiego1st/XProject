<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

interface LookupReconciliationContract
{
    public function key(): string;

    /**
     * @param  array<string, mixed>  $context
     * @return array{matched: bool, resolved_value: mixed, candidates: array<int, array<string, mixed>>}
     */
    public function reconcile(mixed $rawValue, array $context = []): array;

    /**
     * Return canonical selectable lookup options for interactive reconciliation UIs.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function lookupOptions(string $scopeKey = ''): array;
}
