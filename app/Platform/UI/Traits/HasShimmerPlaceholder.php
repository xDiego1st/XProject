<?php

declare(strict_types=1);

namespace App\Platform\UI\Traits;

use Illuminate\Contracts\View\View;

/**
 * Shimmer placeholder standard for lazy-loaded Livewire child components.
 */
trait HasShimmerPlaceholder
{
    /**
     * Override on components needing custom shimmer dimensions.
     *
     * @return array{rows?: int, cols?: int, withToolbar?: bool, withHeader?: bool, hasAvatar?: bool, hasCheckbox?: bool}
     */
    protected function shimmerPlaceholderConfig(): array
    {
        return [];
    }

    public function placeholder(array $params = []): View
    {
        $cfg = array_merge([
            'rows' => 6,
            'cols' => 5,
            'withToolbar' => true,
            'withHeader' => false,
            'hasAvatar' => false,
            'hasCheckbox' => false,
        ], $this->shimmerPlaceholderConfig());

        return view('components.custom.shimmer.livewire-placeholder', $cfg);
    }
}
