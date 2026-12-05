<?php

declare(strict_types=1);

namespace App\Platform\Iam\Dto;

class TraceStep
{
    public function __construct(
        public string $layer,
        public string $description,
        public mixed $result,
    ) {}
}
