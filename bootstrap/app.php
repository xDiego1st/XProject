<?php

use App\Http\Middleware\AsyncVisitorTrackerMiddleware;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\CheckIpBlacklist;
use App\Http\Middleware\CheckStaticToken;
use App\Http\Middleware\EnforceMenuRouteAccess;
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
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance as BasePreventRequestsDuringMaintenance;
use Illuminate\Foundation\Http\Middleware\TrimStrings as BaseTrimStrings;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_AWS_ELB,
        );

        $middleware->trustHosts(
            at: static fn (): array => ['.*\.test', 'localhost', '127.0.0.1'],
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
            UserActivity::class,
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
                AsyncVisitorTrackerMiddleware::class,
            ],
        );

        $middleware->statefulApi();
        $middleware->throttleApi('api');
        $middleware->api(append: [
            InjectApiMeta::class,
        ]);

        $middleware->alias([
            'auth' => Authenticate::class,
            'guest' => RedirectIfAuthenticated::class,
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

        // 404 - route tidak ditemukan untuk API
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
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
                    'meta' => [
                        'timestamp' => now()->toISOString(),
                        'request_id' => 'req-'.uniqid(),
                        'path' => $request->path(),
                        'method' => $request->method(),
                    ],
                ], 404);
            }
        });

        // 405 - method salah (misal GET ke endpoint yang hanya POST)
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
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
                    'meta' => [
                        'timestamp' => now()->toISOString(),
                        'request_id' => 'req-'.uniqid(),
                        'path' => $request->path(),
                        'method' => $request->method(),
                    ],
                ], 405);
            }
        });

        // 422 - ValidationException untuk API
        $exceptions->render(function (ValidationException $e, Request $request) {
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
                    'meta' => $request->attributes->get('api_meta', [
                        'timestamp' => now()->toISOString(),
                        'request_id' => 'req-'.uniqid(),
                    ]),
                ], 422);
            }
        });
    })->create();
