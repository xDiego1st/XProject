<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class InjectApiMeta
{
    public function handle(Request $request, Closure $next)
    {
        // Ambil X-Request-Id jika ada, atau generate
        $requestId = $request->header('X-Request-Id') ?: 'req-'.Str::uuid()->toString();

        // Simpan ke request attributes
        $request->attributes->set('api_meta', [
            'timestamp' => now()->toISOString(),
            'request_id' => $requestId,
        ]);

        $response = $next($request);

        // (opsional) juga taruh di header
        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }
}
