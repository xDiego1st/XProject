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
        $user = $request->user();

        if ($user instanceof User) {
            $prefs = $service->get($user);
            $locale = $prefs['locale'];
        } else {
            $sessionLocale = $request->hasSession() ? (string) $request->session()->get('app_locale', '') : '';
            $locale = $sessionLocale !== ''
                ? $service->normalizeLocale($sessionLocale)
                : $service->defaults()['locale'];
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
