<?php

declare(strict_types=1);

namespace App\Platform\Storage;

use App\Models\CloudStorageConnection;
use App\Platform\Contracts\StorageProviderContract;
use App\Platform\Storage\Providers\GoogleDriveProvider;
use App\Platform\Storage\Providers\LocalStorageProvider;
use App\Platform\Storage\Providers\S3CompatibleProvider;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class CloudStorageManager
{
    public function driver(CloudStorageConnection $connection): StorageProviderContract
    {
        $driverKey = strtolower(trim((string) $connection->driver));

        return match ($driverKey) {
            'local', 'private', 'public' => new LocalStorageProvider($connection),
            's3', 's3_compatible', 'minio', 'r2', 'spaces' => new S3CompatibleProvider($connection),
            'gdrive', 'google_drive' => new GoogleDriveProvider($connection),
            default => throw new InvalidArgumentException("Driver cloud storage [{$connection->driver}] tidak didukung."),
        };
    }

    public function buildFilesystem(CloudStorageConnection $connection): Filesystem
    {
        $driverKey = strtolower(trim((string) $connection->driver));
        $credentials = is_array($connection->credentials_encrypted) ? $connection->credentials_encrypted : [];

        return match ($driverKey) {
            'local', 'private', 'public' => $this->buildLocalFilesystem($credentials),
            's3', 's3_compatible', 'minio', 'r2', 'spaces' => $this->buildS3Filesystem($credentials),
            default => throw new InvalidArgumentException("Driver [{$connection->driver}] tidak mendukung Flysystem adapter langsung tanpa wrapper."),
        };
    }

    /**
     * @return array{healthy: bool, status: string, latency_ms: float|null, message: string|null, metadata: array<string, mixed>}
     */
    public function checkHealth(CloudStorageConnection $connection): array
    {
        $result = $this->driver($connection)->healthCheck();

        $connection->forceFill([
            'health_status' => $result['healthy'] ? 'healthy' : 'unhealthy',
            'last_checked_at' => now(),
        ])->save();

        return $result;
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    protected function buildLocalFilesystem(array $credentials): Filesystem
    {
        $diskName = (string) ($credentials['disk'] ?? config('platform.storage.private_disk', 'private'));
        if ($diskName !== '' && config("filesystems.disks.{$diskName}") !== null) {
            return Storage::disk($diskName);
        }

        return Storage::build([
            'driver' => 'local',
            'root' => (string) ($credentials['root_path'] ?? storage_path('app/private')),
            'visibility' => 'private',
            'throw' => false,
        ]);
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    protected function buildS3Filesystem(array $credentials): Filesystem
    {
        $explicitDisk = (string) ($credentials['disk'] ?? '');
        if ($explicitDisk !== '' && config("filesystems.disks.{$explicitDisk}") !== null) {
            return Storage::disk($explicitDisk);
        }

        return Storage::build([
            'driver' => 's3',
            'key' => (string) ($credentials['key'] ?? $credentials['access_key_id'] ?? ''),
            'secret' => (string) ($credentials['secret'] ?? $credentials['secret_access_key'] ?? ''),
            'region' => (string) ($credentials['region'] ?? 'us-east-1'),
            'bucket' => (string) ($credentials['bucket'] ?? ''),
            'url' => $credentials['url'] ?? null,
            'endpoint' => ! empty($credentials['endpoint']) ? (string) $credentials['endpoint'] : null,
            'use_path_style_endpoint' => (bool) ($credentials['use_path_style_endpoint'] ?? (! empty($credentials['endpoint']))),
            'visibility' => 'private',
            'throw' => true,
        ]);
    }
}
