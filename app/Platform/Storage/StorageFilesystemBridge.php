<?php

declare(strict_types=1);

namespace App\Platform\Storage;

use App\Models\CloudStorageConnection;
use App\Platform\Contracts\StorageProviderContract;
use App\Platform\Storage\Providers\GoogleDriveProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\FilesystemAdapter;
use League\Flysystem\Config;
use League\Flysystem\DirectoryAttributes;
use League\Flysystem\FileAttributes;
use League\Flysystem\Filesystem as Flysystem;
use League\Flysystem\FilesystemAdapter as FlysystemAdapter;
use League\Flysystem\UnableToCopyFile;
use League\Flysystem\UnableToDeleteDirectory;
use League\Flysystem\UnableToDeleteFile;
use League\Flysystem\UnableToMoveFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToWriteFile;
use League\Flysystem\Visibility;
use Throwable;

/**
 * Bridges Platform StorageProviderContract drivers (Local, S3-Compatible, Google Drive)
 * into Laravel's native Storage::extend() / Flysystem FilesystemAdapter.
 */
final class StorageFilesystemBridge implements FlysystemAdapter
{
    public function __construct(
        private readonly StorageProviderContract $provider,
    ) {}

    /**
     * @param  array<string, mixed>  $config
     */
    public static function make(Application $app, array $config, string $driver): FilesystemAdapter
    {
        if (isset($config['provider']) && $config['provider'] instanceof StorageProviderContract) {
            $provider = $config['provider'];
        } else {
            $connection = self::resolveConnection($config, $driver);
            $provider = $app->make(CloudStorageManager::class)->driver($connection);
        }

        $adapter = new self($provider);
        $flysystem = new Flysystem($adapter, $config);

        return new FilesystemAdapter($flysystem, $adapter, $config);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function resolveConnection(array $config, string $driver): CloudStorageConnection
    {
        if (isset($config['connection']) && $config['connection'] instanceof CloudStorageConnection) {
            return $config['connection'];
        }

        if (! empty($config['connection_id'])) {
            return CloudStorageConnection::findOrFail((int) $config['connection_id']);
        }

        $credentials = $config;
        unset($credentials['driver'], $credentials['connection'], $credentials['connection_id'], $credentials['provider'], $credentials['root_folder']);

        if ($driver === 'local' && empty($credentials['disk']) && ! empty($config['root'])) {
            $credentials['root_path'] = (string) $config['root'];
        }

        $connection = new CloudStorageConnection;
        $connection->driver = $driver;
        $connection->name = (string) ($config['name'] ?? 'Bridge '.strtoupper($driver));
        $connection->root_folder = isset($config['root_folder']) ? (string) $config['root_folder'] : null;
        $connection->is_active = true;
        $connection->credentials_encrypted = $credentials;

        return $connection;
    }

    public function fileExists(string $path): bool
    {
        return $this->provider->exists($path);
    }

    public function directoryExists(string $path): bool
    {
        try {
            $this->provider->listDirectory($path);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function write(string $path, string $contents, Config $config): void
    {
        if (! $this->provider->upload($path, $contents, $config->toArray())) {
            throw UnableToWriteFile::atLocation($path, 'Provider upload returned false.');
        }
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        if (! $this->provider->upload($path, $contents, $config->toArray())) {
            throw UnableToWriteFile::atLocation($path, 'Provider stream upload returned false.');
        }
    }

    public function read(string $path): string
    {
        try {
            $response = $this->provider->streamDownload($path);

            ob_start();
            try {
                $response->sendContent();
                $content = ob_get_clean();
            } catch (Throwable $e) {
                ob_end_clean();
                throw $e;
            }

            return $content === false ? '' : $content;
        } catch (Throwable $e) {
            throw UnableToReadFile::fromLocation($path, $e->getMessage(), $e);
        }
    }

    public function readStream(string $path)
    {
        $stream = fopen('php://temp/maxmemory:2097152', 'rb+');

        if (! is_resource($stream)) {
            throw UnableToReadFile::fromLocation($path, 'Unable to open temporary stream.');
        }

        try {
            $response = $this->provider->streamDownload($path);

            // Stream in 64 KB chunks into temp stream (spills to disk > 2 MB) to prevent OOM on large files.
            ob_start(static function (string $chunk) use ($stream): string {
                if ($chunk !== '') {
                    fwrite($stream, $chunk);
                }

                return '';
            }, 65536);

            try {
                $response->sendContent();
                ob_end_clean();
            } catch (Throwable $e) {
                if (ob_get_level() > 0) {
                    ob_end_clean();
                }
                throw $e;
            }

            rewind($stream);

            return $stream;
        } catch (Throwable $e) {
            fclose($stream);
            throw UnableToReadFile::fromLocation($path, $e->getMessage(), $e);
        }
    }

    public function delete(string $path): void
    {
        if (! $this->provider->delete($path)) {
            throw UnableToDeleteFile::atLocation($path, 'Provider delete returned false.');
        }
    }

    public function deleteDirectory(string $path): void
    {
        try {
            foreach ($this->provider->listDirectory($path) as $entry) {
                $entryPath = (string) ($entry['path'] ?? $entry['id'] ?? '');
                if ($entryPath === '') {
                    continue;
                }
                if (! empty($entry['is_folder'])) {
                    $this->deleteDirectory($entryPath);
                } else {
                    $this->provider->delete($entryPath);
                }
            }
        } catch (Throwable $e) {
            throw UnableToDeleteDirectory::atLocation($path, $e->getMessage(), $e);
        }
    }

    public function createDirectory(string $path, Config $config): void
    {
        if ($this->provider instanceof GoogleDriveProvider) {
            $folderName = basename(trim($path, '/'));
            if ($folderName !== '') {
                $this->provider->getOrCreateFolder($folderName);
            }
        }
    }

    public function setVisibility(string $path, string $visibility): void
    {
        // Platform storage connections remain private-by-default.
    }

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($path, visibility: Visibility::PRIVATE);
    }

    public function mimeType(string $path): FileAttributes
    {
        $meta = $this->findEntryMetadata($path);

        return new FileAttributes(
            $path,
            mimeType: isset($meta['mimeType']) ? (string) $meta['mimeType'] : 'application/octet-stream',
        );
    }

    public function lastModified(string $path): FileAttributes
    {
        $meta = $this->findEntryMetadata($path);
        $timestamp = isset($meta['modifiedTime']) && is_string($meta['modifiedTime'])
            ? (strtotime($meta['modifiedTime']) ?: time())
            : time();

        return new FileAttributes($path, lastModified: $timestamp);
    }

    public function fileSize(string $path): FileAttributes
    {
        $meta = $this->findEntryMetadata($path);
        if (isset($meta['size']) && is_numeric($meta['size'])) {
            return new FileAttributes($path, fileSize: (int) $meta['size']);
        }

        // Count bytes in O(1) memory using a chunked output buffer callback instead of buffering whole file in RAM.
        $bytes = 0;
        try {
            $response = $this->provider->streamDownload($path);

            ob_start(static function (string $chunk) use (&$bytes): string {
                $bytes += strlen($chunk);

                return '';
            }, 65536);

            try {
                $response->sendContent();
                ob_end_clean();
            } catch (Throwable $e) {
                if (ob_get_level() > 0) {
                    ob_end_clean();
                }
                throw $e;
            }
        } catch (Throwable $e) {
            throw UnableToReadFile::fromLocation($path, $e->getMessage(), $e);
        }

        return new FileAttributes($path, fileSize: $bytes);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        foreach ($this->provider->listDirectory($path) as $entry) {
            $entryPath = (string) ($entry['path'] ?? $entry['id'] ?? '');
            if ($entryPath === '') {
                continue;
            }

            $lastModified = isset($entry['modifiedTime']) && is_string($entry['modifiedTime'])
                ? (strtotime($entry['modifiedTime']) ?: null)
                : null;

            if (! empty($entry['is_folder'])) {
                yield new DirectoryAttributes($entryPath, Visibility::PRIVATE, $lastModified);
                if ($deep) {
                    yield from $this->listContents($entryPath, true);
                }
            } else {
                yield new FileAttributes(
                    $entryPath,
                    isset($entry['size']) && is_numeric($entry['size']) ? (int) $entry['size'] : null,
                    Visibility::PRIVATE,
                    $lastModified,
                    isset($entry['mimeType']) ? (string) $entry['mimeType'] : null,
                );
            }
        }
    }

    public function move(string $source, string $destination, Config $config): void
    {
        try {
            $this->copy($source, $destination, $config);
            $this->delete($source);
        } catch (Throwable $e) {
            throw UnableToMoveFile::fromLocationTo($source, $destination, $e);
        }
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        try {
            $stream = $this->readStream($source);
            try {
                $this->writeStream($destination, $stream, $config);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        } catch (Throwable $e) {
            throw UnableToCopyFile::fromLocationTo($source, $destination, $e);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findEntryMetadata(string $path): ?array
    {
        $dir = dirname(str_replace('\\', '/', $path));
        $dir = $dir === '.' || $dir === '/' ? '' : $dir;
        $base = basename($path);

        try {
            foreach ($this->provider->listDirectory($dir) as $entry) {
                if (($entry['path'] ?? null) === $path || ($entry['name'] ?? null) === $base || ($entry['id'] ?? null) === $path) {
                    return $entry;
                }
            }
        } catch (Throwable) {
        }

        return null;
    }
}
