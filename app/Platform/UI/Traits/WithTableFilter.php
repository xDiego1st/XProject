<?php

declare(strict_types=1);

namespace App\Platform\UI\Traits;

use App\Services\Filter\TableFilterService;
use Illuminate\Database\Eloquent\Builder;

/**
 * WithTableFilter
 *
 * Livewire trait providing reusable filter state management.
 * PHP 8.5 strict property safe: undeclared filter keys are stored in $dynamicFilterValues
 * without ever creating dynamic class properties.
 *
 * Components using this trait MUST implement:
 *   - filterDefinitions(): array   — defines how filter keys map to query conditions
 *   - filterFields(): array        — defines the UI rendering config for the filter panel
 */
trait WithTableFilter
{
    public bool $showFilters = false;

    public array $columnSearch = [];

    public bool $showColumnFilters = false;

    /**
     * Fallback container for undeclared dynamic filter keys (PHP 8.5 compliance).
     *
     * @var array<string, mixed>
     */
    public array $dynamicFilterValues = [];

    /**
     * Boot the filter trait. Called automatically by Livewire.
     */
    public function bootWithTableFilter(): void
    {
        foreach ($this->filterFields() as $field) {
            $key = $field['key'] ?? null;
            if (! is_string($key) || $key === '') {
                continue;
            }

            if (! property_exists($this, $key)) {
                $this->dynamicFilterValues[$key] ??= '';
            }
        }
    }

    /**
     * Mount the filter trait. Call this from the component's mount() method.
     */
    public function mountTableFilter(): void
    {
        $this->loadFilterOptions();
    }

    /**
     * Load filter options for select filters.
     */
    protected function loadFilterOptions(): void
    {
        // Hook for subclasses to populate dynamic filter option arrays
    }

    /**
     * Apply all active filters to the query using TableFilterService.
     */
    protected function applyFilters(Builder $query): Builder
    {
        $filterValues = $this->getFilterValues();
        $definitions = $this->filterDefinitions();

        $query = TableFilterService::apply($query, $filterValues, $definitions);

        if (count($this->columnSearch) > 0) {
            $columnDefinitions = $this->columnFilterFields();
            $query = TableFilterService::applyColumnSearch($query, $this->columnSearch, $columnDefinitions);
        }

        return $query;
    }

    /**
     * Collect current filter values from component properties or $dynamicFilterValues.
     *
     * @return array<string, mixed>
     */
    protected function getFilterValues(): array
    {
        $values = [];

        foreach ($this->filterDefinitions() as $key => $definition) {
            $values[$key] = $this->getFilterValue((string) $key);
        }

        return $values;
    }

    /**
     * Get a single filter value safely without triggering PHP 8.5 dynamic property deprecation.
     */
    protected function getFilterValue(string $key): mixed
    {
        if (property_exists($this, $key)) {
            return $this->{$key};
        }

        return $this->dynamicFilterValues[$key] ?? null;
    }

    /**
     * Toggle filter panel visibility.
     */
    public function toggleFilters(): void
    {
        $this->showFilters = ! $this->showFilters;
    }

    /**
     * Toggle inline column filters visibility.
     */
    public function toggleColumnFilters(): void
    {
        $this->showColumnFilters = ! $this->showColumnFilters;
        if (! $this->showColumnFilters) {
            $this->resetColumnFilters();
        }
    }

    /**
     * Reset inline column filters.
     */
    public function resetColumnFilters(): void
    {
        $this->columnSearch = [];
        if (method_exists($this, 'resetSelect')) {
            $this->resetSelect();
        }
        $this->resetPage();
    }

    /**
     * Reset all filter properties and dispatch Select2 reset.
     */
    public function resetFilter(): void
    {
        $propsToReset = $this->getFilterableProperties();
        if (! empty($propsToReset)) {
            $this->reset($propsToReset);
        }
        $this->dynamicFilterValues = [];

        $this->loadFilterOptions();

        // Reset selection state BEFORE resetting page so selectAllMatching never leaks across filter changes
        if (method_exists($this, 'resetSelect')) {
            $this->resetSelect();
        } else {
            $this->dispatch('resetSelect');
            $this->dispatch('reset-select2');
        }

        $this->dispatch('reset-filter-select2');
        $this->resetPage();
    }

    /**
     * Alias for resetFilter() for backward compatibility.
     */
    public function resetTableFilter(): void
    {
        $this->resetFilter();
    }

    /**
     * Get the list of properties that should be reset when filters are cleared.
     *
     * @return array<int, string>
     */
    protected function getFilterableProperties(): array
    {
        if (method_exists($this, 'filterableProperties')) {
            return $this->filterableProperties();
        }

        $props = ['textSearch', 'columnSearch', 'showColumnFilters'];

        foreach ($this->filterDefinitions() as $key => $definition) {
            if (is_string($key) && property_exists($this, $key)) {
                $props[] = $key;
            }
        }

        foreach ($this->filterFields() as $field) {
            foreach (['key', 'minKey', 'min_key', 'maxKey', 'max_key'] as $fieldPropKey) {
                $candidate = $field[$fieldPropKey] ?? null;
                if (is_string($candidate) && $candidate !== '' && property_exists($this, $candidate)) {
                    $props[] = $candidate;
                }
            }
        }

        return array_values(array_unique($props));
    }

    /**
     * Count the number of active (non-empty) filters.
     */
    public function getActiveFilterCount(): int
    {
        $count = 0;

        foreach ($this->filterDefinitions() as $key => $definition) {
            $value = $this->getFilterValue((string) $key);

            if ($value !== null && $value !== '' && $value !== []) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Hook called when a filter property is updated.
     */
    public function updatedWithTableFilter(string $propertyName): void
    {
        $filterKeys = array_keys($this->filterDefinitions());

        if (in_array($propertyName, $filterKeys, true)
            || str_starts_with($propertyName, 'filter_')
            || str_starts_with($propertyName, 'f_')
            || str_starts_with($propertyName, 'dynamicFilterValues.')
            || str_starts_with($propertyName, 'columnSearch.')) {
            if (method_exists($this, 'resetSelect')) {
                $this->resetSelect();
            }
            $this->resetPage();
        }

        if (method_exists($this, 'onFilterUpdated')) {
            $this->onFilterUpdated($propertyName);
        }
    }

    /**
     * Define how filter keys map to query conditions.
     *
     * @return array<string, mixed>
     */
    abstract protected function filterDefinitions(): array;

    /**
     * Define the UI rendering config for the filter panel.
     *
     * @return array<int, array<string, mixed>>
     */
    abstract public function filterFields(): array;

    /**
     * Define the UI rendering config for the per-column filter row.
     *
     * @return array<int, array<string, mixed>>
     */
    public function columnFilterFields(): array
    {
        return [];
    }
}
