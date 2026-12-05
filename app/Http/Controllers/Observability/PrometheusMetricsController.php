<?php

declare(strict_types=1);

namespace App\Http\Controllers\Observability;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PrometheusMetricsController extends Controller
{
    public function __invoke(Request $request): Response
    {
        if (! (bool) config('observability.metrics.enabled', true)) {
            abort(404);
        }

        if (! $this->isAuthorized($request)) {
            abort(401, 'Unauthorized metrics scrape.');
        }

        $lines = [];
        $pushMetric = static function (string $name, string $help, string $type, int|float $value) use (&$lines): void {
            $lines[] = "# HELP {$name} {$help}";
            $lines[] = "# TYPE {$name} {$type}";
            $lines[] = "{$name} {$value}";
        };

        $dbUp = 1;
        try {
            DB::select('SELECT 1');
        } catch (\Throwable) {
            $dbUp = 0;
        }

        $pushMetric('xproject_app_up', 'Application liveness gauge (1 = up).', 'gauge', 1);
        $pushMetric('xproject_database_up', 'Database connectivity gauge (1 = reachable).', 'gauge', $dbUp);

        $usersTotal = 0;
        $usersSuspended = 0;
        if ($dbUp === 1 && Schema::hasTable('users')) {
            $row = User::query()
                ->selectRaw('COUNT(*) as total, SUM(CASE WHEN status_account = 0 THEN 1 ELSE 0 END) as suspended')
                ->first();
            $usersTotal = (int) ($row->total ?? 0);
            $usersSuspended = (int) ($row->suspended ?? 0);
        }
        $pushMetric('xproject_users_total', 'Total active non-deleted users.', 'gauge', $usersTotal);
        $pushMetric('xproject_users_suspended', 'Total suspended user accounts.', 'gauge', $usersSuspended);

        $pendingJobs = ($dbUp === 1 && Schema::hasTable('jobs')) ? (int) DB::table('jobs')->count() : 0;
        $failedJobs = ($dbUp === 1 && Schema::hasTable('failed_jobs')) ? (int) DB::table('failed_jobs')->count() : 0;
        $runningTasks = ($dbUp === 1 && Schema::hasTable('scheduled_task_logs'))
            ? (int) DB::table('scheduled_task_logs')->whereIn('status', ['pending', 'running', 'queued'])->count()
            : 0;

        $pushMetric('xproject_queue_pending_jobs', 'Pending queue jobs in jobs table.', 'gauge', $pendingJobs);
        $pushMetric('xproject_queue_failed_jobs', 'Failed queue jobs awaiting triage.', 'gauge', $failedJobs);
        $pushMetric('xproject_scheduler_running_tasks', 'Active TrackedJob tasks in flight.', 'gauge', $runningTasks);

        $auditToday = ($dbUp === 1 && Schema::hasTable('system_audit_logs'))
            ? (int) SystemAuditLog::query()->where('occurred_at', '>=', now()->startOfDay())->count()
            : 0;
        $blockedIps = ($dbUp === 1 && Schema::hasTable('blocked_ips'))
            ? (int) DB::table('blocked_ips')->where(static function ($q): void {
                $q->whereNull('blocked_until')->orWhere('blocked_until', '>', now());
            })->count()
            : 0;

        $pushMetric('xproject_audit_logs_today', 'Unified audit ledger events recorded today.', 'gauge', $auditToday);
        $pushMetric('xproject_security_blocked_ips', 'Currently active IP firewall blocks.', 'gauge', $blockedIps);

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    protected function isAuthorized(Request $request): bool
    {
        $configuredToken = trim((string) (config('observability.metrics.token') ?? ''));
        $bearer = trim((string) ($request->bearerToken() ?? ''));

        if ($configuredToken !== '') {
            return $bearer !== '' && hash_equals($configuredToken, $bearer);
        }

        // When no token is configured, restrict strictly to allowlisted internal/loopback IPs.
        $allowedIps = (array) config('observability.metrics.allowed_ips', ['127.0.0.1', '::1']);
        $clientIp = (string) $request->ip();

        return $clientIp !== '' && in_array($clientIp, $allowedIps, true);
    }
}
