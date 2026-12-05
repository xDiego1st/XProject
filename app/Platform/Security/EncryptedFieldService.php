<?php

declare(strict_types=1);

namespace App\Platform\Security;

use App\Models\System\SystemAuditLog;
use App\Models\User;
use App\Platform\Audit\UnifiedAuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Domain-agnostic field-level encryption service using AES-256-GCM
 * with AAD domain binding, HMAC-SHA-256 blind indexing, key rotation,
 * and IAM-governed sensitive field reveal authorization.
 */
class EncryptedFieldService
{
    private const CIPHER = 'aes-256-gcm';

    private const NONCE_LENGTH = 12;

    private const TAG_LENGTH = 16;

    private const FORMAT_PREFIX = 'enc:v1:';

    /** @var array<string, mixed>|null */
    private ?array $keyringCache = null;

    /** @var array<string, string> */
    private array $binaryKeyCache = [];

    public function clearKeyCache(): void
    {
        $this->keyringCache = null;
        $this->binaryKeyCache = [];
    }

    /**
     * Normalize a sensitive field value without applying domain-specific ID formatting.
     */
    public function normalize(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $clean = str_replace(["\u{00A0}", "\u{202F}", "\u{3000}", "\u{200B}"], ' ', $value);
        $clean = preg_replace('/\s+/u', ' ', $clean);

        return trim((string) $clean);
    }

    /**
     * Encrypt plaintext using AES-256-GCM with 96-bit random nonce, 128-bit auth tag,
     * and domain-bound AAD `{app_slug}:v1:{domain}:{key_version}`.
     * Format: `enc:v1:{keyVersion}:{base64url(nonce||tag||ciphertext)}`
     */
    public function encrypt(?string $plaintext, string $domain = 'default', ?string $version = null): ?string
    {
        $clean = $this->normalize($plaintext);
        if ($clean === '') {
            return null;
        }

        $normalizedDomain = $this->normalizeDomain($domain);
        $keyVersion = $version ?? $this->activeKeyVersion($normalizedDomain);
        $key = $this->resolveBinaryKey($normalizedDomain, 'encryption', $keyVersion);
        $nonce = random_bytes(self::NONCE_LENGTH);
        $aad = $this->buildAad($normalizedDomain, $keyVersion);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $clean,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            $aad,
            self::TAG_LENGTH
        );

        if ($ciphertext === false || strlen($tag) !== self::TAG_LENGTH) {
            throw new RuntimeException('Gagal mengenkripsi data sensitif menggunakan AES-256-GCM.');
        }

        $payload = $this->base64UrlEncode($nonce.$tag.$ciphertext);

        return self::FORMAT_PREFIX.$keyVersion.':'.$payload;
    }

    /**
     * Decrypt AES-256-GCM (v1) ciphertext or legacy Laravel Crypt payload.
     * Returns null if ciphertext is corrupted, tampered, or domain AAD mismatches.
     */
    public function decrypt(?string $ciphertext, string $domain = 'default'): ?string
    {
        if ($ciphertext === null) {
            return null;
        }

        $trimmed = trim($ciphertext);
        if ($trimmed === '') {
            return null;
        }

        $normalizedDomain = $this->normalizeDomain($domain);

        if (str_starts_with($trimmed, self::FORMAT_PREFIX)) {
            return $this->decryptV1($trimmed, $normalizedDomain);
        }

        if ($this->isLegacyLaravelPayload($trimmed)) {
            try {
                return Crypt::decryptString($trimmed);
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * Idempotent encryption: skips re-encryption if already encrypted with active key version.
     */
    public function encryptIfNeeded(?string $value, string $domain = 'default'): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        if ($this->isEncrypted($value)) {
            if (! $this->needsReEncryption($value, $domain)) {
                return $value;
            }

            $decrypted = $this->decrypt($value, $domain);
            if ($decrypted === null) {
                return $value;
            }

            return $this->encrypt($decrypted, $domain);
        }

        return $this->encrypt($value, $domain);
    }

    /**
     * Decrypt ciphertext if encrypted; otherwise return normalized plaintext.
     */
    public function decryptOrPlaintext(?string $value, string $domain = 'default'): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        if ($this->isEncrypted($value)) {
            return $this->decrypt($value, $domain);
        }

        $clean = $this->normalize($value);

        return $clean !== '' ? $clean : null;
    }

    public function isEncrypted(?string $value): bool
    {
        if ($value === null) {
            return false;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return false;
        }

        return str_starts_with($trimmed, self::FORMAT_PREFIX) || $this->isLegacyLaravelPayload($trimmed);
    }

    public function resolveKeyVersion(?string $ciphertext): ?string
    {
        if ($ciphertext === null) {
            return null;
        }

        $trimmed = trim($ciphertext);
        if (str_starts_with($trimmed, self::FORMAT_PREFIX)) {
            $rest = substr($trimmed, strlen(self::FORMAT_PREFIX));
            $parts = explode(':', $rest, 2);

            return isset($parts[0]) && $parts[0] !== '' ? $parts[0] : null;
        }

        if ($this->isLegacyLaravelPayload($trimmed)) {
            return 'v0';
        }

        return null;
    }

    public function needsReEncryption(?string $ciphertext, string $domain = 'default'): bool
    {
        if ($ciphertext === null || trim($ciphertext) === '') {
            return false;
        }

        $currentVersion = $this->resolveKeyVersion($ciphertext);
        if ($currentVersion === null) {
            return true;
        }

        return $currentVersion !== $this->activeKeyVersion($this->normalizeDomain($domain));
    }

    /**
     * Compute HMAC-SHA-256 blind index with domain separation and dedicated key version.
     */
    public function blindIndex(?string $value, string $domain = 'default', ?string $version = null): ?string
    {
        $normalizedDomain = $this->normalizeDomain($domain);
        $clean = $this->decryptOrPlaintext($value, $normalizedDomain);
        if ($clean === null || $clean === '') {
            return null;
        }

        $keyVersion = $version ?? $this->activeBlindIndexKeyVersion($normalizedDomain);
        $key = $this->resolveBinaryKey($normalizedDomain, 'blind_index', $keyVersion);

        return hash_hmac('sha256', $this->appSlug().':'.$normalizedDomain.':'.$clean, $key);
    }

    /**
     * Return all candidate blind index hashes across active and rotated key versions
     * for `WHERE ..._hash IN (...)` lookup compatibility during key rotation.
     *
     * @return list<string>
     */
    public function allBlindIndexes(?string $value, string $domain = 'default'): array
    {
        $normalizedDomain = $this->normalizeDomain($domain);
        $clean = $this->decryptOrPlaintext($value, $normalizedDomain);
        if ($clean === null || $clean === '') {
            return [];
        }

        $hashes = [];
        foreach ($this->availableBlindIndexKeyVersions($normalizedDomain) as $version) {
            $hash = $this->blindIndex($clean, $normalizedDomain, $version);
            if ($hash !== null) {
                $hashes[] = $hash;
            }
        }

        return array_values(array_unique($hashes));
    }

    /**
     * Mask a sensitive value safely for UI lists and logs.
     */
    public function mask(?string $value, string $domain = 'default', int $visiblePrefix = 4, int $visibleSuffix = 4): ?string
    {
        $clean = $this->decryptOrPlaintext($value, $domain);
        if ($clean === null || $clean === '') {
            return null;
        }

        $len = mb_strlen($clean, 'UTF-8');
        if ($len <= ($visiblePrefix + $visibleSuffix)) {
            return str_repeat('*', $len);
        }

        $prefix = $visiblePrefix > 0 ? mb_substr($clean, 0, $visiblePrefix, 'UTF-8') : '';
        $suffix = $visibleSuffix > 0 ? mb_substr($clean, -$visibleSuffix, null, 'UTF-8') : '';
        $maskedLen = min(8, max(2, $len - $visiblePrefix - $visibleSuffix));

        return $prefix.str_repeat('*', $maskedLen).$suffix;
    }

    public function canReveal(?User $user): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        return Gate::forUser($user)->allows('security.sensitive.reveal');
    }

    public function canExport(?User $user): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        return Gate::forUser($user)->allows('security.sensitive.export');
    }

    /**
     * Reveal a decrypted sensitive field for an authorized user and record an immutable
     * `SENSITIVE_ACCESS` audit event.
     *
     * @param  array<string, mixed>  $context
     *
     * @throws AuthorizationException
     */
    public function revealForUser(User $user, ?string $ciphertext, string $domain = 'default', array $context = []): ?string
    {
        if (! $this->canReveal($user)) {
            throw new AuthorizationException('Anda tidak memiliki izin security.sensitive.reveal untuk membuka data sensitif.');
        }

        $normalizedDomain = $this->normalizeDomain($domain);
        $plaintext = $this->decryptOrPlaintext($ciphertext, $normalizedDomain);

        $this->recordSensitiveAccessAudit($user, $normalizedDomain, $plaintext, $context);

        return $plaintext;
    }

    public function activeKeyVersion(string $domain = 'default'): string
    {
        $normalizedDomain = $this->normalizeDomain($domain);
        $domainVersion = config("security.field_encryption.domains.{$normalizedDomain}.active_version");

        if (is_string($domainVersion) && trim($domainVersion) !== '') {
            return trim($domainVersion);
        }

        return (string) config('security.field_encryption.active_version', 'v1');
    }

    public function activeBlindIndexKeyVersion(string $domain = 'default'): string
    {
        $normalizedDomain = $this->normalizeDomain($domain);
        $domainVersion = config("security.field_encryption.domains.{$normalizedDomain}.blind_index_active_version");

        if (is_string($domainVersion) && trim($domainVersion) !== '') {
            return trim($domainVersion);
        }

        return (string) config('security.field_encryption.blind_index_active_version', $this->activeKeyVersion($normalizedDomain));
    }

    /**
     * @return list<string>
     */
    public function availableKeyVersions(string $domain = 'default'): array
    {
        $normalizedDomain = $this->normalizeDomain($domain);
        $active = $this->activeKeyVersion($normalizedDomain);
        $configured = array_keys((array) config("security.field_encryption.domains.{$normalizedDomain}.keys", []));
        $defaultConfigured = array_keys((array) config('security.field_encryption.domains.default.keys', []));
        $cryptoKeys = array_keys($this->parseCryptoKeysMap());
        $keyringKeys = array_keys((array) ($this->loadKeyring()[$normalizedDomain]['encryption'] ?? $this->loadKeyring()[$normalizedDomain] ?? []));

        return array_values(array_unique(array_merge([$active], $configured, $defaultConfigured, $cryptoKeys, $keyringKeys)));
    }

    /**
     * @return list<string>
     */
    public function availableBlindIndexKeyVersions(string $domain = 'default'): array
    {
        $normalizedDomain = $this->normalizeDomain($domain);
        $active = $this->activeBlindIndexKeyVersion($normalizedDomain);
        $configured = array_keys((array) config("security.field_encryption.domains.{$normalizedDomain}.blind_index_keys", []));
        $defaultConfigured = array_keys((array) config('security.field_encryption.domains.default.blind_index_keys', []));
        $keyringKeys = array_keys((array) ($this->loadKeyring()[$normalizedDomain]['blind_index'] ?? []));

        return array_values(array_unique(array_merge([$active], $configured, $defaultConfigured, $keyringKeys)));
    }

    public function buildAad(string $domain, string $keyVersion): string
    {
        return $this->appSlug().':v1:'.$this->normalizeDomain($domain).':'.$keyVersion;
    }

    private function decryptV1(string $ciphertext, string $domain): ?string
    {
        $rest = substr($ciphertext, strlen(self::FORMAT_PREFIX));
        $parts = explode(':', $rest, 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return null;
        }

        [$keyVersion, $encodedPayload] = $parts;
        $raw = $this->base64UrlDecode($encodedPayload);
        if ($raw === null || strlen($raw) <= (self::NONCE_LENGTH + self::TAG_LENGTH)) {
            return null;
        }

        $nonce = substr($raw, 0, self::NONCE_LENGTH);
        $tag = substr($raw, self::NONCE_LENGTH, self::TAG_LENGTH);
        $encryptedBytes = substr($raw, self::NONCE_LENGTH + self::TAG_LENGTH);

        try {
            $key = $this->resolveBinaryKey($domain, 'encryption', $keyVersion);
        } catch (\Throwable) {
            return null;
        }

        $aad = $this->buildAad($domain, $keyVersion);
        $decrypted = openssl_decrypt(
            $encryptedBytes,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            $aad
        );

        return $decrypted === false ? null : $decrypted;
    }

    private function resolveBinaryKey(string $domain, string $purpose, string $version): string
    {
        $keyring = $this->loadKeyring();
        $configSubKey = $purpose === 'blind_index' ? 'blind_index_keys' : 'keys';

        $rawKey = $keyring[$domain][$purpose][$version]
            ?? ($purpose === 'encryption' ? ($keyring[$domain][$version] ?? null) : null)
            ?? config("security.field_encryption.domains.{$domain}.{$configSubKey}.{$version}")
            ?? config("security.field_encryption.domains.default.{$configSubKey}.{$version}")
            ?? $this->resolveCryptoRotationKey($version);

        if (is_string($rawKey) && trim($rawKey) !== '') {
            $cacheKey = 'raw|'.$domain.'|'.$purpose.'|'.$version.'|'.hash('sha256', trim($rawKey));

            return $this->binaryKeyCache[$cacheKey] ??= $this->normalizeKeyMaterial($rawKey, $domain, $purpose, $version);
        }

        if (! config('security.field_encryption.allow_hkdf_fallback', true)) {
            throw new RuntimeException("Kunci enkripsi [{$purpose}] untuk domain [{$domain}] versi [{$version}] tidak dikonfigurasi.");
        }

        $masterMaterial = (string) (config('security.field_encryption.master_key') ?: config('app.key'));
        if ($masterMaterial === '') {
            throw new RuntimeException('Master key material (FIELD_ENCRYPTION_MASTER_KEY / APP_KEY) tidak tersedia.');
        }

        $cacheKey = 'hkdf|'.$domain.'|'.$purpose.'|'.$version.'|'.hash('sha256', $masterMaterial);
        $info = $this->appSlug().":field:{$purpose}:{$domain}:{$version}";

        return $this->binaryKeyCache[$cacheKey] ??= hash_hkdf('sha256', $masterMaterial, 32, $info);
    }

    /**
     * Resolve rotated keys from PLATFORM_CRYPTO_KEYS or APP_PREVIOUS_KEYS.
     */
    private function resolveCryptoRotationKey(string $version): ?string
    {
        $map = $this->parseCryptoKeysMap();
        if (isset($map[$version]) && is_string($map[$version]) && trim($map[$version]) !== '') {
            return trim($map[$version]);
        }

        if (preg_match('/^prev_(\d+)$/', $version, $matches) === 1) {
            $idx = (int) $matches[1];
            $previousKeys = (array) config('app.previous_keys', []);
            if (isset($previousKeys[$idx]) && is_string($previousKeys[$idx]) && trim($previousKeys[$idx]) !== '') {
                return trim($previousKeys[$idx]);
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private function parseCryptoKeysMap(): array
    {
        $configured = config('security.field_encryption.crypto_keys', []);
        $result = [];

        if (is_string($configured) && trim($configured) !== '') {
            $decoded = json_decode($configured, true);
            if (is_array($decoded)) {
                $configured = $decoded;
            } else {
                $pairs = preg_split('/[\r\n,]+/', $configured) ?: [];
                $parsed = [];
                foreach ($pairs as $idx => $entry) {
                    $entry = trim($entry);
                    if ($entry === '') {
                        continue;
                    }
                    if (str_contains($entry, '=')) {
                        [$ver, $keyVal] = explode('=', $entry, 2);
                        $parsed[trim($ver)] = trim($keyVal);
                    } else {
                        $parsed['v'.($idx + 1)] = $entry;
                    }
                }
                $configured = $parsed;
            }
        }

        if (is_array($configured)) {
            foreach ($configured as $ver => $val) {
                if (is_string($val) && trim($val) !== '') {
                    $result[(string) $ver] = trim($val);
                }
            }
        }

        $previousKeys = (array) config('app.previous_keys', []);
        foreach (array_values($previousKeys) as $idx => $prevKey) {
            if (is_string($prevKey) && trim($prevKey) !== '') {
                $result['prev_'.$idx] ??= trim($prevKey);
            }
        }

        return $result;
    }

    private function normalizeKeyMaterial(string $rawKey, string $domain, string $purpose, string $version): string
    {
        $trimmed = trim($rawKey);
        if (str_starts_with($trimmed, 'base64:')) {
            $decoded = base64_decode(substr($trimmed, 7), true);
            if ($decoded !== false && strlen($decoded) >= 32) {
                return substr($decoded, 0, 32);
            }
        }

        if (strlen($trimmed) === 32) {
            return $trimmed;
        }

        return hash_hkdf('sha256', $trimmed, 32, $this->appSlug().":field:norm:{$purpose}:{$domain}:{$version}");
    }

    /**
     * @return array<string, mixed>
     */
    private function loadKeyring(): array
    {
        if ($this->keyringCache !== null) {
            return $this->keyringCache;
        }

        $path = config('security.field_encryption.keyring_path');
        if (! is_string($path) || trim($path) === '' || ! is_file($path) || ! is_readable($path)) {
            return $this->keyringCache = [];
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            return $this->keyringCache = [];
        }

        $decoded = json_decode($contents, true);

        return $this->keyringCache = is_array($decoded) ? $decoded : [];
    }

    private function appSlug(): string
    {
        $configured = config('security.field_encryption.app_slug');
        if (is_string($configured) && trim($configured) !== '') {
            return Str::slug($configured);
        }

        $platformName = (string) config('platform.name', config('app.name', 'xproject'));
        $slug = Str::slug($platformName);

        return $slug !== '' ? $slug : 'xproject';
    }

    private function normalizeDomain(string $domain): string
    {
        $clean = strtolower(trim($domain));

        return $clean !== '' ? $clean : 'default';
    }

    private function isLegacyLaravelPayload(string $value): bool
    {
        if (! str_starts_with($value, 'eyJpdiI6')) {
            return false;
        }

        $decoded = base64_decode($value, true);
        if ($decoded === false) {
            return false;
        }

        $json = json_decode($decoded, true);

        return is_array($json) && isset($json['iv'], $json['value'], $json['mac']);
    }

    private function base64UrlEncode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $encoded): ?string
    {
        $remainder = strlen($encoded) % 4;
        if ($remainder > 0) {
            $encoded .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($encoded, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function recordSensitiveAccessAudit(User $user, string $domain, ?string $plaintext, array $context): void
    {
        $masked = $plaintext !== null ? $this->mask($plaintext, $domain) : null;
        $metadata = array_merge($context, [
            'domain' => $domain,
            'masked_preview' => $masked,
        ]);

        try {
            if (class_exists(UnifiedAuditLogger::class)) {
                app(UnifiedAuditLogger::class)->log(
                    stream: SystemAuditLog::STREAM_SENSITIVE_ACCESS,
                    action: 'sensitive_field.revealed',
                    subject: [
                        'type' => isset($context['subject_type']) ? (string) $context['subject_type'] : null,
                        'id' => isset($context['subject_id']) ? (string) $context['subject_id'] : null,
                        'label' => isset($context['field']) ? (string) $context['field'] : $domain,
                    ],
                    metadata: $metadata,
                    module: 'security',
                    status: 'success',
                    severity: 'warning',
                    actor: $user,
                );

                return;
            }

            if (Schema::hasTable('system_audit_logs')) {
                SystemAuditLog::create([
                    'stream' => 'SENSITIVE_ACCESS',
                    'module' => 'security',
                    'action' => 'sensitive_field.revealed',
                    'status' => 'success',
                    'severity' => 'warning',
                    'actor_id' => $user->id,
                    'actor_type' => User::class,
                    'actor_name' => $user->name,
                    'actor_role' => $user->role_name,
                    'subject_type' => isset($context['subject_type']) ? (string) $context['subject_type'] : null,
                    'subject_id' => isset($context['subject_id']) ? (string) $context['subject_id'] : null,
                    'subject_label' => isset($context['field']) ? (string) $context['field'] : $domain,
                    'metadata' => $metadata,
                    'ip_address' => request()?->ip(),
                    'http_method' => request()?->method(),
                    'request_path' => request()?->path(),
                    'user_agent' => request()?->userAgent(),
                    'occurred_at' => now(),
                ]);
            }
        } catch (\Throwable) {
            // Never leak plaintext in error fallback
        }
    }
}
