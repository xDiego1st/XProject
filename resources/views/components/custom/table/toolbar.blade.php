@props([
    'showSearch' => true,
    'searchModel' => 'search',
    'searchPlaceholder' => null,
    'showFilter' => true,
    'filterActiveCount' => 0,
    'filterTarget' => 'showFilters',
    'showDisplay' => true,
    'perPage' => 10,
    'showOptions' => [10, 25, 50, 100, 250],
    'order' => 'desc',
    'showOrder' => true,
])

@php
    $initialOpen = isset($this) && ! empty(data_get($this, $searchModel));
    $resolvedSearchPlaceholder = $searchPlaceholder !== null
        ? ui_trans((string) $searchPlaceholder)
        : __('table.toolbar.search_placeholder');
@endphp

@once
    @push('scripts')
        <script @nonce>
            (function () {
                if (typeof window.tableToolbarSearch !== 'function') {
                    window.tableToolbarSearch = function (wire, modelName, initialShow) {
                        return {
                            showSearch: Boolean(initialShow),
                            toggleSearch() {
                                this.showSearch = !this.showSearch;
                                if (this.showSearch) {
                                    this.$nextTick(() => {
                                        if (this.$refs.tableSearchInput) {
                                            this.$refs.tableSearchInput.focus();
                                        }
                                    });
                                }
                            },
                            clearAndCloseSearch() {
                                this.showSearch = false;
                                if (wire && typeof wire.set === 'function' && modelName) {
                                    wire.set(modelName, '');
                                }
                            },
                        };
                    };
                }
                const register = () => {
                    if (window.Alpine && typeof window.Alpine.data === 'function') {
                        window.Alpine.data('tableToolbarSearch', window.tableToolbarSearch);
                    }
                };
                register();
                document.addEventListener('alpine:init', register);
            })();
        </script>
    @endpush
@endonce

<div class="card-inner position-relative py-3 border-bottom table-toolbar-wrap"
     x-data="tableToolbarSearch($wire, '{{ e($searchModel) }}', {{ $initialOpen ? 'true' : 'false' }})">
    <div class="card-title-group flex-wrap gap-2 align-items-center justify-content-between">
        {{-- Sisi Kiri: Slot Left (Bulk Actions / Navigation / Custom) --}}
        <div class="card-tools table-toolbar-left min-w-0">
            @if (isset($left))
                <div class="d-flex align-items-center gap-2 flex-wrap table-toolbar-left-inner">
                    {{ $left }}
                </div>
            @endif
        </div>

        {{-- Sisi Kanan: Search, Filter, Display Settings & Action Tools --}}
        <div class="card-tools table-toolbar-right ms-auto">
            <div class="d-flex align-items-center gap-1">
                @if (isset($right))
                    {{ $right }}
                @endif

                @if ($showSearch)
                    <button type="button"
                        class="btn btn-icon btn-trigger {{ $initialOpen ? 'text-primary bg-primary-dim' : 'text-secondary' }}"
                        @click.prevent="toggleSearch"
                        data-bs-toggle="tooltip"
                        data-bs-placement="top"
                        data-bs-title="{{ app()->getLocale() === 'en' ? 'Toggle quick keyword search bar' : 'Buka atau tutup kolom pencarian cepat berdasarkan kata kunci' }}"
                        title="{{ app()->getLocale() === 'en' ? 'Toggle quick keyword search bar' : 'Buka atau tutup kolom pencarian cepat berdasarkan kata kunci' }}"
                        aria-label="{{ __('common.actions.search') }}">
                        <em class="icon ni ni-search fs-16px"></em>
                    </button>
                @endif

                @if ($showFilter)
                    <button type="button"
                        @click.prevent="{{ $filterTarget }} = !{{ $filterTarget }}"
                        class="btn btn-icon btn-trigger position-relative {{ $filterActiveCount > 0 ? 'text-primary bg-primary-dim' : 'text-secondary' }}"
                        data-bs-toggle="tooltip"
                        data-bs-placement="top"
                        data-bs-title="{{ app()->getLocale() === 'en' ? 'Open filter panel to filter records by category/column' : 'Buka panel penyaringan spesifik untuk menyaring data per kategori/kolom' }}"
                        title="{{ app()->getLocale() === 'en' ? 'Open filter panel to filter records by category/column' : 'Buka panel penyaringan spesifik untuk menyaring data per kategori/kolom' }}"
                        aria-label="{{ __('table.toolbar.filter_aria') }}">
                        <em class="icon ni ni-filter fs-16px"></em>
                        @if ($filterActiveCount > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge bg-danger p-0 d-inline-flex align-items-center justify-content-center"
                                style="width: 18px; height: 18px; min-width: 18px; min-height: 18px; border-radius: 50% !important; font-size: 9px; font-weight: 700; line-height: 1;">
                                {{ $filterActiveCount }}
                            </span>
                        @endif
                    </button>
                @endif

                @if ($showDisplay)
                    <div class="dropdown">
                        <a href="#" class="btn btn-icon btn-trigger text-secondary"
                            data-bs-toggle="dropdown"
                            data-tooltip="Atur jumlah baris per halaman dan urutan waktu terbaru/terlama"
                            data-bs-placement="top"
                            aria-label="Pengaturan Tampilan Tabel">
                            <em class="icon ni ni-setting fs-16px"></em>
                        </a>
                        <div class="dropdown-menu dropdown-menu-xs dropdown-menu-end shadow-sm" style="border-radius: 12px;">
                            <ul class="link-check border-bottom pb-1 mb-1">
                                <li>
                                    <span class="text-muted fs-11px fw-bold text-uppercase px-3">{{ app()->getLocale() === 'en' ? 'Show Rows' : 'Tampilkan Baris' }}</span>
                                </li>
                                @foreach ($showOptions as $s)
                                    <li class="{{ $perPage == $s ? 'active' : '' }}">
                                        <a href="#" wire:click.prevent="$set('perPage', {{ $s }})">
                                            {{ $s }} {{ app()->getLocale() === 'en' ? 'Rows' : 'Baris' }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                            @if ($showOrder)
                                <ul class="link-check">
                                    <li>
                                        <span class="text-muted fs-11px fw-bold text-uppercase px-3">{{ app()->getLocale() === 'en' ? 'Sort Order' : 'Urutan Waktu' }}</span>
                                    </li>
                                    <li class="{{ $order === 'desc' ? 'active' : '' }}">
                                        <a href="#" wire:click.prevent="$set('order', 'desc')">
                                            {{ app()->getLocale() === 'en' ? 'Newest (DESC)' : 'Terbaru (DESC)' }}
                                        </a>
                                    </li>
                                    <li class="{{ $order === 'asc' ? 'active' : '' }}">
                                        <a href="#" wire:click.prevent="$set('order', 'asc')">
                                            {{ app()->getLocale() === 'en' ? 'Oldest (ASC)' : 'Terlama (ASC)' }}
                                        </a>
                                    </li>
                                </ul>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if ($showSearch)
        <div class="w-100 mt-2 pt-2 border-top" x-show="showSearch" x-transition x-cloak>
            <div class="form-control-wrap position-relative w-100">
                <div class="form-icon form-icon-left text-primary ps-2">
                    <em class="icon ni ni-search fs-18px"></em>
                </div>
                <input type="text" x-ref="tableSearchInput"
                    wire:model.live.debounce.350ms="{{ $searchModel }}"
                    class="form-control form-control-md rounded-pill ps-5 pe-5 border-primary shadow-sm bg-body w-100"
                    placeholder="{{ $resolvedSearchPlaceholder }}"
                    @keydown.escape="clearAndCloseSearch">
                <button type="button"
                    @click.prevent="clearAndCloseSearch"
                    class="btn btn-icon btn-sm text-muted position-absolute end-0 top-50 translate-middle-y me-2 rounded-circle hover-text-danger"
                    style="width: 28px; height: 28px; z-index: 5;"
                    data-bs-toggle="tooltip"
                    data-bs-placement="top"
                    data-bs-title="{{ app()->getLocale() === 'en' ? 'Clear keyword and close search (Esc)' : 'Hapus kata kunci dan tutup kotak pencarian (Esc)' }}"
                    title="{{ app()->getLocale() === 'en' ? 'Clear keyword and close search (Esc)' : 'Hapus kata kunci dan tutup kotak pencarian (Esc)' }}"
                    aria-label="{{ __('common.actions.close') }}">
                    <em class="icon ni ni-cross fs-16px"></em>
                </button>
            </div>
        </div>
    @endif
</div>
