<?php

declare(strict_types=1);

namespace App\Platform\System\Database;

use App\Platform\Contracts\DatabaseInspectorDriverContract;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PostgresInspectorDriver implements DatabaseInspectorDriverContract
{
    public function __construct(
        protected ?string $connectionName = null,
        protected ?DatabasePiiSanitizer $sanitizer = null,
        protected ?DatabaseQueryAstValidator $astValidator = null,
    ) {
        $this->sanitizer ??= new DatabasePiiSanitizer;
        $this->astValidator ??= new DatabaseQueryAstValidator;
    }

    /**
     * @return array<string, mixed>
     */
    public function getOverviewMetrics(): array
    {
        $conn = DB::connection($this->connectionName);
        $dbName = (string) ($conn->getDatabaseName() ?: config('database.connections.pgsql.database', 'postgres'));

        $active = 0;
        $idle = 0;
        $idleInTx = 0;
        $total = 0;
        $maxConnections = 100;
        $sizeBytes = 0;
        $cacheHitRatio = 0.0;
        $deadlocksCount = 0;
        $version = 'PostgreSQL';
        $totalTables = 0;

        try {
            $connections = $conn->select('SELECT state, count(*) AS cnt FROM pg_stat_activity GROUP BY state');
            foreach ($connections as $row) {
                $cnt = (int) ($row->cnt ?? 0);
                $state = (string) ($row->state ?? '');
                if ($state === 'active') {
                    $active += $cnt;
                } elseif ($state === 'idle in transaction' || $state === 'idle in transaction (aborted)') {
                    $idleInTx += $cnt;
                    $idle += $cnt;
                } elseif (str_starts_with($state, 'idle')) {
                    $idle += $cnt;
                }
                $total += $cnt;
            }

            $maxResult = $conn->select('SHOW max_connections');
            $maxConnections = (int) ($maxResult[0]->max_connections ?? 100);
        } catch (\Throwable) {
        }

        try {
            $sizeResult = $conn->select('SELECT pg_database_size(?) AS size_bytes', [$dbName]);
            $sizeBytes = (int) ($sizeResult[0]->size_bytes ?? 0);
        } catch (\Throwable) {
        }

        try {
            $statDb = $conn->select('
                SELECT
                    CASE WHEN COALESCE(sum(blks_hit), 0) + COALESCE(sum(blks_read), 0) = 0 THEN 0
                    ELSE sum(blks_hit) * 100.0 / sum(blks_hit + blks_read) END AS ratio,
                    COALESCE(sum(deadlocks), 0) AS deadlocks
                FROM pg_stat_database
                WHERE datname = ?
            ', [$dbName]);

            $cacheHitRatio = round((float) ($statDb[0]->ratio ?? 0), 2);
            $deadlocksCount = (int) ($statDb[0]->deadlocks ?? 0);
        } catch (\Throwable) {
        }

        try {
            $versionResult = $conn->select('SELECT version()');
            $versionString = (string) ($versionResult[0]->version ?? 'PostgreSQL');
            if (preg_match('/PostgreSQL ([\d\.]+)/', $versionString, $matches)) {
                $version = $matches[1];
            }

            $tablesResult = $conn->select('SELECT count(*) AS total FROM pg_stat_user_tables');
            $totalTables = (int) ($tablesResult[0]->total ?? 0);
        } catch (\Throwable) {
        }

        return [
            'driver' => 'pgsql',
            'database_name' => $dbName,
            'version' => $version,
            'total_tables' => $totalTables,
            'size_bytes' => $sizeBytes,
            'size_human' => $this->formatBytes($sizeBytes),
            'active_connections' => $active,
            'idle_connections' => $idle,
            'idle_in_tx_connections' => $idleInTx,
            'total_connections' => $total,
            'max_connections' => $maxConnections,
            'cache_hit_ratio' => $cacheHitRatio,
            'deadlocks_count' => $deadlocksCount,
            'supports_pg_stats' => true,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getActiveConnections(): array
    {
        try {
            $rows = DB::connection($this->connectionName)->select("
                SELECT
                    pid,
                    usename AS username,
                    datname AS database,
                    COALESCE(state, 'unknown') AS state,
                    COALESCE(client_addr::text, 'local') AS client_addr,
                    wait_event_type,
                    wait_event,
                    EXTRACT(EPOCH FROM (now() - COALESCE(query_start, backend_start)))::int AS duration_seconds,
                    COALESCE(query, '') AS query
                FROM pg_stat_activity
                WHERE datname = current_database()
                ORDER BY
                    CASE WHEN state = 'active' THEN 0 WHEN state LIKE 'idle in transaction%' THEN 1 ELSE 2 END,
                    query_start ASC NULLS LAST
                LIMIT 100
            ");

            return array_map(function (object $row): array {
                return [
                    'pid' => (int) $row->pid,
                    'username' => (string) ($row->username ?? '-'),
                    'database' => (string) ($row->database ?? '-'),
                    'state' => (string) ($row->state ?? 'unknown'),
                    'client_addr' => (string) ($row->client_addr ?? 'local'),
                    'wait_event' => trim(((string) ($row->wait_event_type ?? '')).' '.((string) ($row->wait_event ?? ''))),
                    'duration_seconds' => max(0, (int) ($row->duration_seconds ?? 0)),
                    'query' => $this->sanitizer->sanitizeSql((string) ($row->query ?? ''), 1000, true),
                ];
            }, $rows);
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTableStats(): array
    {
        try {
            $rows = $this->getTableStatsQuery()
                ->orderByDesc('n_dead_tup')
                ->limit(250)
                ->get();

            return $rows->map(static fn (object $row): array => (array) $row)->all();
        } catch (\Throwable) {
            return [];
        }
    }

    public function getTableStatsQuery(): Builder
    {
        return DB::connection($this->connectionName)
            ->table('pg_stat_user_tables')
            ->select([
                'schemaname',
                'relname',
                'n_live_tup',
                'n_dead_tup',
                'last_vacuum',
                'last_autovacuum',
                DB::raw('pg_total_relation_size(relid) as total_size_bytes'),
                DB::raw('pg_size_pretty(pg_total_relation_size(relid)) as total_size'),
            ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getSlowQueries(int $limit = 50): array
    {
        $limit = max(1, min($limit, 200));
        $conn = DB::connection($this->connectionName);

        // Prefer pg_stat_statements when installed
        try {
            $hasExt = $conn->select("SELECT 1 FROM pg_extension WHERE extname = 'pg_stat_statements' LIMIT 1");
            if ($hasExt !== []) {
                $rows = $conn->select('
                    SELECT query, calls, total_exec_time, mean_exec_time
                    FROM pg_stat_statements
                    WHERE query IS NOT NULL
                    ORDER BY mean_exec_time DESC
                    LIMIT ?
                ', [$limit]);

                return array_map(function (object $row): array {
                    $rawSql = (string) ($row->query ?? '');
                    $normalized = $this->sanitizer->normalizeSql($rawSql);

                    return [
                        'query_hash' => $this->sanitizer->hashSql($normalized),
                        'sql_fingerprint' => $this->sanitizer->sanitizeSql($rawSql, 2000, true),
                        'calls_count' => (int) ($row->calls ?? 1),
                        'mean_time_ms' => round((float) ($row->mean_exec_time ?? 0), 2),
                        'duration_ms' => round((float) ($row->total_exec_time ?? 0), 2),
                        'last_seen_at' => now()->toDateTimeString(),
                    ];
                }, $rows);
            }
        } catch (\Throwable) {
        }

        if (! Schema::connection($this->connectionName)->hasTable('db_slow_query_logs')) {
            return [];
        }

        return DbSlowQueryLog::query()
            ->where('connection_name', $this->connectionName ?? config('database.default', 'pgsql'))
            ->orderByDesc('mean_time_ms')
            ->limit($limit)
            ->get()
            ->map(fn (DbSlowQueryLog $log): array => [
                'query_hash' => $log->query_hash,
                'sql_fingerprint' => $this->sanitizer->sanitizeSql($log->sql_fingerprint, 2000, true),
                'calls_count' => $log->calls_count,
                'mean_time_ms' => $log->mean_time_ms,
                'duration_ms' => $log->duration_ms,
                'last_seen_at' => $log->last_seen_at?->toDateTimeString(),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getLockContention(): array
    {
        try {
            $rows = DB::connection($this->connectionName)->select("
                SELECT
                    blocked.pid AS blocked_pid,
                    blocked.usename AS blocked_user,
                    COALESCE(blocked.query, '') AS blocked_query,
                    blocking.pid AS blocking_pid,
                    blocking.usename AS blocking_user,
                    COALESCE(blocking.query, '') AS blocking_query,
                    EXTRACT(EPOCH FROM (now() - blocked.query_start))::int AS wait_seconds
                FROM pg_catalog.pg_locks bl
                JOIN pg_catalog.pg_stat_activity blocked ON bl.pid = blocked.pid
                JOIN pg_catalog.pg_locks kl ON bl.locktype = kl.locktype
                    AND bl.database IS NOT DISTINCT FROM kl.database
                    AND bl.relation IS NOT DISTINCT FROM kl.relation
                    AND bl.page IS NOT DISTINCT FROM kl.page
                    AND bl.tuple IS NOT DISTINCT FROM kl.tuple
                    AND bl.virtualxid IS NOT DISTINCT FROM kl.virtualxid
                    AND bl.transactionid IS NOT DISTINCT FROM kl.transactionid
                    AND bl.classid IS NOT DISTINCT FROM kl.classid
                    AND bl.objid IS NOT DISTINCT FROM kl.objid
                    AND bl.objsubid IS NOT DISTINCT FROM kl.objsubid
                    AND bl.pid != kl.pid
                JOIN pg_catalog.pg_stat_activity blocking ON kl.pid = blocking.pid
                WHERE NOT bl.granted
                LIMIT 50
            ");

            return array_map(function (object $row): array {
                return [
                    'blocked_pid' => (int) $row->blocked_pid,
                    'blocked_user' => (string) ($row->blocked_user ?? '-'),
                    'blocked_query' => $this->sanitizer->sanitizeSql((string) ($row->blocked_query ?? ''), 800, true),
                    'blocking_pid' => (int) $row->blocking_pid,
                    'blocking_user' => (string) ($row->blocking_user ?? '-'),
                    'blocking_query' => $this->sanitizer->sanitizeSql((string) ($row->blocking_query ?? ''), 800, true),
                    'wait_seconds' => max(0, (int) ($row->wait_seconds ?? 0)),
                ];
            }, $rows);
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function explainReadOnly(string $sql): array
    {
        $conn = DB::connection($this->connectionName);

        $result = $this->astValidator->runInRollbackSandbox(
            $sql,
            static function (string $validatedSql) use ($conn): array {
                $rows = $conn->select("EXPLAIN (FORMAT JSON) {$validatedSql}");

                return array_map(static fn ($row): array => (array) $row, $rows);
            },
            $this->connectionName
        );

        if ($result['ok']) {
            $result['sql'] = $this->sanitizer->sanitizeSql($result['sql'], 4000, true);
            $result['plan'] = $this->sanitizer->sanitizeExplainOutput($result['plan']);
        }

        return $result;
    }

    public function triggerVacuum(string $schema, string $table, bool $full = false): bool
    {
        if (! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $schema) || ! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) {
            return false;
        }

        try {
            $quotedSchema = '"'.str_replace('"', '""', $schema).'"';
            $quotedTable = '"'.str_replace('"', '""', $table).'"';
            $cmd = $full ? 'VACUUM FULL' : 'VACUUM';

            DB::connection($this->connectionName)->statement("{$cmd} {$quotedSchema}.{$quotedTable}");

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function killConnection(int $pid): bool
    {
        if ($pid <= 0) {
            return false;
        }

        try {
            $conn = DB::connection($this->connectionName);
            $selfPid = $conn->select('SELECT pg_backend_pid() AS pid');
            if ((int) ($selfPid[0]->pid ?? 0) === $pid) {
                return false;
            }

            $res = $conn->select('SELECT pg_terminate_backend(?) AS terminated', [$pid]);

            return (bool) ($res[0]->terminated ?? false);
        } catch (\Throwable) {
            return false;
        }
    }

    private function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = $bytes > 0 ? floor(log($bytes) / log(1024)) : 0;
        $pow = (int) min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, $precision).' '.$units[$pow];
    }
}
