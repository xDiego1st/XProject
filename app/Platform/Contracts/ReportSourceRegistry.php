<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

use App\Models\User;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

final class ReportSourceRegistry
{
    /**
     * @var array<string, ReportSourceContract|class-string<ReportSourceContract>>
     */
    private array $sources = [];

    public function __construct(
        private readonly Container $container,
    ) {}

    /**
     * @param  ReportSourceContract|class-string<ReportSourceContract>  $source
     */
    public function register(ReportSourceContract|string $source): void
    {
        $instance = $this->resolve($source);
        $this->sources[$instance->key()] = $instance;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->sources);
    }

    public function get(string $key): ?ReportSourceContract
    {
        if (! isset($this->sources[$key])) {
            return null;
        }

        return $this->resolve($this->sources[$key]);
    }

    /**
     * @return array<string, ReportSourceContract>
     */
    public function authorizedFor(User $user): array
    {
        $result = [];
        foreach ($this->sources as $key => $source) {
            $instance = $this->resolve($source);
            if ($instance->canAccess($user)) {
                $result[$key] = $instance;
            }
        }

        return $result;
    }

    /**
     * @param  ReportSourceContract|class-string<ReportSourceContract>  $source
     */
    private function resolve(ReportSourceContract|string $source): ReportSourceContract
    {
        if ($source instanceof ReportSourceContract) {
            return $source;
        }

        $instance = $this->container->make($source);
        if (! $instance instanceof ReportSourceContract) {
            throw new InvalidArgumentException(sprintf(
                'Report source [%s] must implement %s.',
                $source,
                ReportSourceContract::class
            ));
        }

        return $instance;
    }
}
