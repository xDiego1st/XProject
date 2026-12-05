<?php

declare(strict_types=1);

namespace App\Services\CloudStorage\Providers;

use App\Models\CloudStorageConnection;
use App\Platform\Storage\Providers\GoogleDriveProvider as PlatformGoogleDriveProvider;
use App\Services\CloudStorage\Contracts\CloudStorageProviderInterface;
use App\Services\CloudStorage\Responses\CloudFileResponse;
use App\Services\CloudStorage\Responses\ConnectionHealthResponse;
use App\Services\CloudStorage\Responses\QuotaResponse;
use Carbon\Carbon;
use Google\Client;
use Google\Http\MediaFileUpload;
use Google\Service\Drive;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class GoogleDriveProvider implements CloudStorageProviderInterface
{
    protected Client $client;

    protected ?CloudStorageConnection $connection = null;

    protected ?PlatformGoogleDriveProvider $platformProvider = null;

    public function __construct()
    {
        $this->client = new Client;
        $this->client->setApplicationName((string) config('app.name', 'ProjectStarter'));
        $this->client->addScope(Drive::DRIVE_FILE);
        $this->client->setAccessType('offline');
        $this->client->setPrompt('consent');
    }

    public function bindConnection(CloudStorageConnection $connection): self
    {
        $this->connection = $connection;
        $this->platformProvider = new PlatformGoogleDriveProvider($connection, $this->client);

        return $this;
    }

    public function setCredentials(array $credentials): self
    {
        if (! empty($credentials['client_id'])) {
            $this->client->setClientId((string) $credentials['client_id']);
        }
        if (! empty($credentials['client_secret'])) {
            $this->client->setClientSecret((string) $credentials['client_secret']);
        }
        if (! empty($credentials['redirect_uri'])) {
            $this->client->setRedirectUri((string) $credentials['redirect_uri']);
        }

        if (! empty($credentials['access_token'])) {
            $created = (int) ($credentials['created'] ?? time());
            $expiresIn = (int) ($credentials['expires_in'] ?? 3600);

            if ($this->connection && $this->connection->token_expires_at !== null) {
                $secondsRemaining = (int) now()->diffInSeconds($this->connection->token_expires_at, false);
                if ($secondsRemaining <= 0) {
                    $created = time() - 7200;
                    $expiresIn = 3600;
                } else {
                    $created = time();
                    $expiresIn = $secondsRemaining;
                }
            } elseif (! empty($credentials['token_expires_at'])) {
                $secondsRemaining = (int) now()->diffInSeconds(Carbon::parse((string) $credentials['token_expires_at']), false);
                if ($secondsRemaining <= 0) {
                    $created = time() - 7200;
                    $expiresIn = 3600;
                } else {
                    $created = time();
                    $expiresIn = $secondsRemaining;
                }
            }

            $this->client->setAccessToken([
                'access_token' => (string) $credentials['access_token'],
                'refresh_token' => $credentials['refresh_token'] ?? null,
                'created' => $created,
                'expires_in' => $expiresIn,
            ]);
        }

        return $this;
    }

    public function getAuthUrl(string $redirectUri, ?string $state = null): string
    {
        $this->client->setRedirectUri($redirectUri);
        if ($state !== null && $state !== '') {
            $this->client->setState($state);
        }

        return $this->client->createAuthUrl();
    }

    public function authenticate(string $authorizationCode): array
    {
        return $this->client->fetchAccessTokenWithAuthCode($authorizationCode);
    }

    public function upload(string $localFilePath, string $destinationPath, array $options = []): CloudFileResponse
    {
        $this->ensureFreshToken();

        if (! is_file($localFilePath) || ! is_readable($localFilePath)) {
            throw new RuntimeException("File sumber tidak dapat dibaca: {$localFilePath}");
        }

        $driveService = new Drive($this->client);
        $file = new Drive\DriveFile;
        $file->setName(basename($localFilePath));

        $folderId = $options['folder_id'] ?? $this->connection?->root_folder;
        if (! empty($folderId)) {
            if ($this->platformProvider) {
                $this->platformProvider->assertFolderWithinRoot((string) $folderId, $driveService);
            }
            $file->setParents([(string) $folderId]);
        }

        $chunkSizeBytes = 5 * 1024 * 1024;
        $this->client->setDefer(true);
        $request = $driveService->files->create($file);

        $media = new MediaFileUpload(
            $this->client,
            $request,
            mime_content_type($localFilePath) ?: 'application/octet-stream',
            null,
            true,
            $chunkSizeBytes
        );
        $media->setFileSize((int) filesize($localFilePath));

        $status = false;
        $handle = fopen($localFilePath, 'rb');
        if (! is_resource($handle)) {
            $this->client->setDefer(false);
            throw new RuntimeException("Gagal membuka stream file: {$localFilePath}");
        }

        try {
            while (! $status && ! feof($handle)) {
                $chunk = fread($handle, $chunkSizeBytes);
                if ($chunk === false) {
                    break;
                }
                $status = $media->nextChunk($chunk);
            }
        } finally {
            fclose($handle);
            $this->client->setDefer(false);
        }

        return new CloudFileResponse(
            cloudFileId: (string) ($status->id ?? ''),
            cloudFileUrl: (string) ($status->webViewLink ?? ''),
            cloudChecksum: (string) ($status->md5Checksum ?? ''),
            fileSizeBytes: (int) filesize($localFilePath)
        );
    }

    public function download(string $cloudFileId, string $localDestinationPath): bool
    {
        $this->ensureFreshToken();

        $fileId = trim($cloudFileId);
        if ($fileId === '' || str_contains($fileId, '..') || str_contains($fileId, '/') || str_contains($fileId, '\\')) {
            throw new \Illuminate\Auth\Access\AuthorizationException('Identifier berkas Google Drive tidak valid.');
        }

        $driveService = new Drive($this->client);
        if ($this->platformProvider && $this->connection?->root_folder) {
            $meta = $driveService->files->get($fileId, ['fields' => 'id, parents']);
            $parents = $meta->getParents() ?? [];
            $verified = in_array($this->connection->root_folder, $parents, true);
            if (! $verified) {
                foreach ($parents as $parentId) {
                    try {
                        $this->platformProvider->assertFolderWithinRoot((string) $parentId, $driveService);
                        $verified = true;
                        break;
                    } catch (\Illuminate\Auth\Access\AuthorizationException) {
                    }
                }
            }
            if (! $verified) {
                throw new \Illuminate\Auth\Access\AuthorizationException('Berkas berada di luar root_folder yang diizinkan.');
            }
        }

        $response = $driveService->files->get($fileId, ['alt' => 'media']);
        $body = $response->getBody();

        $handle = fopen($localDestinationPath, 'wb');
        if (! is_resource($handle)) {
            return false;
        }

        try {
            while (! $body->eof()) {
                fwrite($handle, $body->read(8192));
            }

            return true;
        } finally {
            fclose($handle);
        }
    }

    public function delete(string $cloudFileId): bool
    {
        if ($this->platformProvider) {
            return $this->platformProvider->delete($cloudFileId);
        }

        $this->ensureFreshToken();

        $driveService = new Drive($this->client);
        try {
            $driveService->files->delete(trim($cloudFileId));

            return true;
        } catch (\Exception $e) {
            Log::error('GDrive delete failed', ['error' => $e->getMessage()]);

            return false;
        }
    }

    public function testConnection(): ConnectionHealthResponse
    {
        $start = microtime(true);
        try {
            $this->ensureFreshToken();
            $driveService = new Drive($this->client);
            $driveService->about->get(['fields' => 'user']);
            $latency = (int) ((microtime(true) - $start) * 1000);

            return new ConnectionHealthResponse(true, $latency, 200);
        } catch (\Google\Service\Exception $e) {
            return new ConnectionHealthResponse(false, 0, (int) $e->getCode());
        } catch (\Exception) {
            return new ConnectionHealthResponse(false, 0, 500);
        }
    }

    public function getQuota(): QuotaResponse
    {
        $this->ensureFreshToken();
        $driveService = new Drive($this->client);
        $about = $driveService->about->get(['fields' => 'storageQuota']);
        $quota = $about->getStorageQuota();

        return new QuotaResponse(
            totalSpaceBytes: (int) $quota->getLimit(),
            usedSpaceBytes: (int) $quota->getUsage()
        );
    }

    public function listDirectory(?string $folderId = null): array
    {
        if ($this->platformProvider) {
            return $this->platformProvider->listDirectory((string) ($folderId ?? ''));
        }

        $this->ensureFreshToken();
        $driveService = new Drive($this->client);
        $targetId = str_replace(['\\', "'"], ['\\\\', "\\'"], (string) ($folderId ?: 'root'));
        $q = "'{$targetId}' in parents and trashed = false";
        $results = $driveService->files->listFiles([
            'q' => $q,
            'fields' => 'files(id, name, mimeType, webViewLink, size, modifiedTime)',
        ]);

        $files = [];
        foreach ($results->getFiles() as $file) {
            $files[] = [
                'id' => $file->getId(),
                'name' => $file->getName(),
                'mimeType' => $file->getMimeType(),
                'webViewLink' => $file->getWebViewLink(),
                'size' => $file->getSize(),
                'modifiedTime' => $file->getModifiedTime(),
                'is_folder' => $file->getMimeType() === 'application/vnd.google-apps.folder',
            ];
        }

        return $files;
    }

    public function getOrCreateFolder(string $folderName, ?string $parentId = null): string
    {
        if ($this->platformProvider) {
            return $this->platformProvider->getOrCreateFolder($folderName, $parentId);
        }

        $this->ensureFreshToken();
        $driveService = new Drive($this->client);

        $escapedName = str_replace(['\\', "'"], ['\\\\', "\\'"], $folderName);
        $escapedParent = str_replace(['\\', "'"], ['\\\\', "\\'"], (string) ($parentId ?: 'root'));

        $q = "mimeType='application/vnd.google-apps.folder' and name='{$escapedName}' and '{$escapedParent}' in parents and trashed=false";

        $results = $driveService->files->listFiles([
            'q' => $q,
            'spaces' => 'drive',
            'fields' => 'files(id, name)',
        ]);

        if (count($results->getFiles()) > 0) {
            return (string) $results->getFiles()[0]->getId();
        }

        $fileMetadata = new Drive\DriveFile([
            'name' => $folderName,
            'mimeType' => 'application/vnd.google-apps.folder',
        ]);

        if ($parentId) {
            $fileMetadata->setParents([$parentId]);
        }

        $folder = $driveService->files->create($fileMetadata, ['fields' => 'id']);

        return (string) $folder->id;
    }

    protected function ensureFreshToken(): void
    {
        if ($this->platformProvider) {
            $this->platformProvider->ensureValidAccessToken();
        }
    }
}
