<?php

declare(strict_types=1);

namespace App\Livewire\System\CloudStorage\Providers;

use App\Models\CloudStorageConnection;
use App\Models\User;
use App\Platform\Iam\SudoModeService;
use App\Platform\Storage\CloudStorageManager;
use App\Platform\Storage\Providers\GoogleDriveProvider;
use App\Policies\StoragePolicy;
use App\Traits\WithSweetAlert;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class ProviderForm extends Component
{
    use WithFileUploads;
    use WithSweetAlert;

    #[Locked]
    public ?int $connectionId = null;

    public string $driver = 'local';

    public string $name = '';

    public string $rootFolder = 'backups';

    public bool $isDefault = false;

    public bool $isActive = true;

    // Local disk option
    public string $localDisk = 'private';

    // S3-compatible fields (secretKey is write-only)
    public string $s3AccessKey = '';

    public string $s3SecretKey = '';

    public string $s3Region = 'us-east-1';

    public string $s3Bucket = '';

    public string $s3Endpoint = '';

    public bool $s3PathStyle = false;

    // Google Drive OAuth fields (clientSecret is write-only)
    public string $clientId = '';

    public string $clientSecret = '';

    public mixed $credentialFile = null;

    #[Locked]
    public bool $hasStoredSecret = false;

    public string $sudoPassword = '';

    public bool $showSudoModal = false;

    public function mount(?string $id = null): void
    {
        Gate::authorize('manage', StoragePolicy::class);

        if ($id !== null && $id !== '') {
            $decodedId = is_numeric($id) ? (int) $id : (int) decrypt($id);
            $connection = CloudStorageConnection::findOrFail($decodedId);
            $this->connectionId = $connection->id;
            $this->driver = (string) $connection->driver;
            $this->name = (string) $connection->name;
            $this->rootFolder = (string) ($connection->root_folder ?? '');
            $this->isDefault = (bool) $connection->is_default;
            $this->isActive = (bool) $connection->is_active;

            $credentials = is_array($connection->credentials_encrypted) ? $connection->credentials_encrypted : [];
            // Non-secret identifiers only; NEVER hydrate client_secret/secret/tokens to Livewire public state!
            $this->localDisk = (string) ($credentials['disk'] ?? 'private');
            $this->s3Region = (string) ($credentials['region'] ?? 'us-east-1');
            $this->s3Bucket = (string) ($credentials['bucket'] ?? '');
            $this->s3Endpoint = (string) ($credentials['endpoint'] ?? '');
            $this->s3PathStyle = (bool) ($credentials['use_path_style_endpoint'] ?? false);
            $this->clientId = (string) ($credentials['client_id'] ?? '');
            $this->hasStoredSecret = $connection->hasStoredSecret('client_secret') || $connection->hasStoredSecret('secret');
        }
    }

    public function updatedCredentialFile(): void
    {
        Gate::authorize('manage', StoragePolicy::class);

        if (! $this->credentialFile) {
            return;
        }

        try {
            $realPath = $this->credentialFile->getRealPath();
            $content = $realPath && is_file($realPath) ? file_get_contents($realPath) : false;
            $data = is_string($content) ? json_decode($content, true) : null;

            if (isset($data['web'])) {
                $this->clientId = (string) ($data['web']['client_id'] ?? '');
                $this->clientSecret = (string) ($data['web']['client_secret'] ?? '');
                $this->addError('file_upload_success', 'Credentials berhasil dibaca dari Web Client JSON.');
            } elseif (isset($data['installed'])) {
                $this->clientId = (string) ($data['installed']['client_id'] ?? '');
                $this->clientSecret = (string) ($data['installed']['client_secret'] ?? '');
                $this->addError('file_upload_success', 'Credentials berhasil dibaca dari Desktop Client JSON.');
            } else {
                $this->addError('credentialFile', 'Struktur JSON tidak valid (missing web/installed key).');
            }
        } catch (Throwable) {
            $this->addError('credentialFile', 'Gagal mem-parsing file JSON credentials.');
        } finally {
            // Immediately delete temporary credentials file from disk after parsing (FR-STO-002)
            try {
                if (method_exists($this->credentialFile, 'delete')) {
                    $this->credentialFile->delete();
                } elseif ($this->credentialFile->getRealPath() && is_file($this->credentialFile->getRealPath())) {
                    @unlink($this->credentialFile->getRealPath());
                }
            } catch (Throwable) {
            }
            $this->credentialFile = null;
        }
    }

    public function requestSaveAndConnect(): mixed
    {
        Gate::authorize('manage', StoragePolicy::class);

        if (! app(SudoModeService::class)->isActive()) {
            $this->resetErrorBag('sudoPassword');
            $this->sudoPassword = '';
            $this->showSudoModal = true;

            return null;
        }

        return $this->saveAndConnect();
    }

    public function confirmSudoAndSave(): mixed
    {
        Gate::authorize('manage', StoragePolicy::class);

        $user = auth()->user();
        $sudo = app(SudoModeService::class);

        if (! $user instanceof User || ! $sudo->confirmWithPassword($user, $this->sudoPassword)) {
            $this->addError('sudoPassword', 'Kata sandi konfirmasi (Sudo Mode) tidak valid.');

            return null;
        }

        $this->sudoPassword = '';
        $this->showSudoModal = false;

        return $this->saveAndConnect();
    }

    public function saveAndConnect(): mixed
    {
        Gate::authorize('manage', StoragePolicy::class);
        app(SudoModeService::class)->requireActive('Konfirmasi password (sudo mode 10 menit) diperlukan untuk menambah atau mengubah koneksi cloud storage.');

        $this->showSudoModal = false;
        $this->sudoPassword = '';

        $rules = [
            'driver' => 'required|in:local,s3,gdrive',
            'name' => 'required|string|max:150',
            'rootFolder' => 'nullable|string|max:255',
        ];

        if ($this->driver === 'local') {
            $rules['localDisk'] = 'required|string|in:private,local,public';
        } elseif ($this->driver === 's3') {
            $rules['s3Bucket'] = 'required|string|max:150';
            $rules['s3Region'] = 'required|string|max:60';
            if (! $this->connectionId) {
                $rules['s3AccessKey'] = 'required|string';
                $rules['s3SecretKey'] = 'required|string';
            }
        } elseif ($this->driver === 'gdrive') {
            $rules['clientId'] = 'required|string';
            if (! $this->hasStoredSecret) {
                $rules['clientSecret'] = 'required|string';
            }
        }

        $this->validate($rules);

        $existing = $this->connectionId ? CloudStorageConnection::findOrFail($this->connectionId) : null;
        $existingCreds = is_array($existing?->credentials_encrypted) ? $existing->credentials_encrypted : [];

        $credentials = match ($this->driver) {
            'local' => array_merge($existingCreds, [
                'disk' => $this->localDisk,
            ]),
            's3' => array_merge($existingCreds, array_filter([
                'key' => $this->s3AccessKey !== '' ? $this->s3AccessKey : ($existingCreds['key'] ?? ''),
                'secret' => $this->s3SecretKey !== '' ? $this->s3SecretKey : ($existingCreds['secret'] ?? ''),
                'region' => $this->s3Region,
                'bucket' => $this->s3Bucket,
                'endpoint' => $this->s3Endpoint !== '' ? $this->s3Endpoint : null,
                'use_path_style_endpoint' => $this->s3PathStyle,
            ], static fn (mixed $v): bool => $v !== null && $v !== '')),
            'gdrive' => array_merge($existingCreds, array_filter([
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret !== '' ? $this->clientSecret : ($existingCreds['client_secret'] ?? ''),
            ], static fn (mixed $v): bool => $v !== '')),
        };

        if ($this->isDefault) {
            CloudStorageConnection::query()->update(['is_default' => false]);
        }

        $payload = [
            'name' => $this->name,
            'driver' => $this->driver,
            'is_default' => $this->isDefault,
            'is_active' => $this->isActive,
            'root_folder' => trim($this->rootFolder) !== '' ? trim($this->rootFolder) : null,
            'credentials_encrypted' => $credentials,
            'updated_by' => auth()->id(),
        ];

        if ($existing) {
            $existing->update($payload);
            $connection = $existing->fresh() ?? $existing;
        } else {
            $payload['created_by'] = auth()->id();
            $payload['health_status'] = $this->driver === 'gdrive' ? 'unknown' : 'healthy';
            $connection = CloudStorageConnection::create($payload);
        }

        // Clear write-only secret inputs immediately from Livewire memory
        $this->clientSecret = '';
        $this->s3SecretKey = '';
        $this->s3AccessKey = '';

        if ($this->driver === 'gdrive') {
            try {
                $state = Str::random(40);
                session()->put('cloud_storage_oauth_state', $state);
                session()->put('cloud_storage_oauth_connection_id', $connection->id);

                $provider = app(CloudStorageManager::class)->driver($connection);
                if (! $provider instanceof GoogleDriveProvider) {
                    throw new \RuntimeException('Provider Google Drive gagal diinisialisasi.');
                }

                $authUrl = $provider->getAuthUrl(route('admin.system.storage.oauth.callback'), $state);

                return redirect()->away($authUrl);
            } catch (Throwable $e) {
                $this->addError('general', 'Gagal menginisiasi koneksi Google OAuth: '.$e->getMessage());

                return null;
            }
        }

        app(CloudStorageManager::class)->checkHealth($connection);

        return redirect()->route('admin.system.storage.providers.index')
            ->with('success', 'Koneksi penyimpanan berhasil disimpan.');
    }

    public function render()
    {
        Gate::authorize('manage', StoragePolicy::class);

        $sudo = app(SudoModeService::class);

        return view('livewire.system.cloud-storage.providers.provider-form', [
            'isSudoActive' => $sudo->isActive(),
            'sudoRemainingSeconds' => $sudo->remainingSeconds(),
        ])
            ->layout('layouts.base')
            ->layoutData(['title' => 'Configure Cloud Storage Connection']);
    }
}
