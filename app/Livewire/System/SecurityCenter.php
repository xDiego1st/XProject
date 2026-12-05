<?php

declare(strict_types=1);

namespace App\Livewire\System;

use App\Http\Controllers\Api\Security\CspViolationReportController;
use App\Jobs\Tracked\BulkUnblockIpJob;
use App\Models\System\IpBlacklist;
use App\Models\System\Session;
use App\Models\System\SystemAuditLog;
use App\Models\User;
use App\Platform\Security\SecurityPolicyEnforcer;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Platform\UI\Traits\WithTableFilter;
use App\Policies\SecurityCenterPolicy;
use App\Services\System\FirewallService;
use App\Services\System\SecurityCenterService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

class SecurityCenter extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;
    use WithTableFilter;

    /** @var list<string> */
    private const ALLOWED_TABS = [
        'blacklist',
        'events',
        'sessions',
        'locked_accounts',
        'login_logs',
        'rules',
    ];

    #[Url(history: true)]
    public string $activeTab = 'blacklist';

    public string $filter_event_type = '';

    public string $filter_severity = '';

    public string $filter_ip = '';

    /** @var array<int, array<string, string>> */
    public array $eventTypeOptions = [];

    /** @var array<int, array<string, string>> */
    public array $severityOptions = [];

    public string $filter_login_status = '';

    /** @var array<int, array<string, string>> */
    public array $loginStatusOptions = [];

    public string $filter_blacklist_type = ''; // '', 'temporary', 'permanent'

    public string $manualIp = '';

    public string $manualReason = '';

    public string $manualDuration = '10_min'; // 10_min, 1_hour, 24_hour, permanent

    public function mount(): void
    {
        $this->mountWithProgressiveDeferredLoad();

        $this->activeTab = $this->normalizeTab($this->activeTab);
        if (! in_array($this->activeTab, self::ALLOWED_TABS, true)) {
            $this->activeTab = 'blacklist';
        }

        $this->bulkModel = $this->resolveBulkModelForTab($this->activeTab);

        if (class_exists(SecurityCenterPolicy::class)) {
            $this->authorize('viewAny', SecurityCenterPolicy::class);
        } else {
            abort_unless(
                auth()->user()?->hasRole('SUPER-ADMIN') || auth()->user()?->can('security.center.view'),
                403,
                'Unauthorized.'
            );
        }

        $this->sortColumn = 'created_at';
        $this->sortDirection = 'desc';
        $this->order = 'desc';

        $this->eventTypeOptions = [
            ['value' => '', 'label' => 'Semua Event'],
            ['value' => 'auto_blocked_temporary', 'label' => 'Auto Block (10 Menit)'],
            ['value' => 'auto_blocked_permanent', 'label' => 'Auto Block (Permanen)'],
            ['value' => 'manual_ip_block', 'label' => 'Manual Block'],
            ['value' => 'manual_unblock', 'label' => 'Manual Unblock'],
            ['value' => 'account.unlocked', 'label' => 'Akun Dibuka (Unlocked)'],
            ['value' => 'session.terminated', 'label' => 'Sesi Dihentikan'],
            ['value' => 'login_success', 'label' => 'Login Berhasil'],
            ['value' => 'login_failed', 'label' => 'Login Gagal'],
            ['value' => 'brute_force_blocked', 'label' => 'Brute-Force Diblokir'],
            ['value' => 'logout', 'label' => 'Logout'],
        ];

        $this->severityOptions = [
            ['value' => '', 'label' => 'Semua Severity'],
            ['value' => 'info', 'label' => 'Info'],
            ['value' => 'warning', 'label' => 'Warning'],
            ['value' => 'critical', 'label' => 'Critical'],
        ];

        $this->loginStatusOptions = [
            ['value' => '', 'label' => 'Semua Status'],
            ['value' => 'success', 'label' => 'Berhasil (Success)'],
            ['value' => 'failed', 'label' => 'Gagal (Failed)'],
            ['value' => 'blocked', 'label' => 'Diblokir (Blocked)'],
        ];
    }

    protected function resolveBulkModelForTab(string $tab): string
    {
        return match ($this->normalizeTab($tab)) {
            'events', 'login_logs' => SystemAuditLog::class,
            'sessions' => Session::class,
            'locked_accounts' => User::class,
            default => IpBlacklist::class,
        };
    }

    protected function selectionPageName(): string
    {
        return match ($this->normalizeTab($this->activeTab)) {
            'events' => 'eventsPage',
            'sessions' => 'sessionsPage',
            'locked_accounts' => 'lockedPage',
            'login_logs' => 'loginLogsPage',
            default => 'blacklistPage',
        };
    }

    protected function normalizeTab(string $tab): string
    {
        return $tab === 'accounts' ? 'locked_accounts' : $tab;
    }

    public function filterDefinitions(): array
    {
        return [
            'filter_event_type' => ['field' => 'action', 'operator' => 'exact'],
            'filter_severity' => ['field' => 'severity', 'operator' => 'exact'],
            'filter_ip' => ['field' => 'ip_address', 'operator' => 'like'],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_event_type',
                'label' => 'Event Type',
                'type' => 'select2',
                'options' => 'eventTypeOptions',
                'col' => 'col-md-4 col-sm-6',
            ],
            [
                'key' => 'filter_severity',
                'label' => 'Severity',
                'type' => 'select2',
                'options' => 'severityOptions',
                'col' => 'col-md-4 col-sm-6',
            ],
            [
                'key' => 'filter_ip',
                'label' => 'IP Address',
                'type' => 'text',
                'placeholder' => '192.168.1.1',
                'col' => 'col-md-4 col-sm-6',
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function filterableProperties(): array
    {
        return [
            'filter_event_type',
            'filter_severity',
            'filter_ip',
            'filter_login_status',
            'filter_blacklist_type',
            'textSearch',
        ];
    }

    public function updated(string $propertyName): void
    {
        $this->updatedWithTableFilter($propertyName);
    }

    public function updatedTextSearch(): void
    {
        $this->resetSelect();
        $this->setPage(1, $this->selectionPageName());
    }

    public function updatedOrder(): void
    {
        $this->sortDirection = $this->order === 'asc' ? 'asc' : 'desc';

        if ($this->selectAllMatching) {
            $this->syncSelectionForCurrentPage($this->selectionPageName());
        } else {
            $this->resetSelect();
        }
    }

    public function updatedFilterLoginStatus(): void
    {
        $this->resetSelect();
        $this->resetPage('loginLogsPage');
    }

    public function updatedFilterBlacklistType(): void
    {
        $this->resetSelect();
        $this->resetPage('blacklistPage');
    }

    public function updatedActiveTab(string $value): void
    {
        $normalized = $this->normalizeTab($value);
        $this->activeTab = in_array($normalized, self::ALLOWED_TABS, true) ? $normalized : 'blacklist';
        $this->resetSelect();

        if ($this->activeTab !== 'rules') {
            $this->resetPage($this->selectionPageName());
        }

        $this->bulkAction = '';
        $this->bulkModel = $this->resolveBulkModelForTab($this->activeTab);
    }

    public function changeTab(string $tab): void
    {
        $normalized = $this->normalizeTab($tab);
        $this->activeTab = in_array($normalized, self::ALLOWED_TABS, true) ? $normalized : 'blacklist';
        $this->resetSelect();

        if ($this->activeTab !== 'rules') {
            $this->resetPage($this->selectionPageName());
        }

        $this->bulkAction = '';
        $this->bulkModel = $this->resolveBulkModelForTab($this->activeTab);
    }

    public function submitManualBlock(): void
    {
        $this->authorize('manage', SecurityCenterPolicy::class);

        $this->validate([
            'manualIp' => ['required', 'ip'],
            'manualReason' => ['required', 'string', 'max:255'],
            'manualDuration' => ['required', 'in:10_min,1_hour,24_hour,permanent'],
        ], [
            'manualIp.required' => 'IP Address wajib diisi.',
            'manualIp.ip' => 'Format IP Address tidak valid.',
            'manualReason.required' => 'Alasan pemblokiran wajib diisi.',
        ]);

        $tempMinutes = (int) config('security.temporary_block_minutes', 10);
        $blockedUntil = match ($this->manualDuration) {
            '10_min' => now()->addMinutes($tempMinutes),
            '1_hour' => now()->addHour(),
            '24_hour' => now()->addDay(),
            'permanent' => null,
        };

        $blockedIp = $this->manualIp;

        try {
            app(SecurityCenterService::class)->blockIp($this->manualIp, $this->manualReason, $blockedUntil);
        } catch (InvalidArgumentException $e) {
            $this->addError('manualIp', $e->getMessage());

            return;
        }

        $this->reset(['manualIp', 'manualReason', 'manualDuration']);
        $this->manualDuration = '10_min';

        $this->dispatch('close-modal', ['id' => 'modalManualBlacklist']);
        $this->alertMessage('success', 'IP Berhasil Diblokir', "IP {$blockedIp} berhasil ditambahkan ke daftar blacklist.");
    }

    public function submitManualBlockWithIp(string $ip, string $reason = 'Manual block dari log login'): void
    {
        $this->authorize('manage', SecurityCenterPolicy::class);

        $tempMinutes = (int) config('security.temporary_block_minutes', 10);

        try {
            app(SecurityCenterService::class)->blockIp($ip, $reason, now()->addMinutes($tempMinutes));
            $this->alertMessage('success', 'IP Berhasil Diblokir', "IP {$ip} berhasil diblokir selama {$tempMinutes} menit.");
        } catch (InvalidArgumentException $e) {
            $this->alertMessage('warning', 'Tidak Dapat Diblokir', $e->getMessage());
        }
    }

    public function confirmUnblockIp(string $ipAddress): void
    {
        $this->authorize('manage', SecurityCenterPolicy::class);

        $this->confirm('executeUnblockIp', ['ip_address' => $ipAddress], [
            'title' => 'Unblock IP Address?',
            'text' => "Apakah Anda yakin ingin membuka blokir dan mereset strike untuk IP {$ipAddress}?",
            'icon' => 'warning',
            'confirmButtonText' => 'Ya, Buka Blokir',
        ]);
    }

    #[On('executeUnblockIp')]
    public function executeUnblockIp(mixed $payload): void
    {
        $this->authorize('manage', SecurityCenterPolicy::class);

        $ipAddress = is_array($payload) ? (string) ($payload['ip_address'] ?? '') : (string) $payload;
        if ($ipAddress === '') {
            return;
        }

        if (app(SecurityCenterService::class)->unblockIp($ipAddress)) {
            $this->alertMessage('success', 'Berhasil', "IP {$ipAddress} berhasil di-unblock.");
        } else {
            $this->alertMessage('error', 'Gagal', "Gagal membuka blokir IP {$ipAddress}.");
        }
    }

    public function unlockAccount(int $userId): void
    {
        $this->authorize('manage', SecurityCenterPolicy::class);

        /** @var User $actor */
        $actor = auth()->user();
        $unlocked = app(SecurityCenterService::class)->unlockAccount($actor, $userId);

        $this->alertMessage('success', 'Akun Dibuka', "Kunci akun {$unlocked->email} berhasil dilepas.");
    }

    public function bulkButton(): void
    {
        if ($this->activeTab === 'sessions') {
            $this->authorize('manageSessions', SecurityCenterPolicy::class);
        } else {
            $this->authorize('manage', SecurityCenterPolicy::class);
        }

        if (! $this->hasBulkSelection()) {
            $this->alertMessage('warning', 'Pilih Data Terlebih Dahulu', 'Silakan centang minimal satu baris data.');

            return;
        }

        $count = $this->effectiveSelectedCount();

        if ($this->activeTab === 'blacklist' && $this->bulkAction === 'delete') {
            $this->confirm('executeBulkUnblock', [], [
                'title' => 'Unblock '.$count.' IP Terpilih?',
                'text' => 'Seluruh IP yang dipilih akan dibuka blokirnya secara asinkron via Scheduler Task.',
                'icon' => 'warning',
                'confirmButtonText' => 'Ya, Unblock Terpilih',
            ]);
        } elseif ($this->activeTab === 'sessions' && $this->bulkAction === 'delete') {
            $this->confirm('executeBulkTerminateSessions', [], [
                'title' => 'Terminate '.$count.' Sesi Terpilih?',
                'text' => 'Seluruh sesi yang dipilih akan diputus paksa.',
                'icon' => 'warning',
                'confirmButtonText' => 'Ya, Terminate',
            ]);
        }
    }

    #[On('executeBulkUnblock')]
    public function executeBulkUnblock(): void
    {
        $this->authorize('manage', SecurityCenterPolicy::class);

        if (! $this->hasBulkSelection()) {
            return;
        }

        if ($this->selectAllMatching) {
            $query = clone $this->search();
            if ($this->excludedIds !== []) {
                $query->whereNotIn('id', $this->excludedIds);
            }
            $ips = $query->pluck('ip_address')->map(static fn ($ip): string => (string) $ip)->all();
        } else {
            $ips = IpBlacklist::whereIn('id', $this->selected)
                ->pluck('ip_address')
                ->map(static fn ($ip): string => (string) $ip)
                ->all();
        }

        $count = count($ips);
        if ($count === 0) {
            $this->resetSelect();

            return;
        }

        $this->startJob(
            BulkUnblockIpJob::class,
            [$ips],
            [
                'title' => 'Bulk Unblock IP Blacklist',
                'message' => "Membuka blokir {$count} alamat IP di latar belakang...",
                'actor_id' => auth()->id(),
                'actor_name' => auth()->user()?->name ?? 'Admin Security Center',
                'excluded_ids' => $this->selectAllMatching ? $this->excludedIds : [],
            ],
            'bulk'
        );

        $this->resetSelect();
        $this->alertMessage('success', 'Diproses di Latar Belakang', "{$count} IP masuk antrean bulk unblock.");
    }

    public function authorizeBulkAction(string $action, mixed $target): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if ($this->activeTab === 'sessions') {
            return $user->can('manageSessions', SecurityCenterPolicy::class);
        }

        return $user->can('manage', SecurityCenterPolicy::class);
    }

    #[On('executeBulkTerminateSessions')]
    public function executeBulkTerminateSessions(): void
    {
        $this->authorize('manageSessions', SecurityCenterPolicy::class);

        if (! $this->hasBulkSelection()) {
            return;
        }

        /** @var User $actor */
        $actor = auth()->user();
        $service = app(SecurityCenterService::class);

        $sessionsQuery = $this->selectAllMatching
            ? (clone $this->search())->when($this->excludedIds !== [], fn ($q) => $q->whereNotIn('id', $this->excludedIds))
            : Session::whereIn('id', $this->selected);

        $sessions = $sessionsQuery->get(['id', 'user_id']);
        $count = 0;

        foreach ($sessions as $session) {
            if ($session->user_id !== null && $service->terminateSessionForActor($actor, (int) $session->user_id, (string) $session->id)) {
                $count++;
            }
        }

        $this->resetSelect();
        $this->alertMessage('success', 'Berhasil', "{$count} sesi perangkat berhasil diputus.");
    }

    public function confirmTerminateSession(int $userId, string $sessionId): void
    {
        $this->authorize('manageSessions', SecurityCenterPolicy::class);

        $this->confirm('executeTerminateSession', ['user_id' => $userId, 'session_id' => $sessionId], [
            'title' => 'Terminate Session?',
            'text' => 'Apakah Anda yakin ingin menghentikan sesi pengguna ini secara paksa?',
            'icon' => 'warning',
            'confirmButtonText' => 'Ya, Hentikan Sesi',
        ]);
    }

    #[On('executeTerminateSession')]
    public function executeTerminateSession(mixed $payload): void
    {
        $this->authorize('manageSessions', SecurityCenterPolicy::class);

        $userId = is_array($payload) ? ($payload['user_id'] ?? null) : null;
        $sessionId = is_array($payload) ? ($payload['session_id'] ?? null) : null;

        if (! $userId || ! $sessionId) {
            return;
        }

        /** @var User $actor */
        $actor = auth()->user();
        app(SecurityCenterService::class)->terminateSessionForActor($actor, (int) $userId, (string) $sessionId);

        $this->alertMessage('success', 'Berhasil', "Session {$sessionId} berhasil dihentikan.");
    }

    public function search()
    {
        if ($this->activeTab === 'events') {
            $query = SystemAuditLog::with('user')->where('stream', SystemAuditLog::STREAM_SECURITY);
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

            if (! empty($this->textSearch)) {
                $query->where(function ($q) use ($likeOp): void {
                    $q
                        ->where('ip_address', $likeOp, "%{$this->textSearch}%")
                        ->orWhere('user_agent', $likeOp, "%{$this->textSearch}%")
                        ->orWhere('actor_name', $likeOp, "%{$this->textSearch}%")
                        ->orWhere('action', $likeOp, "%{$this->textSearch}%")
                        ->orWhere('subject_label', $likeOp, "%{$this->textSearch}%")
                        ->orWhereHas('user', function ($uq) use ($likeOp): void {
                            $uq->where('name', $likeOp, "%{$this->textSearch}%");
                        });
                });
            }

            $this->applyFilters($query);

            $sortCol = $this->sortColumn === 'created_at' ? 'occurred_at' : ($this->sortColumn ?: 'occurred_at');
            $query->orderBy($sortCol, $this->sortDirection ?: 'desc');

            return $query;
        }

        if ($this->activeTab === 'blacklist') {
            $query = IpBlacklist::with('creator');
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

            if (! empty($this->textSearch)) {
                $query->where(function ($q) use ($likeOp): void {
                    $q
                        ->where('ip_address', $likeOp, "%{$this->textSearch}%")
                        ->orWhere('reason', $likeOp, "%{$this->textSearch}%");
                });
            }

            if ($this->filter_blacklist_type === 'permanent') {
                $query->where(function ($q): void {
                    $q->where('is_permanent', true)->orWhereNull('expires_at');
                });
            } elseif ($this->filter_blacklist_type === 'temporary') {
                $query->where('is_permanent', false)->where('expires_at', '>', now());
            }

            $sortCol = in_array($this->sortColumn, ['created_at', 'ip_address', 'strikes', 'expires_at'], true)
                ? $this->sortColumn
                : 'created_at';
            $query->orderBy($sortCol, $this->sortDirection ?: 'desc');

            return $query;
        }

        if ($this->activeTab === 'sessions') {
            $query = Session::with('user.roles')->whereNotNull('user_id');
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

            if (! empty($this->textSearch)) {
                $query->where(function ($q) use ($likeOp): void {
                    $q
                        ->where('ip_address', $likeOp, "%{$this->textSearch}%")
                        ->orWhere('user_agent', $likeOp, "%{$this->textSearch}%")
                        ->orWhereHas('user', function ($uq) use ($likeOp): void {
                            $uq->where('name', $likeOp, "%{$this->textSearch}%")
                                ->orWhere('email', $likeOp, "%{$this->textSearch}%");
                        });
                });
            }

            $sortCol = $this->sortColumn === 'created_at' ? 'last_activity' : ($this->sortColumn ?: 'last_activity');
            $query->orderBy($sortCol, $this->sortDirection ?: 'desc');

            return $query;
        }

        if (in_array($this->activeTab, ['locked_accounts', 'accounts'], true)) {
            $query = User::with('roles')
                ->whereNotNull('locked_until')
                ->where('locked_until', '>', now());

            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            if (! empty($this->textSearch)) {
                $query->where(function ($q) use ($likeOp): void {
                    $q->where('name', $likeOp, "%{$this->textSearch}%")
                        ->orWhere('email', $likeOp, "%{$this->textSearch}%")
                        ->orWhere('username', $likeOp, "%{$this->textSearch}%");
                });
            }

            $query->orderBy('locked_until', $this->sortDirection ?: 'desc');

            return $query;
        }

        if ($this->activeTab === 'login_logs') {
            $query = SystemAuditLog::with('user')
                ->whereIn('stream', [SystemAuditLog::STREAM_AUTH, SystemAuditLog::STREAM_SECURITY])
                ->whereIn('action', ['login_success', 'login_failed', 'brute_force_blocked']);

            $driver = $query->getConnection()->getDriverName();
            $likeOp = $driver === 'pgsql' ? 'ilike' : 'like';

            if (! empty($this->textSearch)) {
                $search = "%{$this->textSearch}%";
                $query->where(function ($q) use ($likeOp, $search, $driver): void {
                    $q
                        ->where('ip_address', $likeOp, $search)
                        ->orWhere('actor_name', $likeOp, $search)
                        ->orWhere('subject_label', $likeOp, $search)
                        ->orWhere('user_agent', $likeOp, $search)
                        ->orWhereHas('user', function ($uq) use ($likeOp, $search): void {
                            $uq->where('name', $likeOp, $search)
                                ->orWhere('email', $likeOp, $search);
                        });

                    if ($driver === 'pgsql') {
                        $q->orWhereRaw('metadata::text ILIKE ?', [$search]);
                    } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                        $q->orWhereRaw('LOWER(CAST(metadata AS CHAR)) LIKE LOWER(?)', [$search]);
                    } else {
                        $q->orWhereRaw('LOWER(CAST(metadata AS TEXT)) LIKE LOWER(?)', [$search]);
                    }
                });
            }

            if (! empty($this->filter_login_status)) {
                match ($this->filter_login_status) {
                    'success' => $query->where('action', 'login_success'),
                    'failed' => $query->where('action', 'login_failed'),
                    'blocked' => $query->where('action', 'brute_force_blocked'),
                    default => $query->where('status', $this->filter_login_status),
                };
            }

            $sortCol = $this->sortColumn === 'created_at' ? 'occurred_at' : ($this->sortColumn ?: 'occurred_at');
            $query->orderBy($sortCol, $this->sortDirection ?: 'desc');

            return $query;
        }

        return null;
    }

    public function render(SecurityCenterService $service, FirewallService $firewall, SecurityPolicyEnforcer $enforcer)
    {
        $posture = method_exists($enforcer, 'calculatePostureScore')
            ? $enforcer->calculatePostureScore()
            : $enforcer->computeSecurityPostureScore();

        if (! $this->readyToLoad) {
            return view('livewire.system.security-center', [
                'metrics' => [],
                'posture' => $posture,
                'cspViolations' => [],
            ])
                ->layout('layouts.base')
                ->layoutData(['title' => 'Security Center & Threat Defense']);
        }

        $metrics = $firewall->getDashboardMetrics();
        $metrics['two_factor'] = $service->getTwoFactorAdoptionMetrics();
        $metrics['locked_accounts_count'] = Schema::hasTable('users')
            ? User::whereNotNull('locked_until')->where('locked_until', '>', now())->count()
            : 0;

        $hasAuditTable = Schema::hasTable('system_audit_logs');
        if ($hasAuditTable) {
            $startToday = now()->startOfDay()->format('Y-m-d H:i:s');
            $loginAgg = SystemAuditLog::query()
                ->whereIn('stream', [SystemAuditLog::STREAM_AUTH, SystemAuditLog::STREAM_SECURITY])
                ->whereIn('action', ['login_success', 'login_failed', 'brute_force_blocked'])
                ->selectRaw(
                    'COUNT(*) as total_all, '
                    .'SUM(CASE WHEN occurred_at >= ? THEN 1 ELSE 0 END) as today_total, '
                    ."SUM(CASE WHEN occurred_at >= ? AND action = 'login_success' THEN 1 ELSE 0 END) as today_success, "
                    ."SUM(CASE WHEN occurred_at >= ? AND action = 'login_failed' THEN 1 ELSE 0 END) as today_failed, "
                    ."SUM(CASE WHEN occurred_at >= ? AND action = 'brute_force_blocked' THEN 1 ELSE 0 END) as today_blocked",
                    [$startToday, $startToday, $startToday, $startToday]
                )
                ->first();

            $metrics['login_logs'] = [
                'total_all' => (int) ($loginAgg->total_all ?? 0),
                'today_total' => (int) ($loginAgg->today_total ?? 0),
                'today_success' => (int) ($loginAgg->today_success ?? 0),
                'today_failed' => (int) ($loginAgg->today_failed ?? 0),
                'today_blocked' => (int) ($loginAgg->today_blocked ?? 0),
            ];
        } else {
            $metrics['login_logs'] = [
                'total_all' => 0,
                'today_total' => 0,
                'today_success' => 0,
                'today_failed' => 0,
                'today_blocked' => 0,
            ];
        }

        $cspViolations = [];
        try {
            if ($hasAuditTable) {
                $cspViolations = SystemAuditLog::query()
                    ->where('stream', SystemAuditLog::STREAM_SECURITY)
                    ->where('action', 'csp.violation')
                    ->orderByDesc('occurred_at')
                    ->orderByDesc('id')
                    ->limit(15)
                    ->get()
                    ->map(static function (SystemAuditLog $log): array {
                        $meta = is_array($log->metadata) ? $log->metadata : [];

                        return [
                            'document_uri' => $meta['document_uri'] ?? '-',
                            'violated_directive' => $meta['violated_directive'] ?? ($meta['effective_directive'] ?? 'unknown'),
                            'blocked_uri' => $meta['blocked_uri'] ?? '-',
                            'disposition' => $meta['disposition'] ?? 'enforce',
                            'client_ip' => $meta['client_ip'] ?? $log->ip_address,
                            'reported_at' => $log->occurred_at?->toIso8601String(),
                        ];
                    })
                    ->all();
            }

            $cacheConst = CspViolationReportController::class.'::RECENT_VIOLATIONS_CACHE_KEY';
            $cacheKey = defined($cacheConst)
                ? (string) constant($cacheConst)
                : 'security:csp_violations:recent';
            $cachedCsp = Cache::get($cacheKey, []);
            if (is_array($cachedCsp) && $cachedCsp !== []) {
                $cspViolations = array_slice(array_merge($cachedCsp, $cspViolations), 0, 15);
            }
        } catch (\Throwable) {
        }

        $data = [
            'metrics' => $metrics,
            'posture' => $posture,
            'cspViolations' => $cspViolations,
        ];

        $perPage = (int) ($this->perPage ?: 10);

        if ($this->activeTab === 'events') {
            $paginator = $hasAuditTable
                ? $this->search()->paginate($perPage, ['*'], 'eventsPage')
                : new LengthAwarePaginator([], 0, $perPage);
            $this->totalData = $paginator->total();
            $data['events'] = $paginator;
        } elseif ($this->activeTab === 'blacklist') {
            $paginator = Schema::hasTable('ip_blacklists')
                ? $this->search()->paginate($perPage, ['*'], 'blacklistPage')
                : new LengthAwarePaginator([], 0, $perPage);
            $this->totalData = $paginator->total();
            $data['blacklists'] = $paginator;
        } elseif ($this->activeTab === 'sessions') {
            $paginator = Schema::hasTable('sessions')
                ? $this->search()->paginate($perPage, ['*'], 'sessionsPage')
                : new LengthAwarePaginator([], 0, $perPage);
            $this->totalData = $paginator->total();
            $data['active_sessions'] = $paginator;
        } elseif (in_array($this->activeTab, ['locked_accounts', 'accounts'], true)) {
            $paginator = Schema::hasTable('users')
                ? $this->search()->paginate($perPage, ['*'], 'lockedPage')
                : new LengthAwarePaginator([], 0, $perPage);
            $this->totalData = $paginator->total();
            $data['locked_accounts'] = $paginator;
        } elseif ($this->activeTab === 'login_logs') {
            $paginator = $hasAuditTable
                ? $this->search()->paginate($perPage, ['*'], 'loginLogsPage')
                : new LengthAwarePaginator([], 0, $perPage);
            $this->totalData = $paginator->total();
            $data['login_logs'] = $paginator;
        }

        return view('livewire.system.security-center', $data)
            ->layout('layouts.base')
            ->layoutData(['title' => 'Security Center & Threat Defense']);
    }
}
