<?php

declare(strict_types=1);

namespace App\Platform\System\Database;

use App\Models\Notification;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Contracts\DatabaseInspectorDriverContract;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DatabaseMonitorService
{
    public const CONNECTION_POOL_ALERT_THRESHOLD_PCT = 85.0;

    public const ALERT_COOLDOWN_MINUTES = 240;

    public function __construct(
        protected ?DatabasePiiSanitizer $sanitizer = null,
        protected ?DatabaseQueryAstValidator $astValidator = null,
    ) {
        $this->sanitizer ??= new DatabasePiiSanitizer;
        $this->astValidator ??= new DatabaseQueryAstValidator;
    }

    public function resolveDriver(?string $connection = null): DatabaseInspectorDriverContract
    {
        $connName = $connection ?: config('database.default', 'pgsql');
        $driverName = DB::connection($connName)->getDriverName();

        return match ($driverName) {
            'pgsql' => new PostgresInspectorDriver($connName, $this->sanitizer, $this->astValidator),
            'mysql', 'mariadb' => new MySqlInspectorDriver($connName, $this->sanitizer, $this->astValidator),
            'sqlite' => new SqliteInspectorDriver($connName, $this->sanitizer, $this->astValidator),
            default => new SqliteInspectorDriver($connName, $this->sanitizer, $this->astValidator),
        };
    }

    public function getDriverName(?string $connection = null): string
    {
        return DB::connection($connection)->getDriverName();
    }

    /**
     * @return array<string, mixed>
     */
    public function getOverviewMetrics(?string $connection = null): array
    {
        return $this->resolveDriver($connection)->getOverviewMetrics();
    }

    /**
     * @return array{active: int, idle: int, total: int, max: int}
     */
    public function getConnections(?string $connection = null): array
    {
        $metrics = $this->getOverviewMetrics($connection);

        return [
            'active' => (int) ($metrics['active_connections'] ?? 0),
            'idle' => (int) ($metrics['idle_connections'] ?? 0),
            'total' => (int) ($metrics['total_connections'] ?? 0),
            'max' => (int) ($metrics['max_connections'] ?? 100),
        ];
    }

    /**
     * @return array{name: string, size_bytes: int, size_human: string}
     */
    public function getDatabaseSize(?string $connection = null): array
    {
        $metrics = $this->getOverviewMetrics($connection);

        return [
            'name' => (string) ($metrics['database_name'] ?? 'Unknown'),
            'size_bytes' => (int) ($metrics['size_bytes'] ?? 0),
            'size_human' => (string) ($metrics['size_human'] ?? '0 B'),
        ];
    }

    public function getCacheHitRatio(?string $connection = null): float
    {
        $metrics = $this->getOverviewMetrics($connection);

        return (float) ($metrics['cache_hit_ratio'] ?? 0.0);
    }

    /**
     * @return array{version: string, total_tables: int}
     */
    public function getDbInfo(?string $connection = null): array
    {
        $metrics = $this->getOverviewMetrics($connection);

        return [
            'version' => (string) ($metrics['version'] ?? 'Unknown'),
            'total_tables' => (int) ($metrics['total_tables'] ?? 0),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getActiveConnections(?string $connection = null): array
    {
        return $this->resolveDriver($connection)->getActiveConnections();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTableStats(?string $connection = null): array
    {
        return $this->resolveDriver($connection)->getTableStats();
    }

    public function getTableStatsQuery(?string $connection = null): Builder
    {
        $driver = $this->resolveDriver($connection);

        if (method_exists($driver, 'getTableStatsQuery')) {
            return $driver->getTableStatsQuery();
        }

        return (new SqliteInspectorDriver($connection, $this->sanitizer, $this->astValidator))->getTableStatsQuery();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getSlowQueries(int $limit = 50, ?string $connection = null): array
    {
        return $this->resolveDriver($connection)->getSlowQueries($limit);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getLockContention(?string $connection = null): array
    {
        $driver = $this->resolveDriver($connection);
        if ($driver instanceof PostgresInspectorDriver) {
            return $driver->getLockContention();
        }

        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public function explainReadOnly(string $sql, ?string $connection = null): array
    {
        return $this->resolveDriver($connection)->explainReadOnly($sql);
    }

    public function triggerVacuum(string $schema, string $table, bool $full = false, ?string $connection = null): bool
    {
        $driver = $this->resolveDriver($connection);
        if (! $driver instanceof PostgresInspectorDriver) {
            return false;
        }

        $ok = $driver->triggerVacuum($schema, $table, $full);

        try {
            UnifiedAuditLogger::record(
                stream: SystemAuditLog::STREAM_SYSTEM,
                action: $full ? 'database.vacuum_full' : 'database.vacuum',
                subject: ['type' => 'database_table', 'id' => "{$schema}.{$table}", 'label' => "{$schema}.{$table}"],
                metadata: ['schema' => $schema, 'table' => $table, 'full' => $full],
                module: 'database_monitor',
                status: $ok ? 'success' : 'failed',
                severity: $full ? 'warning' : 'info',
            );
        } catch (\Throwable) {
        }

        return $ok;
    }

    public function killConnection(int $pid, ?string $connection = null): bool
    {
        $driver = $this->resolveDriver($connection);
        $ok = false;

        if ($driver instanceof PostgresInspectorDriver || $driver instanceof MySqlInspectorDriver) {
            $ok = $driver->killConnection($pid);
        }

        try {
            UnifiedAuditLogger::record(
                stream: SystemAuditLog::STREAM_SECURITY,
                action: 'database.kill_connection',
                subject: ['type' => 'database_pid', 'id' => (string) $pid, 'label' => "PID #{$pid}"],
                metadata: ['pid' => $pid, 'driver' => $this->getDriverName($connection)],
                module: 'database_monitor',
                status: $ok ? 'success' : 'failed',
                severity: 'warning',
            );
        } catch (\Throwable) {
        }

        return $ok;
    }

    public function captureSnapshot(?string $connection = null): DbMonitorSnapshot
    {
        $connName = $connection ?: config('database.default', 'pgsql');
        $metrics = $this->getOverviewMetrics($connName);

        $snapshot = DbMonitorSnapshot::create([
            'connection_name' => $connName,
            'active_connections' => (int) ($metrics['active_connections'] ?? 0),
            'max_connections' => (int) ($metrics['max_connections'] ?? 100),
            'cache_hit_ratio' => (float) ($metrics['cache_hit_ratio'] ?? 0),
            'deadlocks_count' => (int) ($metrics['deadlocks_count'] ?? 0),
            'database_size_bytes' => (int) ($metrics['size_bytes'] ?? 0),
            'metrics' => $metrics,
            'captured_at' => now(),
        ]);

        $this->evaluateAnomalies($snapshot);

        return $snapshot;
    }

    public function recordSlowQuery(string $sql, float $durationMs, ?string $connection = null): ?DbSlowQueryLog
    {
        if (! Schema::hasTable('db_slow_query_logs')) {
            return null;
        }

        $connName = $connection ?: config('database.default', 'pgsql');
        $normalized = $this->sanitizer->normalizeSql($sql);
        if ($normalized === '') {
            return null;
        }

        $fingerprint = $this->sanitizer->sanitizeSql($sql, 4000, true);
        $hash = $this->sanitizer->hashSql($normalized);

        $existing = DbSlowQueryLog::query()
            ->where('connection_name', $connName)
            ->where('query_hash', $hash)
            ->first();

        if ($existing) {
            $newCalls = $existing->calls_count + 1;
            $newMean = (($existing->mean_time_ms * $existing->calls_count) + $durationMs) / $newCalls;
            $existing->update([
                'sql_fingerprint' => $fingerprint,
                'duration_ms' => max($existing->duration_ms, $durationMs),
                'calls_count' => $newCalls,
                'mean_time_ms' => round($newMean, 2),
                'last_seen_at' => now(),
            ]);

            return $existing;
        }

        return DbSlowQueryLog::create([
            'connection_name' => $connName,
            'query_hash' => $hash,
            'sql_fingerprint' => $fingerprint,
            'duration_ms' => round($durationMs, 2),
            'calls_count' => 1,
            'mean_time_ms' => round($durationMs, 2),
            'last_seen_at' => now(),
        ]);
    }

    /**
     * NFR-OBS-003: Trigger SUPER-ADMIN anomaly alerts with anti-spam cache cooldown
     * when connection pool utilization > 85% or deadlocks are detected.
     *
     * @return array<int, string> Dispatched alert keys
     */
    public function evaluateAnomalies(DbMonitorSnapshot $snapshot): array
    {
        $breaches = [];

        $maxConnections = max(0, (int) $snapshot->max_connections);
        $totalActive = max(0, (int) $snapshot->active_connections);
        $utilizationPct = $maxConnections > 0 ? round(($totalActive / $maxConnections) * 100.0, 1) : 0.0;

        if ($maxConnections > 0 && $utilizationPct > self::CONNECTION_POOL_ALERT_THRESHOLD_PCT) {
            $breaches['connection_pool_high'] = [
                'title' => "Peringatan Pool Koneksi Database ({$utilizationPct}%)",
                'body' => "Koneksi aktif pada [{$snapshot->connection_name}] mencapai {$totalActive}/{$maxConnections} ({$utilizationPct}% > 85%).",
            ];
        }

        if ((int) $snapshot->deadlocks_count > 0) {
            $breaches['deadlocks_detected'] = [
                'title' => "Deteksi Deadlock Database ({$snapshot->deadlocks_count})",
                'body' => "Terdeteksi {$snapshot->deadlocks_count} deadlock pada koneksi [{$snapshot->connection_name}]. Periksa tab Koneksi & Lock.",
            ];
        }

        if ($breaches === []) {
            return [];
        }

        if (! Schema::hasTable('users') || ! Schema::hasTable('roles')) {
            return [];
        }

        $superAdmins = User::role('SUPER-ADMIN')->get();
        if ($superAdmins->isEmpty()) {
            return [];
        }

        $dispatched = [];
        $targetUrl = '/system/database-monitor';

        foreach ($breaches as $alertKey => $payload) {
            $cooldownKey = "db_monitor:anomaly_cooldown:{$snapshot->connection_name}:{$alertKey}";
            if (! Cache::add($cooldownKey, now()->toIso8601String(), now()->addMinutes(self::ALERT_COOLDOWN_MINUTES))) {
                continue;
            }

            if (Schema::hasTable('notifications')) {
                foreach ($superAdmins as $admin) {
                    try {
                        Notification::create([
                            'user_id' => $admin->id,
                            'type' => 'system',
                            'category' => 'database_anomaly',
                            'title' => $payload['title'],
                            'body' => $payload['body'],
                            'action_url' => $targetUrl,
                            'is_read' => false,
                        ]);
                    } catch (\Throwable $e) {
                        Log::warning('DatabaseMonitorService failed creating SUPER-ADMIN alert: '.$e->getMessage());
                    }
                }
            }

            try {
                UnifiedAuditLogger::record(
                    stream: SystemAuditLog::STREAM_SYSTEM,
                    action: "database.anomaly.{$alertKey}",
                    subject: $snapshot,
                    metadata: [
                        'connection_name' => $snapshot->connection_name,
                        'active_connections' => $snapshot->active_connections,
                        'max_connections' => $snapshot->max_connections,
                        'deadlocks_count' => $snapshot->deadlocks_count,
                        'utilization_pct' => $utilizationPct,
                    ],
                    module: 'database_monitor',
                    status: 'warning',
                    severity: 'warning',
                );
            } catch (\Throwable) {
            }

            $dispatched[] = $alertKey;
        }

        return $dispatched;
    }
}
