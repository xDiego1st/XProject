<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HealthCheckController extends Controller
{
    /**
     * Liveness probe (/up).
     * Returns 200 OK if the web server and PHP-FPM runtime are responsive.
     * Ultra-lightweight: zero database or external service I/O.
     */
    public function liveness(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'timestamp' => now()->toIso8601String(),
        ], 200);
    }

    /**
     * Readiness probe (/up/ready).
     * Validates that essential subsystem dependencies (Database, Cache) are operational
     * and ready to serve incoming traffic before traffic cutover.
     *
     * Security Guarantee: Leaks zero software versions, environment variables, credentials,
     * or raw exception traces to unauthenticated callers.
     */
    public function readiness(Request $request): JsonResponse
    {
        $isReady = true;
        $checks = [
            'database' => 'ok',
            'cache' => 'ok',
        ];

        // 1. Database Check (SELECT 1 ping)
        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');
        } catch (\Throwable $e) {
            $isReady = false;
            $checks['database'] = 'unavailable';
            Log::warning('HealthCheck readiness failed on database probe', [
                'exception_class' => get_class($e),
            ]);
        }

        // 2. Cache Driver Check
        try {
            $key = '__health_probe_readiness__';
            Cache::put($key, 'ok', 5);
            $val = Cache::get($key);
            if ($val !== 'ok') {
                $isReady = false;
                $checks['cache'] = 'degraded';
            }
        } catch (\Throwable $e) {
            $isReady = false;
            $checks['cache'] = 'unavailable';
            Log::warning('HealthCheck readiness failed on cache probe', [
                'exception_class' => get_class($e),
            ]);
        }

        $statusCode = $isReady ? 200 : 503;

        return response()->json([
            'status' => $isReady ? 'ready' : 'unhealthy',
            'subsystems' => $checks,
            'timestamp' => now()->toIso8601String(),
        ], $statusCode);
    }
}
