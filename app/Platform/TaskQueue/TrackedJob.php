<?php

declare(strict_types=1);

namespace App\Platform\TaskQueue;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Base class for all tracked background tasks (Scheduler Task V.1.0).
 *
 * Includes cooperative cancellation middleware (AbortIfTaskCancelled)
 * and automatic failure reporting to JobProgress.
 */
abstract class TrackedJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;
    use TracksProgress;

    public ?int $autoRetryMax = null;

    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public string $token,
        public array $meta = []
    ) {
        if (! isset($this->meta['locale']) && function_exists('app')) {
            $this->meta['locale'] = app()->getLocale();
        }
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [new AbortIfTaskCancelled];
    }

    /**
     * Cooperative cancellation checkpoint for long-running loops.
     */
    protected function checkCancelled(): void
    {
        AbortIfTaskCancelled::check($this->token);
    }

    public function failed(Throwable $e): void
    {
        if ($e instanceof AbortIfTaskCancelled || ($this->token !== '' && JobProgress::isCancelled($this->token))) {
            if ($this->token !== '') {
                JobProgress::ensureCancelled($this->token);
            }

            return;
        }

        $this->progressFail($this->token, $e->getMessage());
    }
}
