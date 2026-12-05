<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Platform\Settings\UserPreferenceService;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class ApplyUserPreferences
{
    public function handle(Request $request, Closure $next): Response
    {
        $service = app(UserPreferenceService::class);
        $locale = $service->resolveRequestLocale($request);

        $user = $request->user();
        if ($user instanceof User && $request->hasSession() && $request->session()->get('app_locale') !== $locale) {
            $request->session()->put('app_locale', $locale);
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
