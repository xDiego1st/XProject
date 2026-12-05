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

class LocalStorageProvider implements StorageProviderContract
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
                throw new RuntimeException("Tidak dapat membuka file sumber untuk upload stream: {$contents}");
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
            throw new RuntimeException("Berkas [{$resolvedPath}] tidak ditemukan di penyimpanan lokal.");
        }

        $stream = $disk->readStream($resolvedPath);
        if (! is_resource($stream)) {
            throw new RuntimeException("Gagal membuka stream baca untuk berkas [{$resolvedPath}].");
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
            $diskName = $this->resolveDiskName();
            $disk = $this->disk();
            $root = PathJail::normalizeRoot($this->connection->root_folder);

            if ($root !== '' && ! $disk->exists($root)) {
                $disk->makeDirectory($root);
            }

            $probePath = PathJail::resolve('.healthcheck_probe_'.uniqid(), $this->connection->root_folder);
            $written = $disk->put($probePath, 'ok');
            if ($written) {
                $disk->delete($probePath);
            }

            $latencyMs = round((microtime(true) - $start) * 1000, 2);

            return [
                'healthy' => (bool) $written,
                'status' => $written ? 'healthy' : 'unhealthy',
                'latency_ms' => $latencyMs,
                'message' => $written ? "Disk lokal [{$diskName}] dapat diakses." : "Disk lokal [{$diskName}] gagal menulis probe.",
                'metadata' => [
                    'driver' => 'local',
                    'disk' => $diskName,
                    'root_folder' => $root,
                ],
            ];
        } catch (Throwable $e) {
            return [
                'healthy' => false,
                'status' => 'unhealthy',
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
                'message' => $e->getMessage(),
                'metadata' => ['driver' => 'local'],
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
                'mimeType' => $disk->mimeType($filePath) ?: 'application/octet-stream',
                'size' => $disk->size($filePath),
                'modifiedTime' => date('c', $disk->lastModified($filePath)),
                'is_folder' => false,
            ];
        }

        return $items;
    }

    protected function disk(): Filesystem
    {
        $diskName = $this->resolveDiskName();

        if (config("filesystems.disks.{$diskName}") !== null) {
            return Storage::disk($diskName);
        }

        $credentials = is_array($this->connection->credentials_encrypted) ? $this->connection->credentials_encrypted : [];
        $root = (string) ($credentials['root_path'] ?? storage_path('app/private'));

        return Storage::build([
            'driver' => 'local',
            'root' => $root,
            'visibility' => 'private',
            'throw' => false,
        ]);
    }

    protected function resolveDiskName(): string
    {
        $credentials = is_array($this->connection->credentials_encrypted) ? $this->connection->credentials_encrypted : [];
        $diskName = (string) ($credentials['disk'] ?? config('platform.storage.private_disk', 'private'));

        return $diskName !== '' ? $diskName : 'private';
    }

    private function sanitizeDownloadName(string $name): string
    {
        $clean = str_replace(['"', '\\', '/', "\r", "\n", "\0"], '_', $name);

        return $clean !== '' ? $clean : 'download.bin';
    }
}
