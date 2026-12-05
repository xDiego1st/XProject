<?php

declare(strict_types=1);

namespace App\Platform\System\Database;

use App\Platform\Contracts\DatabaseInspectorDriverContract;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SqliteInspectorDriver implements DatabaseInspectorDriverContract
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
        $dbPath = (string) ($conn->getDatabaseName() ?: config('database.connections.sqlite.database', ':memory:'));
        $isMemory = $dbPath === ':memory:' || $dbPath === '';
        $sizeBytes = (! $isMemory && file_exists($dbPath)) ? (int) filesize($dbPath) : 0;

        $version = 'SQLite';
        $totalTables = 0;

        try {
            $versionResult = $conn->select('SELECT sqlite_version() AS version');
            $version = 'SQLite '.(string) ($versionResult[0]->version ?? '');

            $tablesResult = $conn->select("SELECT count(*) AS total FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'");
            $totalTables = (int) ($tablesResult[0]->total ?? 0);
        } catch (\Throwable) {
        }

        return [
            'driver' => 'sqlite',
            'database_name' => $isMemory ? 'sqlite (:memory:)' : basename($dbPath),
            'version' => trim($version),
            'total_tables' => $totalTables,
            'size_bytes' => $sizeBytes,
            'size_human' => $this->formatBytes($sizeBytes),
            'active_connections' => 1,
            'idle_connections' => 0,
            'idle_in_tx_connections' => 0,
            'total_connections' => 1,
            'max_connections' => 1,
            'cache_hit_ratio' => 100.0,
            'deadlocks_count' => 0,
            'supports_pg_stats' => false,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getActiveConnections(): array
    {
        $dbPath = (string) (DB::connection($this->connectionName)->getDatabaseName() ?: ':memory:');

        return [
            [
                'pid' => getmypid() ?: 1,
                'username' => 'local-sqlite',
                'database' => $dbPath === ':memory:' ? ':memory:' : basename($dbPath),
                'state' => 'active',
                'client_addr' => 'local',
                'wait_event' => '',
                'duration_seconds' => 0,
                'query' => 'SQLite embedded connection',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTableStats(): array
    {
        try {
            return $this->getTableStatsQuery()
                ->orderBy('relname')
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
        return DB::connection($this->connectionName)
            ->table('sqlite_master')
            ->where('type', 'table')
            ->where('name', 'not like', 'sqlite_%')
            ->select([
                DB::raw("'main' as schemaname"),
                'name as relname',
                DB::raw('0 as n_live_tup'),
                DB::raw('0 as n_dead_tup'),
                DB::raw('NULL as last_vacuum'),
                DB::raw('NULL as last_autovacuum'),
                DB::raw('0 as total_size_bytes'),
                DB::raw("'N/A' as total_size"),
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
            ->where('connection_name', $this->connectionName ?? config('database.default', 'sqlite'))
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
                $rows = $conn->select("EXPLAIN QUERY PLAN {$validatedSql}");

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
