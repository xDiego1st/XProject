<?php

declare(strict_types=1);

namespace App\Platform\UI\Widgets;

use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Contracts\DashboardWidgetContract;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

abstract class AbstractDashboardWidget implements DashboardWidgetContract
{
    /** @var array<string, object|null> */
    private static array $coreSnapshotCache = [];

    protected static function tableExists(string $table): bool
    {
        $conn = DB::getDefaultConnection();

        /** @var array<string, bool> $tables */
        $tables = Cache::remember('platform:schema:tables:'.$conn, 300, static function (): array {
            try {
                return array_fill_keys(
                    array_map('strtolower', Schema::getTableListing(schemaQualified: false)),
                    true
                );
            } catch (\Throwable) {
                return [];
            }
        });

        if ($tables === []) {
            return Schema::hasTable($table);
        }

        return isset($tables[strtolower($table)]);
    }

    /**
     * Execute a single consolidated SQL snapshot across all core platform telemetry tables
     * so 4+ core dashboard widgets share 1 query instead of running 4–12 separate COUNTs.
     */
    protected static function coreTelemetrySnapshot(): object
    {
        $key = DB::getDefaultConnection().':'.now()->format('Y-m-d-H-i');
        if (isset(self::$coreSnapshotCache[$key]) && self::$coreSnapshotCache[$key] !== null) {
            return self::$coreSnapshotCache[$key];
        }

        $selects = [];
        $bindings = [];
        $nowStr = now()->toDateTimeString();
        $todayStr = now()->startOfDay()->toDateTimeString();
        $isPgsql = DB::getDriverName() === 'pgsql';
        $boolTrue = $isPgsql ? 'TRUE' : '1';
        $boolFalse = $isPgsql ? 'FALSE' : '0';

        if (self::tableExists('users')) {
            $selects[] = '(SELECT COUNT(*) FROM users WHERE deleted_at IS NULL) as users_total';
            $selects[] = "(SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND status_account = {$boolFalse}) as users_suspended";
            $selects[] = '(SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND two_factor_secret IS NOT NULL) as users_two_fa';
        }
        if (self::tableExists('ip_blacklists')) {
            $selects[] = "(SELECT COUNT(*) FROM ip_blacklists WHERE is_permanent = {$boolTrue} OR expires_at IS NULL OR expires_at > ?) as blocked_ips";
            $bindings[] = $nowStr;
        }
        if (self::tableExists('sessions')) {
            $selects[] = '(SELECT COUNT(*) FROM sessions WHERE user_id IS NOT NULL AND last_activity >= ?) as active_sessions';
            $bindings[] = now()->subMinutes((int) config('session.lifetime', 120))->timestamp;
        }
        if (self::tableExists('system_audit_logs')) {
            $selects[] = "(SELECT COUNT(*) FROM system_audit_logs WHERE stream = ? AND severity IN ('warning','error','critical') AND occurred_at >= ?) as alerts_24h";
            $bindings[] = SystemAuditLog::STREAM_SECURITY;
            $bindings[] = now()->subDay()->toDateTimeString();
            $selects[] = '(SELECT COUNT(*) FROM system_audit_logs WHERE occurred_at >= ?) as audit_today';
            $bindings[] = $todayStr;
            $selects[] = "(SELECT COUNT(*) FROM system_audit_logs WHERE occurred_at >= ? AND severity IN ('error','critical')) as audit_critical";
            $bindings[] = $todayStr;
        }
        if (self::tableExists('jobs')) {
            $selects[] = '(SELECT COUNT(*) FROM jobs) as jobs_pending';
        }
        if (self::tableExists('failed_jobs')) {
            $selects[] = '(SELECT COUNT(*) FROM failed_jobs) as jobs_failed';
        }
        if (self::tableExists('scheduled_task_logs')) {
            $selects[] = "(SELECT COUNT(*) FROM scheduled_task_logs WHERE status IN ('pending','running','queued')) as tasks_running";
        }
        if (self::tableExists('iam_access_requests')) {
            $selects[] = "(SELECT COUNT(*) FROM iam_access_requests WHERE deleted_at IS NULL AND status IN ('pending','submitted','under_review')) as pending_access_requests";
        }

        $row = $selects !== []
            ? (DB::selectOne('SELECT '.implode(', ', $selects), $bindings) ?? (object) [])
            : (object) [];

        // Keep cache bounded to current request / minute
        self::$coreSnapshotCache = [$key => $row];

        return $row;
    }

    /**
     * @return array<int, string>
     */
    abstract public function requiredPermissions(): array;

    public function canView(?Authenticatable $user = null): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if ($user->hasRole('SUPER-ADMIN') || $user->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100)) {
            return true;
        }

        $permissions = $this->requiredPermissions();
        if ($permissions === []) {
            return true;
        }

        foreach ($permissions as $permission) {
            if ($user->can($permission)) {
                return true;
            }
        }

        return false;
    }

    public function view(): string
    {
        return 'platform.widgets.stat-summary-widget';
    }
}
