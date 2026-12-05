<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Platform\Security\CspNonceService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function __construct(
        protected CspNonceService $nonceService
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Generate unique cryptographically secure per-request nonce
        $nonce = $this->nonceService->generate($request);

        // 2. Process the request so Blade views & Vite assets receive the active nonce
        $response = $next($request);

        $isProduction = app()->environment('production');
        $cspEnabled = (bool) config('csp.enabled', false) || $isProduction;

        // 3. Clickjacking & standard HTTP hardening headers
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set(
            'Permissions-Policy',
            'geolocation=(self), microphone=(), camera=(self)'
        );
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Cross-Origin-Resource-Policy', 'cross-origin');

        // 4. HSTS (enforced on HTTPS or production)
        if ($isProduction || $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=63072000; includeSubDomains; preload');
        }

        if (! $cspEnabled) {
            return $response;
        }

        // 5. Strict Nonce-Based Content Security Policy (zero 'unsafe-inline' script fallback)
        $csp = $this->buildCspHeader($nonce);
        $headerName = config('csp.report_only', false)
            ? 'Content-Security-Policy-Report-Only'
            : 'Content-Security-Policy';

        $response->headers->set($headerName, $csp);

        return $response;
    }

    /**
     * Build strict nonce-based CSP header string compatible with Livewire & Vite.
     */
    protected function buildCspHeader(string $nonce): string
    {
        $directives = config('csp.directives', []);

        $scriptSrcList = [
            "'self'",
            "'nonce-{$nonce}'",
            "'strict-dynamic'",
        ];

        if (config('csp.allow_eval', false)) {
            $scriptSrcList[] = "'unsafe-eval'";
        }

        if (isset($directives['script-src']) && is_array($directives['script-src'])) {
            foreach ($directives['script-src'] as $source) {
                if (! is_string($source) || $source === '' || $source === "'unsafe-inline'") {
                    continue;
                }
                if (! in_array($source, $scriptSrcList, true)) {
                    $scriptSrcList[] = $source;
                }
            }
        }

        $directives['script-src'] = $scriptSrcList;

        $parts = [];
        foreach ($directives as $directive => $sources) {
            if (is_array($sources) && $sources !== []) {
                $parts[] = $directive.' '.implode(' ', $sources);
            }
        }

        $reportUri = config('csp.report_uri', '/api/csp-violations');
        if (! empty($reportUri)) {
            $parts[] = 'report-uri '.$reportUri;
        }

        return implode('; ', $parts).';';
    }
}
