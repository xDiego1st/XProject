<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

final class DashboardWidgetRegistry
{
    /**
     * @var array<string, DashboardWidgetContract|class-string<DashboardWidgetContract>>
     */
    private array $widgets = [];

    public function __construct(
        private readonly Container $container,
    ) {}

    /**
     * @param  DashboardWidgetContract|class-string<DashboardWidgetContract>  $widget
     */
    public function register(DashboardWidgetContract|string $widget): void
    {
        $instance = $this->resolveWidget($widget);
        $this->widgets[$instance->key()] = $instance;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->widgets);
    }

    /**
     * @return array<int, DashboardWidgetContract>
     */
    public function all(?Authenticatable $user = null): array
    {
        $resolved = [];

        foreach ($this->widgets as $widget) {
            $instance = $this->resolveWidget($widget);
            if ($instance->canView($user)) {
                $resolved[] = $instance;
            }
        }

        usort($resolved, static fn (DashboardWidgetContract $a, DashboardWidgetContract $b): int => $a->order() <=> $b->order());

        return $resolved;
    }

    /**
     * @param  DashboardWidgetContract|class-string<DashboardWidgetContract>  $widget
     */
    private function resolveWidget(DashboardWidgetContract|string $widget): DashboardWidgetContract
    {
        if ($widget instanceof DashboardWidgetContract) {
            return $widget;
        }

        $instance = $this->container->make($widget);

        if (! $instance instanceof DashboardWidgetContract) {
            throw new InvalidArgumentException(sprintf(
                'Dashboard widget [%s] must implement %s.',
                $widget,
                DashboardWidgetContract::class
            ));
        }

        return $instance;
    }
}
