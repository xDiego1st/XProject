<?php

declare(strict_types=1);

namespace App\Platform\TaskQueue;

use App\Platform\Security\UrlSafetyValidator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Renderless;

/**
 * Livewire trait for dispatching & tracking Scheduler Task V.1.0 jobs (FR-SYS-004).
 * Zero domain/OPD coupling; relies strictly on authenticated user ownership or system.queue.manage.
 */
trait WithJobProgress
{
    public ?string $jobToken = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $jobProgress = null;

    public ?string $jobSourceUrl = null;

    public function mountWithJobProgress(): void
    {
        $uri = (string) request()->getRequestUri();
        if ($uri !== '' && ! str_contains($uri, '/livewire')) {
            $this->jobSourceUrl = $this->sanitizeInternalUrl($uri);

            return;
        }

        $this->jobSourceUrl = $this->sanitizeInternalUrl((string) request()->headers->get('referer', ''));
    }

    /**
     * @param  array<int, mixed>  $jobArgs
     * @param  array<string, mixed>|string  $overrideMeta
     */
    public function startJob(
        string $jobKeyOrClass,
        array $jobArgs = [],
        array|string $overrideMeta = [],
        ?string $queue = null
    ): string {
        $jobClass = $jobKeyOrClass;
        $normalizedOverride = is_string($overrideMeta)
            ? ['title' => $overrideMeta]
            : $overrideMeta;

        $meta = array_merge([
            'title' => 'Memproses Tugas',
            'message' => 'Memulai...',
            'tick_every' => 25,
        ], $normalizedOverride);

        if (! class_exists($jobKeyOrClass)) {
            $cfg = config("job-registry.{$jobKeyOrClass}");

            if (! is_array($cfg) || empty($cfg['job'])) {
                throw new \RuntimeException("Job class atau registry '{$jobKeyOrClass}' tidak ditemukan.");
            }

            $jobClass = $cfg['job'];
            $queue = $queue ?? $cfg['queue'] ?? null;
            $meta['title'] = $cfg['title'] ?? $meta['title'];
            $meta['message'] = $cfg['message'] ?? $meta['message'];
        }

        if (! is_subclass_of($jobClass, TrackedJob::class)) {
            throw new \RuntimeException("Job {$jobClass} harus extend TrackedJob.");
        }

        if (empty($meta['user_id']) && Auth::id()) {
            $meta['user_id'] = (int) Auth::id();
        }

        if (empty($meta['source_url'])) {
            $meta['source_url'] = $this->resolveSafeSourceUrl();
        }

        if (! array_key_exists('notify_on_complete', $meta)) {
            $meta['notify_on_complete'] = true;
        }

        $meta['job_class'] = $jobClass;
        if ($queue !== null && $queue !== '') {
            $meta['queue'] = $queue;
        }

        $this->jobToken = (string) Str::uuid();
        JobProgress::init($this->jobToken, max(1, (int) ($meta['total'] ?? 1)), $meta);

        $args = [
            ...array_values($jobArgs),
            $this->jobToken,
            $meta,
        ];

        $job = new $jobClass(...$args);

        if ($queue) {
            $job->onQueue($queue);
        }

        $resolvedQueue = $queue
            ?: ((property_exists($job, 'queue') && is_string($job->queue) && $job->queue !== '') ? $job->queue : null);
        JobProgress::registerRetrySpec($this->jobToken, $job, $resolvedQueue);

        dispatch($job);

        $latest = JobProgress::get($this->jobToken);
        $this->jobProgress = is_array($latest) ? JobProgress::sanitizeForClient($latest) : [
            'token' => $this->jobToken,
            'status' => 'running',
            'percent' => 0,
            'title' => $meta['title'],
            'message' => $meta['message'],
            'display_message' => $meta['message'],
            'done' => 0,
            'total' => 0,
        ];

        $this->dispatch('scheduler-task-started', token: $this->jobToken);

        return $this->jobToken;
    }

    /**
     * Renderless JSON poll to avoid re-rendering parent table/charts on each tick.
     *
     * @return array<string, mixed>|null
     */
    #[Renderless]
    public function fetchJobProgressJson(): ?array
    {
        if (! $this->jobToken) {
            return $this->jobProgress;
        }

        $data = JobProgress::get($this->jobToken);
        if (is_array($data)) {
            if (! $this->canCurrentUserAccessJobProgress($data)) {
                $this->jobToken = null;
                $this->jobProgress = null;

                return null;
            }

            return JobProgress::sanitizeForClient($data);
        }

        return $this->jobProgress;
    }

    public function pollJobProgress(bool $handledByGlobalDock = false): mixed
    {
        if (! $this->jobToken) {
            return null;
        }

        $data = JobProgress::get($this->jobToken);

        if (is_array($data)) {
            if (! $this->canCurrentUserAccessJobProgress($data)) {
                $this->jobToken = null;
                $this->jobProgress = null;

                return null;
            }

            $this->jobProgress = JobProgress::sanitizeForClient($data);

            $rawMessage = (string) ($data['message'] ?? '');
            $downloadPath = (string) ($data['download_path'] ?? '');
            if ($downloadPath === '' && str_starts_with($rawMessage, 'DOWNLOAD:')) {
                $downloadPath = trim(substr($rawMessage, strlen('DOWNLOAD:')));
            }

            if ($downloadPath !== '' || ! empty($data['has_download'])) {
                $this->jobProgress['message'] = 'File berhasil di-generate. Memulai unduhan...';

                if ($handledByGlobalDock) {
                    $this->jobToken = null;

                    return null;
                }

                $oldToken = $this->jobToken;
                $this->jobToken = null;
                JobProgress::forget($oldToken);
                $this->dispatch('scheduler-task-dismissed', token: $oldToken);

                $realFile = $downloadPath !== '' ? realpath($downloadPath) : false;
                $allowedRoot = realpath(storage_path('app'));
                if (
                    $realFile !== false
                    && $allowedRoot !== false
                    && is_file($realFile)
                    && str_starts_with($realFile, $allowedRoot.DIRECTORY_SEPARATOR)
                ) {
                    return response()->download($realFile, basename($realFile))->deleteFileAfterSend(true);
                }
            }
        }

        return null;
    }

    public function cancelJobProgress(): void
    {
        if (! $this->jobToken || ! Auth::check()) {
            return;
        }

        app(SchedulerTaskRecoveryService::class)->cancelForUser((int) Auth::id(), $this->jobToken);
        $latest = JobProgress::get($this->jobToken);
        $this->jobProgress = is_array($latest) ? JobProgress::sanitizeForClient($latest) : $this->jobProgress;

        $this->dispatch('scheduler-task-cancelled', token: $this->jobToken);
        $this->dispatch('reloadTable');
    }

    public function retryJobProgress(): void
    {
        if (! $this->jobToken || ! Auth::check()) {
            return;
        }

        $result = app(SchedulerTaskRecoveryService::class)->retryForUser((int) Auth::id(), $this->jobToken);
        $latest = JobProgress::get($this->jobToken);
        $this->jobProgress = is_array($latest) ? JobProgress::sanitizeForClient($latest) : $this->jobProgress;

        if ($result['ok'] ?? false) {
            $this->dispatch('scheduler-task-started', token: $this->jobToken);
        }
    }

    public function clearJobProgress(): void
    {
        if (in_array($this->jobProgress['status'] ?? null, ['running', 'retrying'], true)) {
            return;
        }

        $oldToken = $this->jobToken;
        if ($oldToken) {
            if (Auth::check()) {
                JobProgress::dismissForUser((int) Auth::id(), $oldToken);
            } else {
                JobProgress::forget($oldToken);
            }
        }

        $this->jobToken = null;
        $this->jobProgress = null;

        if (method_exists($this, 'resetSelect')) {
            $this->resetSelect();
        }

        $this->dispatch('scheduler-task-dismissed', token: $oldToken);
        $this->dispatch('refreshDashboard');
        $this->dispatch('refresh-sidebar-counters');
        $this->dispatch('reloadTable');
    }

    public function getIsJobRunningProperty(): bool
    {
        return (bool) ($this->jobProgress && in_array($this->jobProgress['status'] ?? null, ['running', 'retrying'], true));
    }

    /**
     * Verify task ownership to prevent cross-user jobToken tampering.
     *
     * @param  array<string, mixed>  $data
     */
    protected function canCurrentUserAccessJobProgress(array $data): bool
    {
        $ownerId = isset($data['user_id']) && is_numeric($data['user_id']) ? (int) $data['user_id'] : 0;
        if ($ownerId <= 0) {
            return true;
        }

        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return (int) $user->id === $ownerId
            || $user->hasRole('SUPER-ADMIN')
            || $user->can('system.queue.manage');
    }

    protected function resolveSafeSourceUrl(): ?string
    {
        $referer = trim((string) request()->headers->get('referer', ''));
        if ($referer !== '') {
            return $this->sanitizeInternalUrl($referer);
        }

        return ($this->jobSourceUrl && ! str_contains($this->jobSourceUrl, '/livewire'))
            ? $this->jobSourceUrl
            : null;
    }

    protected function sanitizeInternalUrl(string $rawUrl): ?string
    {
        $rawUrl = trim($rawUrl);
        if ($rawUrl === '' || str_contains($rawUrl, '/livewire')) {
            return null;
        }

        if (str_starts_with($rawUrl, '/') && ! str_starts_with($rawUrl, '//')) {
            return UrlSafetyValidator::isInternalSafeUrl($rawUrl) ? $rawUrl : null;
        }

        $parsed = parse_url($rawUrl);
        if (! is_array($parsed) || empty($parsed['host'])) {
            return null;
        }

        $host = strtolower((string) $parsed['host']);
        $allowedHosts = array_filter([
            strtolower((string) request()->getHost()),
            strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
        ]);

        if (! in_array($host, $allowedHosts, true)) {
            return null;
        }

        $path = (string) ($parsed['path'] ?? '/');
        if (str_contains($path, '/livewire')) {
            return null;
        }

        $query = isset($parsed['query']) && $parsed['query'] !== '' ? '?'.$parsed['query'] : '';
        $candidate = $path.$query;

        return UrlSafetyValidator::isInternalSafeUrl($candidate) ? $candidate : null;
    }
}
