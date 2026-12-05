<?php

declare(strict_types=1);

namespace App\Services\CloudStorage;

use App\Models\CloudStorageConnection;
use App\Platform\Contracts\StorageProviderContract;
use App\Platform\Storage\CloudStorageManager as PlatformCloudStorageManager;
use App\Services\CloudStorage\Contracts\CloudStorageProviderInterface;
use App\Services\CloudStorage\Providers\GoogleDriveProvider;
use InvalidArgumentException;

class CloudStorageManager
{
    /**
     * Resolve legacy CloudStorageProviderInterface driver for backward compatibility.
     */
    public function driver(CloudStorageConnection $target): CloudStorageProviderInterface
    {
        $providerClass = match (strtolower((string) $target->driver)) {
            'gdrive', 'google_drive' => GoogleDriveProvider::class,
            default => (string) $target->driver,
        };

        if (! class_exists($providerClass)) {
            throw new InvalidArgumentException("Provider class {$providerClass} does not exist.");
        }

        /** @var CloudStorageProviderInterface $providerInstance */
        $providerInstance = new $providerClass;

        if (method_exists($providerInstance, 'bindConnection')) {
            $providerInstance->bindConnection($target);
        }

        $credentials = $target->credentials_encrypted;
        if (is_array($credentials) && ! empty($credentials)) {
            if ($target->token_expires_at !== null && ! isset($credentials['token_expires_at'])) {
                $credentials['token_expires_at'] = $target->token_expires_at->toIso8601String();
            }
            $providerInstance->setCredentials($credentials);
        }

        return $providerInstance;
    }

    /**
     * Resolve official Platform StorageProviderContract implementation (local | s3 | gdrive).
     */
    public function provider(CloudStorageConnection $connection): StorageProviderContract
    {
        return app(PlatformCloudStorageManager::class)->driver($connection);
    }
}
