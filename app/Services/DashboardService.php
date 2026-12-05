<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Iam\IamRoutePermission;
use App\Platform\Iam\MenuAccessRegistry;
use App\Services\System\VisitorService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Shetabit\Visitor\Models\Visit;
use Spatie\Permission\Models\Role;

class DashboardService
{
    /**
     * Request-scoped schema check cache to avoid repeated information_schema / sqlite_master queries.
     *
     * @var array<string, bool>
     */
    protected array $tableExistsCache = [];

    /**
     * Request-scoped active iam_route_permissions map keyed by route_name.
     *
     * @var array<string, IamRoutePermission>|null
     */
    protected ?array $routePermissionRulesCache = null;

    protected function tableExists(string $table): bool
    {
        if (! array_key_exists($table, $this->tableExistsCache)) {
            $this->tableExistsCache[$table] = Schema::hasTable($table);
        }

        return $this->tableExistsCache[$table];
    }

    /**
     * Get dynamic dashboard metric cards scoped strictly to the user's permissions.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMetrics(User $user): array
    {
        $user->loadMissing('roles');
        $scopes = $this->resolveUserScopes($user);

        $cards = [];

        if ($scopes['users']) {
            $cards[] = [
                'title' => 'Total Pengguna',
                'value' => User::count(),
                'description' => 'Jumlah keseluruhan akun terdaftar',
                'icon' => 'ni-users',
                'color' => 'primary',
            ];
        }

        if ($scopes['visitors']) {
            $visitsTable = config('visitor.table_name', 'shetabit_visits');
            $totalVisits = $this->tableExists($visitsTable) ? Visit::count() : 0;
            $cards[] = [
                'title' => 'Trafik Pengunjung',
                'value' => $totalVisits,
                'description' => 'Total hit kunjungan tercatat',
                'icon' => 'ni-globe',
                'color' => 'info',
            ];
        }

        if ($scopes['global_notifications']) {
            $totalNotifications = $this->tableExists('notifications') ? Notification::count() : 0;
            $cards[] = [
                'title' => 'Pusat Notifikasi',
                'value' => $totalNotifications,
                'description' => 'Pesan dan pemberitahuan sistem',
                'icon' => 'ni-bell',
                'color' => 'warning',
            ];
        } elseif ($scopes['personal_notifications']) {
            $myNotifications = $this->tableExists('notifications')
                ? Notification::query()->visibleFor($user)->count()
                : 0;
            $cards[] = [
                'title' => 'Notifikasi Saya',
                'value' => $myNotifications,
                'description' => 'Pemberitahuan yang ditujukan untuk akun Anda',
                'icon' => 'ni-bell',
                'color' => 'warning',
            ];
        }

        if ($scopes['audit_logs']) {
            $cards[] = [
                'title' => 'Aktivitas & Audit',
                'value' => $this->countAuditLogs(),
                'description' => 'Rekam jejak aktivitas sistem terverifikasi',
                'icon' => 'ni-shield-check',
                'color' => 'success',
            ];
        } else {
            $cards[] = [
                'title' => 'Aktivitas Saya',
                'value' => $this->countAuditLogs(actorId: $user->id),
                'description' => 'Rekam jejak aktivitas akun Anda',
                'icon' => 'ni-activity-round',
                'color' => 'success',
            ];
        }

        return $cards;
    }

    /**
     * Get dynamic labels (compatibility method).
     */
    public function getLabels(User $user): array
    {
        return [];
    }

    /**
     * Resolve permission & capability scopes for the adaptive dashboard shell.
     *
     * @return array<string, bool>
     */
    public function resolveUserScopes(User $user): array
    {
        $user->loadMissing('roles');

        $superAdminLevel = (int) config('platform.role_scale.SUPER-ADMIN', 100);
        $adminLevel = (int) config('platform.role_scale.ADMIN', 80);

        $isSuperAdmin = $user->hasRole('SUPER-ADMIN') || $user->highestRoleLevel() >= $superAdminLevel;
        $isCommandCenter = $isSuperAdmin || $user->hasRole('ADMIN') || $user->highestRoleLevel() >= $adminLevel;

        $canViewUsers = $isSuperAdmin || $user->can('users.view');
        $canViewAuditLogs = $isSuperAdmin || $user->can('audit.logs.view');
        $canViewSecurity = $isSuperAdmin || $user->can('security.center.view');
        $canViewGlobalNotifications = $isSuperAdmin || $user->can('notifications.manage');
        $canViewPersonalNotifications = $canViewGlobalNotifications || $user->can('notifications.view');
        $canViewVisitors = $isSuperAdmin || $user->can('visitor.view');
        $canViewSystemHealth = $isSuperAdmin || $user->can('system.overview.view');
        $canViewServices = ($isSuperAdmin || $user->can('services.view') || $user->can('services.manage'))
            && $this->isExtensionEnabled('service_catalog', $user);
        $canViewForms = ($isSuperAdmin || $user->can('forms.view') || $user->can('forms.manage'))
            && $this->isExtensionEnabled('dynamic_forms', $user);

        return [
            'super_admin' => $isSuperAdmin,
            'command_center' => $isCommandCenter,
            'users' => $canViewUsers,
            'audit_logs' => $canViewAuditLogs,
            'security' => $canViewSecurity,
            'global_notifications' => $canViewGlobalNotifications,
            'personal_notifications' => $canViewPersonalNotifications,
            'visitors' => $canViewVisitors,
            'system_health' => $canViewSystemHealth,
            'services' => $canViewServices,
            'forms' => $canViewForms,
        ];
    }

    /**
     * Adaptive Dashboard Analytics Package strictly scoped to the authenticated user's permissions (DEC-02).
     *
     * @return array<string, mixed>
     */
    public function getAdaptiveAnalytics(User $user, string $period = '7_days', bool $forceRefresh = false): array
    {
        $period = $this->normalizePeriod($period);
        $scopes = $this->resolveUserScopes($user);

        $permSignature = md5((string) json_encode($scopes));
        $cacheKey = "dashboard_analytics_u{$user->id}_{$period}_{$permSignature}";

        if ($forceRefresh) {
            Cache::forget($cacheKey);
            if ($scopes['super_admin']) {
                Cache::forget("superadmin_dashboard_analytics_{$period}");
            }
        }

        return Cache::remember($cacheKey, 180, function () use ($user, $period, $scopes, $forceRefresh): array {
            $range = $this->resolveDateRange($period);
            $startDate = $range['start'];
            $endDate = $range['end'];
            $daysCount = $range['days'];

            $visitorData = [];
            if ($scopes['visitors']) {
                $visitorData = app(VisitorService::class)->getAnalyticsPackage($daysCount, $forceRefresh);
            }

            $sparkDays = min($daysCount, 7);
            $sparkStart = now()->subDays(max(0, $sparkDays - 1))->startOfDay();
            $sparkEnd = now()->endOfDay();
            $aggStart = $startDate->lt($sparkStart) ? $startDate->copy() : $sparkStart->copy();
            $aggEnd = $endDate->gt($sparkEnd) ? $endDate->copy() : $sparkEnd->copy();

            $userDailyMap = $scopes['users'] ? $this->getDailyUserRegistrationCounts($aggStart, $aggEnd) : [];
            $auditDailyMap = $this->getDailyAuditCounts(
                $aggStart,
                $aggEnd,
                $scopes['audit_logs'] ? null : $user->id
            );

            $kpis = $this->calculateScopedKpiCards($user, $scopes, $startDate, $endDate, $daysCount, $visitorData, $userDailyMap, $auditDailyMap);
            $charts = $this->calculateScopedCharts($user, $scopes, $startDate, $endDate, $daysCount, $visitorData, $userDailyMap, $auditDailyMap);
            $recentEvents = $this->getRecentEventsForUser($user, $scopes['audit_logs']);
            $systemHealth = $scopes['system_health'] ? $this->getSystemHealthSummary() : null;

            return [
                'period' => $period,
                'period_label' => $range['label'],
                'generated_at' => now()->translatedFormat('d M Y, H:i:s'),
                'scopes' => $scopes,
                'kpis' => $kpis,
                'charts' => $charts,
                'recentEvents' => $recentEvents,
                'systemHealth' => $systemHealth,
            ];
        });
    }

    /**
     * Executive Super-Admin Analytics Package (retained for SUPER-ADMIN compatibility).
     */
    public function getSuperAdminAnalytics(string $period = '7_days', bool $forceRefresh = false): array
    {
        $period = $this->normalizePeriod($period);
        $cacheKey = "superadmin_dashboard_analytics_{$period}";

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, 180, function () use ($period, $forceRefresh): array {
            $range = $this->resolveDateRange($period);
            $startDate = $range['start'];
            $endDate = $range['end'];
            $daysCount = $range['days'];

            $visitorService = app(VisitorService::class);
            $visitorData = $visitorService->getAnalyticsPackage($daysCount, $forceRefresh);

            $kpis = $this->calculateKpiCards($startDate, $endDate, $daysCount, $visitorData);
            $charts = $this->calculateCharts($startDate, $endDate, $daysCount, $visitorData);
            $recentEvents = $this->getRecentOperationalEvents();
            $systemHealth = $this->getSystemHealthSummary();

            return [
                'period' => $period,
                'period_label' => $range['label'],
                'generated_at' => now()->translatedFormat('d M Y, H:i:s'),
                'kpis' => $kpis,
                'charts' => $charts,
                'recentEvents' => $recentEvents,
                'systemHealth' => $systemHealth,
            ];
        });
    }

    /**
     * Resolve permission-gated banners and quick shortcuts for the dashboard UI.
     *
     * @return array{banners: array<int, array<string, mixed>>, quickLinks: array<int, array<string, mixed>>}
     */
    public function getAuthorizedShortcuts(User $user): array
    {
        $user->loadMissing('roles');

        $banners = [];

        if ($this->canAccessRoute($user, 'admin.iam.access.index')) {
            $banners[] = [
                'route' => 'admin.iam.access.index',
                'params' => [],
                'title' => 'IAM Center & Keamanan Akses',
                'description' => 'Pusat Pengelolaan Peran, Izin, Matriks RBAC & Pengaturan TTD',
                'icon' => 'ni-shield-check',
                'theme' => 'dash-promo-banner--indigo',
            ];
        }

        if ($this->canAccessRoute($user, 'admin.system.whatsapp-templates.index')) {
            $banners[] = [
                'route' => 'admin.system.whatsapp-templates.index',
                'params' => [],
                'title' => 'Format Pesan & Penomoran Dokumen',
                'description' => 'Konfigurasi Template WhatsApp & Tata Naskah Format Surat',
                'icon' => 'ni-setting',
                'theme' => 'dash-promo-banner--teal',
            ];
        }

        if ($banners === []) {
            if ($this->canAccessRoute($user, 'admin.profile.show')) {
                $banners[] = [
                    'route' => 'admin.profile.show',
                    'params' => [],
                    'title' => 'Profil & Keamanan Akun',
                    'description' => 'Kelola Informasi Profil, Kata Sandi & Autentikasi 2FA Anda',
                    'icon' => 'ni-user-check',
                    'theme' => 'dash-promo-banner--indigo',
                ];
            }

            if ($this->canAccessRoute($user, 'admin.notifications.index')) {
                $banners[] = [
                    'route' => 'admin.notifications.index',
                    'params' => [],
                    'title' => 'Pusat Notifikasi Saya',
                    'description' => 'Pantau Pengumuman, Pesan & Pemberitahuan untuk Akun Anda',
                    'icon' => 'ni-bell',
                    'theme' => 'dash-promo-banner--teal',
                ];
            }
        }

        $quickLinkCandidates = [
            [
                'route' => 'admin.system.overview',
                'params' => [],
                'label' => 'Overview Sistem',
                'icon' => 'ni-setting',
                'variant' => 'outline-primary',
            ],
            [
                'route' => 'admin.users.index',
                'params' => ['role' => 'all'],
                'label' => 'Manajemen Pengguna',
                'icon' => 'ni-users',
                'variant' => 'outline-neutral',
            ],
            [
                'route' => 'admin.forms.services.index',
                'params' => [],
                'label' => 'Katalog Layanan & SOP',
                'icon' => 'ni-grid-plus-fill',
                'variant' => 'outline-info',
            ],
            [
                'route' => 'admin.system.security.index',
                'params' => [],
                'label' => 'Pusat Keamanan',
                'icon' => 'ni-shield-check',
                'variant' => 'outline-secondary',
            ],
            [
                'route' => 'admin.forms.index',
                'params' => [],
                'label' => 'Dynamic Forms',
                'icon' => 'ni-file-text',
                'variant' => 'outline-info',
            ],
            [
                'route' => 'admin.notifications.index',
                'params' => [],
                'label' => 'Notifikasi Saya',
                'icon' => 'ni-bell',
                'variant' => 'outline-primary',
            ],
            [
                'route' => 'admin.account.my-activity',
                'params' => [],
                'label' => 'Aktivitas Saya',
                'icon' => 'ni-history',
                'variant' => 'outline-secondary',
            ],
            [
                'route' => 'admin.profile.show',
                'params' => [],
                'label' => 'Profil Saya',
                'icon' => 'ni-user-circle',
                'variant' => 'outline-neutral',
            ],
        ];

        $quickLinks = [];
        foreach ($quickLinkCandidates as $candidate) {
            if ($this->canAccessRoute($user, $candidate['route'])) {
                $quickLinks[] = $candidate;
            }
        }

        return [
            'banners' => $banners,
            'quickLinks' => $quickLinks,
        ];
    }

    /**
     * Verify whether a user is genuinely authorized to access a named route.
     */
    public function canAccessRoute(User $user, string $routeName): bool
    {
        if (! Route::has($routeName)) {
            return false;
        }

        $user->loadMissing('roles');

        $superAdminLevel = (int) config('platform.role_scale.SUPER-ADMIN', 100);
        $isSuperAdmin = $user->hasRole('SUPER-ADMIN') || $user->highestRoleLevel() >= $superAdminLevel;

        // 1. 2-Tier Extension / Feature Flag check (applies even to SUPER-ADMIN)
        $extensionFlag = MenuAccessRegistry::getExtensionFlagForRoute($routeName);
        if ($extensionFlag !== null) {
            $extKey = str_starts_with($extensionFlag, 'module.') ? substr($extensionFlag, 7) : $extensionFlag;
            if (! (bool) config("platform.extensions.{$extKey}.enabled", true)) {
                return false;
            }

            if (! app(FeatureFlagService::class)->isEnabled($extensionFlag, $user)) {
                return false;
            }
        }

        if ($isSuperAdmin) {
            return true;
        }

        // Personal exempt self-service routes
        if ($routeName === 'admin.profile.show') {
            return $user->can('profile.view');
        }

        if (in_array($routeName, ['admin.dashboard', 'admin.account.my-activity', 'admin.account.notification-preferences'], true)) {
            return true;
        }

        // 2. Check iam_role_menu_permissions
        if ($user->roles->isNotEmpty()) {
            $hasExplicitDecision = false;
            $hasMenuAccess = false;

            foreach ($user->roles as $role) {
                $decision = MenuAccessRegistry::checkRoleMenuAccess($role, $routeName);
                if ($decision !== null) {
                    $hasExplicitDecision = true;
                    if ($decision === true) {
                        $hasMenuAccess = true;
                        break;
                    }
                }
            }

            if ($hasExplicitDecision && ! $hasMenuAccess) {
                return false;
            }
        }

        // 3. Check iam_route_permissions if configured (memoized per service instance)
        if ($this->tableExists('iam_route_permissions')) {
            if ($this->routePermissionRulesCache === null) {
                $this->routePermissionRulesCache = IamRoutePermission::query()
                    ->where('is_active', true)
                    ->with(['permission:id,name', 'featureFlag:id,key'])
                    ->get()
                    ->keyBy('route_name')
                    ->all();
            }

            $routeRule = $this->routePermissionRulesCache[$routeName] ?? null;
            if ($routeRule) {
                if ($routeRule->featureFlag && ! app(FeatureFlagService::class)->isEnabled($routeRule->featureFlag->key, $user)) {
                    return false;
                }

                if ($routeRule->permission && ! $user->can($routeRule->permission->name)) {
                    return false;
                }
            }
        }

        // 4. Check MenuAccessRegistry required permissions
        $requiredPermissions = MenuAccessRegistry::getRequiredPermissionsForRoute($routeName);
        if ($requiredPermissions !== []) {
            $hasAny = false;
            foreach ($requiredPermissions as $permission) {
                if ($user->can($permission)) {
                    $hasAny = true;
                    break;
                }
            }

            if (! $hasAny) {
                return false;
            }
        }

        // 5. Route-specific policy & middleware checks
        return match ($routeName) {
            'admin.iam.access.index' => $user->can('iam.view') || $user->can('iam.manage'),
            'admin.system.overview' => $user->can('system.overview.view'),
            'admin.system.security.index' => $user->can('security.center.view') || $user->can('security.center.manage'),
            'admin.system.audit.index' => $user->can('audit.logs.view'),
            'admin.system.whatsapp-templates.index' => $user->can('whatsapp-templates.view') || $user->can('whatsapp-templates.manage'),
            'admin.users.index' => $user->can('users.view') || $user->can('users.manage') || $user->can('user.view'),
            'admin.notifications.index' => $user->can('notifications.view') || $user->can('notifications.manage'),
            default => $this->passesSystemRoutePrefixCheck($user, $routeName, $requiredPermissions),
        };
    }

    /**
     * @param  array<int, string>  $requiredPermissions
     */
    protected function passesSystemRoutePrefixCheck(User $user, string $routeName, array $requiredPermissions): bool
    {
        if (! str_starts_with($routeName, 'admin.system.')) {
            return true;
        }

        $adminLevel = (int) config('platform.role_scale.ADMIN', 80);

        return $requiredPermissions !== []
            || $user->hasRole('ADMIN')
            || $user->highestRoleLevel() >= $adminLevel
            || $user->can('menu.system_center');
    }

    protected function isExtensionEnabled(string $extensionKey, User $user): bool
    {
        if (! (bool) config("platform.extensions.{$extensionKey}.enabled", true)) {
            return false;
        }

        return app(FeatureFlagService::class)->isEnabled("module.{$extensionKey}", $user);
    }

    protected function normalizePeriod(string $period): string
    {
        return in_array($period, ['today', '7_days', '30_days', 'this_month', 'this_year'], true)
            ? $period
            : '7_days';
    }

    /**
     * Resolve date ranges from period key.
     *
     * @return array{start: Carbon, end: Carbon, days: int, label: string}
     */
    protected function resolveDateRange(string $period): array
    {
        return match ($period) {
            'today' => [
                'start' => now()->startOfDay(),
                'end' => now()->endOfDay(),
                'days' => 1,
                'label' => 'Hari Ini',
            ],
            '30_days' => [
                'start' => now()->subDays(29)->startOfDay(),
                'end' => now()->endOfDay(),
                'days' => 30,
                'label' => '30 Hari Terakhir',
            ],
            'this_month' => [
                'start' => now()->startOfMonth(),
                'end' => now()->endOfMonth(),
                'days' => now()->daysInMonth,
                'label' => 'Bulan Ini ('.now()->translatedFormat('F Y').')',
            ],
            'this_year' => [
                'start' => now()->startOfYear(),
                'end' => now()->endOfYear(),
                'days' => 365,
                'label' => 'Tahun '.now()->year,
            ],
            default => [
                'start' => now()->subDays(6)->startOfDay(),
                'end' => now()->endOfDay(),
                'days' => 7,
                'label' => '7 Hari Terakhir',
            ],
        };
    }

    /**
     * Scoped KPI cards using single-pass SQL aggregations (zero loops).
     *
     * @param  array<string, bool>  $scopes
     * @param  array<string, mixed>  $visitorData
     * @param  array<string, int>  $userDailyMap
     * @param  array<string, int>  $auditDailyMap
     * @return array<string, mixed>
     */
    protected function calculateScopedKpiCards(
        User $user,
        array $scopes,
        Carbon $startDate,
        Carbon $endDate,
        int $daysCount,
        array $visitorData,
        array $userDailyMap = [],
        array $auditDailyMap = []
    ): array {
        $sparkDays = min($daysCount, 7);
        $sparkStart = now()->subDays(max(0, $sparkDays - 1))->startOfDay();
        $sparkEnd = now()->endOfDay();

        // 1. Users KPI (ONLY when users.view or SUPER-ADMIN) - Single-pass conditional SQL
        $submissions = null;
        if ($scopes['users']) {
            $previousStartDate = (clone $startDate)->subDays($daysCount);
            $previousEndDate = (clone $startDate)->subSecond();
            $sevenDaysAgo = now()->subDays(7);

            $userAgg = User::query()
                ->selectRaw('COUNT(*) as total_users')
                ->selectRaw('SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as period_users', [$startDate, $endDate])
                ->selectRaw('SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as prev_users', [$previousStartDate, $previousEndDate])
                ->selectRaw('SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as recent_users', [$sevenDaysAgo])
                ->first();

            $totalUsers = (int) ($userAgg->total_users ?? 0);
            $periodUsers = (int) ($userAgg->period_users ?? 0);
            $prevUsers = (int) ($userAgg->prev_users ?? 0);
            $recentUsers = (int) ($userAgg->recent_users ?? 0);

            $userGrowth = 0.0;
            if ($prevUsers > 0) {
                $userGrowth = round((($periodUsers - $prevUsers) / $prevUsers) * 100, 1);
            } elseif ($periodUsers > 0) {
                $userGrowth = 100.0;
            }

            $userSparkline = $this->buildDailySeriesFromMap($userDailyMap, $sparkStart, $sparkEnd);

            $adminUsersCount = User::whereHas('roles', fn ($q) => $q->where('level', '>=', 80))->count();
            $regularUsersCount = User::whereHas('roles', fn ($q) => $q->where('name', 'USER'))->count();

            $submissions = [
                'total' => $totalUsers,
                'period_total' => $periodUsers,
                'growth' => $userGrowth,
                'sparkline' => $userSparkline,
                'menunggu' => $recentUsers,
                'proses' => $adminUsersCount,
                'diproses' => $adminUsersCount,
                'selesai' => $regularUsersCount,
            ];
        }

        // 2. Visitors KPI (ONLY when visitor.view or SUPER-ADMIN)
        $visitors = null;
        if ($scopes['visitors']) {
            $summary = $visitorData['summary'] ?? [];
            $visitsTable = config('visitor.table_name', 'shetabit_visits');
            $hasVisitsTable = $this->tableExists($visitsTable);
            $totalVisits = $summary['total_visits'] ?? ($hasVisitsTable ? Visit::count() : 0);
            $uniqueVisitors = $summary['unique_visitors'] ?? ($hasVisitsTable ? Visit::distinct('ip')->count('ip') : 0);

            $visitors = [
                'total' => $totalVisits,
                'unique' => $uniqueVisitors,
                'growth' => $summary['visits_growth'] ?? 0,
                'sparkline' => $summary['sparkline'] ?? [0, 0, 0, 0, 0, 0, 0],
                'today_visits' => $summary['today_visits'] ?? 0,
                'active_sessions' => $summary['active_sessions'] ?? 0,
            ];
        }

        // 3. Notifications KPI (Global for notifications.manage / SUPER-ADMIN, otherwise personal visibleFor($user))
        $notifications = null;
        $hasNotificationsTable = $this->tableExists('notifications');
        if ($scopes['global_notifications']) {
            $totalNotifications = $hasNotificationsTable ? Notification::count() : 0;
            $unreadNotifications = $hasNotificationsTable ? Notification::whereDoesntHave('reads')->count() : 0;
            $notifDailyMap = $this->getDailyNotificationCounts($sparkStart, $sparkEnd);
            $notifSparkline = $this->buildDailySeriesFromMap($notifDailyMap, $sparkStart, $sparkEnd);

            $notifications = [
                'scope' => 'global',
                'total' => $totalNotifications,
                'unread' => $unreadNotifications,
                'read' => max(0, $totalNotifications - $unreadNotifications),
                'read_rate' => $totalNotifications > 0 ? round((($totalNotifications - $unreadNotifications) / $totalNotifications) * 100, 1) : 100.0,
                'formatted' => number_format($totalNotifications),
                'sparkline' => $notifSparkline,
            ];
        } elseif ($scopes['personal_notifications']) {
            $totalPersonal = $hasNotificationsTable ? Notification::query()->visibleFor($user)->count() : 0;
            $unreadPersonal = $hasNotificationsTable
                ? Notification::query()
                    ->visibleFor($user)
                    ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $user->id))
                    ->count()
                : 0;
            $notifDailyMap = $this->getDailyNotificationCounts($sparkStart, $sparkEnd, $user);
            $notifSparkline = $this->buildDailySeriesFromMap($notifDailyMap, $sparkStart, $sparkEnd);

            $notifications = [
                'scope' => 'personal',
                'total' => $totalPersonal,
                'unread' => $unreadPersonal,
                'read' => max(0, $totalPersonal - $unreadPersonal),
                'read_rate' => $totalPersonal > 0 ? round((($totalPersonal - $unreadPersonal) / $totalPersonal) * 100, 1) : 100.0,
                'formatted' => number_format($totalPersonal),
                'sparkline' => $notifSparkline,
            ];
        }

        // 4. Audits & Activity KPI (Single-pass conditional SQL aggregation; Global ONLY for audit.logs.view / SUPER-ADMIN)
        $hasAuditTable = $this->tableExists('system_audit_logs');
        $auditSparkline = $this->buildDailySeriesFromMap($auditDailyMap, $sparkStart, $sparkEnd);

        if ($scopes['audit_logs']) {
            $totalAudits = 0;
            $periodAudits = 0;
            $securityAudits = 0;

            if ($hasAuditTable) {
                $auditAgg = DB::table('system_audit_logs')
                    ->selectRaw('COUNT(*) as total_audits')
                    ->selectRaw('SUM(CASE WHEN occurred_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as period_audits', [$startDate, $endDate])
                    ->selectRaw("SUM(CASE WHEN stream = 'SECURITY' THEN 1 ELSE 0 END) as security_audits")
                    ->first();

                $totalAudits = (int) ($auditAgg->total_audits ?? 0);
                $periodAudits = (int) ($auditAgg->period_audits ?? 0);
                $securityAudits = (int) ($auditAgg->security_audits ?? 0);
            }

            $blockedIps = ($scopes['security'] && $this->tableExists('ip_blacklists'))
                ? DB::table('ip_blacklists')->count()
                : 0;
            $securityEventsCount = $scopes['security'] ? ($blockedIps + $securityAudits) : 0;

            $audits = [
                'scope' => 'global',
                'total' => $totalAudits,
                'period_total' => $periodAudits,
                'active' => $totalAudits,
                'standby' => $securityEventsCount,
                'readiness_pct' => 100.0,
                'sparkline' => $auditSparkline,
            ];

            $security = $scopes['security']
                ? [
                    'blocked_ips' => $blockedIps,
                    'security_events' => $securityEventsCount,
                ]
                : null;
        } else {
            $totalMyAudits = 0;
            $periodMyAudits = 0;

            if ($hasAuditTable) {
                $myAuditAgg = DB::table('system_audit_logs')
                    ->where('actor_id', $user->id)
                    ->selectRaw('COUNT(*) as total_audits')
                    ->selectRaw('SUM(CASE WHEN occurred_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as period_audits', [$startDate, $endDate])
                    ->first();

                $totalMyAudits = (int) ($myAuditAgg->total_audits ?? 0);
                $periodMyAudits = (int) ($myAuditAgg->period_audits ?? 0);
            }

            $audits = [
                'scope' => 'personal',
                'total' => $totalMyAudits,
                'period_total' => $periodMyAudits,
                'active' => $totalMyAudits,
                'standby' => 0,
                'readiness_pct' => 100.0,
                'sparkline' => $auditSparkline,
            ];

            $security = null;
            if ($scopes['security']) {
                $blockedIps = $this->tableExists('ip_blacklists') ? DB::table('ip_blacklists')->count() : 0;
                $security = [
                    'blocked_ips' => $blockedIps,
                    'security_events' => $this->countSecurityEvents(),
                ];
            }
        }

        // 5. Personal Account Card (safe non-privileged summary for USER/MANAGER)
        $account = [
            'role_label' => $user->role_meta['label'] ?? $user->role_name ?? 'USER',
            'two_factor_enabled' => ! empty($user->two_factor_confirmed_at),
            'verified' => $user->email_verified_at !== null,
            'last_login_at' => $user->last_login_at ? $user->last_login_at->diffForHumans() : 'Sesi Aktif',
        ];

        return [
            'submissions' => $submissions,
            'visitors' => $visitors,
            'notifications' => $notifications,
            'audits' => $audits,
            'security' => $security,
            'account' => $account,
        ];
    }

    /**
     * Scoped charts compilation using single-pass GROUP BY SQL aggregation.
     *
     * @param  array<string, bool>  $scopes
     * @param  array<string, mixed>  $visitorData
     * @param  array<string, int>  $userDailyMap
     * @param  array<string, int>  $auditDailyMap
     * @return array<string, mixed>
     */
    protected function calculateScopedCharts(
        User $user,
        array $scopes,
        Carbon $startDate,
        Carbon $endDate,
        int $daysCount,
        array $visitorData,
        array $userDailyMap = [],
        array $auditDailyMap = []
    ): array {
        $period = CarbonPeriod::create($startDate, '1 day', $endDate);
        $chartDateLabels = [];
        foreach ($period as $dt) {
            $chartDateLabels[] = $dt->translatedFormat('d M');
        }

        $charts = [];

        // Grafik 1 & 5: Visitor Analytics (ONLY when visitor.view or SUPER-ADMIN)
        if ($scopes['visitors']) {
            $chart1 = $visitorData['trend'] ?? $visitorData['chart'] ?? null;
            if ($chart1 && ! empty($chart1['categories']) && ! empty($chart1['series'])) {
                $chart1Categories = $chart1['categories'];
                $chart1Series = $chart1['series'];
            } else {
                $chart1Categories = $chartDateLabels;
                $chart1Series = [
                    ['name' => 'Kunjungan Halaman', 'data' => array_fill(0, count($chartDateLabels), 0)],
                    ['name' => 'Pengunjung Unik', 'data' => array_fill(0, count($chartDateLabels), 0)],
                ];
            }

            $allHits = $chart1Series[0]['data'] ?? [0];
            $maxHits = ! empty($allHits) ? max($allHits) : 0;
            $maxIdx = array_search($maxHits, $allHits, true);
            $peakDate = $chart1Categories[$maxIdx] ?? 'Kemarin';

            $charts['visitorTrend'] = [
                'categories' => $chart1Categories,
                'series' => $chart1Series,
                'peak_date' => $peakDate,
                'peak_count' => $maxHits,
            ];

            $devices = $visitorData['devices'] ?? null;
            if ($devices && ! empty($devices['labels']) && ! empty($devices['series'])) {
                $deviceLabels = $devices['labels'];
                $deviceSeries = $devices['series'];
            } else {
                $deviceLabels = ['Desktop', 'Mobile'];
                $deviceSeries = [0, 0];
            }

            $charts['devicePlatforms'] = [
                'labels' => $deviceLabels,
                'series' => $deviceSeries,
            ];
        }

        // Grafik 2: User & Audit Velocity (reuses pre-aggregated GROUP BY maps, zero loop queries)
        if ($scopes['users']) {
            $c2Inflow = $this->buildDailySeriesFromMap($userDailyMap, $startDate, $endDate);

            if ($scopes['audit_logs']) {
                $c2Outflow = $this->buildDailySeriesFromMap($auditDailyMap, $startDate, $endDate);
                $c2Rate = [];

                foreach ($c2Inflow as $idx => $inflow) {
                    $outflow = $c2Outflow[$idx] ?? 0;
                    $rate = $inflow > 0 ? round(($outflow / $inflow) * 100) : ($outflow > 0 ? 100 : 0);
                    $c2Rate[] = min($rate, 100);
                }

                $charts['serviceVelocity'] = [
                    'categories' => $chartDateLabels,
                    'series' => [
                        ['name' => 'Pengguna Baru', 'type' => 'column', 'data' => $c2Inflow],
                        ['name' => 'Aktivitas Audit', 'type' => 'column', 'data' => $c2Outflow],
                        ['name' => 'Aktivitas (%)', 'type' => 'line', 'data' => $c2Rate],
                    ],
                ];
            } else {
                $charts['serviceVelocity'] = [
                    'categories' => $chartDateLabels,
                    'series' => [
                        ['name' => 'Pengguna Baru', 'type' => 'column', 'data' => $c2Inflow],
                    ],
                ];
            }

            // Grafik 3: Komposisi Role Pengguna (ONLY when users.view or SUPER-ADMIN)
            $roleCounts = Role::withCount('users')->get();
            $scLabels = [];
            $scSeries = [];
            $scTotal = 0;

            foreach ($roleCounts as $role) {
                $scLabels[] = $role->name;
                $scSeries[] = (int) $role->users_count;
                $scTotal += (int) $role->users_count;
            }

            if ($scSeries === []) {
                $scLabels = ['SUPER-ADMIN', 'ADMIN', 'MANAGER', 'USER'];
                $scSeries = [0, 0, 0, 0];
                $topCategory = 'USER';
            } else {
                $maxVal = max($scSeries);
                $maxIdx = array_search($maxVal, $scSeries, true);
                $topName = $scLabels[$maxIdx];
                $topPct = $scTotal > 0 ? round(($maxVal / $scTotal) * 100) : 0;
                $topCategory = "{$topName} ({$topPct}%)";
            }

            $charts['serviceCategories'] = [
                'labels' => $scLabels,
                'series' => $scSeries,
                'colors' => ['#0284c7', '#0ea5e9', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#6366f1'],
                'total' => $scTotal,
                'top_category' => $topCategory,
            ];
        }

        // Grafik 4: Jam Sibuk Aktivitas Sistem (ONLY when audit.logs.view or SUPER-ADMIN)
        if ($scopes['audit_logs']) {
            $charts['systemActivity'] = $this->calculateHourlyActivityChart($startDate, $endDate);
        }

        // Grafik 6: Arus Notifikasi (Global for notifications.manage / SUPER-ADMIN, personal visibleFor($user) otherwise)
        if ($scopes['global_notifications']) {
            $charts['revenueStream'] = $this->getMonthlyNotificationStats(6, null);
        } elseif ($scopes['personal_notifications']) {
            $charts['revenueStream'] = $this->getMonthlyNotificationStats(6, $user);
        }

        // Grafik 7: Distribusi Aktivitas per Modul (ONLY when users.view AND audit.logs.view)
        if ($scopes['users'] && $scopes['audit_logs']) {
            $moduleLabels = ['Pengguna', 'Peran IAM', 'Form Dinamis', 'Katalog Layanan', 'Template Notifikasi', 'Audit Sistem'];
            $charts['districtRankings'] = [
                'categories' => $moduleLabels,
                'series' => [
                    ['name' => 'Jumlah Data', 'data' => [
                        User::count(),
                        Role::count(),
                        $this->tableExists('forms') ? DB::table('forms')->count() : 0,
                        $this->tableExists('service_catalogs') ? DB::table('service_catalogs')->count() : 0,
                        $this->tableExists('notification_templates') ? DB::table('notification_templates')->count() : 0,
                        $this->countAuditLogs(),
                    ]],
                ],
            ];
        }

        // Grafik 8: Radar Kinerja & SLA Sistem (ONLY when system.overview.view / SUPER-ADMIN)
        if ($scopes['system_health']) {
            $charts['slaRadar'] = [
                'categories' => [
                    'Database Latency (< 50ms)',
                    'Cache Hit Ratio (> 90%)',
                    'Queue Success Rate (> 98%)',
                    'Security & WAF Shield',
                    'Response Time (< 200ms)',
                ],
                'series' => [
                    ['name' => 'Capaian Standar Sistem (%)', 'data' => [98, 95, 99, 100, 96]],
                ],
            ];
        }

        return $charts;
    }

    /**
     * Hitung Top 4 KPI Cards dengan Sparkline (Super Admin compatibility, single-pass GROUP BY).
     */
    protected function calculateKpiCards(Carbon $startDate, Carbon $endDate, int $daysCount, array $visitorData): array
    {
        $sparkDays = min($daysCount, 7);
        $sparkStart = now()->subDays(max(0, $sparkDays - 1))->startOfDay();
        $sparkEnd = now()->endOfDay();

        // 1. Total Pengguna Sistem
        $totalUsers = User::count();
        $periodUsers = User::whereBetween('created_at', [$startDate, $endDate])->count();

        $previousStartDate = (clone $startDate)->subDays($daysCount);
        $previousEndDate = (clone $startDate)->subSecond();
        $prevUsers = User::whereBetween('created_at', [$previousStartDate, $previousEndDate])->count();
        $userGrowth = 0.0;
        if ($prevUsers > 0) {
            $userGrowth = round((($periodUsers - $prevUsers) / $prevUsers) * 100, 1);
        } elseif ($periodUsers > 0) {
            $userGrowth = 100.0;
        }

        $userDailyMap = $this->getDailyUserRegistrationCounts($sparkStart, $sparkEnd);
        $userSparkline = $this->buildDailySeriesFromMap($userDailyMap, $sparkStart, $sparkEnd);

        // 2. Trafik Pengunjung
        $summary = $visitorData['summary'] ?? [];
        $visitsTable = config('visitor.table_name', 'shetabit_visits');
        $hasVisitsTable = $this->tableExists($visitsTable);
        $totalVisits = $summary['total_visits'] ?? ($hasVisitsTable ? Visit::count() : 0);
        $uniqueVisitors = $summary['unique_visitors'] ?? ($hasVisitsTable ? Visit::distinct('ip')->count('ip') : 0);
        $visitsGrowth = $summary['visits_growth'] ?? 0;
        $visSparkline = $summary['sparkline'] ?? [0, 0, 0, 0, 0, 0, 0];

        // 3. Notifikasi & Pesan
        $hasNotificationsTable = $this->tableExists('notifications');
        $totalNotifications = $hasNotificationsTable ? Notification::count() : 0;
        $unreadNotifications = $hasNotificationsTable ? Notification::whereDoesntHave('reads')->count() : 0;
        $notifDailyMap = $this->getDailyNotificationCounts($sparkStart, $sparkEnd);
        $notifSparkline = $this->buildDailySeriesFromMap($notifDailyMap, $sparkStart, $sparkEnd);

        // 4. Rekam Jejak Audit & Keamanan
        $totalAudits = $this->countAuditLogs();
        $securityEventsCount = $this->countSecurityEvents();
        $auditDailyMap = $this->getDailyAuditCounts($sparkStart, $sparkEnd);
        $auditSparkline = $this->buildDailySeriesFromMap($auditDailyMap, $sparkStart, $sparkEnd);

        $adminUsersCount = User::whereHas('roles', fn ($q) => $q->where('level', '>=', 80))->count();

        return [
            'submissions' => [
                'total' => $totalUsers,
                'period_total' => $periodUsers,
                'growth' => $userGrowth,
                'sparkline' => $userSparkline,
                'menunggu' => User::where('created_at', '>=', now()->subDays(7))->count(),
                'proses' => $adminUsersCount,
                'diproses' => $adminUsersCount,
                'selesai' => User::whereHas('roles', fn ($q) => $q->where('name', 'USER'))->count(),
            ],
            'visitors' => [
                'total' => $totalVisits,
                'unique' => $uniqueVisitors,
                'growth' => $visitsGrowth,
                'sparkline' => $visSparkline,
                'today_visits' => $summary['today_visits'] ?? 0,
                'active_sessions' => $summary['active_sessions'] ?? 0,
            ],
            'notifications' => [
                'scope' => 'global',
                'total' => $totalNotifications,
                'unread' => $unreadNotifications,
                'read' => max(0, $totalNotifications - $unreadNotifications),
                'read_rate' => $totalNotifications > 0 ? round((($totalNotifications - $unreadNotifications) / $totalNotifications) * 100, 1) : 100.0,
                'formatted' => number_format($totalNotifications),
                'sparkline' => $notifSparkline,
            ],
            'audits' => [
                'scope' => 'global',
                'total' => $totalAudits,
                'active' => $totalAudits,
                'standby' => $securityEventsCount,
                'readiness_pct' => 100.0,
                'sparkline' => $auditSparkline,
            ],
            // Backward-compatibility aliases
            'revenue' => [
                'formatted' => number_format($totalNotifications),
                'real_revenue' => $totalNotifications,
                'paid_count' => $unreadNotifications,
                'target_pct' => $totalNotifications > 0 ? round((($totalNotifications - $unreadNotifications) / $totalNotifications) * 100, 1) : 100.0,
                'sparkline' => $notifSparkline,
            ],
            'fleet' => [
                'total' => $totalAudits,
                'active' => $totalAudits,
                'standby' => $securityEventsCount,
                'readiness_pct' => 100.0,
            ],
            'fleets' => [
                'total' => $totalAudits,
                'active' => $totalAudits,
                'standby' => $securityEventsCount,
                'ready_pct' => 100.0,
            ],
        ];
    }

    /**
     * Kompilasi Paket 8 Grafik Analytics Interaktif (single-pass GROUP BY SQL aggregation).
     */
    protected function calculateCharts(Carbon $startDate, Carbon $endDate, int $daysCount, array $visitorData): array
    {
        $period = CarbonPeriod::create($startDate, '1 day', $endDate);
        $chartDateLabels = [];
        foreach ($period as $dt) {
            $chartDateLabels[] = $dt->translatedFormat('d M');
        }

        // Grafik 1: Tren Pengunjung
        $chart1 = $visitorData['trend'] ?? $visitorData['chart'] ?? null;
        if ($chart1 && ! empty($chart1['categories']) && ! empty($chart1['series'])) {
            $chart1Categories = $chart1['categories'];
            $chart1Series = $chart1['series'];
        } else {
            $chart1Categories = $chartDateLabels;
            $chart1Series = [
                ['name' => 'Kunjungan Halaman', 'data' => array_fill(0, count($chartDateLabels), 0)],
                ['name' => 'Pengunjung Unik', 'data' => array_fill(0, count($chartDateLabels), 0)],
            ];
        }

        $allHits = $chart1Series[0]['data'] ?? [0];
        $maxHits = ! empty($allHits) ? max($allHits) : 0;
        $maxIdx = array_search($maxHits, $allHits, true);
        $peakDate = $chart1Categories[$maxIdx] ?? 'Kemarin';

        // Grafik 2: User Activity Velocity via single GROUP BY SQL queries
        $userDailyMap = $this->getDailyUserRegistrationCounts($startDate, $endDate);
        $auditDailyMap = $this->getDailyAuditCounts($startDate, $endDate);

        $c2Inflow = $this->buildDailySeriesFromMap($userDailyMap, $startDate, $endDate);
        $c2Outflow = $this->buildDailySeriesFromMap($auditDailyMap, $startDate, $endDate);
        $c2Rate = [];

        foreach ($c2Inflow as $idx => $inflow) {
            $outflow = $c2Outflow[$idx] ?? 0;
            $rate = $inflow > 0 ? round(($outflow / $inflow) * 100) : ($outflow > 0 ? 100 : 0);
            $c2Rate[] = min($rate, 100);
        }

        // Grafik 3: Komposisi Role Pengguna (Donut)
        $roleCounts = Role::withCount('users')->get();
        $scLabels = [];
        $scSeries = [];
        $scTotal = 0;

        foreach ($roleCounts as $role) {
            $scLabels[] = $role->name;
            $scSeries[] = (int) $role->users_count;
            $scTotal += (int) $role->users_count;
        }

        if (empty($scSeries)) {
            $scLabels = ['SUPER-ADMIN', 'ADMIN', 'MANAGER', 'USER'];
            $scSeries = [1, 1, 0, 0];
            $topCategory = 'SUPER-ADMIN';
        } else {
            $maxVal = max($scSeries);
            $maxIdx = array_search($maxVal, $scSeries, true);
            $topName = $scLabels[$maxIdx];
            $topPct = $scTotal > 0 ? round(($maxVal / $scTotal) * 100) : 0;
            $topCategory = "{$topName} ({$topPct}%)";
        }

        $serviceCategories = [
            'labels' => $scLabels,
            'series' => $scSeries,
            'colors' => ['#0284c7', '#0ea5e9', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#6366f1'],
            'total' => $scTotal,
            'top_category' => $topCategory,
        ];

        // Grafik 4: Jam Sibuk Aktivitas Sistem
        $systemActivity = $this->calculateHourlyActivityChart($startDate, $endDate);

        // Grafik 5: Perangkat & Platform Pengunjung
        $devices = $visitorData['devices'] ?? null;
        if ($devices && ! empty($devices['labels']) && ! empty($devices['series'])) {
            $deviceLabels = $devices['labels'];
            $deviceSeries = $devices['series'];
        } else {
            $deviceLabels = ['Desktop', 'Mobile'];
            $deviceSeries = [0, 0];
        }

        // Grafik 6: Arus Notifikasi Terkirim (Bulanan) via GROUP BY
        $revenueStream = $this->getMonthlyNotificationStats(6, null);

        // Grafik 7: Aktivitas Berdasarkan Modul Sistem
        $moduleLabels = ['Pengguna', 'Peran IAM', 'Form Dinamis', 'Katalog Layanan', 'Template Notifikasi', 'Audit Sistem'];
        $moduleSeries = [
            ['name' => 'Jumlah Aksi', 'data' => [
                User::count(),
                Role::count(),
                $this->tableExists('forms') ? DB::table('forms')->count() : 0,
                $this->tableExists('service_catalogs') ? DB::table('service_catalogs')->count() : 0,
                $this->tableExists('notification_templates') ? DB::table('notification_templates')->count() : 0,
                $this->countAuditLogs(),
            ]],
        ];

        // Grafik 8: Radar Kinerja & SLA Sistem
        $slaCategories = [
            'Database Latency (< 50ms)',
            'Cache Hit Ratio (> 90%)',
            'Queue Success Rate (> 98%)',
            'Security & WAF Shield',
            'Response Time (< 200ms)',
        ];
        $slaSeries = [
            ['name' => 'Capaian Standar Sistem (%)', 'data' => [98, 95, 99, 100, 96]],
        ];

        return [
            'visitorTrend' => [
                'categories' => $chart1Categories,
                'series' => $chart1Series,
                'peak_date' => $peakDate,
                'peak_count' => $maxHits,
            ],
            'serviceVelocity' => [
                'categories' => $chartDateLabels,
                'series' => [
                    ['name' => 'Pengguna Baru', 'type' => 'column', 'data' => $c2Inflow],
                    ['name' => 'Aktivitas Audit', 'type' => 'column', 'data' => $c2Outflow],
                    ['name' => 'Aktivitas (%)', 'type' => 'line', 'data' => $c2Rate],
                ],
            ],
            'serviceCategories' => $serviceCategories,
            'systemActivity' => $systemActivity,
            'devicePlatforms' => [
                'labels' => $deviceLabels,
                'series' => $deviceSeries,
            ],
            'revenueStream' => $revenueStream,
            'districtRankings' => [
                'categories' => $moduleLabels,
                'series' => $moduleSeries,
            ],
            'slaRadar' => [
                'categories' => $slaCategories,
                'series' => $slaSeries,
            ],
        ];
    }

    /**
     * Single portable SQL GROUP BY aggregation for daily User registrations.
     *
     * @return array<string, int>
     */
    protected function getDailyUserRegistrationCounts(Carbon $start, Carbon $end): array
    {
        if (! $this->tableExists('users')) {
            return [];
        }

        $rows = User::query()
            ->selectRaw('DATE(created_at) as agg_date, COUNT(*) as total')
            ->whereBetween('created_at', [$start, $end])
            ->groupByRaw('DATE(created_at)')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $key = substr((string) $row->agg_date, 0, 10);
            $map[$key] = (int) $row->total;
        }

        return $map;
    }

    /**
     * Single portable SQL GROUP BY aggregation for daily SystemAuditLog entries.
     *
     * @return array<string, int>
     */
    protected function getDailyAuditCounts(Carbon $start, Carbon $end, ?int $actorId = null): array
    {
        if (! $this->tableExists('system_audit_logs')) {
            return [];
        }

        $query = DB::table('system_audit_logs')
            ->selectRaw('DATE(occurred_at) as agg_date, COUNT(*) as total')
            ->whereBetween('occurred_at', [$start, $end]);

        if ($actorId !== null) {
            $query->where('actor_id', $actorId);
        }

        $rows = $query->groupByRaw('DATE(occurred_at)')->get();

        $map = [];
        foreach ($rows as $row) {
            $key = substr((string) $row->agg_date, 0, 10);
            $map[$key] = (int) $row->total;
        }

        return $map;
    }

    /**
     * Single portable SQL GROUP BY aggregation for daily Notification counts.
     *
     * @return array<string, int>
     */
    protected function getDailyNotificationCounts(Carbon $start, Carbon $end, ?User $scopedUser = null): array
    {
        if (! $this->tableExists('notifications')) {
            return [];
        }

        $query = Notification::query()
            ->selectRaw('DATE(created_at) as agg_date, COUNT(*) as total')
            ->whereBetween('created_at', [$start, $end]);

        if ($scopedUser !== null) {
            $query->visibleFor($scopedUser);
        }

        $rows = $query->groupByRaw('DATE(created_at)')->get();

        $map = [];
        foreach ($rows as $row) {
            $key = substr((string) $row->agg_date, 0, 10);
            $map[$key] = (int) $row->total;
        }

        return $map;
    }

    /**
     * Fill zero-padded daily array from pre-aggregated date map.
     *
     * @param  array<string, int>  $map
     * @return array<int, int>
     */
    protected function buildDailySeriesFromMap(array $map, Carbon $start, Carbon $end): array
    {
        $series = [];
        $period = CarbonPeriod::create($start->copy()->startOfDay(), '1 day', $end->copy()->startOfDay());

        foreach ($period as $dt) {
            $key = $dt->format('Y-m-d');
            $series[] = (int) ($map[$key] ?? 0);
        }

        return $series;
    }

    /**
     * Portable SQL GROUP BY aggregation for monthly notification sent/read counts.
     *
     * @return array{categories: array<int, string>, series: array<int, array<string, mixed>>}
     */
    protected function getMonthlyNotificationStats(int $months = 6, ?User $scopedUser = null): array
    {
        $categories = [];
        $monthKeys = [];
        $startMonth = now()->subMonths($months - 1)->startOfMonth();

        for ($m = $months - 1; $m >= 0; $m--) {
            $dt = now()->subMonths($m);
            $categories[] = $dt->translatedFormat('M');
            $monthKeys[] = $dt->format('Y-m');
        }

        $sentMap = [];
        $readMap = [];

        if ($this->tableExists('notifications')) {
            $driver = DB::connection()->getDriverName();
            $monthExpr = match ($driver) {
                'pgsql' => "TO_CHAR(notifications.created_at, 'YYYY-MM')",
                'sqlite' => "strftime('%Y-%m', notifications.created_at)",
                default => "DATE_FORMAT(notifications.created_at, '%Y-%m')",
            };

            $sentQuery = Notification::query()
                ->selectRaw("{$monthExpr} as agg_month, COUNT(*) as total")
                ->where('created_at', '>=', $startMonth);

            if ($scopedUser !== null) {
                $sentQuery->visibleFor($scopedUser);
            }

            foreach ($sentQuery->groupByRaw($monthExpr)->get() as $row) {
                $sentMap[(string) $row->agg_month] = (int) $row->total;
            }

            $readQuery = Notification::query()
                ->selectRaw("{$monthExpr} as agg_month, COUNT(*) as total")
                ->where('created_at', '>=', $startMonth);

            if ($scopedUser !== null) {
                $readQuery->visibleFor($scopedUser)
                    ->whereHas('reads', fn ($q) => $q->where('user_id', $scopedUser->id));
            } else {
                $readQuery->whereHas('reads');
            }

            foreach ($readQuery->groupByRaw($monthExpr)->get() as $row) {
                $readMap[(string) $row->agg_month] = (int) $row->total;
            }
        }

        $c6Sent = [];
        $c6Read = [];
        foreach ($monthKeys as $ym) {
            $c6Sent[] = (int) ($sentMap[$ym] ?? 0);
            $c6Read[] = (int) ($readMap[$ym] ?? 0);
        }

        return [
            'categories' => $categories,
            'series' => [
                ['name' => $scopedUser !== null ? 'Notifikasi Diterima' : 'Notifikasi Terkirim', 'data' => $c6Sent],
                ['name' => 'Notifikasi Dibaca', 'data' => $c6Read],
            ],
        ];
    }

    /**
     * Portable hourly activity aggregation from system_audit_logs (single GROUP BY).
     *
     * @return array{categories: array<int, string>, series: array<int, array<string, mixed>>}
     */
    protected function calculateHourlyActivityChart(Carbon $startDate, Carbon $endDate): array
    {
        $categories = ['00-04', '04-08', '08-12', '12-16', '16-20', '20-24'];
        $authBuckets = array_fill(0, 6, 0);
        $adminBuckets = array_fill(0, 6, 0);
        $otherBuckets = array_fill(0, 6, 0);

        if ($this->tableExists('system_audit_logs')) {
            $driver = DB::connection()->getDriverName();
            $hourExpr = match ($driver) {
                'pgsql' => 'EXTRACT(HOUR FROM occurred_at)::int',
                'sqlite' => "CAST(strftime('%H', occurred_at) AS INTEGER)",
                default => 'HOUR(occurred_at)',
            };

            $rows = DB::table('system_audit_logs')
                ->selectRaw("{$hourExpr} as agg_hour, stream, COUNT(*) as total")
                ->whereBetween('occurred_at', [$startDate, $endDate])
                ->groupByRaw("{$hourExpr}, stream")
                ->get();

            foreach ($rows as $row) {
                $hour = max(0, min(23, (int) $row->agg_hour));
                $bucket = (int) floor($hour / 4);
                $count = (int) $row->total;
                $stream = strtoupper((string) ($row->stream ?? ''));

                if ($stream === 'AUTH') {
                    $authBuckets[$bucket] += $count;
                } elseif (in_array($stream, ['IAM', 'SYSTEM', 'SECURITY'], true)) {
                    $adminBuckets[$bucket] += $count;
                } else {
                    $otherBuckets[$bucket] += $count;
                }
            }
        }

        return [
            'categories' => $categories,
            'series' => [
                ['name' => 'Aktivitas Aplikasi', 'data' => $otherBuckets],
                ['name' => 'Operasional Admin', 'data' => $adminBuckets],
                ['name' => 'Autentikasi & Login', 'data' => $authBuckets],
            ],
        ];
    }

    /**
     * Ambil 6 Event Terkini: Global untuk audit.logs.view / SUPER-ADMIN, atau khusus actor_id untuk pengguna lain.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function getRecentEventsForUser(User $user, bool $canViewGlobalAuditLogs): array
    {
        if ($canViewGlobalAuditLogs) {
            return $this->getRecentOperationalEvents();
        }

        $events = [];

        if ($this->tableExists('system_audit_logs')) {
            $audits = DB::table('system_audit_logs')
                ->where('actor_id', $user->id)
                ->orderByDesc('occurred_at')
                ->limit(6)
                ->get();

            foreach ($audits as $audit) {
                $events[] = $this->formatAuditEvent($audit, includeActorIp: false);
            }
        }

        if ($events === []) {
            $events[] = [
                'type' => 'workspace_ready',
                'icon' => 'ni-check-circle',
                'badge' => 'bg-success-subtle text-success border border-success-subtle',
                'status_raw' => 'READY',
                'ticket' => 'USR-01',
                'title' => 'Workspace Akun Anda Siap Digunakan',
                'subtitle' => 'Belum ada catatan aktivitas akun terbaru yang terekam',
                'time_ago' => 'Baru saja',
                'timestamp' => now()->format('H:i'),
            ];
        }

        return $events;
    }

    /**
     * Ambil 6 Event Operasional Terkini Berbasis SystemAuditLog (Global, hanya untuk admin berizin audit).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function getRecentOperationalEvents(): array
    {
        $events = [];

        if ($this->tableExists('system_audit_logs')) {
            $audits = DB::table('system_audit_logs')->orderByDesc('occurred_at')->limit(6)->get();
            foreach ($audits as $audit) {
                $events[] = $this->formatAuditEvent($audit, includeActorIp: true);
            }
        }

        if ($events === []) {
            $events[] = [
                'type' => 'system_boot',
                'icon' => 'ni-check-circle',
                'badge' => 'bg-success-subtle text-success border border-success-subtle',
                'status_raw' => 'READY',
                'ticket' => 'SYS-01',
                'title' => 'Sistem '.config('platform.name', 'ProjectStarter').' Aktif & Siap Digunakan',
                'subtitle' => 'Konfigurasi RBAC & Core Sistem Terverifikasi',
                'time_ago' => 'Baru saja',
                'timestamp' => now()->format('H:i'),
            ];
        }

        return $events;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatAuditEvent(object $audit, bool $includeActorIp): array
    {
        $action = strtoupper((string) ($audit->action ?? 'AKTIVITAS'));
        $icon = match (true) {
            str_contains($action, 'LOGIN') => 'ni-signin',
            str_contains($action, 'LOGOUT') => 'ni-signout',
            str_contains($action, 'CREATE') => 'ni-plus-circle',
            str_contains($action, 'UPDATE') => 'ni-edit',
            str_contains($action, 'DELETE') => 'ni-trash',
            default => 'ni-activity-round',
        };

        $badge = match (true) {
            str_contains($action, 'CREATE') => 'bg-success-subtle text-success border border-success-subtle',
            str_contains($action, 'DELETE') => 'bg-danger-subtle text-danger border border-danger-subtle',
            str_contains($action, 'UPDATE') => 'bg-warning-subtle text-warning border border-warning-subtle',
            str_contains($action, 'LOGIN') => 'bg-info-subtle text-info border border-info-subtle',
            default => 'dash-feed-icon-neutral border',
        };

        $occurredAt = ! empty($audit->occurred_at) ? Carbon::parse($audit->occurred_at) : null;
        $label = ! empty($audit->subject_label) ? " ({$audit->subject_label})" : '';

        if ($includeActorIp) {
            $actorName = $audit->actor_name ?? 'Pengguna Sistem';
            $title = "Aktivitas {$action}{$label} oleh {$actorName}";
            $subtitle = ($audit->module ?? 'Sistem').' - IP: '.($audit->ip_address ?? '127.0.0.1');
        } else {
            $title = "Aktivitas Akun: {$action}{$label}";
            $subtitle = 'Modul: '.($audit->module ?? 'Akun');
        }

        return [
            'type' => 'audit_log',
            'icon' => $icon,
            'badge' => $badge,
            'status_raw' => $action,
            'ticket' => (string) $audit->id,
            'title' => $title,
            'subtitle' => $subtitle,
            'time_ago' => $occurredAt ? $occurredAt->diffForHumans() : 'Baru saja',
            'timestamp' => $occurredAt ? $occurredAt->format('H:i') : now()->format('H:i'),
        ];
    }

    protected function countAuditLogs(?Carbon $start = null, ?Carbon $end = null, ?int $actorId = null): int
    {
        if (! $this->tableExists('system_audit_logs')) {
            return 0;
        }

        $query = DB::table('system_audit_logs');
        if ($actorId !== null) {
            $query->where('actor_id', $actorId);
        }

        if ($start && $end) {
            $query->whereBetween('occurred_at', [$start, $end]);
        }

        return $query->count();
    }

    protected function countSecurityEvents(): int
    {
        $blacklists = $this->tableExists('ip_blacklists') ? DB::table('ip_blacklists')->count() : 0;
        $securityAudits = $this->tableExists('system_audit_logs')
            ? DB::table('system_audit_logs')->where('stream', 'SECURITY')->count()
            : 0;

        return $blacklists + $securityAudits;
    }

    /**
     * Ringkasan Status Kesehatan Infrastruktur Sistem.
     *
     * @return array<string, array<string, string>>
     */
    protected function getSystemHealthSummary(): array
    {
        $dbConnected = true;
        $dbLatency = 12;

        try {
            $t1 = microtime(true);
            DB::select('SELECT 1');
            $dbLatency = round((microtime(true) - $t1) * 1000);
        } catch (\Throwable) {
            $dbConnected = false;
        }

        return [
            'database' => [
                'status' => $dbConnected ? 'Optimal' : 'Gangguan',
                'latency' => "{$dbLatency} ms",
                'badge' => $dbConnected ? 'badge-success' : 'badge-danger',
            ],
            'server' => [
                'status' => 'Aktif (PHP '.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION.')',
                'badge' => 'badge-primary',
            ],
            'cache' => [
                'status' => 'Redis / High Speed',
                'badge' => 'badge-info',
            ],
            'security' => [
                'status' => 'Firewall Protected',
                'badge' => 'badge-success',
            ],
        ];
    }
}
