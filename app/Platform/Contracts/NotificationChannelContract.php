<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

interface NotificationChannelContract
{
    public function channelKey(): string;

    /**
     * @param  array<string, mixed>|object  $payload
     * @return array{status: string, external_id: string|null, error: string|null, metadata: array<string, mixed>}
     */
    public function send(array|object $payload): array;
}
