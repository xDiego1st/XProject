<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Log\LogManager;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CorrelationContextMiddleware
{
    public const HEADER_NAME = 'X-Correlation-ID';

    public function handle(Request $request, Closure $next): Response
    {
        $incoming = trim((string) $request->header(self::HEADER_NAME, ''));
        $correlationId = ($incoming !== '' && Str::isUuid($incoming))
            ? strtolower($incoming)
            : (string) Str::uuid();

        $request->attributes->set('correlation_id', $correlationId);
        app()->instance('correlation_id', $correlationId);

        $logRoot = Log::getFacadeRoot();
        if (is_object($logRoot) && get_class($logRoot) === LogManager::class && method_exists($logRoot, 'shareContext')) {
            Log::shareContext(['correlation_id' => $correlationId]);
        }

        if (class_exists(Context::class)) {
            Context::add('correlation_id', $correlationId);
        }

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set(self::HEADER_NAME, $correlationId);

        return $response;
    }

    public static function currentId(?Request $request = null): ?string
    {
        if (class_exists(Context::class)) {
            $fromContext = Context::get('correlation_id');
            if (is_string($fromContext) && Str::isUuid($fromContext)) {
                return strtolower($fromContext);
            }
        }

        if (app()->bound('correlation_id')) {
            $bound = app('correlation_id');
            if (is_string($bound) && Str::isUuid($bound)) {
                return strtolower($bound);
            }
        }

        $req = $request ?? (app()->bound('request') ? request() : null);
        if ($req instanceof Request) {
            $attr = $req->attributes->get('correlation_id');
            if (is_string($attr) && Str::isUuid($attr)) {
                return strtolower($attr);
            }

            $header = trim((string) $req->header(self::HEADER_NAME, ''));
            if ($header !== '' && Str::isUuid($header)) {
                return strtolower($header);
            }
        }

        return null;
    }
}
