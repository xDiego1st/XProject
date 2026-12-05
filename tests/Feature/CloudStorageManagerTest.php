<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CloudStorageConnection;
use App\Platform\Contracts\StorageProviderContract;
use App\Platform\Storage\CloudStorageManager;
use App\Platform\Storage\Providers\GoogleDriveProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class CloudStorageManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_can_resolve_google_drive_provider(): void
    {
        $connection = CloudStorageConnection::create([
            'name' => 'Test Google Drive Connection',
            'driver' => 'gdrive',
            'is_active' => true,
            'credentials_encrypted' => [
                'client_id' => 'test_client',
                'client_secret' => 'test_secret',
                'access_token' => 'token123',
            ],
        ]);

        $manager = new CloudStorageManager;
        $driver = $manager->driver($connection);

        $this->assertInstanceOf(StorageProviderContract::class, $driver);
        $this->assertInstanceOf(GoogleDriveProvider::class, $driver);
    }

    public function test_it_throws_exception_on_invalid_driver_class(): void
    {
        $connection = CloudStorageConnection::create([
            'name' => 'Invalid Connection',
            'driver' => 'unsupported_driver_xyz',
            'is_active' => true,
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Driver cloud storage [unsupported_driver_xyz] tidak didukung.');

        $manager = new CloudStorageManager;
        $manager->driver($connection);
    }
}
