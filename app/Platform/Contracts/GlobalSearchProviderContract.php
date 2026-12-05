<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

use App\Models\User;

interface GlobalSearchProviderContract
{
    public function key(): string;

    public function label(): string;

    public function order(): int;

    public function canSearch(User $user): bool;

    /**
     * @return array<int, array{title: string, subtitle: string, url: string, icon: string, category: string}>
     */
    public function search(string $query, User $user, int $limit = 5): array;
}
