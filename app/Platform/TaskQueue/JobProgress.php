<?php

declare(strict_types=1);

namespace App\Platform\TaskQueue;

use App\Models\Notification;
use App\Models\User;
use App\Platform\Security\UrlSafetyValidator;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\ModelIdentifier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Atomic, Lock-Protected Scheduler Task V.1.0 Progress Registry (FR-SYS-004).
 *
 * - Protects state transitions with Cache::lock() (with graceful fallback on non-locking drivers)
 * - Supports cooperative cancellation flags
 * - Registers private output files securely without exposing server paths to client snapshots
 */
class JobProgress
{
    private const MAX_USER_TASKS = 20;

    private const MAX_ACTIVE_INDEX = 100;

    private const MAX_RETRY_SPEC_BYTES = 524288;

    private static function key(string $token): string
    {
        return "job-progress:{$token}";
    }

    private static function lockKey(string $token): string
    {
        return "job-progress:lock:{$token}";
    }

    private static function userIndexKey(int $userId): string
    {
        return "job-progress:user:{$userId}";
    }

    private static function cancelKey(string $token): string
    {
        return "job-progress:cancel:{$token}";
    }

    private static function retrySpecKey(string $token): string
    {
        return "job-progress:retry-spec:{$token}";
    }

    private static function activeIndexKey(): string
    {
        return 'job-progress:active-tokens';
    }

    private static function ttlRunning(): int
    {
        return 120 * 60; // 2 hours
    }

    private static function ttlFinished(): int
    {
        return 60 * 60; // 1 hour
    }

    private static function ttlUserIndex(): int
    {
        return 120 * 60; // 2 hours
    }

    /**
     * Execute a progress update inside an atomic cache lock for the given token.
     */
    private static function withLock(string $token, callable $callback): mixed
    {
        if ($token === '') {
            return $callback();
        }

        try {
            $lock = Cache::lock(self::lockKey($token), 5);

            return $lock->block(3, $callback);
        } catch (Throwable) {
            // Graceful fallback for cache drivers/environments without atomic lock support
            return $callback();
        }
    }

    /**
     * Initialize or refresh task progress metadata and user/active indexes.
     *
     * @param  array<string, mixed>  $meta
     */
    public static function init(string $token, int $total, array $meta = []): void
    {
        if ($token === '') {
            return;
        }

        $userId = self::withLock($token, static function () use ($token, $total, $meta): int {
            $forceReinit = (bool) ($meta['force_reinit'] ?? false);
            if (! $forceReinit && self::isCancelled($token)) {
                return 0;
            }

            $safeTotal = max(1, (int) $total);
            $existing = Cache::get(self::key($token));
            $existing = is_array($existing) ? $existing : [];

            $resolvedUserId = (int) ($meta['user_id'] ?? $existing['user_id'] ?? 0);
            $sourceUrl = $meta['source_url'] ?? $existing['source_url'] ?? null;
            $notifyOnComplete = array_key_exists('notify_on_complete', $meta)
                ? (bool) $meta['notify_on_complete']
                : (bool) ($existing['notify_on_complete'] ?? true);

            $title = (string) ($meta['title'] ?? $existing['title'] ?? 'Memproses Tugas');
            $message = (string) ($meta['message'] ?? $existing['message'] ?? 'Menyiapkan proses...');
            $displayMessage = (string) ($meta['display_message'] ?? (str_starts_with($message, 'DOWNLOAD:') ? 'Menyiapkan proses...' : $message));
            $nowStr = now()->toDateTimeString();

            $defaultMaxRetries = max(0, (int) config('queue.auto_retry_max', 2));
            $attempt = max(1, (int) ($meta['attempt'] ?? $existing['attempt'] ?? 1));
            $maxRetries = max(0, (int) ($meta['max_retries'] ?? $existing['max_retries'] ?? $defaultMaxRetries));
            $autoRetryCount = max(0, (int) ($meta['auto_retry_count'] ?? $existing['auto_retry_count'] ?? 0));

            $payload = array_merge($existing, $meta, [
                'token' => $token,
                'user_id' => $resolvedUserId > 0 ? $resolvedUserId : null,
                'source_url' => is_string($sourceUrl) && $sourceUrl !== '' ? $sourceUrl : null,
                'notify_on_complete' => $notifyOnComplete,
                'status' => 'running',
                'total' => $safeTotal,
                'done' => 0,
                'percent' => 0,
                'title' => $title,
                'message' => $message,
                'display_message' => $displayMessage,
                'has_download' => false,
                'download_path' => null,
                'download_disk' => $meta['download_disk'] ?? ($existing['download_disk'] ?? null),
                'download_url' => null,
                'error' => null,
                'last_error' => $meta['last_error'] ?? ($existing['last_error'] ?? null),
                'notified_at' => $existing['notified_at'] ?? null,
                'queued_at' => $existing['queued_at'] ?? ($meta['queued_at'] ?? $nowStr),
                'started_at' => $meta['started_at'] ?? ($existing['started_at'] ?? $nowStr),
                'heartbeat_at' => $meta['heartbeat_at'] ?? $nowStr,
                'finished_at' => null,
                'cancelled_at' => null,
                'updated_at' => $nowStr,
                'attempt' => $attempt,
                'max_retries' => $maxRetries,
                'auto_retry_count' => $autoRetryCount,
                'can_retry' => (bool) ($meta['can_retry'] ?? $existing['can_retry'] ?? self::hasRetrySpec($token)),
                'queue' => $meta['queue'] ?? ($existing['queue'] ?? null),
                'job_class' => $meta['job_class'] ?? ($existing['job_class'] ?? null),
                'job_uuid' => $meta['job_uuid'] ?? ($existing['job_uuid'] ?? null),
                'worker_pid' => $meta['worker_pid'] ?? ($existing['worker_pid'] ?? null),
                'worker_host' => $meta['worker_host'] ?? ($existing['worker_host'] ?? null),
                'started_on_worker_at' => $meta['started_on_worker_at'] ?? ($existing['started_on_worker_at'] ?? null),
                'timeout_seconds' => $meta['timeout_seconds'] ?? ($existing['timeout_seconds'] ?? null),
                'temp_storage_paths' => $meta['temp_storage_paths'] ?? ($existing['temp_storage_paths'] ?? []),
                'is_stalled' => false,
                'stall_reason' => null,
            ]);

            unset($payload['force_reinit']);

            Cache::put(self::key($token), $payload, self::ttlRunning());

            return $resolvedUserId;
        });

        self::registerActiveToken($token);
        if ($userId > 0) {
            self::registerForUser($userId, $token);
        }
    }

    public static function advance(string $token, int $step = 1, ?string $message = null): void
    {
        if ($token === '' || self::isCancelled($token)) {
            return;
        }

        self::withLock($token, static function () use ($token, $step, $message): void {
            if (self::isCancelled($token)) {
                return;
            }

            $data = Cache::get(self::key($token));
            if (! is_array($data) || ! in_array($data['status'] ?? null, ['running', 'retrying'], true)) {
                return;
            }

            $nowStr = now()->toDateTimeString();
            $total = max(1, (int) ($data['total'] ?? 1));
            $done = min($total, (int) ($data['done'] ?? 0) + max(0, $step));
            $percent = (int) floor(($done / $total) * 100);

            $data['status'] = 'running';
            $data['done'] = $done;
            $data['percent'] = $percent;
            if ($message !== null) {
                $data['message'] = $message;
                if (! str_starts_with($message, 'DOWNLOAD:')) {
                    $data['display_message'] = $message;
                }
            }
            $data['heartbeat_at'] = $nowStr;
            $data['is_stalled'] = false;
            $data['stall_reason'] = null;
            $data['updated_at'] = $nowStr;

            Cache::put(self::key($token), $data, self::ttlRunning());
        });
    }

    public static function set(string $token, int $done, ?int $total = null, ?string $message = null): void
    {
        if ($token === '' || self::isCancelled($token)) {
            return;
        }

        self::withLock($token, static function () use ($token, $done, $total, $message): void {
            if (self::isCancelled($token)) {
                return;
            }

            $data = Cache::get(self::key($token));
            if (! is_array($data) || ! in_array($data['status'] ?? null, ['running', 'retrying'], true)) {
                return;
            }

            $nowStr = now()->toDateTimeString();
            $resolvedTotal = max(1, $total ?? (int) ($data['total'] ?? 1));
            $resolvedDone = min($resolvedTotal, max(0, $done));
            $percent = (int) floor(($resolvedDone / $resolvedTotal) * 100);

            $data['status'] = 'running';
            $data['total'] = $resolvedTotal;
            $data['done'] = $resolvedDone;
            $data['percent'] = $percent;
            if ($message !== null) {
                $data['message'] = $message;
                if (! str_starts_with($message, 'DOWNLOAD:')) {
                    $data['display_message'] = $message;
                }
            }
            $data['heartbeat_at'] = $nowStr;
            $data['is_stalled'] = false;
            $data['stall_reason'] = null;
            $data['updated_at'] = $nowStr;

            Cache::put(self::key($token), $data, self::ttlRunning());
        });
    }

    public static function message(string $token, string $message): void
    {
        if ($token === '' || self::isCancelled($token)) {
            return;
        }

        self::withLock($token, static function () use ($token, $message): void {
            if (self::isCancelled($token)) {
                return;
            }

            $data = Cache::get(self::key($token));
            if (! is_array($data) || ($data['status'] ?? null) === 'cancelled') {
                return;
            }

            $nowStr = now()->toDateTimeString();
            $data['message'] = $message;
            if (! str_starts_with($message, 'DOWNLOAD:')) {
                $data['display_message'] = $message;
            }
            if (in_array($data['status'] ?? null, ['running', 'retrying'], true)) {
                $data['heartbeat_at'] = $nowStr;
                $data['is_stalled'] = false;
                $data['stall_reason'] = null;
            }
            $data['updated_at'] = $nowStr;

            $ttl = in_array($data['status'] ?? 'running', ['running', 'retrying'], true)
                ? self::ttlRunning()
                : self::ttlFinished();
            Cache::put(self::key($token), $data, $ttl);
        });
    }

    /**
     * Register a private output file path for authenticated download via SchedulerTaskDownloadController.
     */
    public static function registerOutputFile(string $token, string $path, ?string $disk = null): void
    {
        if ($token === '' || trim($path) === '') {
            return;
        }

        self::withLock($token, static function () use ($token, $path, $disk): void {
            $data = Cache::get(self::key($token));
            if (! is_array($data)) {
                return;
            }

            $data['has_download'] = true;
            $data['download_path'] = trim($path);
            $data['download_disk'] = $disk ?: ($data['download_disk'] ?? config('platform.storage.private_disk', 'local'));
            $data['download_url'] = self::resolveDownloadUrl($token);
            $data['updated_at'] = now()->toDateTimeString();

            $ttl = in_array($data['status'] ?? 'running', ['running', 'retrying'], true)
                ? self::ttlRunning()
                : self::ttlFinished();
            Cache::put(self::key($token), $data, $ttl);
        });
    }

    public static function registerTempStoragePath(string $token, string $path): void
    {
        if ($token === '' || trim($path) === '') {
            return;
        }

        self::withLock($token, static function () use ($token, $path): void {
            $data = Cache::get(self::key($token));
            if (! is_array($data)) {
                return;
            }

            $paths = is_array($data['temp_storage_paths'] ?? null) ? $data['temp_storage_paths'] : [];
            $cleanPath = trim($path);
            if (! in_array($cleanPath, $paths, true)) {
                $paths[] = $cleanPath;
            }

            $data['temp_storage_paths'] = $paths;
            $data['updated_at'] = now()->toDateTimeString();

            Cache::put(self::key($token), $data, self::ttlRunning());
        });
    }

    public static function finish(string $token, ?string $message = null): void
    {
        if ($token === '') {
            return;
        }

        [$finalData, $shouldNotify] = self::withLock($token, static function () use ($token, $message): array {
            $data = Cache::get(self::key($token));
            $data = is_array($data) ? $data : [];

            if (self::isCancelled($token) || ($data['status'] ?? null) === 'cancelled') {
                return [$data, false];
            }

            $total = max(1, (int) ($data['total'] ?? 1));
            $nowStr = now()->toDateTimeString();

            $data['token'] = $token;
            $data['status'] = 'done';
            $data['done'] = $total;
            $data['percent'] = 100;
            $data['worker_pid'] = null;
            $data['is_stalled'] = false;
            $data['stall_reason'] = null;
            $data['finished_at'] = $data['finished_at'] ?? $nowStr;
            $data['updated_at'] = $nowStr;

            if ($message !== null) {
                $data['message'] = $message;

                if (str_starts_with($message, 'DOWNLOAD:')) {
                    $filePath = trim(substr($message, strlen('DOWNLOAD:')));
                    $data['has_download'] = true;
                    $data['download_path'] = $filePath;
                    $data['download_disk'] = $data['download_disk'] ?? config('platform.storage.private_disk', 'local');
                    $data['display_message'] = 'File hasil ekspor berhasil dibuat dan siap diunduh.';
                    $data['download_url'] = self::resolveDownloadUrl($token);
                } else {
                    if (empty($data['has_download'])) {
                        $data['has_download'] = false;
                        $data['download_path'] = null;
                        $data['download_url'] = null;
                    }
                    $data['display_message'] = $message;
                }
            } elseif (empty($data['display_message'])) {
                $data['display_message'] = ! empty($data['has_download'])
                    ? 'File hasil ekspor berhasil dibuat dan siap diunduh.'
                    : (string) ($data['message'] ?? 'Proses selesai.');
            }

            $userId = (int) ($data['user_id'] ?? 0);
            $notify = empty($data['notified_at'])
                && $userId > 0
                && (bool) ($data['notify_on_complete'] ?? true);

            if ($notify) {
                $data['notified_at'] = $nowStr;
            }

            Cache::put(self::key($token), $data, self::ttlFinished());

            return [$data, $notify];
        });

        self::unregisterActiveToken($token);

        $userId = (int) ($finalData['user_id'] ?? 0);
        if ($userId > 0) {
            self::registerForUser($userId, $token);
        }

        if ($shouldNotify) {
            self::notifyTaskOutcome($finalData);
        }
    }

    public static function fail(string $token, string $errorMessage): void
    {
        if ($token === '') {
            return;
        }

        [$finalData, $shouldNotify] = self::withLock($token, static function () use ($token, $errorMessage): array {
            $data = Cache::get(self::key($token));
            $data = is_array($data) ? $data : [];

            if (self::isCancelled($token) || ($data['status'] ?? null) === 'cancelled') {
                return [$data, false];
            }

            $nowStr = now()->toDateTimeString();

            $data['token'] = $token;
            $data['status'] = 'failed';
            $data['error'] = $errorMessage;
            $data['last_error'] = $errorMessage;
            $data['display_message'] = $errorMessage;
            $data['worker_pid'] = null;
            $data['is_stalled'] = false;
            $data['stall_reason'] = null;
            $data['can_retry'] = (bool) ($data['can_retry'] ?? self::hasRetrySpec($token));
            $data['finished_at'] = $data['finished_at'] ?? $nowStr;
            $data['updated_at'] = $nowStr;

            $userId = (int) ($data['user_id'] ?? 0);
            $notify = empty($data['notified_at'])
                && $userId > 0
                && (bool) ($data['notify_on_complete'] ?? true);

            if ($notify) {
                $data['notified_at'] = $nowStr;
            }

            Cache::put(self::key($token), $data, self::ttlFinished());

            return [$data, $notify];
        });

        self::unregisterActiveToken($token);

        $userId = (int) ($finalData['user_id'] ?? 0);
        if ($userId > 0) {
            self::registerForUser($userId, $token);
        }

        if ($shouldNotify) {
            self::notifyTaskOutcome($finalData);
        }
    }

    public static function isCancelled(string $token): bool
    {
        if ($token === '') {
            return false;
        }

        if (Cache::get(self::cancelKey($token))) {
            return true;
        }

        $data = Cache::get(self::key($token));

        return is_array($data) && ($data['status'] ?? null) === 'cancelled';
    }

    public static function ensureCancelled(string $token, ?string $reason = null): void
    {
        if ($token === '') {
            return;
        }

        $data = Cache::get(self::key($token));
        if (is_array($data) && ($data['status'] ?? null) === 'cancelled') {
            self::unregisterActiveToken($token);

            return;
        }

        self::markCancelled($token, $reason ?? 'Tugas dibatalkan oleh pengguna.');
    }

    public static function markWorkerStarted(
        string $token,
        int $pid,
        ?string $jobUuid = null,
        ?string $queue = null,
        ?string $jobClass = null,
        ?int $timeoutSeconds = null
    ): void {
        if ($token === '' || self::isCancelled($token)) {
            return;
        }

        $updated = self::withLock($token, static function () use ($token, $pid, $jobUuid, $queue, $jobClass, $timeoutSeconds): bool {
            if (self::isCancelled($token)) {
                return false;
            }

            $data = Cache::get(self::key($token));
            if (! is_array($data)) {
                return false;
            }

            $nowStr = now()->toDateTimeString();

            if (($data['status'] ?? null) === 'retrying') {
                $data['status'] = 'running';
            }

            $data['worker_pid'] = $pid > 0 ? $pid : null;
            $data['worker_host'] = gethostname() ?: null;
            $data['started_on_worker_at'] = $nowStr;
            $data['heartbeat_at'] = $nowStr;
            $data['updated_at'] = $nowStr;
            $data['is_stalled'] = false;
            $data['stall_reason'] = null;

            if ($jobUuid !== null && $jobUuid !== '') {
                $data['job_uuid'] = $jobUuid;
            }
            if ($queue !== null && $queue !== '') {
                $data['queue'] = $queue;
            }
            if ($jobClass !== null && $jobClass !== '') {
                $data['job_class'] = $jobClass;
            }
            if ($timeoutSeconds !== null && $timeoutSeconds > 0) {
                $data['timeout_seconds'] = $timeoutSeconds;
            }

            Cache::put(self::key($token), $data, self::ttlRunning());

            return true;
        });

        if ($updated) {
            self::registerActiveToken($token);
        }
    }

    public static function clearWorkerProcess(string $token, ?int $expectedPid = null): void
    {
        if ($token === '') {
            return;
        }

        self::withLock($token, static function () use ($token, $expectedPid): void {
            $data = Cache::get(self::key($token));
            if (! is_array($data)) {
                return;
            }

            $currentPid = $data['worker_pid'] ?? null;
            if ($expectedPid !== null && $expectedPid > 0 && $currentPid !== null && (int) $currentPid !== $expectedPid) {
                return;
            }

            $data['worker_pid'] = null;
            $ttl = in_array($data['status'] ?? 'running', ['running', 'retrying'], true)
                ? self::ttlRunning()
                : self::ttlFinished();

            Cache::put(self::key($token), $data, $ttl);
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function markRetrying(
        string $token,
        int $nextAttempt,
        int $autoRetryCount,
        string $reason,
        bool $isManual = false
    ): ?array {
        if ($token === '') {
            return null;
        }

        $data = self::withLock($token, static function () use ($token, $nextAttempt, $autoRetryCount, $reason, $isManual): ?array {
            $data = Cache::get(self::key($token));
            if (! is_array($data)) {
                return null;
            }

            Cache::forget(self::cancelKey($token));

            $nowStr = now()->toDateTimeString();
            $maxRetries = max(0, (int) ($data['max_retries'] ?? config('queue.auto_retry_max', 2)));
            $totalAttempts = max($nextAttempt, $maxRetries + 1);
            $prefixMsg = $isManual
                ? "Menjalankan ulang tugas (Percobaan #{$nextAttempt})..."
                : "Timeout terdeteksi — mencoba ulang otomatis (Percobaan {$nextAttempt}/{$totalAttempts})...";

            $data['status'] = 'retrying';
            $data['done'] = 0;
            $data['percent'] = 0;
            $data['error'] = null;
            $data['last_error'] = $reason;
            $data['message'] = $prefixMsg;
            $data['display_message'] = $prefixMsg;
            $data['has_download'] = false;
            $data['download_path'] = null;
            $data['download_url'] = null;
            $data['attempt'] = max(1, $nextAttempt);
            $data['auto_retry_count'] = max(0, $autoRetryCount);
            $data['can_retry'] = self::hasRetrySpec($token);
            $data['worker_pid'] = null;
            $data['worker_host'] = null;
            $data['started_on_worker_at'] = null;
            $data['started_at'] = $nowStr;
            $data['heartbeat_at'] = $nowStr;
            $data['finished_at'] = null;
            $data['cancelled_at'] = null;
            $data['notified_at'] = null;
            $data['is_stalled'] = false;
            $data['stall_reason'] = null;
            $data['updated_at'] = $nowStr;

            Cache::put(self::key($token), $data, self::ttlRunning());

            return $data;
        });

        if (! is_array($data)) {
            return null;
        }

        self::registerActiveToken($token);

        $userId = (int) ($data['user_id'] ?? 0);
        if ($userId > 0) {
            self::registerForUser($userId, $token);
        }

        return $data;
    }

    public static function requestCancel(string $token, ?string $reason = null): ?array
    {
        return self::markCancelled($token, $reason);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function markCancelled(string $token, ?string $reason = null): ?array
    {
        if ($token === '') {
            return null;
        }

        $data = self::withLock($token, static function () use ($token, $reason): array {
            $nowStr = now()->toDateTimeString();
            Cache::put(self::cancelKey($token), $nowStr, self::ttlRunning());

            $data = Cache::get(self::key($token));
            $data = is_array($data) ? $data : ['token' => $token];

            $msg = trim((string) ($reason ?? '')) ?: 'Tugas dibatalkan oleh pengguna.';
            $data['token'] = $token;
            $data['status'] = 'cancelled';
            $data['error'] = null;
            $data['last_error'] = $msg;
            $data['message'] = $msg;
            $data['display_message'] = $msg;
            $data['worker_pid'] = null;
            $data['is_stalled'] = false;
            $data['stall_reason'] = null;
            $data['can_retry'] = (bool) ($data['can_retry'] ?? self::hasRetrySpec($token));
            $data['cancelled_at'] = $data['cancelled_at'] ?? $nowStr;
            $data['finished_at'] = $data['finished_at'] ?? $nowStr;
            $data['updated_at'] = $nowStr;

            Cache::put(self::key($token), $data, self::ttlFinished());

            return $data;
        });

        self::unregisterActiveToken($token);

        $userId = (int) ($data['user_id'] ?? 0);
        if ($userId > 0) {
            self::registerForUser($userId, $token);
        }

        return $data;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function markStalled(string $token, string $reason): ?array
    {
        if ($token === '') {
            return null;
        }

        return self::withLock($token, static function () use ($token, $reason): ?array {
            $data = Cache::get(self::key($token));
            if (! is_array($data) || ! in_array($data['status'] ?? null, ['running', 'retrying'], true)) {
                return is_array($data) ? $data : null;
            }

            $data['is_stalled'] = true;
            $data['stall_reason'] = $reason;
            $data['can_retry'] = (bool) ($data['can_retry'] ?? self::hasRetrySpec($token));
            $data['updated_at'] = now()->toDateTimeString();

            Cache::put(self::key($token), $data, self::ttlRunning());

            return $data;
        });
    }

    public static function saveRetrySpec(
        string $token,
        TrackedJob $job,
        ?string $queue = null,
        ?int $maxRetries = null
    ): bool {
        return self::registerRetrySpec($token, $job, $queue, $maxRetries);
    }

    public static function registerRetrySpec(
        string $token,
        TrackedJob $job,
        ?string $queue = null,
        ?int $maxRetries = null
    ): bool {
        if ($token === '') {
            return false;
        }

        try {
            $clone = clone $job;
            if (property_exists($clone, 'job')) {
                $clone->job = null;
            }
            $serialized = serialize($clone);
            if (strlen($serialized) > self::MAX_RETRY_SPEC_BYTES) {
                return false;
            }

            $resolvedQueue = $queue
                ?: ((property_exists($job, 'queue') && is_string($job->queue) && $job->queue !== '') ? $job->queue : 'default');

            $spec = [
                'job_class' => $job::class,
                'queue' => $resolvedQueue,
                'payload_encrypted' => Crypt::encryptString($serialized),
                'stored_at' => now()->toDateTimeString(),
            ];

            Cache::put(self::retrySpecKey($token), $spec, self::ttlRunning());

            self::withLock($token, static function () use ($token, $job, $resolvedQueue, $maxRetries): void {
                $data = Cache::get(self::key($token));
                if (is_array($data)) {
                    $data['can_retry'] = true;
                    $data['job_class'] = $job::class;
                    $data['queue'] = $resolvedQueue;
                    if ($maxRetries !== null) {
                        $data['max_retries'] = max(0, $maxRetries);
                    } elseif (property_exists($job, 'autoRetryMax') && is_int($job->autoRetryMax)) {
                        $data['max_retries'] = max(0, $job->autoRetryMax);
                    }
                    $ttl = in_array($data['status'] ?? 'running', ['running', 'retrying'], true)
                        ? self::ttlRunning()
                        : self::ttlFinished();
                    Cache::put(self::key($token), $data, $ttl);
                }
            });

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public static function hasRetrySpec(string $token): bool
    {
        return $token !== '' && is_array(Cache::get(self::retrySpecKey($token)));
    }

    /**
     * @return array{job: TrackedJob, queue: string, job_class: string}|null
     */
    public static function getRetrySpec(string $token): ?array
    {
        if ($token === '') {
            return null;
        }

        $spec = Cache::get(self::retrySpecKey($token));
        if (! is_array($spec) || empty($spec['payload_encrypted'])) {
            return null;
        }

        try {
            $declaredClass = isset($spec['job_class']) && is_string($spec['job_class']) ? $spec['job_class'] : null;
            if ($declaredClass === null || ! class_exists($declaredClass) || ! is_subclass_of($declaredClass, TrackedJob::class)) {
                return null;
            }

            $allowedClasses = [
                $declaredClass,
                ModelIdentifier::class,
                \Illuminate\Support\Carbon::class,
                Carbon::class,
                CarbonImmutable::class,
                \DateTime::class,
                \DateTimeImmutable::class,
                \DateTimeZone::class,
                Collection::class,
                \Illuminate\Database\Eloquent\Collection::class,
            ];

            $serialized = Crypt::decryptString((string) $spec['payload_encrypted']);
            $job = unserialize($serialized, ['allowed_classes' => $allowedClasses]);

            if (! $job instanceof TrackedJob || $job::class !== $declaredClass) {
                return null;
            }

            return [
                'job' => $job,
                'queue' => (string) ($spec['queue'] ?? ($job->queue ?? 'default')),
                'job_class' => $declaredClass,
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function get(string $token): ?array
    {
        if ($token === '') {
            return null;
        }

        $data = Cache::get(self::key($token));

        return is_array($data) ? $data : null;
    }

    public static function forget(string $token): void
    {
        $existing = self::get($token);
        if (is_array($existing) && ! empty($existing['user_id'])) {
            self::unregisterForUser((int) $existing['user_id'], $token);
        }

        self::unregisterActiveToken($token);
        Cache::forget(self::key($token));
        Cache::forget(self::cancelKey($token));
        Cache::forget(self::retrySpecKey($token));
    }

    public static function registerActiveToken(string $token): void
    {
        if ($token === '') {
            return;
        }

        self::withLock('__active_index__', static function () use ($token): void {
            $tokens = Cache::get(self::activeIndexKey());
            $tokens = is_array($tokens) ? $tokens : [];
            $tokens = array_values(array_filter($tokens, static fn ($t): bool => is_string($t) && $t !== '' && $t !== $token));
            array_unshift($tokens, $token);
            $tokens = array_slice($tokens, 0, self::MAX_ACTIVE_INDEX);

            Cache::put(self::activeIndexKey(), $tokens, self::ttlRunning());
        });
    }

    public static function unregisterActiveToken(string $token): void
    {
        if ($token === '') {
            return;
        }

        self::withLock('__active_index__', static function () use ($token): void {
            $tokens = Cache::get(self::activeIndexKey());
            if (! is_array($tokens)) {
                return;
            }

            $filtered = array_values(array_filter($tokens, static fn ($t): bool => is_string($t) && $t !== '' && $t !== $token));
            if ($filtered === []) {
                Cache::forget(self::activeIndexKey());
            } else {
                Cache::put(self::activeIndexKey(), $filtered, self::ttlRunning());
            }
        });
    }

    /**
     * @return array<int, string>
     */
    public static function activeTokens(): array
    {
        $tokens = Cache::get(self::activeIndexKey());

        return is_array($tokens)
            ? array_values(array_filter($tokens, static fn ($t): bool => is_string($t) && $t !== ''))
            : [];
    }

    public static function registerForUser(int $userId, string $token): void
    {
        if ($userId <= 0 || $token === '') {
            return;
        }

        self::withLock("__user_index_{$userId}__", static function () use ($userId, $token): void {
            $tokens = Cache::get(self::userIndexKey($userId));
            $tokens = is_array($tokens) ? $tokens : [];
            $tokens = array_values(array_filter($tokens, static fn ($t): bool => is_string($t) && $t !== '' && $t !== $token));
            array_unshift($tokens, $token);
            $tokens = array_slice($tokens, 0, self::MAX_USER_TASKS);

            Cache::put(self::userIndexKey($userId), $tokens, self::ttlUserIndex());
        });
    }

    public static function unregisterForUser(int $userId, string $token): void
    {
        if ($userId <= 0 || $token === '') {
            return;
        }

        self::withLock("__user_index_{$userId}__", static function () use ($userId, $token): void {
            $tokens = Cache::get(self::userIndexKey($userId));
            if (! is_array($tokens)) {
                return;
            }

            $filtered = array_values(array_filter($tokens, static fn ($t): bool => is_string($t) && $t !== '' && $t !== $token));

            if ($filtered === []) {
                Cache::forget(self::userIndexKey($userId));
            } else {
                Cache::put(self::userIndexKey($userId), $filtered, self::ttlUserIndex());
            }
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forUser(int $userId, bool $includeFinished = true): array
    {
        if ($userId <= 0) {
            return [];
        }

        $tokens = Cache::get(self::userIndexKey($userId));
        if (! is_array($tokens) || $tokens === []) {
            return [];
        }

        $validTokens = [];
        $tasks = [];
        $recoveryService = app(SchedulerTaskRecoveryService::class);

        foreach ($tokens as $token) {
            if (! is_string($token) || $token === '') {
                continue;
            }

            $data = self::get($token);
            if (! is_array($data)) {
                continue;
            }

            if ((int) ($data['user_id'] ?? 0) !== $userId) {
                continue;
            }

            if (in_array($data['status'] ?? null, ['running', 'retrying'], true)) {
                $data = $recoveryService->reconcileTaskHealth($data);
            }

            $validTokens[] = $token;

            $status = (string) ($data['status'] ?? 'running');
            if (! $includeFinished && ! in_array($status, ['running', 'retrying'], true)) {
                continue;
            }

            $tasks[] = $data;
        }

        if (count($validTokens) !== count($tokens)) {
            self::withLock("__user_index_{$userId}__", static function () use ($userId, $validTokens): void {
                if ($validTokens === []) {
                    Cache::forget(self::userIndexKey($userId));
                } else {
                    Cache::put(self::userIndexKey($userId), $validTokens, self::ttlUserIndex());
                }
            });
        }

        usort($tasks, static function (array $a, array $b): int {
            $aActive = in_array($a['status'] ?? 'running', ['running', 'retrying'], true) ? 0 : 1;
            $bActive = in_array($b['status'] ?? 'running', ['running', 'retrying'], true) ? 0 : 1;
            if ($aActive !== $bActive) {
                return $aActive <=> $bActive;
            }

            return strcmp((string) ($b['started_at'] ?? $b['updated_at'] ?? ''), (string) ($a['started_at'] ?? $a['updated_at'] ?? ''));
        });

        return $tasks;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forUserClient(int $userId, bool $includeFinished = true): array
    {
        return array_map(
            static fn (array $item): array => self::sanitizeForClient($item),
            self::forUser($userId, $includeFinished)
        );
    }

    /**
     * Strip internal filesystem paths and sensitive metadata before sending to Livewire/browser.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function sanitizeForClient(array $data): array
    {
        $rawMessage = (string) ($data['message'] ?? '');
        $hasDownload = (bool) ($data['has_download'] ?? str_starts_with($rawMessage, 'DOWNLOAD:'));
        $token = (string) ($data['token'] ?? '');
        $status = (string) ($data['status'] ?? 'running');
        $displayMessage = (string) ($data['display_message'] ?? '');

        if ($displayMessage === '' || str_starts_with($displayMessage, 'DOWNLOAD:')) {
            $displayMessage = $hasDownload
                ? 'File hasil ekspor berhasil dibuat dan siap diunduh.'
                : ($rawMessage !== '' && ! str_starts_with($rawMessage, 'DOWNLOAD:') ? $rawMessage : 'Memproses...');
        }

        $downloadUrl = $data['download_url'] ?? ($hasDownload && $token !== '' ? self::resolveDownloadUrl($token) : null);
        $isActive = in_array($status, ['running', 'retrying'], true);

        return [
            'token' => $token,
            'status' => $status,
            'percent' => (int) ($data['percent'] ?? 0),
            'done' => (int) ($data['done'] ?? 0),
            'total' => (int) ($data['total'] ?? 0),
            'title' => (string) ($data['title'] ?? 'Scheduler Task V.1.0'),
            'message' => $displayMessage,
            'display_message' => $displayMessage,
            'has_download' => $hasDownload,
            'download_url' => $hasDownload ? $downloadUrl : null,
            'source_url' => $data['source_url'] ?? null,
            'error' => $data['error'] ?? null,
            'last_error' => $data['last_error'] ?? null,
            'attempt' => max(1, (int) ($data['attempt'] ?? 1)),
            'max_retries' => max(0, (int) ($data['max_retries'] ?? config('queue.auto_retry_max', 2))),
            'auto_retry_count' => max(0, (int) ($data['auto_retry_count'] ?? 0)),
            'can_retry' => (bool) ($data['can_retry'] ?? self::hasRetrySpec($token)),
            'can_cancel' => $isActive,
            'is_stalled' => (bool) ($data['is_stalled'] ?? false),
            'stall_reason' => $data['stall_reason'] ?? null,
            'queue' => $data['queue'] ?? null,
            'heartbeat_at' => $data['heartbeat_at'] ?? null,
            'started_at' => $data['started_at'] ?? null,
            'finished_at' => $data['finished_at'] ?? null,
            'cancelled_at' => $data['cancelled_at'] ?? null,
            'updated_at' => $data['updated_at'] ?? null,
        ];
    }

    public static function dismissForUser(int $userId, string $token): bool
    {
        if ($userId <= 0 || $token === '') {
            return false;
        }

        $data = self::get($token);
        if (! is_array($data)) {
            self::unregisterForUser($userId, $token);

            return false;
        }

        if ((int) ($data['user_id'] ?? 0) !== $userId) {
            return false;
        }

        if (in_array($data['status'] ?? null, ['running', 'retrying'], true)) {
            return false;
        }

        self::cleanupTempStoragePaths($data['temp_storage_paths'] ?? []);
        self::forget($token);

        return true;
    }

    public static function cleanupTempStoragePaths(mixed $paths): void
    {
        if (! is_array($paths) || $paths === []) {
            return;
        }

        $allowedRoot = realpath(storage_path('app'));

        foreach ($paths as $path) {
            if (! is_string($path) || $path === '') {
                continue;
            }

            try {
                if (! str_starts_with($path, '/') && Storage::exists($path)) {
                    Storage::delete($path);
                } elseif ($allowedRoot !== false) {
                    $real = realpath($path);
                    if ($real !== false && str_starts_with($real, $allowedRoot.DIRECTORY_SEPARATOR) && File::exists($real)) {
                        File::delete($real);
                    }
                }
            } catch (Throwable) {
                // Non-blocking temp cleanup
            }
        }
    }

    public static function resolveDownloadUrl(string $token): ?string
    {
        if ($token === '') {
            return null;
        }

        try {
            return route('scheduler-tasks.download', ['token' => $token]);
        } catch (Throwable) {
            return '/scheduler-tasks/download/'.urlencode($token);
        }
    }

    /**
     * Send an in-app notification for completed/failed tasks without external domain dependencies.
     *
     * @param  array<string, mixed>  $progress
     */
    protected static function notifyTaskOutcome(array $progress): void
    {
        try {
            $userId = (int) ($progress['user_id'] ?? 0);
            $status = (string) ($progress['status'] ?? '');
            $token = (string) ($progress['token'] ?? '');

            if ($userId <= 0 || $token === '' || ! in_array($status, ['done', 'failed'], true)) {
                return;
            }

            if (! Schema::hasTable('notifications') || ! Schema::hasTable('users')) {
                return;
            }

            $user = User::find($userId);
            if (! $user) {
                return;
            }

            $rawTitle = trim((string) ($progress['title'] ?? 'Tugas Latar Belakang'));
            $cleanTitle = preg_replace('/^\s*Scheduler\s+Task\s+V\.1\.0\s*:\s*/iu', '', $rawTitle) ?? $rawTitle;
            $cleanTitle = trim($cleanTitle) !== '' ? trim($cleanTitle) : 'Tugas Latar Belakang';

            $isFailed = $status === 'failed';
            $hasDownload = (bool) ($progress['has_download'] ?? false);
            $notifTitle = ($isFailed ? 'Tugas Gagal: ' : 'Tugas Selesai: ').$cleanTitle;

            if ($isFailed) {
                $cleanBody = trim((string) ($progress['error'] ?? $progress['display_message'] ?? ''))
                    ?: 'Terjadi kesalahan saat memproses tugas di server.';
            } elseif ($hasDownload) {
                $cleanBody = 'File hasil ekspor berhasil dibuat di server dan siap diunduh.';
            } else {
                $cleanBody = trim((string) ($progress['display_message'] ?? ''))
                    ?: 'Proses latar belakang di server telah selesai dijalankan.';
            }

            $targetUrl = '/dashboard';
            if (! $isFailed && $hasDownload && ! empty($progress['download_url'])) {
                $candidate = (string) $progress['download_url'];
                if (UrlSafetyValidator::isInternalSafeUrl($candidate)) {
                    $targetUrl = $candidate;
                }
            } elseif (! empty($progress['source_url'])) {
                $candidate = (string) $progress['source_url'];
                if (UrlSafetyValidator::isInternalSafeUrl($candidate)) {
                    $targetUrl = $candidate;
                }
            }

            Notification::create([
                'user_id' => $user->id,
                'type' => 'user',
                'category' => 'scheduler_task',
                'title' => $notifTitle,
                'body' => $cleanBody,
                'action_url' => $targetUrl,
                'is_read' => false,
            ]);
        } catch (Throwable $e) {
            Log::debug('[JobProgress] Non-blocking notification error: '.$e->getMessage());
        }
    }
}
