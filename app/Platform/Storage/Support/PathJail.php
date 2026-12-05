<?php

declare(strict_types=1);

namespace App\Platform\Storage\Support;

use Illuminate\Auth\Access\AuthorizationException;

final class PathJail
{
    /**
     * Normalize and confine a relative path inside the configured root folder.
     *
     * @throws AuthorizationException
     */
    public static function resolve(string $path, ?string $rootFolder = null): string
    {
        $cleanPath = self::normalizeSegmentPath($path);
        $root = self::normalizeRoot($rootFolder);

        if ($root === '') {
            return $cleanPath;
        }

        if ($cleanPath === '') {
            return $root;
        }

        if ($cleanPath === $root || str_starts_with($cleanPath, $root.'/')) {
            return $cleanPath;
        }

        return $root.'/'.$cleanPath;
    }

    /**
     * Validate that a user-supplied relative path or folder identifier contains no traversal attacks.
     *
     * @throws AuthorizationException
     */
    public static function assertSafeRelativePath(string $path): string
    {
        return self::normalizeSegmentPath($path);
    }

    /**
     * Validate that a requested relative path stays within the configured root folder.
     *
     * @throws AuthorizationException
     */
    public static function assertWithinRoot(string $requestedPath, ?string $rootFolder = null): string
    {
        $normalizedRequested = self::normalizeSegmentPath($requestedPath);
        $root = self::normalizeRoot($rootFolder);

        if ($root === '') {
            return $normalizedRequested;
        }

        if ($normalizedRequested === '' || $normalizedRequested === $root) {
            return $root;
        }

        if (str_starts_with($normalizedRequested, $root.'/')) {
            return $normalizedRequested;
        }

        throw new AuthorizationException('Akses direktori di luar root_folder tidak diizinkan.');
    }

    public static function normalizeRoot(?string $rootFolder): string
    {
        if ($rootFolder === null) {
            return '';
        }

        $trimmed = trim(str_replace('\\', '/', $rootFolder));
        if ($trimmed === '' || $trimmed === '/') {
            return '';
        }

        return self::normalizeSegmentPath($trimmed);
    }

    /**
     * @throws AuthorizationException
     */
    private static function normalizeSegmentPath(string $path): string
    {
        if (str_contains($path, "\0")) {
            throw new AuthorizationException('Path mengandung null byte tidak sah.');
        }

        $normalized = str_replace('\\', '/', trim($path));
        if ($normalized === '' || $normalized === '/') {
            return '';
        }

        $parts = explode('/', $normalized);
        $safeParts = [];

        foreach ($parts as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }

            if ($part === '..') {
                throw new AuthorizationException('Path traversal (..) ditolak.');
            }

            $safeParts[] = $part;
        }

        return implode('/', $safeParts);
    }
}
