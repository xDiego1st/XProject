<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Extensions\VisitorAndShortUrl\Jobs\RecordVisitorVisitJob;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AsyncVisitorTrackerMiddleware
{
    /**
     * Route path patterns excluded from asynchronous visitor tracking.
     *
     * @var array<int, string>
     */
    private const EXCLUDED_PATTERNS = [
        'livewire',
        'livewire/*',
        'livewire-*',
        'api',
        'api/*',
        'up',
        'up/*',
        'up-*',
        '_debugbar',
        '_debugbar/*',
        'telescope',
        'telescope/*',
        'horizon',
        'horizon/*',
        'sanctum/*',
        'broadcasting/*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldTrack($request)) {
            return $response;
        }

        try {
            $userId = $request->user()?->getAuthIdentifier();

            RecordVisitorVisitJob::dispatch([
                'method' => strtoupper($request->method()),
                'path' => '/'.ltrim($request->path(), '/'),
                'url' => $request->fullUrl(),
                'referer' => $request->headers->get('referer'),
                'user_agent' => $request->userAgent(),
                'ip_address' => $request->ip(),
                'user_id' => is_numeric($userId) ? (int) $userId : null,
                'visited_at' => now()->toIso8601String(),
            ]);
        } catch (\Throwable) {
            // Visitor analytics must never break or delay application responses.
        }

        return $response;
    }

    private function shouldTrack(Request $request): bool
    {
        if (! in_array(strtoupper($request->method()), ['GET', 'HEAD'], true)) {
            return false;
        }

        if ($request->hasHeader('X-Livewire')) {
            return false;
        }

        if ($request->is(...self::EXCLUDED_PATTERNS)) {
            return false;
        }

        if (! (bool) config('platform.extensions.visitor_analytics.enabled', true)) {
            return false;
        }

        $user = $request->user();

        return app(FeatureFlagService::class)->isEnabled(
            'module.visitor_analytics',
            $user instanceof User ? $user : null
        );
    }
}
