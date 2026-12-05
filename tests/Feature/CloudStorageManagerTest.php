<?php

namespace Tests\Feature;

use App\Models\CloudStorageConnection;
use App\Services\CloudStorage\CloudStorageManager;
use App\Services\CloudStorage\Contracts\CloudStorageProviderInterface;
use App\Services\CloudStorage\Providers\GoogleDriveProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class CloudStorageManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_can_resolve_google_drive_provider()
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

        $this->assertInstanceOf(CloudStorageProviderInterface::class, $driver);
        $this->assertInstanceOf(GoogleDriveProvider::class, $driver);
    }

    public function test_it_throws_exception_on_invalid_driver_class()
    {
        $connection = CloudStorageConnection::create([
            'name' => 'Invalid Connection',
            'driver' => 'App\Services\CloudStorage\Providers\InvalidProvider',
            'is_active' => true,
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Provider class App\Services\CloudStorage\Providers\InvalidProvider does not exist.");

        $manager = new CloudStorageManager;
        $manager->driver($connection);
    }
}
