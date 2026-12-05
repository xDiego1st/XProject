<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

interface DashboardWidgetContract
{
    public function key(): string;

    public function title(): string;

    public function order(): int;

    public function canView(?Authenticatable $user = null): bool;

    public function view(): string;

    /**
     * @return array<string, mixed>
     */
    public function data(?Authenticatable $user = null): array;
}
