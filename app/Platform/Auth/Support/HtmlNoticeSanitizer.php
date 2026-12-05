<?php

declare(strict_types=1);

namespace App\Platform\Auth\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlNoticeSanitizer
{
    /**
     * Allowed HTML tags for the login notice banner.
     *
     * @var array<int, string>
     */
    private const ALLOWED_TAGS = [
        'p',
        'br',
        'strong',
        'b',
        'em',
        'i',
        'u',
        'ul',
        'ol',
        'li',
        'a',
        'h4',
        'h5',
        'h6',
        'span',
        'div',
    ];

    /**
     * Allowed attributes per tag.
     *
     * @var array<string, array<int, string>>
     */
    private const ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'title', 'target', 'rel', 'class'],
        'ul' => ['class'],
        'ol' => ['class'],
        'li' => ['class'],
        'p' => ['class'],
        'div' => ['class'],
        'span' => ['class'],
    ];

    /**
     * Sanitize HTML notice content to prevent XSS while preserving safe formatting.
     */
    public static function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $previousErrors = libxml_use_internal_errors(true);

        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $wrapped = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>'.$html.'</body></html>';
            $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING);

            $body = $dom->getElementsByTagName('body')->item(0);
            if (! $body) {
                return e(strip_tags($html));
            }

            self::sanitizeNodeChildren($body);

            $output = '';
            foreach ($body->childNodes as $child) {
                $output .= $dom->saveHTML($child);
            }

            return trim($output);
        } catch (\Throwable) {
            return e(strip_tags($html));
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }
    }

    private static function sanitizeNodeChildren(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $node) {
            if ($node->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($node);

                continue;
            }

            if ($node->nodeType !== XML_ELEMENT_NODE || ! $node instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($node->tagName);

            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select'], true)) {
                $parent->removeChild($node);

                continue;
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                self::sanitizeNodeChildren($node);
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);

                continue;
            }

            $allowedAttrs = self::ALLOWED_ATTRIBUTES[$tag] ?? [];
            $attributesToRemove = [];

            foreach ($node->attributes as $attribute) {
                $attrName = strtolower($attribute->nodeName);
                if (str_starts_with($attrName, 'on') || ! in_array($attrName, $allowedAttrs, true)) {
                    $attributesToRemove[] = $attribute->nodeName;

                    continue;
                }

                if ($attrName === 'href') {
                    $href = trim($attribute->nodeValue ?? '');
                    if (! self::isSafeHref($href)) {
                        $attributesToRemove[] = $attribute->nodeName;
                    }
                }
            }

            foreach ($attributesToRemove as $attrName) {
                $node->removeAttribute($attrName);
            }

            if ($tag === 'a' && $node->hasAttribute('href')) {
                if (strtolower($node->getAttribute('target')) === '_blank') {
                    $node->setAttribute('rel', 'noopener noreferrer');
                }
            }

            self::sanitizeNodeChildren($node);
        }
    }

    private static function isSafeHref(string $href): bool
    {
        if ($href === '') {
            return false;
        }

        if (str_starts_with($href, '/') && ! str_starts_with($href, '//')) {
            return true;
        }

        if (str_starts_with($href, '#')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https', 'mailto', 'tel'], true);
    }
}
