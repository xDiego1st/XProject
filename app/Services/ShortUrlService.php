<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ShortUrl;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Security\UrlSafetyValidator;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class ShortUrlService
{
    public static function isEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.short_urls.enabled', true)) {
            return false;
        }

        return app(FeatureFlagService::class)->isEnabled('module.short_urls', $user);
    }

    public static function shorten(
        string $url,
        ?CarbonInterface $expiresAt = null,
        ?int $createdBy = null,
        bool $forceNew = false
    ): string {
        $actor = auth()->user();
        if (! static::isEnabled($actor instanceof User ? $actor : null)) {
            throw new RuntimeException('Layanan Short URL sedang dinonaktifkan.');
        }

        $normalizedUrl = trim($url);
        if (! static::isSafeTargetUrl($normalizedUrl)) {
            throw new InvalidArgumentException('URL target tidak aman atau ditolak oleh kebijakan keamanan SSRF/XSS.');
        }

        if (! Schema::hasTable('short_urls')) {
            throw new RuntimeException('Tabel short_urls belum tersedia.');
        }

        if (! $forceNew) {
            $existing = ShortUrl::query()
                ->where('original_url', $normalizedUrl)
                ->active()
                ->first();

            if ($existing) {
                return url('/s/'.$existing->code);
            }
        }

        $code = Str::random(6);
        while (ShortUrl::query()->where('code', $code)->exists()) {
            $code = Str::random(6);
        }

        $resolvedCreatorId = $createdBy;
        if ($resolvedCreatorId === null && $actor instanceof User) {
            $resolvedCreatorId = (int) $actor->getKey();
        }

        ShortUrl::query()->create([
            'code' => $code,
            'original_url' => $normalizedUrl,
            'clicks_count' => 0,
            'created_by' => $resolvedCreatorId,
            'expires_at' => $expiresAt,
        ]);

        return url('/s/'.$code);
    }

    public static function generate(
        string $url,
        ?CarbonInterface $expiresAt = null,
        ?int $createdBy = null,
        bool $forceNew = false
    ): string {
        return static::shorten($url, $expiresAt, $createdBy, $forceNew);
    }

    public static function resolve(string $code): ?string
    {
        if (! static::isEnabled()) {
            return null;
        }

        $trimmedCode = trim($code);
        if ($trimmedCode === '' || ! Schema::hasTable('short_urls')) {
            return null;
        }

        $record = ShortUrl::query()->where('code', $trimmedCode)->first();
        if (! $record instanceof ShortUrl) {
            return null;
        }

        if ($record->isExpired()) {
            return null;
        }

        $targetUrl = trim((string) $record->original_url);
        if (! static::isSafeTargetUrl($targetUrl)) {
            return null;
        }

        ShortUrl::query()->whereKey($record->getKey())->increment('clicks_count');

        return $targetUrl;
    }

    public static function isSafeTargetUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return false;
        }

        if (str_starts_with($url, '//') || str_starts_with($url, '/\\') || str_starts_with($url, '\\')) {
            return false;
        }

        // Relative application path (e.g. /dashboard, /forms/1)
        if (str_starts_with($url, '/')) {
            return UrlSafetyValidator::isInternalSafeUrl($url);
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $rawHost = trim((string) ($parts['host'] ?? ''));
        if ($rawHost === '') {
            return false;
        }

        $host = trim($rawHost, '[]');
        $lowerHost = strtolower(rtrim($host, '.'));

        if ($lowerHost === ''
            || in_array($lowerHost, ['localhost', 'localhost.localdomain', 'ip6-localhost', 'ip6-loopback', '169.254.169.254'], true)
            || str_ends_with($lowerHost, '.local')
            || str_ends_with($lowerHost, '.internal')
            || str_ends_with($lowerHost, '.localhost')
        ) {
            return false;
        }

        // Reject any private, loopback, link-local, CGNAT, or reserved IP literal unconditionally
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (! UrlSafetyValidator::isPublicIp($host)) {
                return false;
            }
        }

        if (UrlSafetyValidator::isSafeExternalUrl($url)) {
            return true;
        }

        $appHost = strtolower((string) (parse_url((string) config('app.url'), PHP_URL_HOST) ?? ''));
        if ($appHost !== ''
            && ! in_array($appHost, ['localhost', '127.0.0.1', '::1'], true)
            && UrlSafetyValidator::isInternalSafeUrl($url, $appHost)
        ) {
            return true;
        }

        return false;
    }
}
