<?php

declare(strict_types=1);

namespace App\Platform\TaskQueue\Listeners;

use App\Platform\TaskQueue\Events\SchedulerTaskInterrupted;
use App\Platform\TaskQueue\JobProgress;
use App\Platform\TaskQueue\SchedulerTaskRecoveryService;
use App\Platform\TaskQueue\TrackedJob;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobQueueing;
use Illuminate\Queue\Events\JobTimedOut;
use Illuminate\Queue\MaxAttemptsExceededException;
use Illuminate\Queue\TimeoutExceededException;
use Illuminate\Support\Facades\Log;
use Throwable;

class SchedulerTaskQueueListener
{
    public function handleJobQueueing(JobQueueing $event): void
    {
        if (! $event->job instanceof TrackedJob || $event->job->token === '') {
            return;
        }

        if (JobProgress::isCancelled($event->job->token)) {
            return;
        }

        $queueName = is_string($event->queue) && $event->queue !== ''
            ? preg_replace('/^queues:/', '', $event->queue)
            : null;

        JobProgress::saveRetrySpec($event->job->token, $event->job, is_string($queueName) ? $queueName : null);
    }

    public function handleJobTimedOut(JobTimedOut $event): void
    {
        try {
            $payload = $this->extractPayload($event->job);
            $token = $this->extractToken($payload);
            if ($token === '') {
                return;
            }

            $timeoutSec = is_numeric($event->timeout) ? (int) $event->timeout : 0;
            $reason = $timeoutSec > 0
                ? "Batas waktu eksekusi antrean ({$timeoutSec} detik) terlampaui."
                : 'Batas waktu eksekusi antrean (timeout) terlampaui.';

            app(SchedulerTaskRecoveryService::class)->handleTimeout($token, $reason, $event->job);
        } catch (Throwable $e) {
            Log::warning('[SchedulerTaskQueueListener] Gagal menangani JobTimedOut: '.$e->getMessage());
        }
    }

    public function handleJobFailed(JobFailed $event): void
    {
        try {
            $payload = $this->extractPayload($event->job);
            $token = $this->extractToken($payload);
            if ($token === '') {
                return;
            }

            if (JobProgress::isCancelled($token)) {
                JobProgress::ensureCancelled($token);

                return;
            }

            $exception = $event->exception;
            if ($this->isTimeoutOrCrashException($exception)) {
                app(SchedulerTaskRecoveryService::class)->handleTimeout(
                    $token,
                    'Timeout/interupsi worker: '.$exception->getMessage(),
                    $event->job
                );

                return;
            }

            $current = JobProgress::get($token);
            if (is_array($current) && in_array($current['status'] ?? null, ['running', 'retrying'], true)) {
                $msg = $exception->getMessage() ?: 'Tugas antrean gagal dijalankan.';
                JobProgress::fail($token, $msg);

                SchedulerTaskInterrupted::dispatch(
                    $token,
                    'failed',
                    $msg,
                    JobProgress::get($token) ?? $current
                );
            }
        } catch (Throwable $e) {
            Log::warning('[SchedulerTaskQueueListener] Gagal menangani JobFailed: '.$e->getMessage());
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function extractPayload(object $job): array
    {
        if (method_exists($job, 'payload')) {
            $payload = $job->payload();

            return is_array($payload) ? $payload : [];
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function extractToken(array $payload): string
    {
        $directToken = $payload['task_token'] ?? null;
        if (is_string($directToken) && trim($directToken) !== '') {
            return trim($directToken);
        }

        $command = $payload['data']['command'] ?? null;
        if (is_string($command) && preg_match('/s:5:"token";s:\d+:"([^"]+)"/', $command, $matches)) {
            return trim($matches[1]);
        }

        return '';
    }

    protected function isTimeoutOrCrashException(Throwable $exception): bool
    {
        if ($exception instanceof TimeoutExceededException || $exception instanceof MaxAttemptsExceededException) {
            return true;
        }

        $msg = strtolower($exception->getMessage());

        return str_contains($msg, 'timed out') || str_contains($msg, 'timeout');
    }
}
