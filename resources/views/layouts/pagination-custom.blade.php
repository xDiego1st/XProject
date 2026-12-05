@php
    $perPageModel = $perPageModel ?? 'perPage';
    $perPageOptions = $perPageOptions ?? [10, 25, 50, 100, 250];
    $showPerPage = $showPerPage ?? true;
    $showInfo = $showInfo ?? true;
    $showJump = $showJump ?? true;
    $showNumbers = $showNumbers ?? true;
    $pageName = $customPageName ?? (method_exists($paginator, 'getPageName') ? $paginator->getPageName() : 'page');

    $isLengthAware = method_exists($paginator, 'total') && method_exists($paginator, 'lastPage');
    $currentPage = method_exists($paginator, 'currentPage') ? $paginator->currentPage() : 1;
    $currentPerPage = method_exists($paginator, 'perPage') ? (int) $paginator->perPage() : (int) ($perPageOptions[0] ?? 10);
    $lastPage = $isLengthAware ? $paginator->lastPage() : ($paginator->hasMorePages() ? $currentPage + 1 : $currentPage);
    $totalRecords = $isLengthAware ? $paginator->total() : null;
    $firstItem = $isLengthAware ? $paginator->firstItem() : null;
    $lastItem = $isLengthAware ? $paginator->lastItem() : null;

    $hasPages = $paginator->hasPages();
    $hasMorePages = $paginator->hasMorePages();
    $onFirstPage = $paginator->onFirstPage();

    $loadingTarget = "gotoPage, previousPage, nextPage, setPage, {$perPageModel}, {$pageName}";

    $compactWindow = [];
    if ($isLengthAware && $lastPage > 1) {
        $windowSize = 1;
        $start = max(1, $currentPage - $windowSize);
        $end = min($lastPage, $currentPage + $windowSize);

        if ($currentPage <= 2) {
            $end = min($lastPage, 3);
        }
        if ($currentPage >= $lastPage - 1) {
            $start = max(1, $lastPage - 2);
        }

        if ($start > 1) {
            $compactWindow[] = 1;
            if ($start > 2) {
                $compactWindow[] = '...';
            }
        }
        for ($p = $start; $p <= $end; $p++) {
            $compactWindow[] = $p;
        }
        if ($end < $lastPage) {
            if ($end < $lastPage - 1) {
                $compactWindow[] = '...';
            }
            $compactWindow[] = $lastPage;
        }
    }
@endphp

<div class="custom-table-pagination-wrapper w-100" role="navigation" aria-label="{{ __('table.pagination.aria_nav') }}">
    {{-- Micro Loading Progress Bar (Top Edge with Anti-Premature Protection) --}}
    <div class="custom-pag-loading-bar"
         wire:loading
         wire:target="{{ $loadingTarget }}"
         style="display: none;"
         role="progressbar"
         aria-label="{{ __('table.pagination.loading') }}">
        <div class="custom-pag-loading-track"></div>
    </div>

    {{-- DESKTOP & TABLET VIEW (>= 576px / sm) --}}
    <div class="custom-pagination-desktop d-none d-sm-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
        <div class="custom-pagination-info d-flex align-items-center">
            @if ($showInfo)
                @if ($isLengthAware)
                    @if ($totalRecords > 0)
                        <span>
                            {{ __('table.pagination.showing') }} <span class="custom-pag-range">{{ format_number($firstItem ?? 0) }}</span>&ndash;<span class="custom-pag-range">{{ format_number($lastItem ?? 0) }}</span>
                            {{ __('table.pagination.of') }} <span class="custom-pag-total">{{ format_number($totalRecords) }}</span> {{ __('table.pagination.entries') }}
                            <span class="custom-pag-pages ms-1 text-muted">({{ __('table.pagination.page_short') }} {{ format_number($currentPage) }} / {{ format_number($lastPage) }})</span>
                        </span>
                    @else
                        <span class="text-muted d-inline-flex align-items-center">
                            <em class="icon ni ni-inbox fs-15px me-1 text-secondary"></em>
                            {{ __('table.pagination.empty_inline') }}
                        </span>
                    @endif
                @else
                    <span>
                        {{ __('table.pagination.page') }} <span class="custom-pag-range">{{ $currentPage }}</span>
                    </span>
                @endif
            @endif
        </div>

        @if ($showNumbers)
            <div class="custom-pagination-nav-container d-flex align-items-center justify-content-center">
                <ul class="custom-pagination-nav d-inline-flex align-items-center mb-0 p-0 list-unstyled">
                    @if ($isLengthAware && $lastPage > 1)
                        <li class="custom-pag-item {{ $onFirstPage ? 'is-disabled' : '' }}">
                            <button type="button"
                                    class="custom-pag-btn custom-pag-btn-edge {{ $onFirstPage ? 'disabled' : '' }}"
                                    wire:click.prevent="gotoPage(1, '{{ $pageName }}')"
                                    wire:loading.attr="disabled"
                                    wire:target="{{ $loadingTarget }}"
                                    {{ $onFirstPage ? 'disabled' : '' }}
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    data-bs-title="{{ __('table.pagination.first_tooltip') }}"
                                    aria-label="{{ __('table.pagination.first_page') }}"
                                    title="{{ __('table.pagination.first_tooltip') }}">
                                <em class="icon ni ni-chevrons-left"></em>
                            </button>
                        </li>
                    @endif

                    <li class="custom-pag-item {{ ($onFirstPage || ($isLengthAware && $lastPage <= 1)) ? 'is-disabled' : '' }}">
                        <button type="button"
                                class="custom-pag-btn {{ ($onFirstPage || ($isLengthAware && $lastPage <= 1)) ? 'disabled' : '' }}"
                                wire:click.prevent="previousPage('{{ $pageName }}')"
                                wire:loading.attr="disabled"
                                wire:target="{{ $loadingTarget }}"
                                {{ ($onFirstPage || ($isLengthAware && $lastPage <= 1)) ? 'disabled' : '' }}
                                data-bs-toggle="tooltip"
                                data-bs-placement="top"
                                data-bs-title="{{ __('table.pagination.prev_tooltip') }}"
                                aria-label="{{ __('table.pagination.prev') }}"
                                title="{{ __('table.pagination.prev_tooltip') }}">
                            <em class="icon ni ni-chevron-left"></em>
                        </button>
                    </li>

                    @if ($isLengthAware)
                        @if ($lastPage <= 1)
                            <li class="custom-pag-item is-active">
                                <button type="button" class="custom-pag-btn is-active" aria-current="page" disabled>1</button>
                            </li>
                        @else
                            @foreach ($compactWindow as $page)
                                @if ($page === '...')
                                    <li class="custom-pag-item is-ellipsis" aria-hidden="true">
                                        <span class="custom-pag-ellipsis">&hellip;</span>
                                    </li>
                                @else
                                    @php $isActive = ($page == $currentPage); @endphp
                                    <li class="custom-pag-item {{ $isActive ? 'is-active' : '' }}">
                                        <button type="button"
                                                class="custom-pag-btn {{ $isActive ? 'is-active' : '' }}"
                                                wire:click.prevent="gotoPage({{ $page }}, '{{ $pageName }}')"
                                                wire:loading.attr="disabled"
                                                wire:target="{{ $loadingTarget }}"
                                                @if ($isActive) aria-current="page" @endif
                                                data-bs-toggle="tooltip"
                                                data-bs-placement="top"
                                                data-bs-title="Buka data pada halaman {{ $page }}"
                                                aria-label="Halaman {{ $page }}"
                                                title="Buka data pada halaman {{ $page }}">
                                            {{ $page }}
                                        </button>
                                    </li>
                                @endif
                            @endforeach
                        @endif
                    @else
                        <li class="custom-pag-item is-active">
                            <span class="custom-pag-btn is-active" aria-current="page">{{ $currentPage }}</span>
                        </li>
                    @endif

                    <li class="custom-pag-item {{ (!$hasMorePages || ($isLengthAware && $lastPage <= 1)) ? 'is-disabled' : '' }}">
                        <button type="button"
                                class="custom-pag-btn {{ (!$hasMorePages || ($isLengthAware && $lastPage <= 1)) ? 'disabled' : '' }}"
                                wire:click.prevent="nextPage('{{ $pageName }}')"
                                wire:loading.attr="disabled"
                                wire:target="{{ $loadingTarget }}"
                                {{ (!$hasMorePages || ($isLengthAware && $lastPage <= 1)) ? 'disabled' : '' }}
                                data-bs-toggle="tooltip"
                                data-bs-placement="top"
                                data-bs-title="{{ __('table.pagination.next_tooltip') }}"
                                aria-label="{{ __('table.pagination.next') }}"
                                title="{{ __('table.pagination.next_tooltip') }}">
                            <em class="icon ni ni-chevron-right"></em>
                        </button>
                    </li>

                    @if ($isLengthAware && $lastPage > 1)
                        <li class="custom-pag-item {{ !$hasMorePages ? 'is-disabled' : '' }}">
                            <button type="button"
                                    class="custom-pag-btn custom-pag-btn-edge {{ !$hasMorePages ? 'disabled' : '' }}"
                                    wire:click.prevent="gotoPage({{ $lastPage }}, '{{ $pageName }}')"
                                    wire:loading.attr="disabled"
                                    wire:target="{{ $loadingTarget }}"
                                    {{ !$hasMorePages ? 'disabled' : '' }}
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    data-bs-title="{{ __('table.pagination.last_tooltip') }}"
                                    aria-label="{{ __('table.pagination.last_page') }}"
                                    title="{{ __('table.pagination.last_tooltip') }}">
                                <em class="icon ni ni-chevrons-right"></em>
                            </button>
                        </li>
                    @endif
                </ul>
            </div>
        @endif

        <div class="custom-pagination-tools d-flex align-items-center gap-2">
            @if ($showJump && $isLengthAware && $lastPage > 1)
                <div class="custom-pag-jump-wrap d-inline-flex align-items-center gap-2"
                     wire:key="pag-jump-desktop-{{ $pageName }}-{{ $currentPage }}-{{ $lastPage }}"
                     x-data="paginationJump({{ (int) $currentPage }}, {{ (int) $lastPage }}, '{{ e($pageName) }}')"
                     @click.outside="closeDropdown"
                     @keydown.escape.window="closeDropdown">
                    <span class="custom-pag-label text-muted fs-12px">{{ __('table.pagination.page_short') }}</span>
                    <div class="custom-pag-jump-dropdown position-relative">
                        <button type="button"
                                class="btn btn-sm custom-pag-jump-toggle d-inline-flex align-items-center justify-content-between"
                                @click="toggleDropdown"
                                :aria-expanded="open"
                                aria-haspopup="true"
                                data-bs-toggle="tooltip"
                                data-bs-placement="top"
                                data-bs-title="Klik untuk mengetik nomor halaman dan melompat langsung"
                                title="Klik untuk mengetik nomor halaman dan melompat langsung">
                            <span class="custom-pag-jump-current fw-bold" x-text="currentPage"></span>
                            <em class="icon ni ni-chevron-down ms-1 fs-11px text-muted"></em>
                        </button>

                        <div class="custom-pag-jump-popover shadow-lg"
                             x-show="open"
                             x-transition
                             style="display: none;">
                            <div class="p-2 border-bottom custom-pag-jump-search-header">
                                <div class="form-control-wrap">
                                    <div class="form-icon form-icon-left sm text-muted">
                                        <em class="icon ni ni-search"></em>
                                    </div>
                                    <input type="text"
                                           x-ref="searchInput"
                                           x-model="search"
                                           inputmode="numeric"
                                           pattern="[0-9]*"
                                           class="form-control form-control-sm form-control-round ps-4 custom-pag-jump-search-input"
                                            placeholder="{{ __('table.pagination.jump_to') }} (1 - {{ format_number($lastPage) }})"
                                            @keydown.enter.prevent="selectOnEnter">
                                </div>
                            </div>

                            <div class="custom-pag-jump-list overflow-y-auto" style="max-height: 180px;">
                                <template x-for="p in filteredPages" :key="p">
                                    <button type="button"
                                            class="custom-pag-jump-item d-flex align-items-center justify-content-between w-100"
                                            :class="itemClass(p)"
                                            @click.prevent="goToPage(p)">
                                        <span>{{ __('table.pagination.page') }} <strong x-text="p"></strong></span>
                                        <em class="icon ni ni-check text-primary fw-bold" x-show="isCurrentPage(p)"></em>
                                    </button>
                                </template>
                                <div class="p-3 text-center text-muted fs-12px" x-show="hasNoResults">
                                    <em class="icon ni ni-alert-circle me-1"></em> {{ __('table.empty_state.default_title') }}
                                </div>
                            </div>

                            <div class="p-1 px-2 border-top d-flex justify-content-between align-items-center fs-11px text-muted custom-pag-jump-footer">
                                <span>{{ __('table.pagination.total_label') }} {{ format_number($lastPage) }}</span>
                                <span class="d-none d-sm-inline">Enter</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if ($showPerPage)
                <div class="custom-pag-perpage d-inline-flex align-items-center gap-2"
                     data-bs-toggle="tooltip"
                     data-bs-placement="top"
                     data-bs-title="{{ __('table.pagination.rows_tooltip') }}">
                    <span class="custom-pag-label text-muted fs-12px">{{ __('table.pagination.rows') }}</span>
                    <div class="custom-pag-s2-wrap"
                         wire:ignore
                         wire:key="pag-perpage-desktop-{{ $pageName }}-{{ $currentPerPage }}"
                         x-data="paginationPerPageSelect('{{ e($perPageModel) }}', {{ $currentPerPage }})">
                        <select x-ref="select"
                                class="form-select form-select-sm custom-pag-select custom-pag-s2-input"
                                data-search="on"
                                aria-label="{{ __('table.pagination.rows') }}">
                            @foreach ($perPageOptions as $opt)
                                <option value="{{ $opt }}" {{ (int) $opt === $currentPerPage ? 'selected' : '' }}>{{ $opt }} {{ __('table.pagination.entries') }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- MOBILE COMPACT VIEW (< 576px / sm) — Touch Targets >= 44x44px --}}
    <div class="d-flex d-sm-none flex-column w-100 gap-2 custom-pagination-mobile">
        <div class="custom-pagination-info-mobile text-center">
            @if ($isLengthAware)
                @if ($totalRecords > 0)
                    <div class="small text-muted">
                        {{ __('table.pagination.showing') }} <span class="custom-pag-range">{{ format_number($firstItem ?? 0) }}</span>&ndash;<span class="custom-pag-range">{{ format_number($lastItem ?? 0) }}</span>
                        {{ __('table.pagination.of') }} <span class="custom-pag-total">{{ format_number($totalRecords) }}</span> {{ __('table.pagination.entries') }}
                    </div>
                @else
                    <div class="small text-muted d-inline-flex align-items-center justify-content-center">
                        <em class="icon ni ni-inbox fs-14px me-1 text-secondary"></em>
                        {{ __('table.pagination.empty_inline') }}
                    </div>
                @endif
            @else
                <div class="small text-muted">
                    {{ __('table.pagination.page') }} <span class="custom-pag-range">{{ $currentPage }}</span>
                </div>
            @endif
        </div>

        <div class="custom-pag-mobile-nav d-flex align-items-center justify-content-between gap-2 w-100">
            <button type="button"
                    class="btn btn-outline-light custom-pag-btn-mobile flex-fill {{ $onFirstPage ? 'disabled' : '' }}"
                    wire:click.prevent="previousPage('{{ $pageName }}')"
                    wire:loading.attr="disabled"
                    wire:target="{{ $loadingTarget }}"
                    {{ $onFirstPage ? 'disabled' : '' }}
                    aria-label="{{ __('table.pagination.prev') }}">
                <em class="icon ni ni-chevron-left me-1"></em>
                <span class="custom-pag-label-full">{{ __('table.pagination.prev') }}</span>
                <span class="custom-pag-label-short">{{ __('table.pagination.prev_short') }}</span>
            </button>

            <div class="custom-pag-badge-mobile flex-shrink-0" aria-current="page">
                @if ($isLengthAware)
                    <span>{{ __('table.pagination.page_short') }} <strong>{{ $currentPage }}</strong> / {{ $lastPage }}</span>
                @else
                    <span>{{ __('table.pagination.page_short') }} <strong>{{ $currentPage }}</strong></span>
                @endif
            </div>

            <button type="button"
                    class="btn btn-outline-light custom-pag-btn-mobile flex-fill {{ !$hasMorePages ? 'disabled' : '' }}"
                    wire:click.prevent="nextPage('{{ $pageName }}')"
                    wire:loading.attr="disabled"
                    wire:target="{{ $loadingTarget }}"
                    {{ !$hasMorePages ? 'disabled' : '' }}
                    aria-label="{{ __('table.pagination.next') }}">
                <span class="custom-pag-label-full">{{ __('table.pagination.next') }}</span>
                <span class="custom-pag-label-short">{{ __('table.pagination.next_short') }}</span>
                <em class="icon ni ni-chevron-right ms-1"></em>
            </button>
        </div>

        <div class="custom-pag-mobile-tools d-flex align-items-center justify-content-between flex-wrap gap-2 w-100 pt-1">
            @if ($showPerPage)
                <div class="d-inline-flex align-items-center gap-2">
                    <span class="small text-muted fs-11px text-uppercase fw-semibold">{{ __('table.pagination.rows') }}</span>
                    <div class="custom-pag-s2-wrap custom-pag-s2-mobile"
                         wire:ignore
                         wire:key="pag-perpage-mobile-{{ $pageName }}-{{ $currentPerPage }}"
                         x-data="paginationPerPageSelect('{{ e($perPageModel) }}', {{ $currentPerPage }})">
                        <select x-ref="select"
                                class="form-select form-select-sm custom-pag-select custom-pag-s2-input"
                                data-search="on"
                                aria-label="{{ __('table.pagination.rows') }}">
                            @foreach ($perPageOptions as $opt)
                                <option value="{{ $opt }}" {{ (int) $opt === $currentPerPage ? 'selected' : '' }}>{{ $opt }} {{ __('table.pagination.entries') }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endif

            @if ($showJump && $isLengthAware && $lastPage > 1)
                <div class="custom-pag-jump-wrap d-inline-flex align-items-center gap-2"
                     wire:key="pag-jump-mobile-{{ $pageName }}-{{ $currentPage }}-{{ $lastPage }}"
                     x-data="paginationJump({{ (int) $currentPage }}, {{ (int) $lastPage }}, '{{ e($pageName) }}')"
                     @click.outside="closeDropdown"
                     @keydown.escape.window="closeDropdown">
                    <span class="small text-muted fs-11px text-uppercase fw-semibold">{{ __('table.pagination.go') }}:</span>
                    <div class="custom-pag-jump-dropdown position-relative">
                        <button type="button"
                                class="btn btn-sm custom-pag-jump-toggle d-inline-flex align-items-center justify-content-between"
                                style="min-height: 44px; min-width: 64px;"
                                @click="toggleDropdown"
                                :aria-expanded="open"
                                aria-haspopup="true"
                                title="{{ __('table.pagination.jump_to') }}">
                            <span class="custom-pag-jump-current fw-bold" x-text="currentPage"></span>
                            <em class="icon ni ni-chevron-down ms-1 fs-11px text-muted"></em>
                        </button>

                        <div class="custom-pag-jump-popover shadow-lg"
                             x-show="open"
                             x-transition
                             style="display: none;">
                            <div class="p-2 border-bottom custom-pag-jump-search-header">
                                <div class="form-control-wrap">
                                    <div class="form-icon form-icon-left sm text-muted">
                                        <em class="icon ni ni-search"></em>
                                    </div>
                                    <input type="text"
                                           x-ref="searchInput"
                                           x-model="search"
                                           inputmode="numeric"
                                           pattern="[0-9]*"
                                           class="form-control form-control-sm form-control-round ps-4 custom-pag-jump-search-input"
                                           placeholder="{{ __('table.pagination.jump_to') }} (1 - {{ format_number($lastPage) }})"
                                           @keydown.enter.prevent="selectOnEnter">
                                </div>
                            </div>

                            <div class="custom-pag-jump-list overflow-y-auto" style="max-height: 180px;">
                                <template x-for="p in filteredPages" :key="p">
                                    <button type="button"
                                            class="custom-pag-jump-item d-flex align-items-center justify-content-between w-100"
                                            :class="itemClass(p)"
                                            @click.prevent="goToPage(p)">
                                        <span>{{ __('table.pagination.page') }} <strong x-text="p"></strong></span>
                                        <em class="icon ni ni-check text-primary fw-bold" x-show="isCurrentPage(p)"></em>
                                    </button>
                                </template>
                                <div class="p-3 text-center text-muted fs-12px" x-show="hasNoResults">
                                    <em class="icon ni ni-alert-circle me-1"></em> {{ __('table.empty_state.default_title') }}
                                </div>
                            </div>

                            <div class="p-1 px-2 border-top d-flex justify-content-between align-items-center fs-11px text-muted custom-pag-jump-footer">
                                <span>{{ __('table.pagination.total_label') }} {{ format_number($lastPage) }}</span>
                                <span>Enter</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
