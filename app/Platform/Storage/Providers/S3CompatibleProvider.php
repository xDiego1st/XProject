<?php

declare(strict_types=1);

namespace App\Platform\Storage\Providers;

use App\Models\CloudStorageConnection;
use App\Platform\Contracts\StorageProviderContract;
use App\Platform\Storage\Support\PathJail;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class S3CompatibleProvider implements StorageProviderContract
{
    public function __construct(
        protected CloudStorageConnection $connection,
    ) {}

    public function upload(string $remotePath, mixed $contents, array $options = []): bool
    {
        $resolvedPath = PathJail::resolve($remotePath, $this->connection->root_folder);
        $disk = $this->disk();

        if (is_resource($contents)) {
            $result = $disk->writeStream($resolvedPath, $contents, $options);

            return $result !== false;
        }

        if (is_string($contents) && ($options['from_file'] ?? false) === true && is_file($contents)) {
            $stream = fopen($contents, 'rb');
            if (! is_resource($stream)) {
                throw new RuntimeException("Tidak dapat membuka file sumber untuk upload S3: {$contents}");
            }

            try {
                $result = $disk->writeStream($resolvedPath, $stream);

                return $result !== false;
            } finally {
                fclose($stream);
            }
        }

        return (bool) $disk->put($resolvedPath, (string) $contents);
    }

    public function exists(string $remotePath): bool
    {
        $resolvedPath = PathJail::resolve($remotePath, $this->connection->root_folder);

        return $this->disk()->exists($resolvedPath);
    }

    public function streamDownload(string $remotePath, ?string $downloadName = null): StreamedResponse
    {
        $resolvedPath = PathJail::resolve($remotePath, $this->connection->root_folder);
        $disk = $this->disk();

        if (! $disk->exists($resolvedPath)) {
            throw new RuntimeException("Berkas [{$resolvedPath}] tidak ditemukan pada bucket S3.");
        }

        $stream = $disk->readStream($resolvedPath);
        if (! is_resource($stream)) {
            throw new RuntimeException("Gagal membuka stream baca S3 untuk [{$resolvedPath}].");
        }

        $safeName = $this->sanitizeDownloadName($downloadName ?: basename($resolvedPath));

        return response()->streamDownload(static function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }, $safeName, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function delete(string $remotePath): bool
    {
        $resolvedPath = PathJail::resolve($remotePath, $this->connection->root_folder);
        $disk = $this->disk();

        if (! $disk->exists($resolvedPath)) {
            return true;
        }

        return $disk->delete($resolvedPath);
    }

    public function healthCheck(): array
    {
        $start = microtime(true);

        try {
            $disk = $this->disk();
            $root = PathJail::normalizeRoot($this->connection->root_folder);
            $disk->files($root);
            $latencyMs = round((microtime(true) - $start) * 1000, 2);

            $credentials = is_array($this->connection->credentials_encrypted) ? $this->connection->credentials_encrypted : [];

            return [
                'healthy' => true,
                'status' => 'healthy',
                'latency_ms' => $latencyMs,
                'message' => 'Koneksi S3-Compatible berhasil diverifikasi.',
                'metadata' => [
                    'driver' => 's3',
                    'bucket' => $credentials['bucket'] ?? config('filesystems.disks.s3.bucket'),
                    'endpoint' => $credentials['endpoint'] ?? config('filesystems.disks.s3.endpoint'),
                    'root_folder' => $root,
                ],
            ];
        } catch (Throwable $e) {
            return [
                'healthy' => false,
                'status' => 'unhealthy',
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
                'message' => $e->getMessage(),
                'metadata' => ['driver' => 's3'],
            ];
        }
    }

    public function listDirectory(string $path = ''): array
    {
        $resolvedDir = $path === ''
            ? PathJail::normalizeRoot($this->connection->root_folder)
            : PathJail::assertWithinRoot($path, $this->connection->root_folder);

        $disk = $this->disk();
        $items = [];

        foreach ($disk->directories($resolvedDir) as $dirPath) {
            $items[] = [
                'id' => $dirPath,
                'name' => basename($dirPath),
                'path' => $dirPath,
                'mimeType' => 'inode/directory',
                'size' => null,
                'modifiedTime' => null,
                'is_folder' => true,
            ];
        }

        foreach ($disk->files($resolvedDir) as $filePath) {
            $items[] = [
                'id' => $filePath,
                'name' => basename($filePath),
                'path' => $filePath,
                'mimeType' => 'application/octet-stream',
                'size' => $disk->size($filePath),
                'modifiedTime' => date('c', $disk->lastModified($filePath)),
                'is_folder' => false,
            ];
        }

        return $items;
    }

    protected function disk(): Filesystem
    {
        $credentials = is_array($this->connection->credentials_encrypted) ? $this->connection->credentials_encrypted : [];

        // If an explicit disk name (e.g., 's3' during Storage::fake('s3') or configured disk) is requested without custom endpoint overrides
        $explicitDisk = (string) ($credentials['disk'] ?? '');
        if ($explicitDisk !== '' && config("filesystems.disks.{$explicitDisk}") !== null) {
            return Storage::disk($explicitDisk);
        }

        $key = (string) ($credentials['key'] ?? $credentials['access_key_id'] ?? '');
        $secret = (string) ($credentials['secret'] ?? $credentials['secret_access_key'] ?? '');
        $bucket = (string) ($credentials['bucket'] ?? '');

        if ($key === '' && $secret === '' && $bucket === '') {
            return Storage::disk('s3');
        }

        return Storage::build([
            'driver' => 's3',
            'key' => $key,
            'secret' => $secret,
            'region' => (string) ($credentials['region'] ?? 'us-east-1'),
            'bucket' => $bucket,
            'url' => $credentials['url'] ?? null,
            'endpoint' => ! empty($credentials['endpoint']) ? (string) $credentials['endpoint'] : null,
            'use_path_style_endpoint' => (bool) ($credentials['use_path_style_endpoint'] ?? (! empty($credentials['endpoint']))),
            'visibility' => 'private',
            'throw' => true,
        ]);
    }

    private function sanitizeDownloadName(string $name): string
    {
        $clean = str_replace(['"', '\\', '/', "\r", "\n", "\0"], '_', $name);

        return $clean !== '' ? $clean : 'download.bin';
    }
}
