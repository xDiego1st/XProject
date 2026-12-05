<?php

declare(strict_types=1);

namespace App\Http\Controllers\Extensions;

use App\Extensions\SsoOidc\Models\SsoOidcProvider;
use App\Extensions\SsoOidc\Services\OidcClientService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class SsoOidcController extends Controller
{
    public function redirect(string $providerSlug, OidcClientService $oidc): RedirectResponse
    {
        if (! $oidc->isEnabled()) {
            abort(404);
        }

        $provider = SsoOidcProvider::query()
            ->where('slug', $providerSlug)
            ->where('is_active', true)
            ->firstOrFail();

        $callbackUrl = route('auth.oidc.callback', ['providerSlug' => $provider->slug]);

        try {
            $authUrl = $oidc->buildAuthorizationUrl($provider, $callbackUrl);
        } catch (Throwable $e) {
            return redirect()->route('login')->withErrors(['email' => $e->getMessage()]);
        }

        return redirect()->away($authUrl);
    }

    public function callback(string $providerSlug, Request $request, OidcClientService $oidc): RedirectResponse
    {
        if (! $oidc->isEnabled()) {
            abort(404);
        }

        $provider = SsoOidcProvider::query()
            ->where('slug', $providerSlug)
            ->where('is_active', true)
            ->firstOrFail();

        if ($request->filled('error')) {
            return redirect()->route('login')->withErrors([
                'email' => 'Autentikasi SSO dibatalkan: '.(string) $request->query('error_description', $request->query('error')),
            ]);
        }

        $code = (string) $request->query('code', '');
        $state = (string) $request->query('state', '');
        if ($code === '' || $state === '') {
            return redirect()->route('login')->withErrors(['email' => 'Parameter callback OIDC tidak lengkap.']);
        }

        $callbackUrl = route('auth.oidc.callback', ['providerSlug' => $provider->slug]);

        try {
            $user = $oidc->handleCallback($provider, $code, $state, $callbackUrl);
        } catch (Throwable $e) {
            return redirect()->route('login')->withErrors(['email' => $e->getMessage()]);
        }

        Auth::login($user, false);
        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        return redirect()->intended((string) config('platform.home_redirect', '/dashboard'));
    }
}
