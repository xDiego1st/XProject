<?php

declare(strict_types=1);

namespace App\Platform\TaskQueue;

use App\Models\ScheduledTaskLog;
use App\Models\User;
use App\Platform\TaskQueue\Events\SchedulerTaskInterrupted;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Heartbeat/PID Task Recovery Service (FR-SYS-004, NFR-REL-003, NFR-OBS-003).
 *
 * - Zero legacy domain coupling: emits generic SchedulerTaskInterrupted domain event.
 * - Triggers cooldown-protected SUPER-ADMIN anomaly alerts via AnomalyAlertService when workers crash/stall.
 */
class SchedulerTaskRecoveryService
{
    public function __construct(
        protected QueueRegistryService $queueRegistry,
        protected AnomalyAlertService $anomalyAlert
    ) {}

    /**
     * Convenience entrypoint used by ReconcileSchedulerTasksCommand.
     *
     * @return array{reconciled: int, migrated: int}
     */
    public function reconcile(?string $forcedReason = null): array
    {
        $migrated = $this->queueRegistry->migrateLegacyCommaJoinedQueues();
        $reconciled = $this->reconcileAllActiveTasks($forcedReason);

        return [
            'reconciled' => $reconciled,
            'migrated' => $migrated,
        ];
    }

    /**
     * Cooperatively cancel a user's task (or any task when actor has SUPER-ADMIN / system.queue.manage).
     *
     * @return array{ok: bool, message: string, task?: array<string, mixed>|null}
     */
    public function cancelForUser(int $userId, string $token, ?string $reason = null): array
    {
        if ($userId <= 0 || $token === '') {
            return ['ok' => false, 'code' => 422, 'message' => 'Parameter pembatalan tugas tidak valid.'];
        }

        $task = JobProgress::get($token);
        if (! is_array($task)) {
            JobProgress::unregisterForUser($userId, $token);

            return ['ok' => false, 'code' => 404, 'message' => 'Tugas tidak ditemukan atau sudah kedaluwarsa.'];
        }

        if (! $this->userCanControlTask($userId, $task)) {
            return ['ok' => false, 'code' => 403, 'message' => 'Anda tidak berwenang membatalkan tugas ini.'];
        }

        $status = (string) ($task['status'] ?? '');
        if ($status === 'done') {
            return ['ok' => false, 'code' => 409, 'message' => 'Tugas yang sudah selesai tidak dapat dibatalkan.'];
        }

        $cancelReason = trim((string) ($reason ?? '')) ?: 'Tugas dibatalkan oleh pengguna.';
        $cancelled = JobProgress::markCancelled($token, $cancelReason);

        $this->removeQueuedJobsByToken($token, is_string($task['queue'] ?? null) ? $task['queue'] : null);
        $this->emitInterrupted($token, 'cancelled', $cancelReason, $task);

        if (! JobProgress::hasRetrySpec($token)) {
            JobProgress::cleanupTempStoragePaths($task['temp_storage_paths'] ?? []);
        }

        $this->recordTaskAuditLog(
            $this->resolveCommandLabel($task, 'cancel'),
            'cancelled',
            $cancelReason
        );

        return [
            'ok' => true,
            'message' => 'Tugas berhasil dibatalkan.',
            'task' => is_array($cancelled) ? JobProgress::sanitizeForClient($cancelled) : null,
        ];
    }

    /**
     * Manually retry a failed, cancelled, or stalled task.
     *
     * @return array{ok: bool, message: string, task?: array<string, mixed>|null}
     */
    public function retryForUser(int $userId, string $token): array
    {
        if ($userId <= 0 || $token === '') {
            return ['ok' => false, 'code' => 422, 'message' => 'Parameter uji coba ulang tidak valid.'];
        }

        $task = JobProgress::get($token);
        if (! is_array($task)) {
            return ['ok' => false, 'code' => 404, 'message' => 'Tugas tidak ditemukan atau sudah kedaluwarsa.'];
        }

        if (! $this->userCanControlTask($userId, $task)) {
            return ['ok' => false, 'code' => 403, 'message' => 'Anda tidak berwenang menjalankan ulang tugas ini.'];
        }

        $status = (string) ($task['status'] ?? '');
        $canManualRetry = in_array($status, ['failed', 'cancelled'], true)
            || ($status === 'running' && ! empty($task['is_stalled']));

        if (! $canManualRetry) {
            return ['ok' => false, 'code' => 409, 'message' => 'Tugas sedang berjalan aktif dan belum memerlukan uji coba ulang.'];
        }

        return $this->dispatchRetry($token, automatic: false, reason: 'Dijalankan ulang secara manual oleh pengguna.');
    }

    /**
     * Idempotently handle worker timeout/crash: auto-retry if quota remains, else mark failed & emit events.
     */
    public function handleTimeout(string $token, ?string $reason = null, ?object $queueJob = null): void
    {
        if ($token === '' || JobProgress::isCancelled($token)) {
            return;
        }

        $this->withRecoveryLock($token, function () use ($token, $reason, $queueJob): void {
            if (JobProgress::isCancelled($token)) {
                return;
            }

            $task = JobProgress::get($token);
            if (! is_array($task) || ! in_array($task['status'] ?? null, ['running', 'retrying'], true)) {
                return;
            }

            if ($queueJob !== null && method_exists($queueJob, 'isDeleted') && method_exists($queueJob, 'delete')) {
                try {
                    if (! $queueJob->isDeleted()) {
                        $queueJob->delete();
                    }
                } catch (Throwable) {
                    // Ignore if already deleted from broker
                }
            }

            $this->removeQueuedJobsByToken($token, is_string($task['queue'] ?? null) ? $task['queue'] : null);

            $cleanReason = trim((string) ($reason ?? '')) ?: 'Batas waktu eksekusi antrean (timeout) terlampaui.';
            $autoRetryCount = max(0, (int) ($task['auto_retry_count'] ?? 0));
            $maxRetries = max(0, (int) ($task['max_retries'] ?? config('queue.auto_retry_max', 2)));
            $spec = JobProgress::getRetrySpec($token);

            $this->anomalyAlert->alertSuperAdmins(
                fingerprint: 'task_interrupted:'.class_basename((string) ($task['job_class'] ?? 'TrackedJob')),
                title: 'Worker Antrean Terhenti / Timeout',
                message: sprintf(
                    'Tugas "%s" (%s) mengalami interupsi: %s',
                    (string) ($task['title'] ?? 'TrackedJob'),
                    $token,
                    $cleanReason
                ),
                context: [
                    'token' => $token,
                    'job_class' => $task['job_class'] ?? null,
                    'queue' => $task['queue'] ?? null,
                    'worker_pid' => $task['worker_pid'] ?? null,
                    'auto_retry_count' => $autoRetryCount,
                    'max_retries' => $maxRetries,
                ]
            );

            if ($autoRetryCount < $maxRetries && $spec !== null) {
                $retryResult = $this->dispatchRetry($token, automatic: true, reason: $cleanReason);
                if ($retryResult['ok'] ?? false) {
                    $this->emitInterrupted($token, 'retrying', $cleanReason, $task);

                    return;
                }
            }

            $exhaustedNote = $maxRetries > 0
                ? " (Auto-retry {$autoRetryCount}/{$maxRetries} gagal; klik Coba Ulang untuk menjalankan manual)."
                : '';
            $finalMessage = $cleanReason.$exhaustedNote;

            $this->emitInterrupted($token, 'failed', $finalMessage, $task);

            if ($spec === null) {
                JobProgress::cleanupTempStoragePaths($task['temp_storage_paths'] ?? []);
            }

            JobProgress::fail($token, $finalMessage);
            $this->recordTaskAuditLog($this->resolveCommandLabel($task, 'timeout'), 'failed', $finalMessage);
        });
    }

    /**
     * Check task health: detect dead local worker PID, stale heartbeat, or queued backlog stall.
     *
     * @param  array<string, mixed>  $task
     * @return array<string, mixed>
     */
    public function reconcileTaskHealth(array $task, ?string $forcedReason = null): array
    {
        $token = (string) ($task['token'] ?? '');
        $status = (string) ($task['status'] ?? '');

        if ($token === '' || ! in_array($status, ['running', 'retrying'], true)) {
            return $task;
        }

        if (JobProgress::isCancelled($token)) {
            JobProgress::ensureCancelled($token);

            return JobProgress::get($token) ?? $task;
        }

        $idleSeconds = $this->secondsSinceLastHeartbeat($task);
        $workerPid = isset($task['worker_pid']) && is_numeric($task['worker_pid']) ? (int) $task['worker_pid'] : 0;
        $workerHost = (string) ($task['worker_host'] ?? '');
        $currentHost = (string) (gethostname() ?: '');
        $startedOnWorker = ! empty($task['started_on_worker_at']);

        // 1. Dead local worker PID detected
        if ($workerPid > 0 && $workerHost !== '' && $workerHost === $currentHost && $idleSeconds >= 15 && $this->isLocalProcessDead($workerPid)) {
            $this->handleTimeout(
                $token,
                $forcedReason ?: 'Worker antrean berhenti atau mengalami timeout sebelum tugas selesai.'
            );

            return JobProgress::get($token) ?? $task;
        }

        // 2. Worker claimed task but heartbeat went stale
        $staleWorkerThreshold = max(5, (int) config('queue.stale_heartbeat_seconds', 180));
        if ($startedOnWorker && $idleSeconds >= $staleWorkerThreshold) {
            $this->handleTimeout(
                $token,
                $forcedReason ?: "Tidak ada pembaruan progres dari worker selama lebih dari {$staleWorkerThreshold} detik (kemungkinan timeout)."
            );

            return JobProgress::get($token) ?? $task;
        }

        // 3. Task waiting in queue too long without a worker claiming it
        $queuedThreshold = max(5, (int) config('queue.queued_timeout_seconds', 180));
        if (! $startedOnWorker && $idleSeconds >= $queuedThreshold && empty($task['is_stalled'])) {
            $stallMsg = 'Tugas menunggu terlalu lama di antrean dan belum diambil worker. Pastikan queue worker aktif, atau klik Batalkan / Coba Ulang.';
            $updated = JobProgress::markStalled($token, $stallMsg);
            $this->emitInterrupted($token, 'stalled', $stallMsg, is_array($updated) ? $updated : $task);

            $this->anomalyAlert->alertSuperAdmins(
                fingerprint: 'queue_stalled:'.(string) ($task['queue'] ?? 'default'),
                title: 'Antrean Tugas Macet (Belum Diambil Worker)',
                message: sprintf(
                    'Tugas "%s" di queue [%s] menunggu > %d detik tanpa worker aktif.',
                    (string) ($task['title'] ?? 'TrackedJob'),
                    (string) ($task['queue'] ?? 'default'),
                    $queuedThreshold
                ),
                context: [
                    'token' => $token,
                    'queue' => $task['queue'] ?? 'default',
                    'idle_seconds' => $idleSeconds,
                ]
            );

            return is_array($updated) ? $updated : $task;
        }

        return $task;
    }

    public function reconcileAllActiveTasks(?string $forcedReason = null): int
    {
        $tokens = JobProgress::activeTokens();
        if ($tokens === []) {
            return 0;
        }

        $reconciled = 0;

        foreach ($tokens as $token) {
            $task = JobProgress::get($token);
            if (! is_array($task)) {
                JobProgress::unregisterActiveToken($token);

                continue;
            }

            if (! in_array($task['status'] ?? null, ['running', 'retrying'], true)) {
                JobProgress::unregisterActiveToken($token);

                continue;
            }

            $beforeStatus = (string) ($task['status'] ?? '');
            $beforeAttempt = (int) ($task['attempt'] ?? 1);
            $beforeStalled = (bool) ($task['is_stalled'] ?? false);

            $after = $this->reconcileTaskHealth($task, $forcedReason);
            if (
                ($after['status'] ?? '') !== $beforeStatus
                || (int) ($after['attempt'] ?? 1) !== $beforeAttempt
                || (bool) ($after['is_stalled'] ?? false) !== $beforeStalled
            ) {
                $reconciled++;
            }
        }

        return $reconciled;
    }

    /**
     * @return array{ok: bool, message: string, task?: array<string, mixed>|null}
     */
    public function dispatchRetry(string $token, bool $automatic, string $reason): array
    {
        $task = JobProgress::get($token);
        if (! is_array($task)) {
            return ['ok' => false, 'message' => 'Data progres tugas sudah kedaluwarsa.'];
        }

        $spec = JobProgress::getRetrySpec($token);
        if ($spec === null) {
            return [
                'ok' => false,
                'message' => 'Detail tugas untuk uji coba ulang tidak tersedia. Silakan picu ulang dari halaman sumber.',
            ];
        }

        /** @var TrackedJob $job */
        $job = $spec['job'];
        $targetQueue = $spec['queue'] ?: 'default';
        $nextAttempt = max(1, (int) ($task['attempt'] ?? 1)) + 1;
        $nextAutoCount = $automatic
            ? (max(0, (int) ($task['auto_retry_count'] ?? 0)) + 1)
            : 0;

        $this->removeQueuedJobsByToken($token, $targetQueue);

        $updated = JobProgress::markRetrying(
            token: $token,
            nextAttempt: $nextAttempt,
            autoRetryCount: $nextAutoCount,
            reason: $reason,
            isManual: ! $automatic
        );

        try {
            $pending = dispatch($job)->onQueue($targetQueue);
            if ($automatic && method_exists($pending, 'delay')) {
                $pending->delay(now()->addSeconds(5));
            }
        } catch (Throwable $e) {
            Log::error('[SchedulerTaskRecoveryService] Gagal men-dispatch retry tugas', [
                'token' => $token,
                'queue' => $targetQueue,
                'error' => $e->getMessage(),
            ]);

            JobProgress::fail($token, 'Gagal menjadwalkan uji coba ulang: '.$e->getMessage());

            return [
                'ok' => false,
                'message' => 'Gagal menjadwalkan ulang tugas: '.$e->getMessage(),
            ];
        }

        $modeLabel = $automatic ? 'Auto-Retry' : 'Manual Retry';
        $this->recordTaskAuditLog(
            $this->resolveCommandLabel($task, 'retry'),
            'retrying',
            "{$modeLabel} Percobaan #{$nextAttempt} (queue: {$targetQueue}): {$reason}"
        );

        return [
            'ok' => true,
            'message' => $automatic
                ? "Tugas dijadwalkan ulang otomatis (Percobaan #{$nextAttempt})."
                : "Tugas dijalankan ulang (Percobaan #{$nextAttempt}).",
            'task' => is_array($updated) ? JobProgress::sanitizeForClient($updated) : null,
        ];
    }

    public function removeQueuedJobsByToken(string $token, ?string $preferredQueue = null): int
    {
        if ($token === '') {
            return 0;
        }

        $connName = (string) config('queue.default', 'sync');
        $driver = (string) config("queue.connections.{$connName}.driver", '');

        if ($driver === 'redis') {
            return $this->removeRedisJobsByToken($connName, $token, $preferredQueue);
        }

        if ($driver === 'database') {
            return $this->removeDatabaseJobsByToken($connName, $token);
        }

        return 0;
    }

    protected function removeRedisJobsByToken(string $connName, string $token, ?string $preferredQueue): int
    {
        try {
            $redisConnName = (string) config("queue.connections.{$connName}.connection", 'default');
            $redis = Redis::connection($redisConnName);
            $queues = $this->queueRegistry->discoverQueues($connName);
            if ($preferredQueue !== null && $preferredQueue !== '' && ! in_array($preferredQueue, $queues, true)) {
                array_unshift($queues, $preferredQueue);
            }

            $removed = 0;

            foreach ($queues as $q) {
                $listKey = 'queues:'.$q;
                $pendingItems = $redis->lrange($listKey, 0, -1);
                if (is_array($pendingItems)) {
                    foreach ($pendingItems as $rawPayload) {
                        if (is_string($rawPayload) && $this->payloadMatchesToken($rawPayload, $token)) {
                            $removed += (int) $redis->lrem($listKey, 0, $rawPayload);
                        }
                    }
                }

                foreach ([':delayed', ':reserved'] as $suffix) {
                    $zKey = $listKey.$suffix;
                    $zItems = $redis->zrange($zKey, 0, -1);
                    if (is_array($zItems)) {
                        foreach ($zItems as $rawPayload) {
                            if (is_string($rawPayload) && $this->payloadMatchesToken($rawPayload, $token)) {
                                $removed += (int) $redis->zrem($zKey, $rawPayload);
                            }
                        }
                    }
                }
            }

            return $removed;
        } catch (Throwable) {
            return 0;
        }
    }

    protected function removeDatabaseJobsByToken(string $connName, string $token): int
    {
        try {
            $dbConn = config("queue.connections.{$connName}.connection");
            $table = (string) config("queue.connections.{$connName}.table", 'jobs');
            $db = DB::connection(is_string($dbConn) && $dbConn !== '' ? $dbConn : null);

            $candidates = $db->table($table)
                ->where('payload', 'like', '%'.$token.'%')
                ->get(['id', 'payload']);

            $matchingIds = [];
            foreach ($candidates as $row) {
                if ($this->payloadMatchesToken((string) ($row->payload ?? ''), $token)) {
                    $matchingIds[] = $row->id;
                }
            }

            if ($matchingIds === []) {
                return 0;
            }

            return (int) $db->table($table)->whereIn('id', $matchingIds)->delete();
        } catch (Throwable) {
            return 0;
        }
    }

    protected function payloadMatchesToken(string $rawPayload, string $token): bool
    {
        if (str_contains($rawPayload, '"platform_task_token":"'.$token.'"') || str_contains($rawPayload, '"task_token":"'.$token.'"')) {
            return true;
        }

        $tokenLen = strlen($token);

        return str_contains($rawPayload, 's:5:"token";s:'.$tokenLen.':"'.$token.'"')
            || str_contains($rawPayload, 's:5:\\"token\\";s:'.$tokenLen.':\\"'.$token.'\\"');
    }

    /**
     * @param  array<string, mixed>  $task
     */
    protected function emitInterrupted(string $token, string $status, string $reason, array $task): void
    {
        try {
            event(new SchedulerTaskInterrupted(
                token: $token,
                status: $status,
                reason: $reason,
                meta: [
                    'user_id' => $task['user_id'] ?? null,
                    'job_class' => $task['job_class'] ?? null,
                    'queue' => $task['queue'] ?? null,
                    'title' => $task['title'] ?? null,
                    'attempt' => $task['attempt'] ?? 1,
                ]
            ));
        } catch (Throwable) {
            // Non-blocking event emission
        }
    }

    /**
     * @param  array<string, mixed>  $task
     */
    protected function userCanControlTask(int $userId, array $task): bool
    {
        return (int) ($task['user_id'] ?? 0) === $userId;
    }

    /**
     * @param  array<string, mixed>  $task
     */
    protected function secondsSinceLastHeartbeat(array $task): int
    {
        $rawTs = $task['heartbeat_at']
            ?? $task['updated_at']
            ?? $task['started_on_worker_at']
            ?? $task['started_at']
            ?? null;

        if (! is_string($rawTs) || trim($rawTs) === '') {
            return 0;
        }

        try {
            $ts = Carbon::parse($rawTs);

            return max(0, (int) $ts->diffInSeconds(now(), false));
        } catch (Throwable) {
            return 0;
        }
    }

    protected function isLocalProcessDead(int $pid): bool
    {
        if ($pid <= 0 || $pid === (int) getmypid()) {
            return false;
        }

        if (! function_exists('posix_kill')) {
            return false;
        }

        $alive = @posix_kill($pid, 0);
        if ($alive) {
            return false;
        }

        $errno = function_exists('posix_get_last_error') ? posix_get_last_error() : 0;
        $esrch = defined('ESRCH') ? (int) ESRCH : 3;

        return $errno === $esrch;
    }

    protected function withRecoveryLock(string $token, callable $callback): void
    {
        try {
            $lock = Cache::lock("job-progress:recover:{$token}", 15);
            if ($lock->get()) {
                try {
                    $callback();
                } finally {
                    $lock->release();
                }

                return;
            }
        } catch (Throwable) {
            $callback();
        }
    }

    /**
     * @param  array<string, mixed>  $task
     */
    protected function resolveCommandLabel(array $task, string $action): string
    {
        $jobClass = class_basename((string) ($task['job_class'] ?? 'TrackedJob'));
        $tokenShort = substr((string) ($task['token'] ?? ''), 0, 8);

        return "scheduler-task:{$action} --job={$jobClass} --token={$tokenShort}";
    }

    protected function recordTaskAuditLog(string $command, string $status, string $output): void
    {
        try {
            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command' => substr($command, 0, 250),
                    'status' => $status,
                    'duration' => 0,
                    'output' => $output,
                ]);
            }
        } catch (Throwable) {
            // Non-blocking audit log
        }
    }
}
