<?php

declare(strict_types=1);

namespace App\Traits;

use App\Services\ShortUrlService;
use Carbon\CarbonInterface;

trait HasShortUrl
{
    /**
     * Pendekkan URL penuh dengan validasi keamanan URL.
     */
    public function shortUrlFromUrl(string $url, bool $forceNew = false, ?CarbonInterface $expiresAt = null): string
    {
        return ShortUrlService::shorten($url, $expiresAt, auth()->id(), $forceNew);
    }

    /**
     * Pendekkan URL dari sebuah named route.
     *
     * @param  array<string, mixed>  $params
     */
    public function shortUrlRoute(
        string $routeName,
        array $params = [],
        bool $absolute = true,
        bool $forceNew = false,
        ?CarbonInterface $expiresAt = null
    ): string {
        $fullUrl = route($routeName, $params, $absolute);

        return $this->shortUrlFromUrl($fullUrl, $forceNew, $expiresAt);
    }

    /**
     * Helper internal untuk selalu membuat kode pendek baru (tanpa memakai cache duplikat).
     */
    protected function makeFreshShortUrl(string $url, ?CarbonInterface $expiresAt = null): string
    {
        return ShortUrlService::shorten($url, $expiresAt, auth()->id(), true);
    }
}
