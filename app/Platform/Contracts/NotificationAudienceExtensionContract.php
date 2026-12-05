<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

interface NotificationAudienceExtensionContract
{
    public function key(): string;

    public function label(): string;

    /**
     * @param  array<string, mixed>  $criteria
     * @return iterable<int, mixed>
     */
    public function resolveRecipients(array $criteria = []): iterable;
}
