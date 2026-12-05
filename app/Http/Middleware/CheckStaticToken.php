<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckStaticToken
{
    public function handle(Request $request, Closure $next)
    {
        // Token statis dari konfigurasi atau .env
        $validToken = config('app.static_api_token') ?: env('APP_STATIC_API_TOKEN');

        // Ambil token dari header Authorization
        $providedToken = $request->header('Authorization');

        // Dukung format "Bearer <token>"
        if ($providedToken && str_starts_with($providedToken, 'Bearer ')) {
            $providedToken = substr($providedToken, 7);
        }

        // Cek token valid menggunakan timing-safe comparison
        if (empty($validToken) || empty($providedToken) || ! hash_equals((string) $validToken, (string) $providedToken)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Token tidak valid atau tidak disertakan',
                'data' => [],
                'meta' => [
                    'timestamp' => now()->toISOString(),
                    'request_id' => 'req-'.\Str::random(8),
                ],
            ], 401);
        }

        return $next($request);
    }
}
