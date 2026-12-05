<?php

declare(strict_types=1);

namespace App\Platform\System\Database;

use App\Platform\Contracts\DatabaseInspectorDriverContract;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MySqlInspectorDriver implements DatabaseInspectorDriverContract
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
        $dbName = (string) ($conn->getDatabaseName() ?: config('database.connections.mysql.database', 'mysql'));

        $version = 'MySQL';
        $totalTables = 0;
        $sizeBytes = 0;
        $activeConnections = 1;
        $totalConnections = 1;
        $maxConnections = 151;
        $cacheHitRatio = 100.0;

        try {
            $verRow = $conn->select('SELECT VERSION() AS version');
            $version = (string) ($verRow[0]->version ?? 'MySQL');
        } catch (\Throwable) {
        }

        try {
            $tableAgg = $conn->select('
                SELECT
                    COUNT(*) AS total_tables,
                    COALESCE(SUM(data_length + index_length), 0) AS size_bytes
                FROM information_schema.TABLES
                WHERE table_schema = ?
            ', [$dbName]);

            $totalTables = (int) ($tableAgg[0]->total_tables ?? 0);
            $sizeBytes = (int) ($tableAgg[0]->size_bytes ?? 0);
        } catch (\Throwable) {
        }

        try {
            $threadsConnected = $conn->select("SHOW STATUS LIKE 'Threads_connected'");
            $threadsRunning = $conn->select("SHOW STATUS LIKE 'Threads_running'");
            $maxConnRow = $conn->select("SHOW VARIABLES LIKE 'max_connections'");

            $totalConnections = (int) ($threadsConnected[0]->Value ?? 1);
            $activeConnections = (int) ($threadsRunning[0]->Value ?? 1);
            $maxConnections = (int) ($maxConnRow[0]->Value ?? 151);
        } catch (\Throwable) {
        }

        try {
            $readReq = $conn->select("SHOW GLOBAL STATUS LIKE 'Innodb_buffer_pool_read_requests'");
            $reads = $conn->select("SHOW GLOBAL STATUS LIKE 'Innodb_buffer_pool_reads'");
            $reqVal = (float) ($readReq[0]->Value ?? 0);
            $readsVal = (float) ($reads[0]->Value ?? 0);
            if ($reqVal > 0) {
                $cacheHitRatio = round(max(0.0, (1.0 - ($readsVal / $reqVal)) * 100.0), 2);
            }
        } catch (\Throwable) {
        }

        return [
            'driver' => 'mysql',
            'database_name' => $dbName,
            'version' => $version,
            'total_tables' => $totalTables,
            'size_bytes' => $sizeBytes,
            'size_human' => $this->formatBytes($sizeBytes),
            'active_connections' => $activeConnections,
            'idle_connections' => max(0, $totalConnections - $activeConnections),
            'idle_in_tx_connections' => 0,
            'total_connections' => $totalConnections,
            'max_connections' => $maxConnections,
            'cache_hit_ratio' => $cacheHitRatio,
            'deadlocks_count' => 0,
            'supports_pg_stats' => false,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getActiveConnections(): array
    {
        try {
            $rows = DB::connection($this->connectionName)->select('SHOW FULL PROCESSLIST');

            return array_map(function (object $row): array {
                return [
                    'pid' => (int) ($row->Id ?? 0),
                    'username' => (string) ($row->User ?? '-'),
                    'database' => (string) ($row->db ?? '-'),
                    'state' => (string) ($row->Command ?? $row->State ?? 'unknown'),
                    'client_addr' => (string) ($row->Host ?? 'local'),
                    'wait_event' => (string) ($row->State ?? ''),
                    'duration_seconds' => max(0, (int) ($row->Time ?? 0)),
                    'query' => $this->sanitizer->sanitizeSql((string) ($row->Info ?? ''), 1000, true),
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
            return $this->getTableStatsQuery()
                ->orderByDesc('total_size_bytes')
                ->limit(250)
                ->get()
                ->map(static fn (object $row): array => (array) $row)
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    public function getTableStatsQuery(): Builder
    {
        $conn = DB::connection($this->connectionName);
        $dbName = (string) ($conn->getDatabaseName() ?: config('database.connections.mysql.database', 'mysql'));

        return $conn->table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', $dbName)
            ->select([
                'TABLE_SCHEMA as schemaname',
                'TABLE_NAME as relname',
                DB::raw('COALESCE(TABLE_ROWS, 0) as n_live_tup'),
                DB::raw('COALESCE(DATA_FREE, 0) as n_dead_tup'),
                DB::raw('NULL as last_vacuum'),
                DB::raw('NULL as last_autovacuum'),
                DB::raw('COALESCE(DATA_LENGTH + INDEX_LENGTH, 0) as total_size_bytes'),
                DB::raw("CONCAT(ROUND(COALESCE(DATA_LENGTH + INDEX_LENGTH, 0) / 1024 / 1024, 2), ' MB') as total_size"),
            ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getSlowQueries(int $limit = 50): array
    {
        if (! Schema::connection($this->connectionName)->hasTable('db_slow_query_logs')) {
            return [];
        }

        return DbSlowQueryLog::query()
            ->where('connection_name', $this->connectionName ?? config('database.default', 'mysql'))
            ->orderByDesc('mean_time_ms')
            ->limit(max(1, min($limit, 200)))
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
     * @return array<string, mixed>
     */
    public function explainReadOnly(string $sql): array
    {
        $conn = DB::connection($this->connectionName);

        $result = $this->astValidator->runInRollbackSandbox(
            $sql,
            static function (string $validatedSql) use ($conn): array {
                $rows = $conn->select("EXPLAIN {$validatedSql}");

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

    public function killConnection(int $pid): bool
    {
        if ($pid <= 0) {
            return false;
        }

        try {
            $conn = DB::connection($this->connectionName);
            $self = $conn->select('SELECT CONNECTION_ID() AS pid');
            if ((int) ($self[0]->pid ?? 0) === $pid) {
                return false;
            }

            $conn->statement('KILL ?', [$pid]);

            return true;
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
