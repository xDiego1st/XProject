<?php

declare(strict_types=1);

namespace App\Platform\Security;

use Devrabiul\ToastMagic\Facades\ToastMagic;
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

        if (class_exists(ToastMagic::class)) {
            try {
                config(['laravel-toaster-magic.csp_nonce' => $nonce]);
                ToastMagic::nonce($nonce);
            } catch (\Throwable) {
                // Non-fatal if ToastMagic service is not booted yet
            }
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

    /**
     * Inject the active CSP nonce attribute into any executable <script> tags
     * emitted by third-party packages (such as ToastMagic::scripts()) so that
     * external & inline scripts pass strict 'strict-dynamic' CSP without editing vendor/.
     */
    public function injectNonceIntoScriptTags(string $html, ?string $nonce = null): string
    {
        $activeNonce = $nonce ?? $this->current();

        if ($activeNonce === null || $activeNonce === '' || ! str_contains(strtolower($html), '<script')) {
            return $html;
        }

        $escapedNonce = e($activeNonce);

        return (string) preg_replace_callback(
            '/<script(\s+[^>]*?)?>/is',
            static function (array $matches) use ($escapedNonce): string {
                $fullTag = $matches[0];
                $attrs = $matches[1] ?? '';

                if (
                    preg_match('/\btype=["\'](?:application\/(?:ld\+)?json|text\/(?:html|template))["\']/i', $attrs) ||
                    preg_match('/\bnonce\s*=/i', $attrs)
                ) {
                    return $fullTag;
                }

                $trimmedAttrs = ltrim($attrs);

                return $trimmedAttrs === ''
                    ? '<script nonce="'.$escapedNonce.'">'
                    : '<script nonce="'.$escapedNonce.'" '.$trimmedAttrs.'>';
            },
            $html
        );
    }

    public static function renderWithNonce(string $html): string
    {
        return app(self::class)->injectNonceIntoScriptTags($html);
    }

    public function reset(): void
    {
        if (app()->has(self::CONTAINER_KEY)) {
            app()->forgetInstance(self::CONTAINER_KEY);
        }
    }
}
