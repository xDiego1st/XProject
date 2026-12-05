<?php

namespace App\Http\Middleware;

use App\Platform\Audit\CorrelationContextMiddleware;
use Closure;
use Illuminate\Http\Request;

class InjectApiMeta
{
    public function handle(Request $request, Closure $next)
    {
        // Sanitasi X-Request-Id masuk agar mencegah CRLF/header/log injection
        $incoming = trim((string) $request->header('X-Request-Id', ''));
        $requestId = ($incoming !== '' && preg_match('/^[a-zA-Z0-9._-]{1,64}$/', $incoming) === 1)
            ? $incoming
            : CorrelationContextMiddleware::currentId($request);

        // Simpan ke request attributes
        $request->attributes->set('api_meta', [
            'timestamp' => now()->toISOString(),
            'request_id' => $requestId,
        ]);

        $response = $next($request);

        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }
}
