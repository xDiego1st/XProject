<?php

namespace App\Services\CloudStorage\Responses;

class QuotaResponse
{
    public function __construct(
        public int $totalSpaceBytes,
        public int $usedSpaceBytes
    ) {}
}
