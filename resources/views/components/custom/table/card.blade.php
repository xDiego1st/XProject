@props([
    'loading' => true,
    'ready' => true,
    'shimmerRows' => 6,
    'shimmerCols' => 5,
    'loadingTarget' => 'gotoPage, previousPage, nextPage, perPage, order, setTab, switchTab, changeTab, search, textSearch, resetFilter, resetAllFilters',
])

@if (! $ready)
    <x-custom.shimmer.table :rows="$shimmerRows" :cols="$shimmerCols" :with-toolbar="true" />
@else
    <div {{ $attributes->merge(['class' => 'card user-mgmt-card shadow-sm border-0 position-relative']) }}>
        @if ($loading)
            <div wire:loading.delay.shortest wire:target="{{ $loadingTarget }}" style="display: none;" class="table-micro-progress"></div>
            <div wire:loading.delay wire:target="{{ $loadingTarget }}" style="display: none;" class="admin-table-loading-veil" aria-hidden="true"></div>
        @endif
        <div class="card-inner-group">
            {{ $slot }}
        </div>
    </div>
@endif
