<?php

declare(strict_types=1);

namespace App\Platform\TaskQueue;

trait TracksProgress
{
    /**
     * Kumpulkan metadata konteks pemilik & judul agar tetap terjaga meski job gagal sebelum progressInit().
     *
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    protected function resolveTrackedMeta(array $meta = []): array
    {
        $baseMeta = (property_exists($this, 'meta') && is_array($this->meta)) ? $this->meta : [];
        $merged = array_merge($baseMeta, $meta);

        if (empty($merged['user_id'])) {
            $ownerId = $this->userId ?? $this->actorUserId ?? null;
            if (is_numeric($ownerId) && (int) $ownerId > 0) {
                $merged['user_id'] = (int) $ownerId;
            }
        }

        if (empty($merged['job_class'])) {
            $merged['job_class'] = static::class;
        }

        if (empty($merged['queue']) && property_exists($this, 'queue') && is_string($this->queue) && $this->queue !== '') {
            $merged['queue'] = $this->queue;
        }

        return $merged;
    }

    protected function isProgressCancelled(?string $token = null): bool
    {
        $resolved = $token ?? (property_exists($this, 'token') && is_string($this->token) ? $this->token : '');

        return $resolved !== '' && JobProgress::isCancelled($resolved);
    }

    protected function throwIfCancelled(?string $token = null): void
    {
        $resolved = $token ?? (property_exists($this, 'token') && is_string($this->token) ? $this->token : '');

        AbortIfTaskCancelled::check($resolved);
    }

    protected function progressCheckCancelled(?string $token = null): void
    {
        $this->throwIfCancelled($token);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    protected function progressInit(string $token, int $total, array $meta = []): void
    {
        $this->throwIfCancelled($token);

        $resolvedMeta = $this->resolveTrackedMeta($meta);
        $existing = JobProgress::get($token);

        if (! is_array($existing) || empty($existing['started_on_worker_at'])) {
            $pid = (int) (getmypid() ?: 0);
            $resolvedMeta['worker_pid'] = $resolvedMeta['worker_pid'] ?? ($pid > 0 ? $pid : null);
            $resolvedMeta['worker_host'] = $resolvedMeta['worker_host'] ?? (gethostname() ?: null);
            $resolvedMeta['started_on_worker_at'] = $resolvedMeta['started_on_worker_at'] ?? now()->toDateTimeString();
        }

        JobProgress::init($token, $total, $resolvedMeta);
    }

    protected function progressTick(string $token, int $step = 1, ?string $message = null): void
    {
        $this->throwIfCancelled($token);
        JobProgress::advance($token, $step, $message);
    }

    protected function progressSet(string $token, int $done, ?int $total = null, ?string $message = null): void
    {
        $this->throwIfCancelled($token);
        JobProgress::set($token, $done, $total, $message);
    }

    protected function progressMessage(string $token, string $message): void
    {
        $this->throwIfCancelled($token);
        JobProgress::message($token, $message);
    }

    protected function progressDone(string $token, ?string $message = null): void
    {
        if ($this->isProgressCancelled($token)) {
            JobProgress::ensureCancelled($token);

            return;
        }

        if (JobProgress::get($token) === null) {
            JobProgress::init($token, 1, $this->resolveTrackedMeta());
        }

        JobProgress::finish($token, $message);
    }

    protected function progressFail(string $token, string $errorMessage): void
    {
        if ($this->isProgressCancelled($token)) {
            JobProgress::ensureCancelled($token);

            return;
        }

        if (JobProgress::get($token) === null) {
            JobProgress::init($token, 1, $this->resolveTrackedMeta());
        }

        JobProgress::fail($token, $errorMessage);
    }
}
