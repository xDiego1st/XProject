<?php

declare(strict_types=1);

namespace App\Platform\UI\Traits;

/**
 * App-Shell First progressive deferred loading standard for Livewire pages.
 * Renders page header & shimmer skeleton immediately on initial mount (<50ms),
 * then hydrates data via wire:init="loadDataInit".
 */
trait WithProgressiveDeferredLoad
{
    public bool $readyToLoad = false;

    public bool $forceDeferInTests = false;

    public function mountWithProgressiveDeferredLoad(): void
    {
        if (app()->runningUnitTests() && ! $this->forceDeferInTests) {
            $this->readyToLoad = true;
        }
    }

    public function loadDataInit(): void
    {
        $this->readyToLoad = true;
    }
}
