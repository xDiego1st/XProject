<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

interface FileScannerContract
{
    /**
     * @return array{clean: bool, status: string, threat: string|null, scanner: string, metadata: array<string, mixed>}
     */
    public function scan(string $absolutePath): array;
}
