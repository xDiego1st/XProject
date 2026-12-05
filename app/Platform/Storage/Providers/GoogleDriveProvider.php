<?php

declare(strict_types=1);

namespace App\Platform\Storage\Providers;

use App\Models\CloudStorageConnection;
use App\Platform\Contracts\StorageProviderContract;
use App\Platform\Storage\Support\PathJail;
use Closure;
use Google\Client;
use Google\Http\MediaFileUpload;
use Google\Service\Drive;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class GoogleDriveProvider implements StorageProviderContract
{
    protected Client $client;

    /**
     * @var (Closure(string, CloudStorageConnection): array<string, mixed>)|null
     */
    protected ?Closure $tokenRefresher = null;

    public function __construct(
        protected CloudStorageConnection $connection,
        ?Client $client = null,
        ?callable $tokenRefresher = null,
    ) {
        $this->client = $client ?? $this->makeDefaultClient();
        $this->tokenRefresher = $tokenRefresher ? Closure::fromCallable($tokenRefresher) : null;
        $this->hydrateClientFromConnection();
    }

    public function setTokenRefresher(?callable $refresher): self
    {
        $this->tokenRefresher = $refresher ? Closure::fromCallable($refresher) : null;

        return $this;
    }

    public function getClient(): Client
    {
        return $this->client;
    }

    public function getAuthUrl(string $redirectUri, ?string $state = null): string
    {
        $this->client->setRedirectUri($redirectUri);
        if ($state !== null && $state !== '') {
            $this->client->setState($state);
        }

        return $this->client->createAuthUrl();
    }

    /**
     * @return array<string, mixed>
     */
    public function authenticate(string $authorizationCode): array
    {
        return $this->client->fetchAccessTokenWithAuthCode($authorizationCode);
    }

    public function ensureValidAccessToken(): void
    {
        $credentials = is_array($this->connection->credentials_encrypted)
            ? $this->connection->credentials_encrypted
            : [];

        $accessToken = (string) ($credentials['access_token'] ?? '');
        $refreshToken = (string) ($credentials['refresh_token'] ?? '');
        $expiresAt = $this->connection->token_expires_at;

        $isExpired = $accessToken === ''
            || ($expiresAt !== null && $expiresAt->lte(now()->addSeconds(60)))
            || ($expiresAt === null && $refreshToken !== '');

        if (! $isExpired) {
            return;
        }

        if ($refreshToken === '') {
            if ($accessToken === '') {
                throw new RuntimeException('Koneksi Google Drive tidak memiliki access_token maupun refresh_token yang valid.');
            }

            return;
        }

        $refreshed = $this->tokenRefresher
            ? ($this->tokenRefresher)($refreshToken, $this->connection)
            : $this->client->fetchAccessTokenWithRefreshToken($refreshToken);

        if (! is_array($refreshed) || isset($refreshed['error']) || empty($refreshed['access_token'])) {
            $errorMsg = is_array($refreshed)
                ? (string) ($refreshed['error_description'] ?? $refreshed['error'] ?? 'Unknown refresh error')
                : 'Empty token response';

            throw new RuntimeException("Gagal me-refresh access token Google Drive: {$errorMsg}");
        }

        $expiresIn = max(60, (int) ($refreshed['expires_in'] ?? 3600));
        $newExpiresAt = now()->addSeconds($expiresIn);

        $updatedCredentials = array_merge($credentials, [
            'access_token' => (string) $refreshed['access_token'],
            'refresh_token' => (string) ($refreshed['refresh_token'] ?? $refreshToken),
        ]);

        $this->connection->forceFill([
            'credentials_encrypted' => $updatedCredentials,
            'token_expires_at' => $newExpiresAt,
            'health_status' => 'healthy',
            'last_checked_at' => now(),
        ])->save();

        $this->client->setAccessToken([
            'access_token' => $updatedCredentials['access_token'],
            'refresh_token' => $updatedCredentials['refresh_token'],
            'created' => time(),
            'expires_in' => $expiresIn,
        ]);
    }

    public function upload(string $remotePath, mixed $contents, array $options = []): bool
    {
        $this->ensureValidAccessToken();

        $driveService = new Drive($this->client);
        $safeRemoteName = basename(PathJail::assertSafeRelativePath($remotePath));

        $file = new Drive\DriveFile;
        $file->setName($safeRemoteName !== '' ? $safeRemoteName : 'upload.bin');

        $parentId = ! empty($options['folder_id'])
            ? (string) $options['folder_id']
            : ($this->connection->root_folder ?: null);

        if ($parentId !== null && $parentId !== '') {
            $this->assertFolderWithinRoot($parentId, $driveService);
            $file->setParents([$parentId]);
        }

        $stream = null;
        $shouldCloseStream = false;

        try {
            if (is_resource($contents)) {
                $stream = $contents;
            } elseif (is_string($contents) && ($options['from_file'] ?? false) === true && is_file($contents)) {
                $stream = fopen($contents, 'rb');
                $shouldCloseStream = true;
            } else {
                $stream = fopen('php://temp', 'rb+');
                if (is_resource($stream)) {
                    fwrite($stream, (string) $contents);
                    rewind($stream);
                    $shouldCloseStream = true;
                }
            }

            if (! is_resource($stream)) {
                throw new RuntimeException('Gagal membuka stream unggahan untuk Google Drive.');
            }

            $stat = fstat($stream);
            $fileSize = is_array($stat) ? (int) ($stat['size'] ?? 0) : 0;

            $chunkSizeBytes = 5 * 1024 * 1024;
            $this->client->setDefer(true);
            $request = $driveService->files->create($file);

            $media = new MediaFileUpload(
                $this->client,
                $request,
                (string) ($options['mime_type'] ?? 'application/octet-stream'),
                null,
                true,
                $chunkSizeBytes
            );
            $media->setFileSize($fileSize);

            $status = false;
            while (! $status && ! feof($stream)) {
                $chunk = fread($stream, $chunkSizeBytes);
                if ($chunk === false) {
                    break;
                }
                $status = $media->nextChunk($chunk);
            }

            $this->client->setDefer(false);

            return $status !== false;
        } finally {
            $this->client->setDefer(false);
            if ($shouldCloseStream && is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    public function exists(string $remotePath): bool
    {
        $this->ensureValidAccessToken();

        $driveService = new Drive($this->client);
        $fileId = trim($remotePath);
        if ($fileId === '' || str_contains($fileId, '..') || str_contains($fileId, '/') || str_contains($fileId, '\\')) {
            return false;
        }

        try {
            $file = $driveService->files->get($fileId, ['fields' => 'id, trashed, parents']);
            if (! $file || $file->getTrashed()) {
                return false;
            }

            $this->assertFileMetaWithinRoot($file, $driveService);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function streamDownload(string $remotePath, ?string $downloadName = null): StreamedResponse
    {
        $this->ensureValidAccessToken();

        $driveService = new Drive($this->client);
        $fileId = trim($remotePath);

        if ($fileId === '' || str_contains($fileId, '..') || str_contains($fileId, '/')) {
            throw new AuthorizationException('Identifier berkas Google Drive tidak valid.');
        }

        $meta = $driveService->files->get($fileId, ['fields' => 'id, name, parents']);
        if ($this->connection->root_folder) {
            $parents = $meta->getParents() ?? [];
            $withinRoot = in_array($this->connection->root_folder, $parents, true);
            if (! $withinRoot) {
                $verified = false;
                foreach ($parents as $parentId) {
                    try {
                        $this->assertFolderWithinRoot((string) $parentId, $driveService);
                        $verified = true;
                        break;
                    } catch (AuthorizationException) {
                    }
                }
                if (! $verified) {
                    throw new AuthorizationException('Berkas berada di luar root_folder yang diizinkan.');
                }
            }
        }

        $response = $driveService->files->get($fileId, ['alt' => 'media']);
        $body = $response->getBody();
        $safeName = $this->sanitizeDownloadName($downloadName ?: ($meta->getName() ?: 'gdrive-file'));

        return response()->streamDownload(static function () use ($body): void {
            while (! $body->eof()) {
                echo $body->read(8192);
            }
        }, $safeName, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function delete(string $remotePath): bool
    {
        $this->ensureValidAccessToken();

        $fileId = trim($remotePath);
        if ($fileId === '' || str_contains($fileId, '..') || str_contains($fileId, '/') || str_contains($fileId, '\\')) {
            throw new AuthorizationException('Identifier berkas Google Drive tidak valid.');
        }

        $driveService = new Drive($this->client);
        $meta = $driveService->files->get($fileId, ['fields' => 'id, parents']);
        $this->assertFileMetaWithinRoot($meta, $driveService);

        try {
            $driveService->files->delete($fileId);

            return true;
        } catch (Throwable $e) {
            Log::error('Google Drive delete failed', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Verify that a Google Drive file's parent hierarchy is strictly inside configured root_folder.
     *
     * @throws AuthorizationException
     */
    protected function assertFileMetaWithinRoot(Drive\DriveFile $meta, Drive $driveService): void
    {
        $rootFolder = trim((string) ($this->connection->root_folder ?? ''));
        if ($rootFolder === '' || $rootFolder === 'root') {
            return;
        }

        $parents = $meta->getParents() ?? [];
        if (in_array($rootFolder, $parents, true)) {
            return;
        }

        foreach ($parents as $parentId) {
            try {
                $this->assertFolderWithinRoot((string) $parentId, $driveService);

                return;
            } catch (AuthorizationException) {
            }
        }

        throw new AuthorizationException('Berkas berada di luar root_folder yang diizinkan.');
    }

    public function healthCheck(): array
    {
        $start = microtime(true);

        try {
            $this->ensureValidAccessToken();
            $driveService = new Drive($this->client);
            $about = $driveService->about->get(['fields' => 'user,storageQuota']);
            $latencyMs = round((microtime(true) - $start) * 1000, 2);

            $quota = $about->getStorageQuota();

            return [
                'healthy' => true,
                'status' => 'healthy',
                'latency_ms' => $latencyMs,
                'message' => 'Koneksi Google Drive aktif.',
                'metadata' => [
                    'driver' => 'gdrive',
                    'user_email' => $about->getUser()?->getEmailAddress(),
                    'quota_limit' => $quota ? (int) $quota->getLimit() : 0,
                    'quota_used' => $quota ? (int) $quota->getUsage() : 0,
                ],
            ];
        } catch (Throwable $e) {
            return [
                'healthy' => false,
                'status' => 'unhealthy',
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
                'message' => $e->getMessage(),
                'metadata' => ['driver' => 'gdrive'],
            ];
        }
    }

    public function listDirectory(string $path = ''): array
    {
        $this->ensureValidAccessToken();
        $driveService = new Drive($this->client);

        $rootFolder = trim((string) ($this->connection->root_folder ?? ''));
        $targetFolder = trim($path);

        if ($targetFolder !== '') {
            if (str_contains($targetFolder, '..') || str_contains($targetFolder, '/') || str_contains($targetFolder, '\\') || str_contains($targetFolder, "\0")) {
                throw new AuthorizationException('Folder ID Google Drive mengandung karakter ilegal.');
            }
            $this->assertFolderWithinRoot($targetFolder, $driveService);
        } elseif ($rootFolder !== '') {
            $targetFolder = $rootFolder;
        } else {
            $targetFolder = 'root';
        }

        $escapedId = $this->escapeQueryLiteral($targetFolder);
        $q = "'{$escapedId}' in parents and trashed = false";

        $results = $driveService->files->listFiles([
            'q' => $q,
            'fields' => 'files(id, name, mimeType, webViewLink, size, modifiedTime)',
        ]);

        $files = [];
        foreach ($results->getFiles() as $file) {
            $files[] = [
                'id' => $file->getId(),
                'name' => $file->getName(),
                'path' => $file->getId(),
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
        $this->ensureValidAccessToken();
        $driveService = new Drive($this->client);

        $resolvedParent = $parentId ?: ($this->connection->root_folder ?: 'root');
        if ($this->connection->root_folder && $resolvedParent !== 'root') {
            $this->assertFolderWithinRoot($resolvedParent, $driveService);
        }

        $escapedName = $this->escapeQueryLiteral($folderName);
        $escapedParent = $this->escapeQueryLiteral($resolvedParent);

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

        if ($resolvedParent !== 'root') {
            $fileMetadata->setParents([$resolvedParent]);
        }

        $folder = $driveService->files->create($fileMetadata, ['fields' => 'id']);

        return (string) $folder->id;
    }

    /**
     * Enforce root_folder jail by verifying ancestor chain up to configured root_folder.
     *
     * @throws AuthorizationException
     */
    public function assertFolderWithinRoot(string $folderId, ?Drive $driveService = null): void
    {
        $rootFolder = trim((string) ($this->connection->root_folder ?? ''));
        if ($rootFolder === '' || $rootFolder === 'root') {
            return;
        }

        if ($folderId === $rootFolder) {
            return;
        }

        if ($folderId === 'root' || str_contains($folderId, '..') || str_contains($folderId, '/') || str_contains($folderId, '\\')) {
            throw new AuthorizationException('Akses folder di luar root_folder yang dikonfigurasi ditolak.');
        }

        $drive = $driveService ?? new Drive($this->client);
        $currentId = $folderId;
        $visited = [];

        for ($depth = 0; $depth < 20; $depth++) {
            if (isset($visited[$currentId])) {
                break;
            }
            $visited[$currentId] = true;

            try {
                $meta = $drive->files->get($currentId, ['fields' => 'id, parents']);
            } catch (Throwable) {
                throw new AuthorizationException('Folder target tidak dapat diverifikasi di dalam root_folder.');
            }

            $parents = $meta->getParents() ?? [];
            if (in_array($rootFolder, $parents, true)) {
                return;
            }

            if (empty($parents) || in_array('root', $parents, true)) {
                throw new AuthorizationException('Folder target berada di luar root_folder yang dikonfigurasi.');
            }

            $currentId = (string) $parents[0];
        }

        throw new AuthorizationException('Hierarki folder melampaui batas atau berada di luar root_folder.');
    }

    protected function makeDefaultClient(): Client
    {
        $client = new Client;
        $client->setApplicationName((string) config('app.name', 'ProjectStarter'));
        $client->addScope(Drive::DRIVE_FILE);
        $client->setAccessType('offline');
        $client->setPrompt('consent');

        return $client;
    }

    protected function hydrateClientFromConnection(): void
    {
        $credentials = is_array($this->connection->credentials_encrypted)
            ? $this->connection->credentials_encrypted
            : [];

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
            $expiresIn = 3600;
            $created = time();

            if ($this->connection->token_expires_at !== null) {
                $secondsRemaining = (int) now()->diffInSeconds($this->connection->token_expires_at, false);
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
    }

    private function escapeQueryLiteral(string $value): string
    {
        return str_replace(['\\', "'"], ['\\\\', "\\'"], $value);
    }

    private function sanitizeDownloadName(string $name): string
    {
        $clean = str_replace(['"', '\\', '/', "\r", "\n", "\0"], '_', $name);

        return $clean !== '' ? $clean : 'gdrive-download.bin';
    }
}
