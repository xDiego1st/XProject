<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

final class SidebarCounterRegistry
{
    /**
     * @var array<string, string|callable>
     */
    private array $resolvers = [];

    public function __construct(
        private readonly Container $container,
    ) {}

    /**
     * @param  class-string<SidebarCounterResolverContract>|callable(?Authenticatable, array<string, mixed>): int  $resolver
     */
    public function register(string $key, string|callable $resolver): void
    {
        $this->resolvers[$key] = $resolver;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->resolvers);
    }

    /**
     * @return array<int, string>
     */
    public function keys(): array
    {
        return array_keys($this->resolvers);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function resolve(string $key, ?Authenticatable $user = null, array $context = []): int
    {
        if (! $this->has($key)) {
            return 0;
        }

        $resolver = $this->resolvers[$key];

        if (is_string($resolver)) {
            $instance = $this->container->make($resolver);

            if (! $instance instanceof SidebarCounterResolverContract) {
                throw new InvalidArgumentException(sprintf(
                    'Sidebar counter resolver [%s] must implement %s.',
                    $resolver,
                    SidebarCounterResolverContract::class
                ));
            }

            return max(0, $instance->resolve($user, $context));
        }

        return max(0, (int) $resolver($user, $context));
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, int>
     */
    public function resolveAll(?Authenticatable $user = null, array $context = []): array
    {
        $results = [];

        foreach ($this->keys() as $key) {
            $results[$key] = $this->resolve($key, $user, $context);
        }

        return $results;
    }
}
