<?php

declare(strict_types=1);

namespace App\Platform\TaskQueue;

use Illuminate\Redis\Connections\PhpRedisClusterConnection;
use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use RecursiveArrayIterator;
use RecursiveIteratorIterator;
use Throwable;

/**
 * Dynamic Queue Discovery & Payload Secret Redaction Service (FR-SYS-005, NFR-PERF-005, NFR-SCAL-002).
 *
 * Uses non-blocking Redis cursor SCAN (NEVER KEYS *) and degrades gracefully when Redis is unavailable.
 */
class QueueRegistryService
{
    /**
     * Standard priority-ordered platform queue channels (NFR-SCAL-002).
     * 'default' is always placed last so prioritized queues are drained first.
     *
     * @var array<int, string>
     */
    public const PRIORITY_DEFAULTS = [
        'critical',
        'otp',
        'notifications',
        'exports',
        'imports',
        'bulk',
        'backups',
        'audit',
        'default',
    ];

    /**
     * Exact lowercase keys redacted from failed job payloads.
     *
     * @var array<int, string>
     */
    protected const REDACTED_EXACT_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'token',
        'secret',
        'api_key',
        'apikey',
        'private_key',
        'public_key',
        'secret_key',
        'client_secret',
        'access_key',
        'authorization',
        'cookie',
        'set-cookie',
        'access_token',
        'refresh_token',
        'id_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'recovery_codes',
        'otp',
        'otp_code',
        'passphrase',
        'credentials',
        'credentials_encrypted',
        'payload_encrypted',
        'signature_key',
    ];

    /**
     * Substring patterns in key names that indicate sensitive values.
     *
     * @var array<int, string>
     */
    protected const REDACTED_KEY_SUBSTRINGS = [
        'password',
        'secret',
        'private_key',
        'api_key',
        'access_token',
        'refresh_token',
        'authorization',
        'recovery_code',
        'two_factor_',
        'passphrase',
    ];

    /**
     * Collect all configured queue names from config/queue, config/platform, and config/job-registry.
     *
     * @return array<int, string>
     */
    public function baseConfiguredQueues(): array
    {
        $queues = [];

        $fromConfig = config('queue.listen_queues', []);
        if (is_array($fromConfig)) {
            foreach ($fromConfig as $q) {
                $this->appendCleanQueueNames($queues, $q);
            }
        }

        foreach (self::PRIORITY_DEFAULTS as $q) {
            $this->appendCleanQueueNames($queues, $q);
        }

        $this->appendCleanQueueNames($queues, config('platform.audit.queue'));
        $this->appendCleanQueueNames($queues, config('platform.notifications.queue'));

        $registry = config('job-registry', []);
        if (is_array($registry) && $registry !== []) {
            $iterator = new RecursiveIteratorIterator(new RecursiveArrayIterator($registry));
            foreach ($iterator as $key => $value) {
                if ($key === 'queue' && is_string($value)) {
                    $this->appendCleanQueueNames($queues, $value);
                }
            }
        }

        return $this->normalizeQueueOrder($queues);
    }

    /**
     * Discover live active/backlogged queues from the configured queue driver.
     *
     * @return array<int, string>
     */
    public function discoverLiveQueues(?string $connection = null): array
    {
        $connName = $connection ?: (string) config('queue.default', 'sync');
        $driver = (string) config("queue.connections.{$connName}.driver", '');

        if ($driver === 'redis') {
            return $this->discoverLiveRedisQueues($connName);
        }

        if ($driver === 'database') {
            return $this->discoverLiveDatabaseQueues($connName);
        }

        return [];
    }

    /**
     * Combine configured queues, live queues, and optionally failed_jobs queues.
     *
     * @return array<int, string>
     */
    public function discoverQueues(?string $connection = null, bool $includeFailed = false): array
    {
        $queues = $this->baseConfiguredQueues();

        foreach ($this->discoverLiveQueues($connection) as $liveQueue) {
            $this->appendCleanQueueNames($queues, $liveQueue);
        }

        if ($includeFailed) {
            foreach ($this->discoverFailedTableQueues() as $failedQueue) {
                $this->appendCleanQueueNames($queues, $failedQueue);
            }
        }

        return $this->normalizeQueueOrder($queues);
    }

    public function discoverQueuesCsv(?string $connection = null): string
    {
        return implode(',', $this->discoverQueues($connection, false));
    }

    /**
     * Rescue jobs stranded under legacy comma-joined queue keys onto proper single channels.
     */
    public function migrateLegacyCommaJoinedQueues(?string $connection = null): int
    {
        $connName = $connection ?: (string) config('queue.default', 'sync');
        $driver = (string) config("queue.connections.{$connName}.driver", '');

        if ($driver === 'redis') {
            return $this->migrateLegacyRedisCommaQueues($connName);
        }

        if ($driver === 'database') {
            return $this->migrateLegacyDatabaseCommaQueues($connName);
        }

        return 0;
    }

    /**
     * Recursively mask secret keys in decoded failed job payloads.
     *
     * @param  array<string|int, mixed>  $data
     * @return array<string|int, mixed>
     */
    public function maskSecretsInPayload(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            $keyStr = strtolower((string) $key);

            if ($this->isSensitiveKey($keyStr)) {
                $sanitized[$key] = '***REDACTED***';

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->maskSecretsInPayload($value);
            } elseif (is_string($value) && str_contains($value, 'O:') && str_contains($value, ':')) {
                $sanitized[$key] = $this->maskSerializedObjectSecrets($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    protected function isSensitiveKey(string $lowerKey): bool
    {
        if (in_array($lowerKey, self::REDACTED_EXACT_KEYS, true)) {
            return true;
        }

        foreach (self::REDACTED_KEY_SUBSTRINGS as $substr) {
            if (str_contains($lowerKey, $substr)) {
                return true;
            }
        }

        return false;
    }

    protected function maskSerializedObjectSecrets(string $serialized): string
    {
        return (string) preg_replace_callback(
            '/(s:\d+:"([^"]*(?:password|secret|token|api_key|private_key|authorization|credentials|otp|recovery_codes)[^"]*)";s:\d+:")([^"]*)(";)/i',
            static fn (array $m): string => $m[1].'***REDACTED***'.$m[4],
            $serialized
        );
    }

    /**
     * Non-blocking Redis cursor SCAN for queue keys. NEVER calls KEYS *.
     *
     * @return array<int, string>
     */
    public function scanRedisQueueKeys(object $redis, string $pattern = 'queues:*', int $count = 1000): array
    {
        $keys = [];

        if ($redis instanceof PhpRedisClusterConnection) {
            $match = defined('Redis::SCAN_PREFIX')
                && $redis->client()->getOption(\Redis::OPT_SCAN) === \Redis::SCAN_PREFIX
                ? $pattern
                : $redis->_prefix($pattern);

            $cursor = version_compare(phpversion('redis') ?: '0.0.0', '6.1.0', '>=') ? null : '0';
            $defaultCursor = $cursor;

            do {
                $result = $redis->scan($cursor, ['match' => $match, 'count' => $count]);
                if (! is_array($result)) {
                    break;
                }
                [$cursor, $batch] = $result;
                if (is_array($batch)) {
                    $keys = array_merge($keys, $batch);
                }
            } while (((string) $cursor) !== ((string) $defaultCursor));

            return array_values(array_unique($keys));
        }

        // Standard PhpRedis / Predis / Mock connection: cursor SCAN loop
        $cursor = ($redis instanceof PhpRedisConnection) ? null : 0;
        $iterations = 0;
        $maxIterations = 500;

        do {
            $iterations++;
            $result = $redis->scan($cursor, ['match' => $pattern, 'count' => $count]);

            if (! is_array($result) || count($result) < 2) {
                break;
            }

            [$nextCursor, $batch] = $result;

            if (is_array($batch)) {
                foreach ($batch as $key) {
                    if (is_string($key) && $key !== '') {
                        $keys[] = $key;
                    }
                }
            }

            if ($nextCursor === null || $nextCursor === 0 || $nextCursor === '0' || $nextCursor === '' || $nextCursor === false) {
                break;
            }

            $cursor = $nextCursor;
        } while ($iterations < $maxIterations);

        return array_values(array_unique($keys));
    }

    /**
     * @return array<int, string>
     */
    public function discoverLiveRedisQueues(?string $connection = null): array
    {
        try {
            $connName = $connection ?: 'redis';
            $redisConnName = (string) config("queue.connections.{$connName}.connection", 'default');
            $redis = Redis::connection($redisConnName);
            $keys = $this->scanRedisQueueKeys($redis);

            $found = [];
            foreach ($keys as $rawKey) {
                $parsed = $this->extractQueueNameFromRedisKey((string) $rawKey);
                if ($parsed === '' || str_contains($parsed, ',')) {
                    continue;
                }
                $found[] = $parsed;
            }

            return array_values(array_unique($found));
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, string>
     */
    public function discoverLiveDatabaseQueues(?string $connection = null): array
    {
        try {
            $connName = $connection ?: 'database';
            $dbConn = config("queue.connections.{$connName}.connection");
            $table = (string) config("queue.connections.{$connName}.table", 'jobs');

            $rows = DB::connection(is_string($dbConn) && $dbConn !== '' ? $dbConn : null)
                ->table($table)
                ->select('queue')
                ->whereNotNull('queue')
                ->distinct()
                ->pluck('queue');

            $found = [];
            foreach ($rows as $row) {
                $q = trim((string) $row);
                if ($q !== '' && ! str_contains($q, ',')) {
                    $found[] = $q;
                }
            }

            return array_values(array_unique($found));
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, string>
     */
    public function discoverFailedTableQueues(): array
    {
        try {
            $dbConn = config('queue.failed.database');
            $table = (string) config('queue.failed.table', 'failed_jobs');

            return DB::connection(is_string($dbConn) && $dbConn !== '' ? $dbConn : null)
                ->table($table)
                ->select('queue')
                ->whereNotNull('queue')
                ->distinct()
                ->pluck('queue')
                ->map(static fn ($q): string => trim((string) $q))
                ->filter(static fn (string $q): bool => $q !== '' && ! str_contains($q, ','))
                ->values()
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    protected function migrateLegacyRedisCommaQueues(string $connName): int
    {
        try {
            $redisConnName = (string) config("queue.connections.{$connName}.connection", 'default');
            $redis = Redis::connection($redisConnName);
            $keys = $this->scanRedisQueueKeys($redis);

            $malformedQueues = [];
            foreach ($keys as $rawKey) {
                $name = $this->extractQueueNameFromRedisKey((string) $rawKey);
                if ($name !== '' && str_contains($name, ',')) {
                    $malformedQueues[$name] = true;
                }
            }

            if ($malformedQueues === []) {
                return 0;
            }

            $queueConn = Queue::connection($connName);
            $rescued = 0;

            foreach (array_keys($malformedQueues) as $malformedName) {
                $baseKey = 'queues:'.$malformedName;

                while (true) {
                    $payload = $redis->lpop($baseKey);
                    if (! is_string($payload) || $payload === '') {
                        break;
                    }

                    $targetQueue = $this->resolveTargetQueueForPayload($payload);
                    $queueConn->pushRaw($payload, $targetQueue);
                    $rescued++;
                }

                foreach ([':delayed', ':reserved'] as $suffix) {
                    $zKey = $baseKey.$suffix;
                    $items = $redis->zrange($zKey, 0, -1);
                    if (is_array($items) && $items !== []) {
                        foreach ($items as $payload) {
                            if (! is_string($payload) || $payload === '') {
                                continue;
                            }
                            $targetQueue = $this->resolveTargetQueueForPayload($payload);
                            $queueConn->pushRaw($payload, $targetQueue);
                            $rescued++;
                        }
                    }
                    $redis->del($zKey);
                }

                $redis->del($baseKey);
                $redis->del($baseKey.':notify');
            }

            return $rescued;
        } catch (Throwable) {
            return 0;
        }
    }

    protected function migrateLegacyDatabaseCommaQueues(string $connName): int
    {
        try {
            $dbConn = config("queue.connections.{$connName}.connection");
            $table = (string) config("queue.connections.{$connName}.table", 'jobs');
            $db = DB::connection(is_string($dbConn) && $dbConn !== '' ? $dbConn : null);

            $rows = $db->table($table)
                ->where('queue', 'like', '%,%')
                ->get(['id', 'payload']);

            $rescued = 0;
            foreach ($rows as $row) {
                $targetQueue = $this->resolveTargetQueueForPayload((string) ($row->payload ?? ''));
                $db->table($table)->where('id', $row->id)->update(['queue' => $targetQueue]);
                $rescued++;
            }

            return $rescued;
        } catch (Throwable) {
            return 0;
        }
    }

    protected function extractQueueNameFromRedisKey(string $rawKey): string
    {
        if (! str_contains($rawKey, 'queues:')) {
            return '';
        }

        $afterQueues = Str::after($rawKey, 'queues:');
        $withoutSuffix = (string) preg_replace('/:(delayed|reserved|notify)$/', '', $afterQueues);

        return trim($withoutSuffix, "{} \t\n\r\0\x0B");
    }

    protected function resolveTargetQueueForPayload(string $payload): string
    {
        $decoded = json_decode($payload, true);
        $displayName = is_array($decoded) ? (string) ($decoded['displayName'] ?? '') : '';

        if ($displayName === '' && is_array($decoded)) {
            $displayName = (string) ($decoded['data']['commandName'] ?? '');
        }

        if (str_contains($displayName, 'Export')) {
            return 'exports';
        }

        if (str_contains($displayName, 'Import')) {
            return 'imports';
        }

        if (str_contains($displayName, 'Tracked\\')) {
            return 'bulk';
        }

        if (str_contains($displayName, 'Backup')) {
            return 'backups';
        }

        if (str_contains($displayName, 'Audit')) {
            return (string) config('platform.audit.queue', 'audit');
        }

        if (str_contains($displayName, 'Notification') || str_contains($displayName, 'WhatsApp') || str_contains($displayName, 'Campaign')) {
            return (string) config('platform.notifications.queue', 'notifications');
        }

        return 'default';
    }

    /**
     * @param  array<int, string>  $queues
     */
    protected function appendCleanQueueNames(array &$queues, mixed $raw): void
    {
        if (! is_string($raw)) {
            return;
        }

        foreach (explode(',', $raw) as $segment) {
            $clean = trim($segment);
            if ($clean !== '') {
                $queues[] = $clean;
            }
        }
    }

    /**
     * @param  array<int, string>  $queues
     * @return array<int, string>
     */
    protected function normalizeQueueOrder(array $queues): array
    {
        $unique = array_values(array_unique(array_filter(
            array_map('trim', $queues),
            static fn (string $q): bool => $q !== '' && ! str_contains($q, ',')
        )));

        $withoutDefault = array_values(array_filter(
            $unique,
            static fn (string $q): bool => $q !== 'default'
        ));

        $withoutDefault[] = 'default';

        return $withoutDefault;
    }
}
