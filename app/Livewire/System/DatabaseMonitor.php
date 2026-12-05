<?php

declare(strict_types=1);

namespace App\Livewire\System;

use App\Models\User;
use App\Platform\Iam\SudoModeService;
use App\Platform\System\Database\DatabaseMonitorService;
use App\Platform\System\Database\DbMonitorSnapshot;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithSweetAlert;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Url;
use Livewire\Component;

class DatabaseMonitor extends Component
{
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;

    #[Url(history: true)]
    public string $activeTab = 'overview'; // overview, tables, connections, slow_queries, explain, (pgsql-only: locks)

    public string $explainSql = 'SELECT 1';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $explainResult = null;

    public string $sudoPassword = '';

    public ?int $pendingKillPid = null;

    public ?string $pendingVacuumSchema = null;

    public ?string $pendingVacuumTable = null;

    public bool $pendingVacuumFull = false;

    public bool $showSudoModal = false;

    public string $sudoPendingAction = ''; // kill_connection | vacuum

    public function mount(DatabaseMonitorService $service): void
    {
        $this->authorize('system.database.view');
        $this->mountWithProgressiveDeferredLoad();
        $this->normalizeActiveTab($service->getDriverName());
    }

    public function changeTab(string $tab): void
    {
        $this->authorize('system.database.view');
        $service = app(DatabaseMonitorService::class);
        $this->activeTab = $tab;
        $this->normalizeActiveTab($service->getDriverName());
    }

    public function runExplain(DatabaseMonitorService $service): void
    {
        $this->authorize('system.database.view');
        $this->explainResult = $service->explainReadOnly($this->explainSql);
    }

    public function captureSnapshotNow(DatabaseMonitorService $service): void
    {
        $this->authorize('system.database.manage');
        $snapshot = $service->captureSnapshot();

        $this->alertMessage(
            'success',
            'Snapshot Disimpan',
            "Snapshot koneksi [{$snapshot->connection_name}] berhasil dicatat ({$snapshot->active_connections}/{$snapshot->max_connections} koneksi aktif)."
        );
    }

    public function requestKillConnection(int $pid): void
    {
        $this->authorize('system.database.manage');

        $sudo = app(SudoModeService::class);
        if (! $sudo->isActive()) {
            $this->pendingKillPid = $pid;
            $this->sudoPendingAction = 'kill_connection';
            $this->sudoPassword = '';
            $this->showSudoModal = true;

            return;
        }

        $this->executeKillConnection($pid);
    }

    public function killConnection(int $pid): void
    {
        $this->authorize('system.database.manage');
        $this->verifySudoOrThrow('Konfirmasi password (sudo mode 10 menit) diperlukan untuk memutus koneksi database.');
        $this->executeKillConnection($pid);
    }

    public function requestVacuum(string $schema, string $table, bool $full = false): void
    {
        $this->authorize('system.database.manage');

        $sudo = app(SudoModeService::class);
        if (! $sudo->isActive()) {
            $this->pendingVacuumSchema = $schema;
            $this->pendingVacuumTable = $table;
            $this->pendingVacuumFull = $full;
            $this->sudoPendingAction = 'vacuum';
            $this->sudoPassword = '';
            $this->showSudoModal = true;

            return;
        }

        $this->executeVacuumAction($schema, $table, $full);
    }

    public function triggerVacuum(string $schema, string $table, bool $full = false): void
    {
        $this->authorize('system.database.manage');
        $this->verifySudoOrThrow('Konfirmasi password (sudo mode 10 menit) diperlukan untuk menjalankan VACUUM.');
        $this->executeVacuumAction($schema, $table, $full);
    }

    public function confirmSudoAction(): void
    {
        $this->authorize('system.database.manage');

        $user = auth()->user();
        $sudo = app(SudoModeService::class);

        if (! $user instanceof User || ! $sudo->confirmWithPassword($user, $this->sudoPassword)) {
            $this->addError('sudoPassword', 'Kata sandi konfirmasi (Sudo Mode) tidak valid.');

            return;
        }

        $this->sudoPassword = '';
        $this->showSudoModal = false;

        if ($this->sudoPendingAction === 'kill_connection' && $this->pendingKillPid !== null) {
            $pid = $this->pendingKillPid;
            $this->pendingKillPid = null;
            $this->executeKillConnection($pid);
        } elseif ($this->sudoPendingAction === 'vacuum' && $this->pendingVacuumTable !== null) {
            $schema = $this->pendingVacuumSchema ?: 'public';
            $table = $this->pendingVacuumTable;
            $full = $this->pendingVacuumFull;
            $this->pendingVacuumSchema = null;
            $this->pendingVacuumTable = null;
            $this->pendingVacuumFull = false;
            $this->executeVacuumAction($schema, $table, $full);
        }

        $this->sudoPendingAction = '';
    }

    protected function executeKillConnection(int $pid): void
    {
        $service = app(DatabaseMonitorService::class);
        $ok = $service->killConnection($pid);

        if ($ok) {
            $this->alertMessage('success', 'Koneksi Diputus', "Proses database PID #{$pid} berhasil dihentikan.");
        } else {
            $this->alertMessage('error', 'Gagal Memutus Koneksi', "Tidak dapat menghentikan proses database PID #{$pid}.");
        }
    }

    protected function executeVacuumAction(string $schema, string $table, bool $full = false): void
    {
        $service = app(DatabaseMonitorService::class);
        $ok = $service->triggerVacuum($schema, $table, $full);

        if ($ok) {
            $this->alertMessage('success', 'Vacuum Selesai', "Operasi VACUUM pada {$schema}.{$table} berhasil dijalankan.");
        } else {
            $this->alertMessage('error', 'Vacuum Gagal', "Operasi VACUUM pada {$schema}.{$table} tidak didukung atau gagal.");
        }
    }

    protected function verifySudoOrThrow(string $message): void
    {
        $sudo = app(SudoModeService::class);
        if ($sudo->isActive()) {
            return;
        }

        if ($this->sudoPassword !== '' && auth()->user() instanceof User) {
            if ($sudo->confirmWithPassword(auth()->user(), $this->sudoPassword)) {
                $this->sudoPassword = '';

                return;
            }
        }

        $sudo->requireActive($message);
    }

    protected function normalizeActiveTab(string $driverName): void
    {
        $allowedTabs = ['overview', 'tables', 'connections', 'slow_queries', 'explain'];
        if ($driverName === 'pgsql') {
            $allowedTabs[] = 'locks';
        }

        if (! in_array($this->activeTab, $allowedTabs, true)) {
            $this->activeTab = 'overview';
        }
    }

    public function render(DatabaseMonitorService $service)
    {
        $this->authorize('system.database.view');

        $driverName = $service->getDriverName();
        $this->normalizeActiveTab($driverName);

        $overview = $this->readyToLoad ? $service->getOverviewMetrics() : [
            'driver' => $driverName,
            'database_name' => '-',
            'version' => '-',
            'total_tables' => 0,
            'size_bytes' => 0,
            'size_human' => '0 B',
            'active_connections' => 0,
            'idle_connections' => 0,
            'total_connections' => 0,
            'max_connections' => 100,
            'cache_hit_ratio' => 0.0,
            'deadlocks_count' => 0,
            'supports_pg_stats' => $driverName === 'pgsql',
        ];

        $connections = [
            'active' => (int) ($overview['active_connections'] ?? 0),
            'idle' => (int) ($overview['idle_connections'] ?? 0),
            'total' => (int) ($overview['total_connections'] ?? 0),
            'max' => (int) ($overview['max_connections'] ?? 100),
        ];

        $dbSize = [
            'name' => (string) ($overview['database_name'] ?? '-'),
            'size_bytes' => (int) ($overview['size_bytes'] ?? 0),
            'size_human' => (string) ($overview['size_human'] ?? '0 B'),
        ];

        $cacheHit = (float) ($overview['cache_hit_ratio'] ?? 0.0);
        $dbInfo = [
            'version' => (string) ($overview['version'] ?? strtoupper($driverName)),
            'total_tables' => (int) ($overview['total_tables'] ?? 0),
        ];

        $activeProcessList = ($this->readyToLoad && $this->activeTab === 'connections')
            ? $service->getActiveConnections()
            : [];

        $slowQueries = ($this->readyToLoad && $this->activeTab === 'slow_queries')
            ? $service->getSlowQueries(50)
            : [];

        $lockContentions = ($this->readyToLoad && $driverName === 'pgsql' && $this->activeTab === 'locks')
            ? $service->getLockContention()
            : [];

        $recentSnapshots = ($this->readyToLoad && $this->activeTab === 'overview' && Schema::hasTable('db_monitor_snapshots'))
            ? DbMonitorSnapshot::query()->latest('captured_at')->limit(10)->get()
            : collect();

        $sudo = app(SudoModeService::class);

        return view('livewire.system.database-monitor', [
            'driverName' => $driverName,
            'isPostgres' => $driverName === 'pgsql',
            'overview' => $overview,
            'connections' => $connections,
            'dbSize' => $dbSize,
            'cacheHit' => $cacheHit,
            'dbInfo' => $dbInfo,
            'activeProcessList' => $activeProcessList,
            'slowQueries' => $slowQueries,
            'lockContentions' => $lockContentions,
            'recentSnapshots' => $recentSnapshots,
            'isSudoActive' => $sudo->isActive(),
            'sudoRemainingSeconds' => $sudo->remainingSeconds(),
        ])
            ->layout('layouts.base')
            ->layoutData(['title' => 'Database Monitor']);
    }
}
