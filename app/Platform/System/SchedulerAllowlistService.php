<?php

declare(strict_types=1);

namespace App\Platform\System;

use App\Models\ScheduledTaskLog;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use Cron\CronExpression;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * FR-SYS-006 / AUD-SEC-01 / NFR-SEC-002:
 * Strict allowlist scheduler service.
 * Builds an immutable map of registered `$schedule->events()` keyed by deterministic SHA-256 hash ID.
 * Never accepts or executes raw Artisan command strings from UI/client input.
 */
class SchedulerAllowlistService
{
    /**
     * Commands that MUST NEVER be executed manually from the web UI even if somehow registered.
     *
     * @var array<int, string>
     */
    private const FORBIDDEN_COMMANDS = [
        'tinker',
        'migrate:fresh',
        'migrate:reset',
        'migrate:rollback',
        'db:wipe',
        'down',
        'key:generate',
        'env:encrypt',
        'env:decrypt',
    ];

    public function __construct(
        protected LogTailViewerService $logViewer,
    ) {}

    /**
     * Build the allowlist of all registered scheduled tasks keyed by SHA-256 hash ID.
     *
     * @return array<int, array{
     *     id: string,
     *     signature: string,
     *     command: string,
     *     command_name: string,
     *     arguments: array<int|string, mixed>,
     *     expression: string,
     *     next_run: string,
     *     description: ?string,
     *     without_overlapping: bool,
     *     allow_manual_run: bool
     * }>
     */
    public function getScheduledTasks(): array
    {
        $schedule = app(Schedule::class);
        $tasks = [];
        $seenIds = [];

        foreach ($schedule->events() as $event) {
            $isCallback = $event instanceof CallbackEvent || empty($event->command);
            $rawCommand = $isCallback
                ? ($event->description ?: 'Closure')
                : (string) $event->command;

            $signature = $isCallback
                ? 'closure:'.($event->description ?: 'unnamed')
                : $this->extractArtisanSignature($rawCommand);

            [$commandName, $arguments] = $isCallback
                ? ['', []]
                : $this->parseCommandAndArguments($signature);

            $allowManualRun = ! $isCallback
                && $commandName !== ''
                && ! in_array(strtolower($commandName), self::FORBIDDEN_COMMANDS, true);

            $id = $this->computeTaskId($signature, (string) $event->expression);
            if (isset($seenIds[$id])) {
                continue;
            }
            $seenIds[$id] = true;

            try {
                $cron = new CronExpression((string) $event->expression);
                $nextRun = $cron->getNextRunDate()->format('Y-m-d H:i:s');
            } catch (\Throwable) {
                $nextRun = now()->format('Y-m-d H:i:s');
            }

            $tasks[] = [
                'id' => $id,
                'signature' => $signature,
                'command' => $signature,
                'command_name' => $commandName,
                'arguments' => $arguments,
                'expression' => (string) $event->expression,
                'next_run' => $nextRun,
                'description' => $event->description ?: null,
                'without_overlapping' => (bool) $event->withoutOverlapping,
                'allow_manual_run' => $allowManualRun,
            ];
        }

        return $tasks;
    }

    /**
     * Resolve a task strictly by its SHA-256 allowlist ID.
     * Returns null for raw Artisan command strings or non-allowlisted IDs.
     *
     * @return array<string, mixed>|null
     */
    public function resolveAllowedTask(string $taskId): ?array
    {
        $normalized = trim($taskId);
        if (! preg_match('/^[a-f0-9]{64}$/', $normalized)) {
            return null;
        }

        foreach ($this->getScheduledTasks() as $task) {
            if (hash_equals($task['id'], $normalized) && ($task['allow_manual_run'] ?? false) === true) {
                return $task;
            }
        }

        return null;
    }

    /**
     * Execute an allowlisted scheduled task by its SHA-256 ID.
     * Rejects arbitrary commands / invalid IDs with AuthorizationException and logs security incident.
     *
     * @return array{success: bool, output?: string, message?: string, command?: string}
     *
     * @throws AuthorizationException
     */
    public function runTaskByAllowlistId(string $taskId, ?int $actorId = null): array
    {
        $task = $this->resolveAllowedTask($taskId);

        if ($task === null) {
            $this->recordBlockedIncident($taskId, $actorId);

            throw new AuthorizationException('Tugas terjadwal tidak valid atau tidak termasuk dalam allowlist eksekusi manual.');
        }

        $commandName = (string) $task['command_name'];
        $arguments = (array) ($task['arguments'] ?? []);
        $startedAt = now();
        $startedMicro = microtime(true);

        try {
            $exitCode = Artisan::call($commandName, $arguments);
            $rawOutput = Artisan::output();
            $maskedOutput = $this->logViewer->maskSensitiveContent($rawOutput);
            $durationMs = (int) round((microtime(true) - $startedMicro) * 1000);
            $finishedAt = now();
            $status = $exitCode === 0 ? 'success' : 'failed';

            Cache::put(SystemHealthService::SCHEDULER_HEARTBEAT_CACHE_KEY, $finishedAt->toIso8601String(), now()->addDays(7));

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command_name' => $task['signature'].' (Manual)',
                    'status' => $status,
                    'duration_ms' => $durationMs,
                    'exit_code' => $exitCode,
                    'output_excerpt' => mb_substr($maskedOutput !== '' ? $maskedOutput : 'Executed successfully with no output.', 0, 2000),
                    'started_at' => $startedAt,
                    'finished_at' => $finishedAt,
                ]);
            }

            $this->recordAudit(
                SystemAuditLog::STREAM_SYSTEM,
                'scheduler.task.manual_run',
                ['task_id' => $task['id'], 'command' => $task['signature'], 'exit_code' => $exitCode],
                $status,
                'info'
            );

            return [
                'success' => $exitCode === 0,
                'command' => $task['signature'],
                'output' => $maskedOutput,
                'message' => $exitCode === 0 ? 'Tugas berhasil dieksekusi.' : 'Tugas selesai dengan exit code '.$exitCode,
            ];
        } catch (\Throwable $e) {
            $durationMs = (int) round((microtime(true) - $startedMicro) * 1000);
            $finishedAt = now();

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command_name' => $task['signature'].' (Manual)',
                    'status' => 'failed',
                    'duration_ms' => $durationMs,
                    'exit_code' => 1,
                    'output_excerpt' => mb_substr($this->logViewer->maskSensitiveContent($e->getMessage()), 0, 2000),
                    'started_at' => $startedAt,
                    'finished_at' => $finishedAt,
                ]);
            }

            $this->recordAudit(
                SystemAuditLog::STREAM_SYSTEM,
                'scheduler.task.manual_run_failed',
                ['task_id' => $task['id'], 'command' => $task['signature']],
                'failed',
                'warning'
            );

            return [
                'success' => false,
                'command' => $task['signature'],
                'message' => 'Tugas gagal dieksekusi. Silakan periksa log.',
            ];
        }
    }

    /**
     * Query builder for execution history table (cross-DB portable columns).
     */
    public function getExecutionHistoryQuery(): Builder
    {
        return DB::table('scheduled_task_logs')->select([
            'id',
            'command_name',
            'status',
            'duration_ms',
            'exit_code',
            'output_excerpt',
            'started_at',
            'finished_at',
            'created_at',
        ]);
    }

    public function computeTaskId(string $signature, string $expression): string
    {
        return hash('sha256', trim($signature).'|'.trim($expression));
    }

    private function extractArtisanSignature(string $rawCommand): string
    {
        $stripped = preg_replace('/^.*?artisan[\'"]?\s+/i', '', $rawCommand) ?? $rawCommand;
        $stripped = str_replace(["'", '"'], '', $stripped);

        return trim($stripped);
    }

    /**
     * Parse registered static Artisan command name and safe flags/options.
     *
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function parseCommandAndArguments(string $signature): array
    {
        $tokens = preg_split('/\s+/', trim($signature)) ?: [];
        if ($tokens === [] || $tokens[0] === '') {
            return ['', []];
        }

        $commandName = (string) array_shift($tokens);
        if (! preg_match('/^[a-zA-Z0-9:_-]+$/', $commandName)) {
            return ['', []];
        }

        $appendOption = static function (array &$params, string $key, mixed $val): void {
            if (! array_key_exists($key, $params)) {
                $params[$key] = $val;

                return;
            }

            if (is_array($params[$key])) {
                $params[$key][] = $val;
            } else {
                $params[$key] = [$params[$key], $val];
            }
        };

        $params = [];
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];
            if (str_starts_with($token, '--')) {
                if (str_contains($token, '=')) {
                    [$key, $val] = explode('=', $token, 2);
                    $appendOption($params, $key, $val);
                } elseif (isset($tokens[$i + 1]) && ! str_starts_with($tokens[$i + 1], '-')) {
                    $appendOption($params, $token, $tokens[$i + 1]);
                    $i++;
                } else {
                    $params[$token] = true;
                }
            }
        }

        return [$commandName, $params];
    }

    private function recordBlockedIncident(string $rejectedInput, ?int $actorId): void
    {
        $sanitizedInput = mb_substr($rejectedInput, 0, 120);

        Log::warning('SchedulerMonitor blocked non-allowlisted command execution attempt', [
            'actor_id' => $actorId ?? auth()->id(),
            'rejected_input' => $sanitizedInput,
        ]);

        $this->recordAudit(
            SystemAuditLog::STREAM_SECURITY,
            'scheduler.rce_blocked',
            ['rejected_input' => $sanitizedInput],
            'blocked',
            'critical'
        );
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function recordAudit(
        string $stream,
        string $action,
        array $metadata,
        string $status,
        string $severity,
    ): void {
        try {
            if (! Schema::hasTable('system_audit_logs')) {
                return;
            }

            UnifiedAuditLogger::record(
                stream: $stream,
                action: $action,
                subject: null,
                oldValues: null,
                newValues: null,
                metadata: $metadata,
                module: 'scheduler_monitor',
                status: $status,
                severity: $severity,
            );
        } catch (\Throwable) {
            // Never block execution or security rejection if audit table is unavailable
        }
    }
}
