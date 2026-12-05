<?php

declare(strict_types=1);

namespace App\Platform\Security;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;

class CspNonceService
{
    public const CONTAINER_KEY = 'csp-nonce';

    public const REQUEST_ATTRIBUTE = 'csp_nonce';

    public function generate(?Request $request = null): string
    {
        $nonce = base64_encode(random_bytes(16));

        app()->instance(self::CONTAINER_KEY, $nonce);

        if ($request instanceof Request) {
            $request->attributes->set(self::REQUEST_ATTRIBUTE, $nonce);
        }

        if (class_exists(Vite::class)) {
            Vite::useCspNonce($nonce);
        }

        return $nonce;
    }

    public function current(): ?string
    {
        if (! app()->has(self::CONTAINER_KEY)) {
            return null;
        }

        $nonce = app(self::CONTAINER_KEY);

        return is_string($nonce) && $nonce !== '' ? $nonce : null;
    }

    public function ensure(?Request $request = null): string
    {
        return $this->current() ?? $this->generate($request);
    }

    public function reset(): void
    {
        if (app()->has(self::CONTAINER_KEY)) {
            app()->forgetInstance(self::CONTAINER_KEY);
        }
    }
}
