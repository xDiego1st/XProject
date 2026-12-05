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

<div class="custom-table-pagination-wrapper w-100" role="navigation" aria-label="Navigasi Halaman Data">
    {{-- Micro Loading Progress Bar (Top Edge with Anti-Premature Protection) --}}
    <div class="custom-pag-loading-bar"
         wire:loading
         wire:target="{{ $loadingTarget }}"
         style="display: none;"
         role="progressbar"
         aria-label="Memuat data halaman...">
        <div class="custom-pag-loading-track"></div>
    </div>

    {{-- DESKTOP & TABLET VIEW (>= 576px / sm) --}}
    <div class="custom-pagination-desktop d-none d-sm-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
        <div class="custom-pagination-info d-flex align-items-center">
            @if ($showInfo)
                @if ($isLengthAware)
                    @if ($totalRecords > 0)
                        <span>
                            Menampilkan <span class="custom-pag-range">{{ number_format($firstItem ?? 0, 0, ',', '.') }}</span>&ndash;<span class="custom-pag-range">{{ number_format($lastItem ?? 0, 0, ',', '.') }}</span>
                            dari <span class="custom-pag-total">{{ number_format($totalRecords, 0, ',', '.') }}</span> data
                            <span class="custom-pag-pages ms-1 text-muted">(Hal. {{ number_format($currentPage, 0, ',', '.') }} / {{ number_format($lastPage, 0, ',', '.') }})</span>
                        </span>
                    @else
                        <span class="text-muted d-inline-flex align-items-center">
                            <em class="icon ni ni-inbox fs-15px me-1 text-secondary"></em>
                            Tidak ada data yang ditampilkan
                        </span>
                    @endif
                @else
                    <span>
                        Halaman <span class="custom-pag-range">{{ $currentPage }}</span>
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
                                    data-bs-title="Lompat langsung ke halaman pertama (Halaman 1)"
                                    aria-label="Halaman Pertama"
                                    title="Lompat langsung ke halaman pertama (Halaman 1)">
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
                                data-bs-title="Buka halaman data sebelumnya"
                                aria-label="Halaman Sebelumnya"
                                title="Buka halaman data sebelumnya">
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
                                data-bs-title="Buka halaman data berikutnya"
                                aria-label="Halaman Berikutnya"
                                title="Buka halaman data berikutnya">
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
                                    data-bs-title="Lompat langsung ke halaman paling akhir (Halaman {{ $lastPage }})"
                                    aria-label="Halaman Terakhir"
                                    title="Lompat langsung ke halaman paling akhir (Halaman {{ $lastPage }})">
                                <em class="icon ni ni-chevrons-right"></em>
                            </button>
                        </li>
                    @endif
                </ul>
            </div>
        @endif

        <div class="custom-pagination-tools d-flex align-items-center gap-2">
            @if ($showJump && $isLengthAware && $lastPage > 1)
                <div class="custom-pag-jump-wrap d-inline-flex align-items-center gap-1.5"
                     wire:key="pag-jump-desktop-{{ $pageName }}-{{ $currentPage }}-{{ $lastPage }}"
                     x-data="paginationJump({{ (int) $currentPage }}, {{ (int) $lastPage }}, '{{ e($pageName) }}')"
                     @click.outside="closeDropdown"
                     @keydown.escape.window="closeDropdown">
                    <span class="custom-pag-label text-muted fs-12px">Hal:</span>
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
                                           placeholder="Cari hal... (1 - {{ number_format($lastPage, 0, ',', '.') }})"
                                           @keydown.enter.prevent="selectOnEnter">
                                </div>
                            </div>

                            <div class="custom-pag-jump-list overflow-y-auto" style="max-height: 180px;">
                                <template x-for="p in filteredPages" :key="p">
                                    <button type="button"
                                            class="custom-pag-jump-item d-flex align-items-center justify-content-between w-100"
                                            :class="itemClass(p)"
                                            @click.prevent="goToPage(p)">
                                        <span>Halaman <strong x-text="p"></strong></span>
                                        <em class="icon ni ni-check text-primary fw-bold" x-show="isCurrentPage(p)"></em>
                                    </button>
                                </template>
                                <div class="p-3 text-center text-muted fs-12px" x-show="hasNoResults">
                                    <em class="icon ni ni-alert-circle me-1"></em> Halaman tidak ditemukan
                                </div>
                            </div>

                            <div class="p-1 px-2 border-top d-flex justify-content-between align-items-center fs-11px text-muted custom-pag-jump-footer">
                                <span>Total {{ number_format($lastPage, 0, ',', '.') }} hal</span>
                                <span class="d-none d-sm-inline">Enter</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if ($showPerPage)
                <div class="custom-pag-perpage d-inline-flex align-items-center gap-1.5"
                     data-bs-toggle="tooltip"
                     data-bs-placement="top"
                     data-bs-title="Atur jumlah baris data yang ditampilkan dalam satu halaman tabel">
                    <span class="custom-pag-label text-muted fs-12px">Tampilkan:</span>
                    <select wire:model.live="{{ $perPageModel }}"
                            class="form-select form-select-sm custom-pag-select"
                            aria-label="Pilih Jumlah Data Per Halaman">
                        @foreach ($perPageOptions as $opt)
                            <option value="{{ $opt }}">{{ $opt }} data</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </div>

    {{-- MOBILE COMPACT VIEW (< 576px / sm) — Touch Targets >= 44x44px --}}
    <div class="d-flex d-sm-none flex-column w-100 gap-2.5 custom-pagination-mobile">
        <div class="custom-pagination-info-mobile text-center">
            @if ($isLengthAware)
                @if ($totalRecords > 0)
                    <div class="small text-muted">
                        Menampilkan <span class="custom-pag-range">{{ number_format($firstItem ?? 0, 0, ',', '.') }}</span>&ndash;<span class="custom-pag-range">{{ number_format($lastItem ?? 0, 0, ',', '.') }}</span>
                        dari <span class="custom-pag-total">{{ number_format($totalRecords, 0, ',', '.') }}</span> data
                    </div>
                @else
                    <div class="small text-muted d-inline-flex align-items-center justify-content-center">
                        <em class="icon ni ni-inbox fs-14px me-1 text-secondary"></em>
                        Tidak ada data
                    </div>
                @endif
            @else
                <div class="small text-muted">
                    Halaman <span class="custom-pag-range">{{ $currentPage }}</span>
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
                    aria-label="Halaman Sebelumnya">
                <em class="icon ni ni-chevron-left me-1"></em>
                <span>Sebelumnya</span>
            </button>

            <div class="custom-pag-badge-mobile flex-shrink-0" aria-current="page">
                @if ($isLengthAware)
                    <span>Hal. <strong>{{ $currentPage }}</strong> / {{ $lastPage }}</span>
                @else
                    <span>Hal. <strong>{{ $currentPage }}</strong></span>
                @endif
            </div>

            <button type="button"
                    class="btn btn-outline-light custom-pag-btn-mobile flex-fill {{ !$hasMorePages ? 'disabled' : '' }}"
                    wire:click.prevent="nextPage('{{ $pageName }}')"
                    wire:loading.attr="disabled"
                    wire:target="{{ $loadingTarget }}"
                    {{ !$hasMorePages ? 'disabled' : '' }}
                    aria-label="Halaman Berikutnya">
                <span>Selanjutnya</span>
                <em class="icon ni ni-chevron-right ms-1"></em>
            </button>
        </div>

        <div class="custom-pag-mobile-tools d-flex align-items-center justify-content-between gap-2 w-100 pt-1">
            @if ($showPerPage)
                <div class="d-inline-flex align-items-center gap-1.5">
                    <span class="small text-muted fs-11px text-uppercase fw-semibold">Tampilkan:</span>
                    <select wire:model.live="{{ $perPageModel }}"
                            class="form-select form-select-sm custom-pag-select"
                            style="min-width: 105px; min-height: 44px;"
                            aria-label="Jumlah Data">
                        @foreach ($perPageOptions as $opt)
                            <option value="{{ $opt }}">{{ $opt }} data</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($showJump && $isLengthAware && $lastPage > 1)
                <div class="custom-pag-jump-wrap d-inline-flex align-items-center gap-1.5"
                     wire:key="pag-jump-mobile-{{ $pageName }}-{{ $currentPage }}-{{ $lastPage }}"
                     x-data="paginationJump({{ (int) $currentPage }}, {{ (int) $lastPage }}, '{{ e($pageName) }}')"
                     @click.outside="closeDropdown"
                     @keydown.escape.window="closeDropdown">
                    <span class="small text-muted fs-11px text-uppercase fw-semibold">Ke:</span>
                    <div class="custom-pag-jump-dropdown position-relative">
                        <button type="button"
                                class="btn btn-sm custom-pag-jump-toggle d-inline-flex align-items-center justify-content-between"
                                style="min-height: 44px; min-width: 64px;"
                                @click="toggleDropdown"
                                :aria-expanded="open"
                                aria-haspopup="true"
                                title="Pilih halaman">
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
                                           placeholder="Cari hal... (1 - {{ number_format($lastPage, 0, ',', '.') }})"
                                           @keydown.enter.prevent="selectOnEnter">
                                </div>
                            </div>

                            <div class="custom-pag-jump-list overflow-y-auto" style="max-height: 180px;">
                                <template x-for="p in filteredPages" :key="p">
                                    <button type="button"
                                            class="custom-pag-jump-item d-flex align-items-center justify-content-between w-100"
                                            :class="itemClass(p)"
                                            @click.prevent="goToPage(p)">
                                        <span>Halaman <strong x-text="p"></strong></span>
                                        <em class="icon ni ni-check text-primary fw-bold" x-show="isCurrentPage(p)"></em>
                                    </button>
                                </template>
                                <div class="p-3 text-center text-muted fs-12px" x-show="hasNoResults">
                                    <em class="icon ni ni-alert-circle me-1"></em> Halaman tidak ditemukan
                                </div>
                            </div>

                            <div class="p-1 px-2 border-top d-flex justify-content-between align-items-center fs-11px text-muted custom-pag-jump-footer">
                                <span>Total {{ number_format($lastPage, 0, ',', '.') }} hal</span>
                                <span>Enter</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script @nonce>
            (function () {
                if (typeof window.paginationJump !== 'function') {
                    window.paginationJump = function (currentPage, lastPage, pageName) {
                        return {
                            open: false,
                            search: '',
                            currentPage: Number(currentPage) || 1,
                            lastPage: Number(lastPage) || 1,
                            pageName: String(pageName || 'page'),
                            toggleDropdown() {
                                this.open = !this.open;
                                if (this.open) {
                                    this.search = '';
                                    this.$nextTick(() => {
                                        if (this.$refs.searchInput) this.$refs.searchInput.focus();
                                    });
                                }
                            },
                            closeDropdown() { this.open = false; },
                            get filteredPages() {
                                const q = String(this.search || '').trim();
                                const results = [];
                                const maxItems = 60;
                                if (!q) {
                                    let start = 1;
                                    let end = Math.min(this.lastPage, maxItems);
                                    if (this.currentPage > 30 && this.lastPage > maxItems) {
                                        start = Math.max(1, this.currentPage - 25);
                                        end = Math.min(this.lastPage, start + maxItems - 1);
                                    }
                                    for (let i = start; i <= end; i++) results.push(i);
                                    return results;
                                }
                                for (let i = 1; i <= this.lastPage; i++) {
                                    if (String(i).includes(q)) {
                                        results.push(i);
                                        if (results.length >= maxItems) break;
                                    }
                                }
                                return results;
                            },
                            get hasNoResults() { return this.filteredPages.length === 0; },
                            isCurrentPage(p) { return Number(p) === this.currentPage; },
                            itemClass(p) { return Number(p) === this.currentPage ? 'is-active' : ''; },
                            goToPage(p) {
                                this.open = false;
                                this.search = '';
                                if (this.$wire && typeof this.$wire.gotoPage === 'function') {
                                    this.$wire.gotoPage(p, this.pageName);
                                }
                            },
                            selectOnEnter() {
                                const num = parseInt(String(this.search || '').trim(), 10);
                                if (!Number.isNaN(num) && num >= 1 && num <= this.lastPage) {
                                    this.goToPage(num);
                                    return;
                                }
                                const list = this.filteredPages;
                                if (list.length > 0) this.goToPage(list[0]);
                            },
                        };
                    };
                }
                const register = () => {
                    if (window.Alpine && typeof window.Alpine.data === 'function') {
                        window.Alpine.data('paginationJump', window.paginationJump);
                    }
                };
                register();
                document.addEventListener('alpine:init', register);
            })();
        </script>
    @endpush
@endonce
