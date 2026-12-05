<?php

declare(strict_types=1);

namespace App\Livewire\Platform\System;

use App\Models\SystemManagement;
use App\Platform\Iam\SudoModeService;
use App\Platform\System\LogTailViewerService;
use App\Platform\System\MaintenanceService;
use App\Platform\System\SystemHealthService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Policies\MaintenancePolicy;
use App\Traits\WithSweetAlert;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;

class SystemManagementCenter extends Component
{
    use WithProgressiveDeferredLoad, WithSweetAlert;

    /**
     * @var array<string, mixed>
     */
    public array $serverMetrics = [];

    /**
     * @var array<string, array<string, mixed>>
     */
    public array $services = [];

    /**
     * @var array<int, array{type: string, message: string}>
     */
    public array $alerts = [];

    /**
     * @var array<string, string>
     */
    public array $envInfo = [];

    public string $maintenanceSecret = '';

    public string $maintenanceMessage = 'Site is currently undergoing maintenance. Please check back later.';

    public string $sudoPassword = '';

    public string $generatedBypassUrl = '';

    public string $logContent = '';

    public int $logLines = 100;

    /**
     * Allowlisted methods permitted via sudo password confirmation callback.
     *
     * @var array<int, string>
     */
    private const SUDO_ALLOWED_METHODS = [
        'enableMaintenance',
        'disableMaintenance',
        'executeClearCache',
        'executeRestartQueue',
    ];

    protected MaintenanceService $maintenanceService;

    public function boot(MaintenanceService $maintenanceService): void
    {
        $this->maintenanceService = $maintenanceService;
    }

    public function mount(): void
    {
        $this->authorize('viewAny', SystemManagement::class);
        $this->loadEnvironmentInfo();
        $this->mountWithProgressiveDeferredLoad();

        if ($this->readyToLoad) {
            $this->loadDataInit();
        }
    }

    public function loadDataInit(): void
    {
        $this->loadHealthStatus();
        $this->loadAlerts();
        $this->refreshLog();
        $this->readyToLoad = true;
    }

    public function loadHealthStatus(): void
    {
        $service = app(SystemHealthService::class);
        $this->serverMetrics = $service->getServerMetrics();
        $this->services = $service->getServiceStatus();
        $this->loadAlerts();
    }

    public function loadAlerts(): void
    {
        $this->alerts = [];

        if (($this->services['queue']['pending'] ?? 0) > 100) {
            $this->alerts[] = [
                'type' => 'warning',
                'message' => 'Queue backlog meningkat: '.$this->services['queue']['pending'].' jobs pending.',
            ];
        }

        $diskPercent = (int) ($this->serverMetrics['disk'] ?? 0);
        if ($diskPercent > 80) {
            $this->alerts[] = [
                'type' => 'danger',
                'message' => 'Storage system menipis: '.$diskPercent.'% terpakai.',
            ];
        }
    }

    public function loadEnvironmentInfo(): void
    {
        $this->envInfo = [
            'App Name' => (string) config('app.name'),
            'Environment' => (string) config('app.env'),
            'Laravel Version' => app()->version(),
            'PHP Version' => PHP_VERSION,
            'DB Driver' => (string) config('database.default'),
            'Cache Driver' => (string) config('cache.default'),
            'Queue Driver' => (string) config('queue.default'),
            'Server OS' => php_uname('s').' '.php_uname('r'),
        ];
    }

    public function triggerClearCache(string $type): void
    {
        $this->authorize('manage', MaintenancePolicy::class);

        if (method_exists($this, 'confirm')) {
            $this->confirm('executeClearCache', [$type], [
                'title' => 'Konfirmasi Pembersihan Cache',
                'text' => "Anda akan membersihkan cache [{$type}]. Lanjutkan?",
                'icon' => 'warning',
            ]);
        } else {
            $this->executeClearCache($type);
        }
    }

    #[On('executeClearCache')]
    public function executeClearCache(string $type): void
    {
        $this->authorize('manage', MaintenancePolicy::class);

        $result = match ($type) {
            'app' => $this->maintenanceService->clearAppCache(),
            'config' => $this->maintenanceService->clearConfigCache(),
            'route' => $this->maintenanceService->clearRouteCache(),
            'view' => $this->maintenanceService->clearViewCache(),
            'log' => $this->maintenanceService->clearLogFile(),
            'all' => $this->maintenanceService->clearAllCaches(),
            default => ['status' => false, 'message' => 'Tipe cache tidak dikenal.'],
        };

        if ($type === 'log') {
            $this->refreshLog();
        }

        if ($result['status']) {
            $this->alertMessageSuccess($result['message']);
        } else {
            $this->alertMessageError($result['message']);
        }

        $this->loadHealthStatus();
    }

    /**
     * Confirm password for 10-minute SudoModeService and enable maintenance mode.
     *
     * @throws ValidationException
     */
    public function confirmAndEnableMaintenance(): void
    {
        $this->authorize('manage', MaintenancePolicy::class);

        $user = auth()->user();
        $sudo = app(SudoModeService::class);

        if (! $user || ! $sudo->confirmWithPassword($user, $this->sudoPassword)) {
            throw ValidationException::withMessages([
                'sudoPassword' => 'Kata sandi tidak valid. Konfirmasi sudo mode ditolak.',
            ]);
        }

        $this->sudoPassword = '';
        $this->enableMaintenance();
    }

    public function triggerEnableMaintenance(): void
    {
        $this->authorize('manage', MaintenancePolicy::class);

        $sudo = app(SudoModeService::class);
        if ($sudo->isActive()) {
            $this->enableMaintenance();

            return;
        }

        $this->confirmWithPassword('enableMaintenance', [], [
            'title' => 'Autentikasi Sudo Diperlukan',
            'text' => 'Mengaktifkan Maintenance Mode akan memblokir seluruh akses publik. Masukkan kata sandi Anda (berlaku 10 menit).',
            'icon' => 'warning',
        ]);
    }

    /**
     * Override WithSweetAlert::verifyPasswordAndCall to activate 10-minute SudoModeService.
     *
     * @throws AuthorizationException
     */
    public function verifyPasswordAndCall(string $password, string $method, array $params = []): void
    {
        $this->authorize('manage', MaintenancePolicy::class);

        if (! in_array($method, self::SUDO_ALLOWED_METHODS, true)) {
            throw new AuthorizationException('Metode aksi sudo tidak diizinkan.');
        }

        $user = auth()->user();
        $sudo = app(SudoModeService::class);

        if (! $user || $password === '' || ! Hash::check($password, (string) $user->password)) {
            $this->alertMessageError('Autentikasi gagal! Kata sandi yang Anda masukkan salah.');

            return;
        }

        $sudo->markConfirmed();
        $this->{$method}(...$params);
    }

    #[On('enableMaintenance')]
    public function enableMaintenance(): void
    {
        $this->authorize('manage', MaintenancePolicy::class);

        $result = $this->maintenanceService->enableMaintenanceMode(
            $this->maintenanceSecret,
            $this->maintenanceMessage
        );

        if ($result['status']) {
            $this->maintenanceSecret = (string) ($result['secret'] ?? '');
            $this->generatedBypassUrl = (string) ($result['bypass_url'] ?? '');
            $this->dispatch('close-modal', id: 'maintenanceConfirmModal');
            $this->alertMessageSuccess('Maintenance mode aktif. Gunakan Bypass URL yang ditampilkan agar sesi Anda tidak terblokir.');
        } else {
            $this->alertMessageError($result['message']);
        }
    }

    public function disableMaintenance(): void
    {
        $this->authorize('manage', MaintenancePolicy::class);

        $result = $this->maintenanceService->disableMaintenanceMode();

        if ($result['status']) {
            $this->generatedBypassUrl = '';
            $this->maintenanceSecret = '';
            $this->alertMessageSuccess($result['message']);
        } else {
            $this->alertMessageError($result['message']);
        }
    }

    public function updatedLogLines(): void
    {
        $this->refreshLog();
    }

    public function refreshLog(): void
    {
        $this->authorize('viewAny', SystemManagement::class);
        $this->logContent = app(LogTailViewerService::class)->readTailContent('laravel.log', (int) $this->logLines);
    }

    public function restartQueue(): void
    {
        $this->authorize('manage', MaintenancePolicy::class);

        $this->alertEvent(
            'warning',
            'Restart Queue Workers?',
            'Ini akan memberi sinyal restart kepada seluruh background worker.',
            'confirmRestartQueue',
            []
        );
    }

    #[On('confirmRestartQueue')]
    public function executeRestartQueue(): void
    {
        $this->authorize('manage', MaintenancePolicy::class);

        $result = $this->maintenanceService->restartQueue();
        if ($result['status']) {
            $this->alertMessage('success', 'Queue Restarted', $result['message']);
        } else {
            $this->alertMessageError($result['message']);
        }

        $this->loadHealthStatus();
    }

    public function render()
    {
        return view('livewire.system.system-management-center', [
            'canManage' => auth()->user()?->can('manage', MaintenancePolicy::class) ?? false,
        ])
            ->layout('layouts.base')
            ->layoutData(['title' => 'System Management Center']);
    }
}
