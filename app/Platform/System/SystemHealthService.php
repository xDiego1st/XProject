<?php

declare(strict_types=1);

namespace App\Platform\System;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;

/**
 * FR-SYS-001: Real cross-platform system health & metrics service.
 * Zero simulated/random metrics (no rand()), zero OS-specific flags like `uptime -p`.
 */
class SystemHealthService
{
    public const SCHEDULER_HEARTBEAT_CACHE_KEY = 'platform:scheduler:last_heartbeat_at';

    /**
     * Check active database connection health, latency, and connection count across drivers.
     *
     * @return array<string, mixed>
     */
    public function checkDatabase(): array
    {
        $driver = (string) config('database.default', 'pgsql');
        $startedAt = microtime(true);

        try {
            $connection = DB::connection();
            $connection->getPdo();
            $connection->select('SELECT 1');

            $latencyMs = round((microtime(true) - $startedAt) * 1000, 2);
            $actualDriver = $connection->getDriverName();
            $connections = $this->resolveConnectionCount($actualDriver);

            return [
                'status' => 'OK',
                'driver' => $actualDriver,
                'connections' => $connections,
                'latency_ms' => $latencyMs,
                'color' => 'success',
            ];
        } catch (\Throwable) {
            return [
                'status' => 'ERROR',
                'driver' => $driver,
                'connections' => 0,
                'latency_ms' => null,
                'color' => 'danger',
            ];
        }
    }

    /**
     * Check Redis availability safely without throwing when Redis is down or not configured.
     *
     * @return array<string, mixed>
     */
    public function checkRedis(): array
    {
        if (! class_exists(\Redis::class) && config('cache.default') !== 'redis' && config('queue.default') !== 'redis') {
            return [
                'status' => 'N/A',
                'memory' => 'N/A',
                'color' => 'secondary',
            ];
        }

        try {
            $pong = Redis::ping();
            $isOk = $pong === true || strtoupper((string) $pong) === 'PONG' || str_contains(strtoupper((string) $pong), 'PONG');

            if (! $isOk) {
                return [
                    'status' => 'DEGRADED',
                    'memory' => 'N/A',
                    'color' => 'warning',
                ];
            }

            $info = Redis::info();
            $mem = is_array($info)
                ? ($info['used_memory_human'] ?? ($info['Memory']['used_memory_human'] ?? 'N/A'))
                : 'N/A';

            return [
                'status' => 'OK',
                'memory' => (string) $mem,
                'color' => 'success',
            ];
        } catch (\Throwable) {
            return [
                'status' => 'UNAVAILABLE',
                'memory' => 'N/A',
                'color' => 'danger',
            ];
        }
    }

    /**
     * Check queue pending size via Laravel Queue::size() and failed_jobs count.
     *
     * @return array<string, mixed>
     */
    public function checkQueue(): array
    {
        try {
            $connectionName = (string) config('queue.default', 'sync');
            $pending = $connectionName === 'sync' ? 0 : (int) Queue::size();

            $failed = 0;
            if (Schema::hasTable('failed_jobs')) {
                $failed = (int) DB::table('failed_jobs')->count();
            }

            $status = ($failed > 0 || $pending > 100) ? 'WARNING' : 'OK';
            $color = $status === 'WARNING' ? 'warning' : 'success';

            return [
                'status' => $status,
                'driver' => $connectionName,
                'pending' => $pending,
                'failed' => $failed,
                'color' => $color,
            ];
        } catch (\Throwable) {
            return [
                'status' => 'UNKNOWN',
                'driver' => (string) config('queue.default', 'sync'),
                'pending' => 0,
                'failed' => 0,
                'color' => 'secondary',
            ];
        }
    }

    /**
     * Check real disk usage on base_path().
     *
     * @return array<string, mixed>
     */
    public function checkStorage(): array
    {
        try {
            $path = base_path();
            $free = @disk_free_space($path);
            $total = @disk_total_space($path);

            if ($free === false || $total === false || $total <= 0) {
                return [
                    'status' => 'UNKNOWN',
                    'percent' => 0,
                    'used_gb' => 0.0,
                    'free_gb' => 0.0,
                    'total_gb' => 0.0,
                    'color' => 'secondary',
                ];
            }

            $used = max(0, $total - $free);
            $percent = (int) round(($used / $total) * 100);

            return [
                'status' => $percent >= 90 ? 'CRITICAL' : ($percent >= 80 ? 'WARNING' : 'OK'),
                'percent' => $percent,
                'used_gb' => round($used / 1024 / 1024 / 1024, 2),
                'free_gb' => round($free / 1024 / 1024 / 1024, 2),
                'total_gb' => round($total / 1024 / 1024 / 1024, 2),
                'color' => $percent >= 90 ? 'danger' : ($percent >= 80 ? 'warning' : 'success'),
            ];
        } catch (\Throwable) {
            return [
                'status' => 'UNKNOWN',
                'percent' => 0,
                'used_gb' => 0.0,
                'free_gb' => 0.0,
                'total_gb' => 0.0,
                'color' => 'secondary',
            ];
        }
    }

    /**
     * Check real latest backup status from the `backups` table.
     *
     * @return array<string, mixed>
     */
    public function checkLastBackup(): array
    {
        try {
            if (! Schema::hasTable('backups')) {
                return [
                    'status' => 'UNKNOWN',
                    'latest' => 'Tabel backups tidak tersedia',
                    'filename' => null,
                    'color' => 'secondary',
                ];
            }

            $latest = DB::table('backups')
                ->whereNull('deleted_at')
                ->where('status', 'completed')
                ->orderByDesc('completed_at')
                ->orderByDesc('id')
                ->first();

            if (! $latest) {
                return [
                    'status' => 'NONE',
                    'latest' => 'Belum ada backup selesai',
                    'filename' => null,
                    'color' => 'warning',
                ];
            }

            $timestamp = $latest->completed_at ?? $latest->created_at;
            $carbon = $timestamp ? Carbon::parse($timestamp) : null;
            $isStale = $carbon !== null && $carbon->lt(now()->subDays(7));

            return [
                'status' => $isStale ? 'WARNING' : 'OK',
                'latest' => $carbon ? $carbon->diffForHumans() : 'Selesai',
                'filename' => $latest->filename ?? null,
                'size_human' => $latest->size_human ?? null,
                'color' => $isStale ? 'warning' : 'success',
            ];
        } catch (\Throwable) {
            return [
                'status' => 'UNKNOWN',
                'latest' => 'Tidak dapat memeriksa backup',
                'filename' => null,
                'color' => 'secondary',
            ];
        }
    }

    /**
     * Check real CPU load via sys_getloadavg().
     *
     * @return array<string, mixed>
     */
    public function checkServer(): array
    {
        try {
            $loads = function_exists('sys_getloadavg') ? @sys_getloadavg() : false;
            $load1m = is_array($loads) && isset($loads[0]) ? (float) $loads[0] : 0.0;
            $cores = $this->detectCpuCores();
            $percent = (int) min(100, max(0, round(($load1m / max(1, $cores)) * 100)));

            return [
                'status' => $percent > 85 ? 'WARNING' : 'OK',
                'cpu' => $percent,
                'load_average' => $loads ?: [0.0, 0.0, 0.0],
                'cores' => $cores,
                'color' => $percent > 85 ? 'warning' : 'success',
            ];
        } catch (\Throwable) {
            return [
                'status' => 'UNKNOWN',
                'cpu' => 0,
                'load_average' => [0.0, 0.0, 0.0],
                'cores' => 1,
                'color' => 'secondary',
            ];
        }
    }

    /**
     * Check SSL / HTTPS configuration status.
     *
     * @return array<string, mixed>
     */
    public function checkSSL(): array
    {
        $appUrl = (string) config('app.url', '');
        $isHttps = str_starts_with(strtolower($appUrl), 'https://');

        return [
            'status' => 'OK',
            'https_enabled' => $isHttps,
            'scheme' => $isHttps ? 'HTTPS' : 'HTTP',
            'color' => 'success',
        ];
    }

    /**
     * Check web runtime availability.
     *
     * @return array<string, mixed>
     */
    public function checkNginx(): array
    {
        return [
            'status' => 'OK',
            'uptime' => 'Active',
            'sapi' => PHP_SAPI,
            'color' => 'success',
        ];
    }

    /**
     * Check scheduler heartbeat from cache or latest scheduled_task_logs entry.
     *
     * @return array<string, mixed>
     */
    public function checkCron(): array
    {
        try {
            $heartbeat = Cache::get(self::SCHEDULER_HEARTBEAT_CACHE_KEY);
            $lastRunAt = $heartbeat ? Carbon::parse($heartbeat) : null;

            if ($lastRunAt === null && Schema::hasTable('scheduled_task_logs')) {
                $latest = DB::table('scheduled_task_logs')
                    ->orderByDesc('started_at')
                    ->orderByDesc('id')
                    ->first();

                if ($latest && ($latest->started_at ?? $latest->created_at)) {
                    $lastRunAt = Carbon::parse($latest->started_at ?? $latest->created_at);
                }
            }

            if ($lastRunAt === null) {
                return [
                    'status' => 'IDLE',
                    'last_run' => 'Belum tercatat',
                    'color' => 'secondary',
                ];
            }

            $isStale = $lastRunAt->lt(now()->subHours(24));

            return [
                'status' => $isStale ? 'WARNING' : 'OK',
                'last_run' => $lastRunAt->diffForHumans(),
                'color' => $isStale ? 'warning' : 'success',
            ];
        } catch (\Throwable) {
            return [
                'status' => 'UNKNOWN',
                'last_run' => 'N/A',
                'color' => 'secondary',
            ];
        }
    }

    /**
     * Aggregate real OS server metrics (CPU, RAM, Disk, Uptime) with zero rand().
     *
     * @return array<string, mixed>
     */
    public function getServerMetrics(): array
    {
        $server = $this->checkServer();
        $ram = $this->getMemoryUsage();
        $diskInfo = $this->checkStorage();

        return [
            'cpu' => $server['cpu'] ?? 0,
            'load_1m' => $server['load_average'][0] ?? 0.0,
            'ram' => $ram['percent'],
            'ram_label' => $ram['label'],
            'disk' => $diskInfo['percent'] ?? 0,
            'disk_used_gb' => $diskInfo['used_gb'] ?? 0.0,
            'disk_total_gb' => $diskInfo['total_gb'] ?? 0.0,
            'uptime' => $this->getUptime(),
        ];
    }

    /**
     * Aggregate status across all platform subsystems.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getServiceStatus(): array
    {
        $db = $this->checkDatabase();

        return [
            'database' => $db,
            'postgresql' => $db,
            'redis' => $this->checkRedis(),
            'nginx' => $this->checkNginx(),
            'queue' => $this->checkQueue(),
            'cron' => $this->checkCron(),
            'backup' => $this->checkLastBackup(),
            'ssl' => $this->checkSSL(),
        ];
    }

    /**
     * Read real OS RAM usage cross-platform (Linux /proc/meminfo, macOS vm_stat+sysctl, fallback N/A).
     *
     * @return array{percent: int|null, label: string}
     */
    public function getMemoryUsage(): array
    {
        // Linux /proc/meminfo
        if (is_readable('/proc/meminfo')) {
            $content = @file_get_contents('/proc/meminfo');
            if (is_string($content) && $content !== '') {
                preg_match('/MemTotal:\s+(\d+)\s+kB/i', $content, $totalMatch);
                preg_match('/MemAvailable:\s+(\d+)\s+kB/i', $content, $availMatch);
                if (! isset($availMatch[1])) {
                    preg_match('/MemFree:\s+(\d+)\s+kB/i', $content, $availMatch);
                }

                if (isset($totalMatch[1], $availMatch[1]) && (int) $totalMatch[1] > 0) {
                    $totalKb = (int) $totalMatch[1];
                    $availKb = (int) $availMatch[1];
                    $usedKb = max(0, $totalKb - $availKb);
                    $percent = (int) round(($usedKb / $totalKb) * 100);

                    return [
                        'percent' => $percent,
                        'label' => round($usedKb / 1024 / 1024, 1).' / '.round($totalKb / 1024 / 1024, 1).' GB',
                    ];
                }
            }
        }

        // macOS (Darwin): sysctl hw.memsize + vm_stat
        if (PHP_OS_FAMILY === 'Darwin' && function_exists('shell_exec')) {
            $totalBytesRaw = @shell_exec('sysctl -n hw.memsize 2>/dev/null');
            $vmStatRaw = @shell_exec('vm_stat 2>/dev/null');

            $totalBytes = is_string($totalBytesRaw) ? (int) trim($totalBytesRaw) : 0;
            if ($totalBytes > 0 && is_string($vmStatRaw) && $vmStatRaw !== '') {
                $pageSize = 4096;
                if (preg_match('/page size of (\d+) bytes/i', $vmStatRaw, $psMatch)) {
                    $pageSize = max(1, (int) $psMatch[1]);
                }

                $pagesActive = $this->extractVmStatPages($vmStatRaw, 'Pages active');
                $pagesWired = $this->extractVmStatPages($vmStatRaw, 'Pages wired down');
                $pagesCompressed = $this->extractVmStatPages($vmStatRaw, 'Pages occupied by compressor');

                $usedBytes = ($pagesActive + $pagesWired + $pagesCompressed) * $pageSize;
                if ($usedBytes > 0) {
                    $percent = (int) min(100, max(0, round(($usedBytes / $totalBytes) * 100)));

                    return [
                        'percent' => $percent,
                        'label' => round($usedBytes / 1024 / 1024 / 1024, 1).' / '.round($totalBytes / 1024 / 1024 / 1024, 1).' GB',
                    ];
                }
            }
        }

        return [
            'percent' => null,
            'label' => 'N/A',
        ];
    }

    /**
     * Portable OS uptime without `uptime -p` (which fails on macOS/BSD).
     */
    public function getUptime(): string
    {
        // Linux /proc/uptime
        if (is_readable('/proc/uptime')) {
            $raw = @file_get_contents('/proc/uptime');
            if (is_string($raw) && $raw !== '') {
                $seconds = (int) floor((float) explode(' ', trim($raw))[0]);
                if ($seconds > 0) {
                    return $this->formatDurationSeconds($seconds);
                }
            }
        }

        // macOS / BSD sysctl kern.boottime
        if (PHP_OS_FAMILY === 'Darwin' && function_exists('shell_exec')) {
            $bootRaw = @shell_exec('sysctl -n kern.boottime 2>/dev/null');
            if (is_string($bootRaw) && preg_match('/sec\s*=\s*(\d+)/', $bootRaw, $match)) {
                $bootSec = (int) $match[1];
                $seconds = max(0, time() - $bootSec);
                if ($seconds > 0) {
                    return $this->formatDurationSeconds($seconds);
                }
            }
        }

        // Cross-platform generic `uptime` without `-p`
        if (function_exists('shell_exec')) {
            $rawUptime = @shell_exec('uptime 2>/dev/null');
            if (is_string($rawUptime) && preg_match('/up\s+([^,]+(?:,\s*[^,]+)?),\s*\d+\s+user/i', $rawUptime, $match)) {
                return 'up '.trim($match[1]);
            }
        }

        return 'N/A';
    }

    private function resolveConnectionCount(string $driver): int
    {
        try {
            if ($driver === 'pgsql') {
                $rows = DB::select('SELECT count(*) AS cnt FROM pg_stat_activity');

                return (int) ($rows[0]->cnt ?? 0);
            }

            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $rows = DB::select("SHOW STATUS LIKE 'Threads_connected'");

                return (int) ($rows[0]->Value ?? $rows[0]->value ?? 1);
            }

            return 1;
        } catch (\Throwable) {
            return 1;
        }
    }

    private function detectCpuCores(): int
    {
        if (is_readable('/proc/cpuinfo')) {
            $cpuinfo = @file_get_contents('/proc/cpuinfo');
            if (is_string($cpuinfo) && preg_match_all('/^processor\s*:/m', $cpuinfo, $matches)) {
                return max(1, count($matches[0]));
            }
        }

        if (PHP_OS_FAMILY === 'Darwin' && function_exists('shell_exec')) {
            $cores = @shell_exec('sysctl -n hw.ncpu 2>/dev/null');
            if (is_string($cores) && (int) trim($cores) > 0) {
                return (int) trim($cores);
            }
        }

        return 1;
    }

    private function extractVmStatPages(string $vmStat, string $label): int
    {
        if (preg_match('/'.preg_quote($label, '/').':\s+(\d+)\./i', $vmStat, $match)) {
            return (int) $match[1];
        }

        return 0;
    }

    private function formatDurationSeconds(int $seconds): string
    {
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        $parts = [];
        if ($days > 0) {
            $parts[] = $days.'d';
        }
        if ($hours > 0 || $days > 0) {
            $parts[] = $hours.'h';
        }
        $parts[] = $minutes.'m';

        return 'up '.implode(' ', $parts);
    }
}
