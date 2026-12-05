<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Isolates storage_path() and local/private/public filesystem roots inside a
 * per-test temporary directory under sys_get_temp_dir(), preventing tests from
 * mutating or scanning real workspace storage/ directories.
 */
trait UsesIsolatedStoragePath
{
    protected ?string $originalStoragePath = null;

    protected ?string $isolatedStoragePath = null;

    protected function setUpIsolatedStoragePath(): void
    {
        $this->originalStoragePath = $this->app->storagePath();

        $tempBase = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR);
        $isolated = $tempBase.DIRECTORY_SEPARATOR.'xproject_test_storage_'.Str::uuid()->toString();

        $dirs = [
            $isolated.'/app/private',
            $isolated.'/app/public',
            $isolated.'/app/exports',
            $isolated.'/app/backups',
            $isolated.'/framework/cache/data',
            $isolated.'/framework/sessions',
            $isolated.'/framework/testing',
            $isolated.'/framework/views',
            $isolated.'/logs',
        ];

        foreach ($dirs as $dir) {
            File::ensureDirectoryExists($dir);
        }

        $this->isolatedStoragePath = $isolated;
        $this->app->useStoragePath($isolated);

        // Keep Blade compiled views pointing to the shared compiled view cache for speed,
        // while redirecting all app/log/backup/framework storage roots into the isolated dir.
        config([
            'filesystems.disks.local.root' => $isolated.'/app',
            'filesystems.disks.private.root' => $isolated.'/app/private',
            'filesystems.disks.public.root' => $isolated.'/app/public',
            'logging.channels.single.path' => $isolated.'/logs/laravel.log',
            'logging.channels.daily.path' => $isolated.'/logs/laravel.log',
        ]);

        Storage::forgetDisk('local');
        Storage::forgetDisk('private');
        Storage::forgetDisk('public');

        $this->beforeApplicationDestroyed(function (): void {
            $this->tearDownIsolatedStoragePath();
        });
    }

    protected function tearDownIsolatedStoragePath(): void
    {
        if ($this->originalStoragePath !== null && $this->app !== null) {
            $this->app->useStoragePath($this->originalStoragePath);
        }

        if ($this->isolatedStoragePath !== null && is_dir($this->isolatedStoragePath)) {
            File::deleteDirectory($this->isolatedStoragePath);
        }

        $this->isolatedStoragePath = null;
        $this->originalStoragePath = null;
    }
}
