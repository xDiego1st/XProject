<?php

declare(strict_types=1);

namespace App\Livewire\System\CloudStorage\Providers;

use App\Models\CloudStorageConnection;
use App\Models\User;
use App\Platform\Iam\SudoModeService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Policies\StoragePolicy;
use App\Traits\WithSweetAlert;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProviderSettings extends Component
{
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;

    #[Locked]
    public int $connectionId;

    public string $connectionName = '';

    public string $driver = 'local';

    public string $healthStatus = 'unknown';

    public ?string $rootFolder = null;

    public bool $isDefault = false;

    public bool $isActive = true;

    // Write-only optional secret rotation (never hydrated from DB!)
    public string $newSecret = '';

    #[Locked]
    public bool $hasStoredSecret = false;

    // Upload Policy stored inside credentials_encrypted['settings']
    public bool $auto_upload = true;

    public bool $chunk_upload = true;

    public int $chunk_size_mb = 5;

    public bool $parallel_upload = false;

    public bool $retry_enabled = true;

    public int $max_attempts = 3;

    public int $interval_minutes = 15;

    public bool $compression = true;

    public bool $encryption = false;

    public bool $checksum_verification = true;

    public string $overwrite_policy = 'append_timestamp';

    // Folder Mapping & Naming
    public string $root_folder_name = 'ProjectStarter Backup';

    public bool $use_environment_folder = true;

    public bool $use_type_folder = true;

    public bool $use_year = true;

    public bool $use_month = true;

    public bool $use_date = false;

    public string $naming_format = '{strategy}-{date}.zip';

    public string $activeTab = 'policy';

    public string $sudoPassword = '';

    public bool $showSudoModal = false;

    public function mount(string|int $id): void
    {
        Gate::authorize('manage', StoragePolicy::class);

        $this->connectionId = is_numeric($id) ? (int) $id : (int) decrypt($id);
        $connection = CloudStorageConnection::findOrFail($this->connectionId);

        $this->connectionName = (string) $connection->name;
        $this->driver = (string) $connection->driver;
        $this->healthStatus = (string) $connection->health_status;
        $this->rootFolder = $connection->root_folder;
        $this->isDefault = (bool) $connection->is_default;
        $this->isActive = (bool) $connection->is_active;
        $this->hasStoredSecret = $connection->hasStoredSecret('client_secret') || $connection->hasStoredSecret('secret');

        $this->loadSettings($connection);
        $this->mountWithProgressiveDeferredLoad();
    }

    public function loadSettings(CloudStorageConnection $connection): void
    {
        $settings = $connection->upload_settings;
        $policy = $settings['upload_policy'] ?? [];

        $this->auto_upload = (bool) ($policy['auto_upload'] ?? true);
        $this->chunk_upload = (bool) ($policy['chunk_upload'] ?? true);
        $this->chunk_size_mb = (int) ($policy['chunk_size_mb'] ?? 5);
        $this->parallel_upload = (bool) ($policy['parallel_upload'] ?? false);

        $retry = $policy['retry'] ?? [];
        $this->retry_enabled = (bool) ($retry['enabled'] ?? true);
        $this->max_attempts = (int) ($retry['max_attempts'] ?? 3);
        $this->interval_minutes = (int) ($retry['interval_minutes'] ?? 15);

        $security = $policy['security'] ?? [];
        $this->compression = (bool) ($security['compression'] ?? true);
        $this->encryption = (bool) ($security['encryption'] ?? false);
        $this->checksum_verification = (bool) ($security['checksum_verification'] ?? true);

        $this->overwrite_policy = (string) ($policy['overwrite_policy'] ?? 'append_timestamp');

        $rules = $settings['backup_rules'] ?? [];
        $this->naming_format = (string) ($rules['naming_format'] ?? '{strategy}-{date}.zip');

        $folder = $rules['folder_mapping'] ?? [];
        $this->root_folder_name = (string) ($folder['root_folder_name'] ?? 'ProjectStarter Backup');
        $this->use_environment_folder = (bool) ($folder['use_environment_folder'] ?? true);
        $this->use_type_folder = (bool) ($folder['use_type_folder'] ?? true);

        $archive = $folder['archive_structure'] ?? [];
        $this->use_year = (bool) ($archive['use_year'] ?? true);
        $this->use_month = (bool) ($archive['use_month'] ?? true);
        $this->use_date = (bool) ($archive['use_date'] ?? false);
    }

    public function requestSaveSettings(): void
    {
        Gate::authorize('manage', StoragePolicy::class);

        if (! app(SudoModeService::class)->isActive()) {
            $this->resetErrorBag('sudoPassword');
            $this->sudoPassword = '';
            $this->showSudoModal = true;

            return;
        }

        $this->saveSettings();
    }

    public function confirmSudoAndSave(): void
    {
        Gate::authorize('manage', StoragePolicy::class);

        $user = auth()->user();
        $sudo = app(SudoModeService::class);

        if (! $user instanceof User || ! $sudo->confirmWithPassword($user, $this->sudoPassword)) {
            $this->addError('sudoPassword', 'Kata sandi konfirmasi (Sudo Mode) tidak valid.');

            return;
        }

        $this->sudoPassword = '';
        $this->showSudoModal = false;
        $this->saveSettings();
    }

    public function saveSettings(): void
    {
        Gate::authorize('manage', StoragePolicy::class);
        app(SudoModeService::class)->requireActive('Konfirmasi password (sudo mode 10 menit) diperlukan untuk mengubah pengaturan koneksi cloud storage.');

        $this->showSudoModal = false;
        $this->sudoPassword = '';

        $this->validate([
            'connectionName' => 'required|string|max:150',
            'rootFolder' => 'nullable|string|max:255',
            'chunk_size_mb' => 'required|numeric|min:1',
            'max_attempts' => 'required|numeric|min:1',
            'interval_minutes' => 'required|numeric|min:1',
            'root_folder_name' => 'required|string|max:255',
            'naming_format' => 'required|string|max:255',
        ]);

        $connection = CloudStorageConnection::findOrFail($this->connectionId);
        $credentials = is_array($connection->credentials_encrypted) ? $connection->credentials_encrypted : [];

        // Write-only secret update only when user explicitly provides a new value
        if (trim($this->newSecret) !== '') {
            if ($connection->driver === 'gdrive') {
                $credentials['client_secret'] = trim($this->newSecret);
            } elseif ($connection->driver === 's3') {
                $credentials['secret'] = trim($this->newSecret);
            }
            $this->hasStoredSecret = true;
            $this->newSecret = '';
        }

        $credentials['settings'] = [
            'upload_policy' => [
                'auto_upload' => $this->auto_upload,
                'chunk_upload' => $this->chunk_upload,
                'chunk_size_mb' => $this->chunk_size_mb,
                'parallel_upload' => $this->parallel_upload,
                'retry' => [
                    'enabled' => $this->retry_enabled,
                    'max_attempts' => $this->max_attempts,
                    'interval_minutes' => $this->interval_minutes,
                ],
                'security' => [
                    'compression' => $this->compression,
                    'encryption' => $this->encryption,
                    'checksum_verification' => $this->checksum_verification,
                ],
                'overwrite_policy' => $this->overwrite_policy,
            ],
            'backup_rules' => [
                'naming_format' => $this->naming_format,
                'folder_mapping' => [
                    'root_folder_name' => $this->root_folder_name,
                    'use_environment_folder' => $this->use_environment_folder,
                    'use_type_folder' => $this->use_type_folder,
                    'archive_structure' => [
                        'use_year' => $this->use_year,
                        'use_month' => $this->use_month,
                        'use_date' => $this->use_date,
                    ],
                ],
            ],
        ];

        if ($this->isDefault) {
            CloudStorageConnection::query()->where('id', '!=', $connection->id)->update(['is_default' => false]);
        }

        $connection->update([
            'name' => $this->connectionName,
            'root_folder' => $this->rootFolder ? trim($this->rootFolder) : null,
            'is_default' => $this->isDefault,
            'is_active' => $this->isActive,
            'credentials_encrypted' => $credentials,
            'updated_by' => auth()->id(),
        ]);

        $this->alertMessage('success', 'Berhasil', 'Pengaturan koneksi berhasil disimpan.');
    }

    public function render()
    {
        Gate::authorize('manage', StoragePolicy::class);

        $sudo = app(SudoModeService::class);

        return view('livewire.system.cloud-storage.providers.provider-settings', [
            'isSudoActive' => $sudo->isActive(),
            'sudoRemainingSeconds' => $sudo->remainingSeconds(),
        ])
            ->layout('layouts.base')
            ->layoutData(['title' => 'Cloud Connection Settings']);
    }
}
