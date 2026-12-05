<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

final class RegisteredFileManifestRegistry
{
    /**
     * @var array<string, callable(): iterable<int, string>>
     */
    private array $resolvers = [];

    /**
     * @param  callable(): iterable<int, string>  $resolver
     */
    public function register(string $key, callable $resolver): void
    {
        $this->resolvers[$key] = $resolver;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->resolvers);
    }

    public function forget(string $key): void
    {
        unset($this->resolvers[$key]);
    }

    /**
     * @return array<int, string>
     */
    public function keys(): array
    {
        return array_keys($this->resolvers);
    }

    /**
     * @return array<int, string>
     */
    public function collectReferencedPaths(): array
    {
        $paths = [];

        foreach ($this->resolvers as $resolver) {
            $resolved = $resolver();

            if (! is_iterable($resolved)) {
                continue;
            }

            foreach ($resolved as $path) {
                if (! is_string($path)) {
                    continue;
                }

                $normalized = ltrim(trim(str_replace('\\', '/', $path)), '/');

                if ($normalized !== '') {
                    $paths[$normalized] = $normalized;
                }
            }
        }

        return array_values($paths);
    }
}
