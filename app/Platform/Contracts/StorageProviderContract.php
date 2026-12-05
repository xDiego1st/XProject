<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

use Symfony\Component\HttpFoundation\StreamedResponse;

interface StorageProviderContract
{
    /**
     * @param  resource|string  $contents
     * @param  array<string, mixed>  $options
     */
    public function upload(string $remotePath, mixed $contents, array $options = []): bool;

    public function exists(string $remotePath): bool;

    public function streamDownload(string $remotePath, ?string $downloadName = null): StreamedResponse;

    public function delete(string $remotePath): bool;

    /**
     * @return array{healthy: bool, status: string, latency_ms: float|null, message: string|null, metadata: array<string, mixed>}
     */
    public function healthCheck(): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listDirectory(string $path = ''): array;
}
