<?php

namespace App\Services\CloudStorage\Contracts;

use App\Services\CloudStorage\Responses\CloudFileResponse;
use App\Services\CloudStorage\Responses\ConnectionHealthResponse;
use App\Services\CloudStorage\Responses\QuotaResponse;

interface CloudStorageProviderInterface
{
    /**
     * Set the credentials to authenticate the provider.
     */
    public function setCredentials(array $credentials): self;

    /**
     * Authenticate and get tokens using authorization code.
     */
    public function authenticate(string $authorizationCode): array;

    /**
     * Get the authorization URL for user consent.
     */
    public function getAuthUrl(string $redirectUri): string;

    /**
     * Upload a local file to the cloud.
     */
    public function upload(string $localFilePath, string $destinationPath, array $options = []): CloudFileResponse;

    /**
     * Download a file from the cloud to local.
     */
    public function download(string $cloudFileId, string $localDestinationPath): bool;

    /**
     * Delete a file on the cloud.
     */
    public function delete(string $cloudFileId): bool;

    /**
     * Test connection and return health metrics.
     */
    public function testConnection(): ConnectionHealthResponse;

    /**
     * Get quota information.
     */
    public function getQuota(): QuotaResponse;

    /**
     * Read directory contents.
     */
    public function listDirectory(?string $folderId = null): array;

    /**
     * Get an existing folder by name or create it, returning its ID.
     */
    public function getOrCreateFolder(string $folderName, ?string $parentId = null): string;
}
