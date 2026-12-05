<div
    class="nk-block-between-md g-3 d-flex flex-wrap justify-content-center justify-content-md-between align-items-center">
    <div class="g">
        {{-- flex-wrap: agar tidak meluber keluar card di mobile --}}
        <ul class="pagination pagination-sm flex-wrap justify-content-center justify-content-md-start mb-0">
            {{-- Prev Button --}}
            <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                <button class="page-link"
                    wire:click.prevent="previousPage('{{ $paginator->getPageName() }}')">Prev</button>
            </li>

            @php
                $isLengthAware = method_exists($paginator, 'lastPage');
                $currentPage = $paginator->currentPage();
                if ($isLengthAware) {
                    $lastPage = $paginator->lastPage();
                    $sideLinks = 2;
                    $startPage = max(1, $currentPage - $sideLinks);
                    $endPage = min($lastPage, $currentPage + $sideLinks);
                }
            @endphp

            {{-- Mobile Compact Page Indicator --}}
            @if ($isLengthAware)
                <li class="page-item disabled d-sm-none">
                    <span class="page-link bg-white text-dark fw-bold border-0" style="font-size: 12px;">
                        {{ $currentPage }} / {{ $lastPage }}
                    </span>
                </li>
            @endif

            {{-- First Page & Ellipsis (Tablet & Desktop) --}}
            @if ($isLengthAware && $startPage > 1)
                <li class="page-item d-none d-sm-inline-block">
                    <button class="page-link"
                        wire:click.prevent="gotoPage(1, '{{ $paginator->getPageName() }}')">1</button>
                </li>
                @if ($startPage > 2)
                    <li class="page-item disabled d-none d-sm-inline-block"><span class="page-link"><em class="icon ni ni-more-h"></em></span>
                    </li>
                @endif
            @endif

            {{-- Main Loop Angka (Tablet & Desktop) --}}
            @if ($isLengthAware)
                @for ($page = $startPage; $page <= $endPage; $page++)
                    <li class="page-item d-none d-sm-inline-block {{ $page == $currentPage ? 'active' : '' }}">
                        <button class="page-link {{ $page == $currentPage ? 'text-light' : '' }}"
                            wire:click.prevent="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')">{{ $page }}</button>
                    </li>
                @endfor
            @else
                <li class="page-item active">
                    <span class="page-link text-light">{{ $currentPage }}</span>
                </li>
            @endif

            {{-- Ellipsis & Last Page (Tablet & Desktop) --}}
            @if ($isLengthAware && $endPage < $lastPage)
                @if ($endPage < $lastPage - 1)
                    <li class="page-item disabled d-none d-sm-inline-block"><span class="page-link"><em class="icon ni ni-more-h"></em></span>
                    </li>
                @endif
                <li class="page-item d-none d-sm-inline-block">
                    <button class="page-link"
                        wire:click.prevent="gotoPage({{ $lastPage }}, '{{ $paginator->getPageName() }}')">{{ $lastPage }}</button>
                </li>
            @endif

            {{-- Next Button --}}
            <li class="page-item {{ !$paginator->hasMorePages() ? 'disabled' : '' }}">
                <button class="page-link"
                    wire:click.prevent="nextPage('{{ $paginator->getPageName() }}')">Next</button>
            </li>
        </ul>
    </div>

    {{-- Go To Page - Compact --}}
    @if ($isLengthAware)
        {{-- Hidden input untuk menyimpan state dari Livewire yang tidak di-ignore --}}
        <div class="d-none">
            <input type="hidden" id="hiddenCurrentPage-{{ $this->getId() }}" value="{{ $currentPage }}">
            <input type="hidden" id="hiddenLastPage-{{ $this->getId() }}" value="{{ $lastPage }}">
        </div>

        <div class="g tb-col-lg" wire:ignore wire:key="pagination-goto-container-{{ $this->getId() }}">
            <div class="pagination-goto d-flex justify-content-center justify-content-md-start align-items-center gx-2">
                <div class="small fw-bold text-muted">PAGE</div>
                <div class="pagination-goto-wrap" style="width: 70px;">
                    <select id="goToPage-{{ $this->getId() }}" class="form-select form-select-sm js-select2"
                        data-search="off" data-page-name="{{ $paginator->getPageName() }}">
                        @for ($i = 1; $i <= $lastPage; $i++)
                            <option value="{{ $i }}" {{ $i == $currentPage ? 'selected' : '' }}>
                                {{ $i }}</option>
                        @endfor
                    </select>
                </div>
                <div class="small fw-bold text-muted text-uppercase">OF <span
                        id="paginationLastPage-{{ $this->getId() }}">{{ $lastPage }}</span></div>
            </div>
        </div>
    @endif
</div>



@once
    @push('scripts')
        <script @nonce>
            document.addEventListener('livewire:navigated', function() {
                initPaginationSelect();
            });
            document.addEventListener('DOMContentLoaded', function() {
                initPaginationSelect();
            });

            function initPaginationSelect() {
                if (typeof $ !== 'undefined' && $.fn && $.fn.select2) {
                    $('[id^="goToPage-"]').each(function() {
                        var el = $(this);
                        if (!el.hasClass('select2-hidden-accessible')) {
                            el.select2({
                                minimumResultsForSearch: Infinity,
                                width: '100%',
                                dropdownAutoWidth: true
                            });
                        }
                    });

                    // Gunakan select2:select agar tidak trigger infinite loop saat programmatically change
                    $('[id^="goToPage-"]').off('select2:select').on('select2:select', function(e) {
                        var componentId = this.id.replace('goToPage-', '');
                        var component = Livewire.find(componentId);
                        if (component) {
                            var pageName = $(this).data('page-name') || 'page';
                            component.call('gotoPage', e.params.data.id, pageName);
                        }
                    });
                }
            }

            document.addEventListener('livewire:initialized', function() {
                Livewire.hook('morph.updated', function({
                    component,
                    el
                }) {
                    if (typeof $ !== 'undefined') {
                        initPaginationSelect();

                        var id = component.id;
                        var hiddenCurrent = $('#hiddenCurrentPage-' + id);
                        var hiddenLast = $('#hiddenLastPage-' + id);

                        if (hiddenCurrent.length) {
                            var currentPage = hiddenCurrent.val();
                            var selectEl = $('#goToPage-' + id);
                            if (selectEl.length && selectEl.val() != currentPage) {
                                selectEl.val(currentPage).trigger('change.select2');
                            }
                        }

                        if (hiddenLast.length) {
                            var lastPage = hiddenLast.val();
                            var lastPageEl = $('#paginationLastPage-' + id);
                            if (lastPageEl.length && lastPageEl.text() != lastPage) {
                                lastPageEl.text(lastPage);
                            }
                        }
                    }
                });
            });
        </script>
    @endpush
@endonce
