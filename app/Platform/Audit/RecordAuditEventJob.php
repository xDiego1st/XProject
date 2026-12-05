<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RecordAuditEventJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<int, string>  $extraRedactKeys
     */
    public function __construct(
        public array $payload,
        public array $extraRedactKeys = [],
    ) {
        $this->onQueue((string) config('platform.audit.queue', 'audit'));

        if (! app()->runningUnitTests() && config('queue.default') !== 'sync') {
            $this->afterCommit();
        }
    }

    public function handle(): void
    {
        if (! Schema::hasTable('system_audit_logs')) {
            return;
        }

        $occurredAt = $this->resolveOccurredAt($this->payload['occurred_at'] ?? null);
        $partitionKey = $occurredAt->format('Y-m');

        $oldValues = isset($this->payload['old_values']) && is_array($this->payload['old_values'])
            ? AuditPiiRedactor::redact($this->payload['old_values'], $this->extraRedactKeys)
            : null;
        $newValues = isset($this->payload['new_values']) && is_array($this->payload['new_values'])
            ? AuditPiiRedactor::redact($this->payload['new_values'], $this->extraRedactKeys)
            : null;
        $metadata = isset($this->payload['metadata']) && is_array($this->payload['metadata'])
            ? AuditPiiRedactor::redact($this->payload['metadata'], $this->extraRedactKeys)
            : null;

        $writeCallback = function () use ($occurredAt, $partitionKey, $oldValues, $newValues, $metadata): void {
            DB::transaction(function () use ($occurredAt, $partitionKey, $oldValues, $newValues, $metadata): void {
                $connection = DB::connection();
                $driver = $connection->getDriverName();

                $lastQuery = SystemAuditLog::query()
                    ->where('partition_key', $partitionKey)
                    ->orderByDesc('chain_seq')
                    ->orderByDesc('id');

                if (in_array($driver, ['pgsql', 'mysql', 'mariadb'], true)) {
                    $lastQuery->lockForUpdate();
                }

                $last = $lastQuery->first(['id', 'chain_seq', 'row_hmac']);

                $chainSeq = $last && $last->chain_seq !== null
                    ? ((int) $last->chain_seq + 1)
                    : 1;

                $prevHmac = ($last && is_string($last->row_hmac) && strlen($last->row_hmac) === 64)
                    ? $last->row_hmac
                    : SystemAuditLog::genesisPrevHmac();

                $record = [
                    'correlation_id' => $this->payload['correlation_id'] ?? null,
                    'session_id' => $this->payload['session_id'] ?? null,
                    'stream' => strtoupper((string) ($this->payload['stream'] ?? SystemAuditLog::STREAM_SYSTEM)),
                    'module' => (string) ($this->payload['module'] ?? 'core'),
                    'action' => (string) ($this->payload['action'] ?? 'unknown'),
                    'status' => (string) ($this->payload['status'] ?? 'success'),
                    'severity' => (string) ($this->payload['severity'] ?? 'info'),
                    'actor_id' => isset($this->payload['actor_id']) ? (int) $this->payload['actor_id'] : null,
                    'actor_type' => $this->payload['actor_type'] ?? null,
                    'actor_name' => $this->payload['actor_name'] ?? null,
                    'actor_role' => $this->payload['actor_role'] ?? null,
                    'actor_scope_type' => $this->payload['actor_scope_type'] ?? null,
                    'actor_scope_id' => isset($this->payload['actor_scope_id']) ? (string) $this->payload['actor_scope_id'] : null,
                    'subject_type' => $this->payload['subject_type'] ?? null,
                    'subject_id' => isset($this->payload['subject_id']) ? (string) $this->payload['subject_id'] : null,
                    'subject_label' => $this->payload['subject_label'] ?? null,
                    'old_values' => $oldValues,
                    'new_values' => $newValues,
                    'metadata' => $metadata,
                    'ip_address' => $this->payload['ip_address'] ?? null,
                    'http_method' => $this->payload['http_method'] ?? null,
                    'request_path' => $this->payload['request_path'] ?? null,
                    'user_agent' => $this->payload['user_agent'] ?? null,
                    'duration_ms' => isset($this->payload['duration_ms']) ? (int) $this->payload['duration_ms'] : null,
                    'partition_key' => $partitionKey,
                    'chain_seq' => $chainSeq,
                    'prev_hmac' => $prevHmac,
                    'occurred_at' => $occurredAt,
                ];

                $record['row_hmac'] = SystemAuditLog::computeRowHmac($record, $prevHmac);

                SystemAuditLog::create($record);
            });
        };

        try {
            Cache::lock("audit:hmac_chain:{$partitionKey}", 10)->block(5, $writeCallback);
        } catch (LockTimeoutException $e) {
            // NEVER bypass lock contention — allow queue retry to preserve strict HMAC chain ordering
            throw $e;
        } catch (\BadMethodCallException) {
            // Fallback directly to DB transaction ONLY when cache driver does not support atomic locks
            $writeCallback();
        }
    }

    private function resolveOccurredAt(mixed $value): Carbon
    {
        $appTz = (string) config('app.timezone', 'UTC');

        if ($value instanceof CarbonInterface) {
            return Carbon::instance($value)->timezone($appTz)->startOfSecond();
        }

        if (is_string($value) && trim($value) !== '') {
            return Carbon::parse($value)->timezone($appTz)->startOfSecond();
        }

        return Carbon::now($appTz)->startOfSecond();
    }
}
