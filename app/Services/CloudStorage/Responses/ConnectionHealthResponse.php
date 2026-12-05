<?php

namespace App\Services\CloudStorage\Responses;

class ConnectionHealthResponse
{
    public function __construct(
        public bool $isHealthy,
        public int $latencyMs,
        public ?int $statusCode = null
    ) {}
}
