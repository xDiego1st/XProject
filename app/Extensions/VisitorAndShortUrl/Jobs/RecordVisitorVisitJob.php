<?php

declare(strict_types=1);

namespace App\Extensions\VisitorAndShortUrl\Jobs;

use App\Extensions\VisitorAndShortUrl\Models\WebAnalyticsVisit;
use App\Services\System\DeviceService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class RecordVisitorVisitJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public array $payload = [],
    ) {
        $this->onQueue((string) config('platform.extensions.visitor_analytics.queue', 'analytics'));

        if (! app()->runningUnitTests() && config('queue.default') !== 'sync') {
            $this->afterCommit();
        }
    }

    public function handle(): void
    {
        if (! Schema::hasTable('web_analytics_visits')) {
            return;
        }

        $parsedUa = $this->parseUserAgent(
            isset($this->payload['user_agent']) && is_string($this->payload['user_agent'])
                ? $this->payload['user_agent']
                : null
        );

        $visitedAt = now();
        if (! empty($this->payload['visited_at']) && is_string($this->payload['visited_at'])) {
            try {
                $visitedAt = Carbon::parse($this->payload['visited_at']);
            } catch (\Throwable) {
                $visitedAt = now();
            }
        }

        $userId = isset($this->payload['user_id']) && is_numeric($this->payload['user_id'])
            ? (int) $this->payload['user_id']
            : null;
        if ($userId !== null && $userId <= 0) {
            $userId = null;
        }

        $attributes = [
            'method' => $this->truncateString($this->payload['method'] ?? 'GET', 16) ?? 'GET',
            'path' => $this->truncateString($this->payload['path'] ?? null, 500),
            'url' => $this->truncateString($this->payload['url'] ?? null, 2000),
            'referer' => $this->truncateString($this->payload['referer'] ?? null, 2000),
            'device' => $this->truncateString($this->payload['device'] ?? $parsedUa['device'], 80),
            'platform' => $this->truncateString($this->payload['platform'] ?? $parsedUa['platform'], 80),
            'browser' => $this->truncateString($this->payload['browser'] ?? $parsedUa['browser'], 80),
            'ip_address' => $this->truncateString($this->payload['ip_address'] ?? null, 45),
            'user_id' => $userId,
            'visited_at' => $visitedAt,
        ];

        try {
            WebAnalyticsVisit::query()->create($attributes);
        } catch (QueryException $e) {
            // If user was deleted before the queued job ran, retry once without user_id
            if ($attributes['user_id'] !== null) {
                $attributes['user_id'] = null;
                WebAnalyticsVisit::query()->create($attributes);
            } else {
                throw $e;
            }
        }
    }

    private function truncateString(mixed $value, int $maxLength): ?string
    {
        if ($value === null) {
            return null;
        }

        $str = trim((string) $value);
        if ($str === '') {
            return null;
        }

        return mb_substr($str, 0, $maxLength, 'UTF-8');
    }

    /**
     * @return array{platform: string, browser: string, device: string}
     */
    private function parseUserAgent(?string $userAgent): array
    {
        if (class_exists(DeviceService::class)) {
            $parsed = app(DeviceService::class)->parseUserAgent($userAgent);

            return [
                'platform' => (string) ($parsed['platform'] ?? 'Unknown'),
                'browser' => (string) ($parsed['browser'] ?? 'Unknown'),
                'device' => (string) ($parsed['device'] ?? 'Desktop'),
            ];
        }

        return [
            'platform' => 'Unknown',
            'browser' => 'Unknown',
            'device' => 'Desktop',
        ];
    }
}
