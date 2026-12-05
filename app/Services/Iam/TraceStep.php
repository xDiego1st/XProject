<?php

namespace App\Services\Iam;

class TraceStep
{
    public function __construct(
        public string $layer,
        public string $description,
        public mixed $result,
    ) {}
}
