<?php

declare(strict_types=1);

namespace Tests\Feature\Stage4;

use App\Extensions\SsoOidc\Models\SsoOidcProvider;
use App\Extensions\SsoOidc\Services\OidcClientService;
use App\Extensions\SsoOidc\SsoOidcExtension;
use App\Models\Role;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Step8SsoOidcExtensionTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUnsignedJwt(array $claims): string
    {
        $header = rtrim(strtr(base64_encode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT'])), '+/', '-_'), '=');
        $payload = rtrim(strtr(base64_encode((string) json_encode($claims)), '+/', '-_'), '=');

        return "{$header}.{$payload}.fake_signature";
    }

    public function test_sso_oidc_is_opt_in_disabled_by_default_and_returns_404(): void
    {
        $this->assertFalse((bool) config('platform.extensions.sso_oidc.enabled'));
        $this->assertFalse((new SsoOidcExtension)->isEnabled());

        $this->get('/auth/oidc/keycloak/redirect')->assertNotFound();
        $this->get('/auth/oidc/keycloak/callback?code=abc&state=xyz')->assertNotFound();
    }

    public function test_sso_oidc_pkce_state_nonce_and_anti_super_admin_escalation(): void
    {
        config()->set('platform.extensions.sso_oidc.enabled', true);

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 100]);
        Role::firstOrCreate(['name' => 'MANAGER', 'guard_name' => 'web'], ['level' => 50]);
        Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web'], ['level' => 10]);

        $provider = SsoOidcProvider::query()->create([
            'slug' => 'corp-sso',
            'name' => 'Corporate IdP',
            'issuer_url' => 'https://1.1.1.1/realms/corp',
            'authorization_endpoint' => 'https://1.1.1.1/realms/corp/auth',
            'token_endpoint' => 'https://1.1.1.1/realms/corp/token',
            'client_id' => 'xproject-client',
            'client_secret' => 'very-secret-client-secret',
            'group_claim' => 'groups',
            'role_mapping' => [
                'idp-root-admins' => 'SUPER-ADMIN', // MUST BE BLOCKED!
                'idp-managers' => 'MANAGER',
            ],
            'auto_provision_users' => true,
            'is_active' => true,
        ]);

        $oidc = app(OidcClientService::class);
        $callbackUrl = 'https://xproject.test/auth/oidc/corp-sso/callback';

        // 1. Authorization URL includes PKCE S256, state & nonce
        $authUrl = $oidc->buildAuthorizationUrl($provider, $callbackUrl);
        $this->assertStringContainsString('code_challenge_method=S256', $authUrl);
        $this->assertStringContainsString('code_challenge=', $authUrl);

        $sessionState = session()->get(OidcClientService::SESSION_PREFIX.'corp-sso');
        $this->assertIsArray($sessionState);

        // 2. Callback with tampered state is rejected
        $tamperedFailed = false;
        try {
            $oidc->handleCallback($provider, 'auth-code-1', 'wrong-state', $callbackUrl);
        } catch (\RuntimeException) {
            $tamperedFailed = true;
        }
        $this->assertTrue($tamperedFailed);

        // Re-initiate valid session state
        $oidc->buildAuthorizationUrl($provider, $callbackUrl);
        $validSession = session()->get(OidcClientService::SESSION_PREFIX.'corp-sso');

        $idToken = $this->makeUnsignedJwt([
            'iss' => 'https://1.1.1.1/realms/corp',
            'aud' => 'xproject-client',
            'exp' => time() + 300,
            'nonce' => $validSession['nonce'],
            'sub' => 'oidc-sub-999',
            'email' => 'oidc.manager@example.com',
            'name' => 'OIDC Manager',
            'groups' => ['idp-root-admins', 'idp-managers'],
        ]);

        Http::fake([
            'https://1.1.1.1/realms/corp/token' => Http::response([
                'access_token' => 'fake-access',
                'id_token' => $idToken,
            ], 200),
        ]);

        // 3. Valid callback provisions user with MANAGER (NOT SUPER-ADMIN!) & writes Audit log
        $user = $oidc->handleCallback($provider, 'valid-code', $validSession['state'], $callbackUrl);
        $this->assertSame('oidc.manager@example.com', $user->email);
        $this->assertTrue($user->hasRole('MANAGER'));
        $this->assertFalse($user->hasRole('SUPER-ADMIN'));

        $this->assertTrue(
            SystemAuditLog::query()->where('stream', SystemAuditLog::STREAM_AUTH)->where('action', 'sso_oidc.login_success')->exists()
        );
    }
}
