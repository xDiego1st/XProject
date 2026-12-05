<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

interface DatabaseInspectorDriverContract
{
    /**
     * @return array<string, mixed>
     */
    public function getOverviewMetrics(): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getActiveConnections(): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTableStats(): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getSlowQueries(int $limit = 50): array;

    /**
     * @return array<string, mixed>
     */
    public function explainReadOnly(string $sql): array;
}
