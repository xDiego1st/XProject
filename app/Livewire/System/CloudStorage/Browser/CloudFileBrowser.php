<?php

declare(strict_types=1);

namespace App\Livewire\System\CloudStorage\Browser;

use App\Models\CloudStorageConnection;
use App\Platform\Storage\CloudStorageManager;
use App\Platform\Storage\Support\PathJail;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Policies\StoragePolicy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Throwable;

class CloudFileBrowser extends Component
{
    use WithProgressiveDeferredLoad;

    public int|string|null $connectionId = null;

    public ?string $currentFolderId = null;

    /** @var array<int, array<string, mixed>> */
    public array $files = [];

    /** @var array<int, array{id: string|null, name: string}> */
    public array $breadcrumbs = [];

    public function mount(): void
    {
        Gate::authorize('viewAny', StoragePolicy::class);

        $this->mountWithProgressiveDeferredLoad();

        if ($this->readyToLoad) {
            $this->hydrateDefaultConnection();
        }
    }

    public function loadDataInit(): void
    {
        $this->readyToLoad = true;
        $this->hydrateDefaultConnection();
    }

    private function hydrateDefaultConnection(): void
    {
        if ($this->connectionId !== null || ! Schema::hasTable('cloud_storage_connections')) {
            return;
        }

        $defaultConnection = CloudStorageConnection::where('is_active', true)
            ->orderByDesc('is_default')
            ->first();

        if ($defaultConnection) {
            $this->connectionId = $defaultConnection->id;
            $this->loadDirectory();
        }
    }

    public function loadDirectory(?string $folderId = null, ?string $folderName = null): void
    {
        Gate::authorize('viewAny', StoragePolicy::class);

        if (! $this->connectionId) {
            return;
        }

        $connection = CloudStorageConnection::find($this->connectionId);
        if (! $connection || ! $connection->is_active) {
            session()->flash('error', 'Koneksi penyimpanan tidak ditemukan atau tidak aktif.');

            return;
        }

        $requestedFolder = (string) ($folderId ?? '');
        $rootFolder = trim((string) ($connection->root_folder ?? ''));

        // Enforce path traversal and root_folder jail BEFORE invoking provider
        if ($requestedFolder !== '') {
            if (str_contains($requestedFolder, '..') || str_contains($requestedFolder, "\0")) {
                throw new AuthorizationException('Path traversal ditolak.');
            }

            if (strtolower((string) $connection->driver) !== 'gdrive') {
                PathJail::assertWithinRoot($requestedFolder, $rootFolder);
            }
        }

        try {
            $provider = app(CloudStorageManager::class)->driver($connection);
            $this->files = $provider->listDirectory($requestedFolder);
            $this->currentFolderId = $requestedFolder !== '' ? $requestedFolder : null;

            if ($requestedFolder === '' || $requestedFolder === $rootFolder) {
                $this->breadcrumbs = [['id' => null, 'name' => $rootFolder !== '' ? $rootFolder : 'Root']];
            } else {
                $exists = false;
                $newBreadcrumbs = [];
                foreach ($this->breadcrumbs as $crumb) {
                    $newBreadcrumbs[] = $crumb;
                    if ($crumb['id'] === $requestedFolder) {
                        $exists = true;
                        break;
                    }
                }

                if (! $exists) {
                    $newBreadcrumbs[] = ['id' => $requestedFolder, 'name' => $folderName ?: basename($requestedFolder)];
                }

                $this->breadcrumbs = $newBreadcrumbs;
            }
        } catch (AuthorizationException $e) {
            throw $e;
        } catch (Throwable $e) {
            session()->flash('error', 'Gagal memuat direktori: '.$e->getMessage());
        }
    }

    public function updatedConnectionId(int|string|null $value): void
    {
        $this->switchConnection($value);
    }

    public function switchConnection(int|string|null $connectionId): void
    {
        Gate::authorize('viewAny', StoragePolicy::class);

        $this->connectionId = $connectionId ? (int) $connectionId : null;
        $this->currentFolderId = null;
        $this->breadcrumbs = [];
        $this->files = [];

        if ($this->connectionId) {
            $this->loadDirectory();
        }
    }

    public function render()
    {
        Gate::authorize('viewAny', StoragePolicy::class);

        $connections = ($this->readyToLoad && Schema::hasTable('cloud_storage_connections'))
            ? CloudStorageConnection::where('is_active', true)->orderByDesc('is_default')->get()
            : collect();

        return view('livewire.system.cloud-storage.browser.cloud-file-browser', [
            'connections' => $connections,
        ])->layout('layouts.base')->layoutData(['title' => 'Cloud File Browser']);
    }
}
