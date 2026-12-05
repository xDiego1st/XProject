<?php

declare(strict_types=1);

namespace App\Platform\TaskQueue;

use Carbon\Carbon;
use Illuminate\Support\Facades\App;
use RuntimeException;

class AbortIfTaskCancelled extends RuntimeException
{
    public function __construct(
        public readonly string $token = '',
        string $message = 'Tugas Scheduler Task dibatalkan oleh pengguna.'
    ) {
        parent::__construct($message);
    }

    /**
     * Cooperative cancellation guard for TrackedJob loops and checkpoints.
     */
    public static function check(string $token): void
    {
        if ($token !== '' && JobProgress::isCancelled($token)) {
            throw new self($token);
        }
    }

    public static function throwIfCancelled(string $token): void
    {
        self::check($token);
    }

    /**
     * Queue middleware handler: abort execution before/during job run when cancelled,
     * and track real worker PID / host / start timestamp.
     */
    public function handle(object $job, callable $next): void
    {
        if (! $job instanceof TrackedJob || $job->token === '') {
            $next($job);

            return;
        }

        if (JobProgress::isCancelled($job->token)) {
            JobProgress::ensureCancelled($job->token);

            return;
        }

        $jobUuid = (property_exists($job, 'job') && is_object($job->job) && method_exists($job->job, 'uuid'))
            ? $job->job->uuid()
            : null;
        $queue = property_exists($job, 'queue') && is_string($job->queue) && $job->queue !== ''
            ? $job->queue
            : null;
        $timeout = property_exists($job, 'timeout') && is_numeric($job->timeout)
            ? (int) $job->timeout
            : null;

        $pid = (int) (getmypid() ?: 0);

        JobProgress::markWorkerStarted(
            token: $job->token,
            pid: $pid,
            jobUuid: is_string($jobUuid) ? $jobUuid : null,
            queue: $queue,
            jobClass: $job::class,
            timeoutSeconds: $timeout
        );

        $previousLocale = App::getLocale();
        $jobLocale = is_array($job->meta ?? null) && is_string($job->meta['locale'] ?? null) && $job->meta['locale'] !== ''
            ? $job->meta['locale']
            : null;

        if ($jobLocale !== null) {
            App::setLocale($jobLocale);
            Carbon::setLocale($jobLocale);
        }

        try {
            $next($job);
        } catch (AbortIfTaskCancelled) {
            JobProgress::ensureCancelled($job->token);
        } finally {
            if ($jobLocale !== null) {
                App::setLocale($previousLocale);
                Carbon::setLocale($previousLocale);
            }
            JobProgress::clearWorkerProcess($job->token, $pid);
        }
    }
}
