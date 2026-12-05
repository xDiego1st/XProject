<?php

declare(strict_types=1);

namespace App\Extensions\SsoOidc\Services;

use App\Extensions\SsoOidc\Models\SsoOidcIdentity;
use App\Extensions\SsoOidc\Models\SsoOidcProvider;
use App\Models\Role;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Security\UrlSafetyValidator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class OidcClientService
{
    public const SESSION_PREFIX = 'platform_sso_oidc:';

    public function isEnabled(?User $user = null): bool
    {
        // DEC-12: Strictly opt-in (false by default).
        if (! (bool) config('platform.extensions.sso_oidc.enabled', false)) {
            return false;
        }

        return app(FeatureFlagService::class)->isEnabled('module.sso_oidc', $user);
    }

    /**
     * @return Collection<int, SsoOidcProvider>
     */
    public function activeProviders()
    {
        if (! $this->isEnabled() || ! Schema::hasTable('sso_oidc_providers')) {
            return collect();
        }

        return SsoOidcProvider::query()->where('is_active', true)->orderBy('name')->get();
    }

    /**
     * Build OIDC Authorization Code + PKCE S256 redirect URL with cryptographic state & nonce.
     */
    public function buildAuthorizationUrl(SsoOidcProvider $provider, string $redirectUri): string
    {
        $endpoints = $this->resolveEndpoints($provider);
        $authEndpoint = $endpoints['authorization_endpoint'];

        if (! UrlSafetyValidator::isSafeExternalUrl($authEndpoint)) {
            throw new RuntimeException('OIDC authorization endpoint ditolak oleh proteksi SSRF.');
        }

        $state = bin2hex(random_bytes(24));
        $nonce = bin2hex(random_bytes(24));
        $codeVerifier = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        session()->put(self::SESSION_PREFIX.$provider->slug, [
            'state' => $state,
            'nonce' => $nonce,
            'code_verifier' => $codeVerifier,
            'issued_at' => time(),
        ]);

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $provider->client_id,
            'redirect_uri' => $redirectUri,
            'scope' => $provider->scopes ?: 'openid profile email',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);

        return $authEndpoint.(str_contains($authEndpoint, '?') ? '&' : '?').$query;
    }

    /**
     * Validate state/nonce, exchange authorization code with PKCE verifier, validate ID Token claims,
     * and resolve/provision the local User (NEVER auto-escalating to SUPER-ADMIN!).
     */
    public function handleCallback(SsoOidcProvider $provider, string $code, string $state, string $redirectUri): User
    {
        $sessionKey = self::SESSION_PREFIX.$provider->slug;
        $stored = session()->pull($sessionKey);

        if (! is_array($stored)
            || empty($stored['state'])
            || ! hash_equals((string) $stored['state'], $state)
            || (time() - (int) ($stored['issued_at'] ?? 0)) > 600
        ) {
            throw new RuntimeException('Parameter state OIDC tidak valid atau kedaluwarsa (proteksi CSRF).');
        }

        $endpoints = $this->resolveEndpoints($provider);
        $tokenEndpoint = $endpoints['token_endpoint'];
        if (! UrlSafetyValidator::isSafeExternalUrl($tokenEndpoint)) {
            throw new RuntimeException('OIDC token endpoint ditolak oleh proteksi SSRF.');
        }

        $tokenResponse = Http::timeout(10)->asForm()->post($tokenEndpoint, [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'client_id' => $provider->client_id,
            'client_secret' => (string) $provider->client_secret,
            'code_verifier' => (string) ($stored['code_verifier'] ?? ''),
        ]);

        if (! $tokenResponse->successful()) {
            throw new RuntimeException('Penukaran token OIDC gagal (HTTP '.$tokenResponse->status().').');
        }

        $tokenData = $tokenResponse->json();
        $idToken = (string) ($tokenData['id_token'] ?? '');
        if ($idToken === '') {
            throw new RuntimeException('Respons OIDC tidak menyertakan id_token.');
        }

        $claims = $this->decodeAndValidateIdToken($idToken, $provider, (string) ($stored['nonce'] ?? ''));

        $subject = trim((string) ($claims['sub'] ?? ''));
        $email = strtolower(trim((string) ($claims['email'] ?? '')));
        $name = trim((string) ($claims['name'] ?? ($claims['preferred_username'] ?? $email)));

        if ($subject === '') {
            throw new RuntimeException('Klaim sub tidak ditemukan pada OIDC ID Token.');
        }

        $identity = SsoOidcIdentity::query()
            ->where('provider_id', $provider->id)
            ->where('subject', $subject)
            ->first();

        $user = $identity?->user;

        if (! $user instanceof User && $email !== '') {
            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        }

        if (! $user instanceof User) {
            if (! $provider->auto_provision_users) {
                throw new RuntimeException('Akun pengguna belum terdaftar di platform dan auto-provisioning dinonaktifkan.');
            }
            if ($email === '') {
                throw new RuntimeException('Auto-provisioning memerlukan klaim email dari Identity Provider.');
            }

            $baseUsername = Str::slug(explode('@', $email)[0], '_') ?: 'sso_user';
            $username = $baseUsername;
            while (User::query()->where('username', $username)->exists()) {
                $username = $baseUsername.'_'.strtolower(Str::random(4));
            }

            $user = User::query()->create([
                'name' => $name !== '' ? $name : $username,
                'username' => $username,
                'email' => $email,
                'email_verified_at' => now(),
                'password' => Hash::make(Str::password(32)),
                'status_account' => 1,
            ]);
        }

        // Enforce account active & not locked (same invariant as AuthenticateAttemptGuard)
        if ((int) ($user->status_account ?? 1) === 0) {
            throw new RuntimeException('Akun pengguna sedang ditangguhkan (non-aktif).');
        }
        if ($user->locked_until !== null && $user->locked_until->isFuture()) {
            throw new RuntimeException('Akun pengguna sedang terkunci sementara.');
        }

        // Apply safe group-claim -> IAM role mapping (STRICTLY FORBIDDING SUPER-ADMIN escalation!)
        $mappedRole = $this->resolveSafeMappedRole($provider, $claims);
        if ($mappedRole !== null && ! $user->hasRole('SUPER-ADMIN')) {
            $user->syncRoles([$mappedRole]);
        }

        SsoOidcIdentity::query()->updateOrCreate(
            ['provider_id' => $provider->id, 'subject' => $subject],
            ['user_id' => $user->id, 'email' => $email ?: $user->email, 'last_login_at' => now()]
        );

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_AUTH,
            action: 'sso_oidc.login_success',
            subject: $user,
            metadata: [
                'provider' => $provider->slug,
                'mapped_role' => $mappedRole,
            ],
            module: 'sso_oidc',
        );

        return $user;
    }

    /**
     * Decode JWT payload and verify mandatory OIDC claims (iss, aud, exp, nonce).
     *
     * @return array<string, mixed>
     */
    public function decodeAndValidateIdToken(string $jwt, SsoOidcProvider $provider, string $expectedNonce): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new RuntimeException('Format JWT ID Token tidak valid.');
        }

        $payloadJson = base64_decode(strtr($parts[1], '-_', '+/'), true);
        if ($payloadJson === false) {
            throw new RuntimeException('Gagal mendekode payload JWT.');
        }

        $claims = json_decode($payloadJson, true);
        if (! is_array($claims)) {
            throw new RuntimeException('Payload JWT tidak berupa objek JSON valid.');
        }

        $expectedIssuer = rtrim((string) $provider->issuer_url, '/');
        $actualIssuer = rtrim((string) ($claims['iss'] ?? ''), '/');
        if ($actualIssuer === '' || $actualIssuer !== $expectedIssuer) {
            throw new RuntimeException('Klaim issuer (iss) ID Token tidak cocok dengan provider.');
        }

        $aud = $claims['aud'] ?? null;
        $audValid = is_array($aud)
            ? in_array($provider->client_id, $aud, true)
            : (string) $aud === $provider->client_id;
        if (! $audValid) {
            throw new RuntimeException('Klaim audience (aud) ID Token tidak cocok dengan client_id.');
        }

        $exp = (int) ($claims['exp'] ?? 0);
        if ($exp <= time() - 60) {
            throw new RuntimeException('OIDC ID Token telah kedaluwarsa.');
        }

        $actualNonce = (string) ($claims['nonce'] ?? '');
        if ($expectedNonce === '' || ! hash_equals($expectedNonce, $actualNonce)) {
            throw new RuntimeException('Klaim nonce ID Token tidak cocok (proteksi replay).');
        }

        return $claims;
    }

    /**
     * Resolve IAM role from IdP group claims while unconditionally blocking SUPER-ADMIN escalation.
     *
     * @param  array<string, mixed>  $claims
     */
    public function resolveSafeMappedRole(SsoOidcProvider $provider, array $claims): ?string
    {
        $mapping = is_array($provider->role_mapping) ? $provider->role_mapping : [];
        if ($mapping === []) {
            return null;
        }

        $groupClaimKey = $provider->group_claim ?: 'groups';
        $rawGroups = $claims[$groupClaimKey] ?? [];
        $groups = is_array($rawGroups) ? array_map('strval', $rawGroups) : [trim((string) $rawGroups)];

        $bestRole = null;
        $bestLevel = -1;
        $superAdminLevel = (int) config('platform.role_scale.SUPER-ADMIN', 100);

        foreach ($groups as $groupName) {
            if (! isset($mapping[$groupName])) {
                continue;
            }

            $candidateRoleName = strtoupper(trim((string) $mapping[$groupName]));
            if ($candidateRoleName === '' || $candidateRoleName === 'SUPER-ADMIN') {
                continue;
            }

            $roleModel = Role::query()->where('name', $candidateRoleName)->first();
            if (! $roleModel) {
                continue;
            }

            $level = (int) ($roleModel->level ?? Role::getDefaultLevel($roleModel->name));
            if ($level >= $superAdminLevel) {
                continue;
            }

            if ($level > $bestLevel) {
                $bestLevel = $level;
                $bestRole = $roleModel->name;
            }
        }

        return $bestRole;
    }

    /**
     * @return array{authorization_endpoint: string, token_endpoint: string, userinfo_endpoint: ?string}
     */
    protected function resolveEndpoints(SsoOidcProvider $provider): array
    {
        if (! empty($provider->authorization_endpoint) && ! empty($provider->token_endpoint)) {
            return [
                'authorization_endpoint' => (string) $provider->authorization_endpoint,
                'token_endpoint' => (string) $provider->token_endpoint,
                'userinfo_endpoint' => $provider->userinfo_endpoint ? (string) $provider->userinfo_endpoint : null,
            ];
        }

        $discoveryUrl = rtrim((string) $provider->issuer_url, '/').'/.well-known/openid-configuration';
        if (! UrlSafetyValidator::isSafeExternalUrl($discoveryUrl)) {
            throw new RuntimeException('OIDC discovery URL ditolak oleh proteksi SSRF.');
        }

        $res = Http::timeout(8)->get($discoveryUrl);
        if (! $res->successful()) {
            throw new RuntimeException('Gagal mengambil OIDC discovery document.');
        }

        $doc = $res->json();

        return [
            'authorization_endpoint' => (string) ($doc['authorization_endpoint'] ?? ''),
            'token_endpoint' => (string) ($doc['token_endpoint'] ?? ''),
            'userinfo_endpoint' => isset($doc['userinfo_endpoint']) ? (string) $doc['userinfo_endpoint'] : null,
        ];
    }
}
