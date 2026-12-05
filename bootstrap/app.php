<?php

use App\Http\Middleware\AsyncVisitorTrackerMiddleware;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\CheckIpBlacklist;
use App\Http\Middleware\CheckStaticToken;
use App\Http\Middleware\EnforceMenuRouteAccess;
use App\Http\Middleware\EnsureEmailIsVerifiedIfRequired;
use App\Http\Middleware\EnsureUserProfileIsComplete;
use App\Http\Middleware\FeatureFlagMiddleware;
use App\Http\Middleware\IamAccessMiddleware;
use App\Http\Middleware\InjectApiMeta;
use App\Http\Middleware\PreventRequestsDuringMaintenance;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrimStrings;
use App\Http\Middleware\UserActivity;
use App\Http\Middleware\VerifyCsrfToken;
use App\Platform\Audit\CorrelationContextMiddleware;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance as BasePreventRequestsDuringMaintenance;
use Illuminate\Foundation\Http\Middleware\TrimStrings as BaseTrimStrings;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(__DIR__.'/../routes/channels.php')
    ->withMiddleware(function (Middleware $middleware): void {
        $rawProxies = env('TRUSTED_PROXIES');
        $trustedProxies = null;
        if (is_string($rawProxies) && trim($rawProxies) !== '') {
            $trimmedProxies = trim($rawProxies);
            $trustedProxies = $trimmedProxies === '*'
                ? '*'
                : array_values(array_filter(array_map('trim', explode(',', $trimmedProxies))));
        }

        $middleware->trustProxies(
            at: $trustedProxies,
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_AWS_ELB,
        );

        $middleware->trustHosts(
            at: static fn (): array => app()->isProduction()
                ? []
                : ['^.*\.test$', '^localhost$', '^127\.0\.0\.1$'],
            subdomains: true,
        );

        $middleware->replace(BasePreventRequestsDuringMaintenance::class, PreventRequestsDuringMaintenance::class);
        $middleware->replace(BaseTrimStrings::class, TrimStrings::class);

        $middleware->prepend([
            CorrelationContextMiddleware::class,
        ]);

        $middleware->append([
            SecurityHeaders::class,
            CheckIpBlacklist::class,
        ]);

        $middleware->encryptCookies(except: [
            'trezo_theme',
            'dashlite_theme',
            'app_theme',
        ]);

        $middleware->web(
            replace: [
                PreventRequestForgery::class => VerifyCsrfToken::class,
            ],
            append: [
                UserActivity::class,
                AsyncVisitorTrackerMiddleware::class,
            ],
        );

        $middleware->statefulApi();
        $middleware->throttleApi('api');
        $middleware->api(append: [
            UserActivity::class,
            InjectApiMeta::class,
        ]);

        $middleware->alias([
            'auth' => Authenticate::class,
            'guest' => RedirectIfAuthenticated::class,
            'verified' => EnsureEmailIsVerifiedIfRequired::class,
            'ensure.has.set.profile' => EnsureUserProfileIsComplete::class,
            'check.token' => CheckStaticToken::class,
            'iam.access' => IamAccessMiddleware::class,
            'iam.permission' => IamAccessMiddleware::class,
            'menu.access' => EnforceMenuRouteAccess::class,
            'feature' => FeatureFlagMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash([
            'current_password',
            'password',
            'password_confirmation',
        ]);

        $apiMeta = static fn (Request $request): array => [
            'timestamp' => now()->toISOString(),
            'request_id' => CorrelationContextMiddleware::currentId($request),
            'path' => $request->path(),
            'method' => $request->method(),
        ];

        // 401 - Unauthenticated untuk API
        $exceptions->render(function (AuthenticationException $e, Request $request) use ($apiMeta) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated. Token autentikasi tidak valid atau tidak disertakan.',
                    'errors' => [],
                    'meta' => $apiMeta($request),
                ], 401);
            }
        });

        // 403 - Forbidden untuk API
        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException $e, Request $request) use ($apiMeta) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage() ?: 'Akses ditolak.',
                    'errors' => [],
                    'meta' => $apiMeta($request),
                ], 403);
            }
        });

        // 429 - Rate Limited untuk API
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) use ($apiMeta) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terlalu banyak permintaan. Silakan coba lagi beberapa saat.',
                    'errors' => [],
                    'meta' => $apiMeta($request),
                ], 429, $e->getHeaders());
            }
        });

        // 404 - route tidak ditemukan untuk API
        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($apiMeta) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Endpoint API tidak ditemukan.',
                    'errors' => [
                        [
                            'field' => 'url',
                            'message' => 'Alamat '.$request->path().' tidak terdaftar di sistem.',
                        ],
                    ],
                    'meta' => $apiMeta($request),
                ], 404);
            }
        });

        // 405 - method salah (misal GET ke endpoint yang hanya POST)
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) use ($apiMeta) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Metode HTTP tidak diizinkan untuk endpoint ini.',
                    'errors' => [
                        [
                            'field' => 'method',
                            'message' => 'Metode '.$request->method().' tidak diizinkan untuk '.$request->path().'.',
                        ],
                    ],
                    'meta' => $apiMeta($request),
                ], 405);
            }
        });

        // 422 - ValidationException untuk API
        $exceptions->render(function (ValidationException $e, Request $request) use ($apiMeta) {
            if ($request->is('api/*')) {
                $errors = [];

                foreach ($e->errors() as $field => $messages) {
                    $errors[] = [
                        'field' => $field,
                        'message' => $messages[0] ?? 'Input tidak valid.',
                    ];
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $errors,
                    'meta' => $request->attributes->get('api_meta', $apiMeta($request)),
                ], 422);
            }
        });

        // Uniform JSON envelope for all remaining HTTP exceptions (503 Maintenance, 400, 409, etc.)
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($apiMeta) {
            if (
                ! $request->is('api/*')
                || $e instanceof AccessDeniedHttpException
                || $e instanceof NotFoundHttpException
                || $e instanceof MethodNotAllowedHttpException
                || $e instanceof ThrottleRequestsException
            ) {
                return null;
            }

            $status = $e->getStatusCode();
            $defaultMessage = match ($status) {
                503 => 'Layanan sedang dalam pemeliharaan. Silakan coba lagi beberapa saat.',
                400 => 'Permintaan tidak valid.',
                409 => 'Terjadi konflik status data.',
                default => 'Permintaan API tidak dapat diproses.',
            };

            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: $defaultMessage,
                'errors' => [],
                'meta' => $request->attributes->get('api_meta', $apiMeta($request)),
            ], $status, $e->getHeaders());
        });

        // 500 - Uniform JSON envelope for unhandled server exceptions on API routes (never leak internals in prod)
        $exceptions->render(function (Throwable $e, Request $request) use ($apiMeta) {
            if (
                ! $request->is('api/*')
                || $e instanceof AuthenticationException
                || $e instanceof AuthorizationException
                || $e instanceof ValidationException
                || $e instanceof HttpResponseException
                || $e instanceof HttpExceptionInterface
            ) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => config('app.debug') ? ($e->getMessage() ?: 'Terjadi kesalahan internal server.') : 'Terjadi kesalahan internal server.',
                'errors' => [],
                'meta' => $request->attributes->get('api_meta', $apiMeta($request)),
            ], 500);
        });
    })->create();
