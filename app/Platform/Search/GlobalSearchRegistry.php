<?php

declare(strict_types=1);

namespace App\Platform\Search;

use App\Models\User;
use App\Platform\Contracts\GlobalSearchProviderContract;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

final class GlobalSearchRegistry
{
    /**
     * @var array<string, GlobalSearchProviderContract|class-string<GlobalSearchProviderContract>>
     */
    private array $providers = [];

    public function __construct(
        private readonly Container $container,
    ) {}

    /**
     * @param  GlobalSearchProviderContract|class-string<GlobalSearchProviderContract>  $provider
     */
    public function register(GlobalSearchProviderContract|string $provider): void
    {
        $instance = $this->resolve($provider);
        $this->providers[$instance->key()] = $instance;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->providers);
    }

    /**
     * @return array<int, GlobalSearchProviderContract>
     */
    public function authorizedProviders(User $user): array
    {
        $list = [];
        foreach ($this->providers as $provider) {
            $instance = $this->resolve($provider);
            if ($instance->canSearch($user)) {
                $list[] = $instance;
            }
        }

        usort($list, static fn (GlobalSearchProviderContract $a, GlobalSearchProviderContract $b): int => $a->order() <=> $b->order());

        return $list;
    }

    /**
     * @return array<int, array{key: string, label: string, items: array<int, array{title: string, subtitle: string, url: string, icon: string, category: string}>}>
     */
    public function search(string $query, User $user, int $perProviderLimit = 5): array
    {
        $trimmed = trim($query);
        $groups = [];

        foreach ($this->authorizedProviders($user) as $provider) {
            $items = $provider->search($trimmed, $user, $perProviderLimit);
            if ($items !== []) {
                $groups[] = [
                    'key' => $provider->key(),
                    'label' => $provider->label(),
                    'items' => array_slice($items, 0, $perProviderLimit),
                ];
            }
        }

        return $groups;
    }

    /**
     * @param  GlobalSearchProviderContract|class-string<GlobalSearchProviderContract>  $provider
     */
    private function resolve(GlobalSearchProviderContract|string $provider): GlobalSearchProviderContract
    {
        if ($provider instanceof GlobalSearchProviderContract) {
            return $provider;
        }

        $instance = $this->container->make($provider);
        if (! $instance instanceof GlobalSearchProviderContract) {
            throw new InvalidArgumentException(sprintf(
                'Global search provider [%s] must implement %s.',
                $provider,
                GlobalSearchProviderContract::class
            ));
        }

        return $instance;
    }
}
