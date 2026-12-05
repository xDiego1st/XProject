<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

use App\Models\User;

interface ReportSourceContract
{
    public function key(): string;

    public function label(): string;

    public function description(): string;

    public function requiredPermission(): string;

    public function canAccess(User $user): bool;

    /**
     * Map of column_key => Column Header Label.
     *
     * @return array<string, string>
     */
    public function columns(): array;

    /**
     * Stream associative rows for the requested actor and filters.
     *
     * @param  array<string, mixed>  $filters
     * @return iterable<int, array<string, mixed>>
     */
    public function rows(User $actor, array $filters = []): iterable;
}
