{{--
    Reusable Table Filter Panel — Modern Premium Design

    Usage:
    @if ($showFilters)
        <x-custom.table.filter-panel
            :filterFields="$this->filterFields()"
            title="Filter Wilayah Pendataan"
            icon="ni-setting-alt-fill" />
    @endif

    Supported field types:
    - text:         Standard text input with wire:model.live.debounce
    - select2:      Select2 dropdown (requires wire:ignore, uses setSelectBox JS)
    - select:       Native HTML select (supports array of strings OR key-value arrays)
    - boolean:      Yes/No select
    - select2-pluck: Select2 from flat array of strings

    Filter field definition:
    [
        'key'         => 'f_status',
        'label'       => 'Status',
        'type'        => 'select2',
        'options'     => 'statusOptions',
        'optionValue' => 'value',
        'optionLabel' => 'label',
        'placeholder' => 'Semua Status',
        'col'         => 'col-md-3 col-sm-6',
        'debounce'    => '350ms',
    ]
--}}

@props([
    'filterFields' => [],
    'title' => 'Filter Data',
    'icon' => 'ni-setting-alt-fill',
])

<x-custom.table.filter-panel-styles />

@once
    @push('styles')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css" integrity="sha384-RkASv+6KfBMW9eknReJIJ6b3UnjKOKC5bOUaNgIY778NFbQ8MtWq9Lr/khUgqtTt" crossorigin="anonymous">
    @endpush
    @push('scripts')
        <script @nonce src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js" integrity="sha384-5JqMv4L/Xa0hfvtF06qboNdhvuYXUku9ZrhZh3bSk8VXF0A/RuSLHpLsSV9Zqhl6" crossorigin="anonymous" data-navigate-once></script>
    @endpush
@endonce

<div class="d-md-none warga-filter-backdrop" @click="closeWargaFilters($data, $wire)"></div>
<div class="warga-filter-container" wire:key="filter-panel-{{ $this->getId() ?? 'default' }}" x-data
    x-init="hydrateFilterPanelSelect2($el)">

    <!-- Mobile Drag Pull Handle -->
    <div class="d-md-none text-center pb-2">
        <span class="d-inline-block rounded-pill" style="width: 40px; height: 5px; background: #cbd5e1;"></span>
    </div>

    {{-- Livewire Loading Progress Bar (full-width at bottom) --}}
    <div wire:loading.delay.shortest wire:target="resetFilter, $refresh" style="display: none;" class="warga-filter-loading-bar">
        <div class="warga-filter-loading-progress"></div>
    </div>

    {{-- Header --}}
    <div class="warga-filter-header">
        <div class="warga-filter-header-title">
            <em class="icon ni {{ $icon }}"></em> {{ ui_trans((string) $title) }}
            @if (method_exists($this, 'getActiveFilterCount') && $this->getActiveFilterCount() > 0)
                <span class="warga-filter-count">{{ $this->getActiveFilterCount() }}</span>
            @endif
        </div>
        <button type="button"
            @click.prevent="closeWargaFilters($data, $wire)"
            class="btn btn-sm btn-icon btn-outline-light text-muted rounded-circle shadow-none btn-close-filter d-inline-flex align-items-center justify-content-center"
            style="width: 36px; height: 36px; min-width: 36px; min-height: 36px; padding: 0 !important; line-height: 1 !important;"
            data-bs-toggle="tooltip"
            data-bs-placement="left"
            data-bs-title="{{ __('table.filter_panel.close') }}"
            title="{{ __('table.filter_panel.close') }}">
            <em class="icon ni ni-cross" style="font-size: 18px; line-height: 1; margin: 0; display: block;"></em>
        </button>
    </div>

    {{-- Filter Fields --}}
    <div class="row g-2">
        @foreach ($filterFields as $field)
            @php
                $key = $field['key'];
                $label = ui_trans((string) ($field['label'] ?? ucwords(str_replace(['f_', 'filter_', '_'], ['', '', ' '], $key))));
                $type = $field['type'] ?? 'text';
                $placeholder = isset($field['placeholder'])
                    ? ui_trans((string) $field['placeholder'])
                    : __('table.filter_panel.all').' '.$label;
                $col = $field['col'] ?? 'col-md-3 col-sm-6';
                $debounce = $field['debounce'] ?? '350ms';
                $selectId = $field['selectId'] ?? "{$key}_select_{$this->getId()}";
                $modelBinding = property_exists($this, $key) ? $key : "dynamicFilterValues.{$key}";
                $currentFilterValue = property_exists($this, $key) ? ($this->{$key} ?? '') : ($this->dynamicFilterValues[$key] ?? '');
            @endphp

            <div class="{{ $col }}">
                <div class="form-group">
                    <label class="warga-filter-label d-inline-flex align-items-center gap-1">
                        <span>{{ $label }}</span>
                        @if (! empty($field['tooltip'] ?? $field['hint'] ?? null))
                            <x-custom.tooltip-hint :text="$field['tooltip'] ?? $field['hint']" />
                        @endif
                    </label>
                    <div class="form-control-wrap">

                        @if ($type === 'text')
                            {{-- ─── Text Input ─────────────────────────── --}}
                            <input type="text" wire:model="{{ $modelBinding }}" wire:keydown.enter="$refresh"
                                class="form-control form-control-sm form-focus-none warga-filter-input"
                                placeholder="{{ $placeholder }}">
                        @elseif ($type === 'date')
                            {{-- ─── Date Picker (Flatpickr) ────────────── --}}
                            @php
                                $dateMode = $field['mode'] ?? 'single';
                            @endphp
                            <div class="form-control-wrap" wire:ignore>
                                <div class="form-icon form-icon-right"><em class="icon ni ni-calendar-alt"></em></div>
                                <input type="text"
                                    x-data="flatpickrFilterComponent({ wire: $wire, key: '{{ $modelBinding }}', dateMode: '{{ $dateMode }}' })"
                                    class="form-control form-control-sm form-focus-none warga-filter-input"
                                    placeholder="{{ $placeholder }}"
                                    style="padding-right: 2rem; cursor: pointer;">
                            </div>
                        @elseif ($type === 'select2')
                            {{-- ─── Select2 Dropdown ───────────────────── --}}
                            @php
                                $optionsProp = $field['options'] ?? null;
                                if ($optionsProp) {
                                    if (is_array($optionsProp)) {
                                        $items = $optionsProp;
                                    } elseif (is_string($optionsProp) && method_exists($this, $optionsProp)) {
                                        $items = $this->{$optionsProp}();
                                    } elseif (is_string($optionsProp) && property_exists($this, $optionsProp)) {
                                        $items = $this->{$optionsProp} ?? [];
                                    } else {
                                        $items = [];
                                    }
                                } else {
                                    $items = [];
                                }
                                $optionValue = $field['optionValue'] ?? null;
                                $optionLabel = $field['optionLabel'] ?? null;
                                $currentValue = $currentFilterValue;
                            @endphp
                            <div wire:ignore>
                                <select class="form-select js-select2" data-search="on"
                                    data-placeholder="{{ $placeholder }}" id="{{ $selectId }}"
                                    data-csp-selectbox-id="{{ $selectId }}" data-csp-selectbox-model="{{ $modelBinding }}" data-csp-selectbox-defer="false">
                                    <option value=""></option>
                                    @foreach ($items as $itemKey => $item)
                                        @php
                                            if (is_object($item)) {
                                                $val = $item->{$optionValue ?? 'id'} ?? ($item->{$optionValue ?? 'name'} ?? $item);
                                                $lbl = $item->{$optionLabel ?? 'name'} ?? ($item->{$optionLabel ?? 'label'} ?? $item);
                                            } elseif (is_array($item)) {
                                                $val = $item[$optionValue ?? 'value'] ?? ($item[$optionValue ?? 'id'] ?? ($optionValue ? $item[$optionValue] : $itemKey));
                                                $lbl = $item[$optionLabel ?? 'label'] ?? ($item[$optionLabel ?? 'name'] ?? ($optionLabel ? $item[$optionLabel] : $item));
                                            } else {
                                                if (is_array($items) && array_is_list($items) && empty($optionValue)) {
                                                    $val = $item;
                                                    $lbl = $item;
                                                } else {
                                                    $val = $itemKey;
                                                    $lbl = $item;
                                                }
                                            }
                                        @endphp
                                        <option value="{{ $val }}"
                                            {{ (string)$currentValue === (string)$val ? 'selected' : '' }}>
                                            {{ $lbl }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif ($type === 'select')
                            {{-- ─── Select2 Dropdown (upgraded from native select per Rule 3) ─── --}}
                            @php
                                $optionsProp = $field['options'] ?? null;
                                if ($optionsProp) {
                                    if (is_array($optionsProp)) {
                                        $items = $optionsProp;
                                    } elseif (is_string($optionsProp) && method_exists($this, $optionsProp)) {
                                        $items = $this->{$optionsProp}();
                                    } elseif (is_string($optionsProp) && property_exists($this, $optionsProp)) {
                                        $items = $this->{$optionsProp} ?? [];
                                    } else {
                                        $items = [];
                                    }
                                } else {
                                    $items = [];
                                }
                                $currentValue = $currentFilterValue;
                            @endphp
                            <div wire:ignore>
                                <select class="form-select js-select2" data-search="on"
                                    data-placeholder="{{ $placeholder }}" id="{{ $selectId }}"
                                    data-csp-selectbox-id="{{ $selectId }}" data-csp-selectbox-model="{{ $modelBinding }}" data-csp-selectbox-defer="false">
                                    <option value=""></option>
                                    @foreach ($items as $itemKey => $item)
                                        @php
                                            if (is_object($item)) {
                                                $val = $item->id ?? ($item->name ?? $itemKey);
                                                $lbl = $item->name ?? ($item->label ?? $item);
                                            } elseif (is_array($item)) {
                                                $val = $item['value'] ?? ($item['id'] ?? $itemKey);
                                                $lbl = $item['label'] ?? ($item['name'] ?? $item);
                                            } else {
                                                if (is_array($items) && array_is_list($items)) {
                                                    $val = $item;
                                                    $lbl = $item;
                                                } else {
                                                    $val = $itemKey;
                                                    $lbl = $item;
                                                }
                                            }
                                        @endphp
                                        <option value="{{ $val }}" {{ (string)$currentValue === (string)$val ? 'selected' : '' }}>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif ($type === 'boolean')
                            {{-- ─── Boolean Select2 (upgraded from native select per Rule 3) ─── --}}
                            @php
                                $trueLabel = $field['trueLabel'] ?? 'Ya';
                                $falseLabel = $field['falseLabel'] ?? 'Tidak';
                                $currentValue = $currentFilterValue;
                            @endphp
                            <div wire:ignore>
                                <select class="form-select js-select2" data-search="on"
                                    data-placeholder="{{ $placeholder }}" id="{{ $selectId }}"
                                    data-csp-selectbox-id="{{ $selectId }}" data-csp-selectbox-model="{{ $modelBinding }}" data-csp-selectbox-defer="false">
                                    <option value=""></option>
                                    <option value="1" {{ (string)$currentValue === '1' ? 'selected' : '' }}>{{ $trueLabel }}</option>
                                    <option value="0" {{ (string)$currentValue === '0' ? 'selected' : '' }}>{{ $falseLabel }}</option>
                                </select>
                            </div>
                        @elseif ($type === 'select2-pluck')
                            {{-- ─── Select2 Pluck (from array of strings) ── --}}
                            @php
                                $optionsProp = $field['options'] ?? null;
                                if ($optionsProp) {
                                    if (is_array($optionsProp)) {
                                        $items = $optionsProp;
                                    } elseif (is_string($optionsProp) && method_exists($this, $optionsProp)) {
                                        $items = $this->{$optionsProp}();
                                    } elseif (is_string($optionsProp) && property_exists($this, $optionsProp)) {
                                        $items = $this->{$optionsProp} ?? [];
                                    } else {
                                        $items = [];
                                    }
                                } else {
                                    $items = [];
                                }
                                $currentValue = $currentFilterValue;
                            @endphp
                            <div wire:ignore>
                                <select class="form-select js-select2" data-search="on"
                                    data-placeholder="{{ $placeholder }}" id="{{ $selectId }}"
                                    data-csp-selectbox-id="{{ $selectId }}" data-csp-selectbox-model="{{ $modelBinding }}" data-csp-selectbox-defer="false">
                                    <option value=""></option>
                                    @foreach ($items as $item)
                                        <option value="{{ $item }}"
                                            {{ (string)$currentValue === (string)$item ? 'selected' : '' }}>
                                            {{ $item }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif ($type === 'checkbox')
                            {{-- ─── Checkbox Input ─────────────────────── --}}
                            <div class="custom-control custom-checkbox mt-1">
                                <input type="checkbox" class="custom-control-input"
                                    id="chk_{{ $key }}_{{ $this->getId() }}"
                                    wire:model.live="{{ $modelBinding }}">
                                <label class="custom-control-label"
                                    for="chk_{{ $key }}_{{ $this->getId() }}">{{ $placeholder ?? $label }}</label>
                            </div>
                        @endif

                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Footer — Active info + Reset --}}
    <div class="warga-filter-footer">
        <div class="warga-filter-active-info">
            @if (method_exists($this, 'getActiveFilterCount') && $this->getActiveFilterCount() > 0)
                <em class="icon ni ni-check-circle"></em>
                <span>{{ $this->getActiveFilterCount() }} {{ app()->getLocale() === 'en' ? 'active filter(s)' : 'filter aktif' }}</span>
            @else
                <span style="opacity: 0.5"><em class="icon ni ni-info"></em> {{ app()->getLocale() === 'en' ? 'No active filters' : 'Belum ada filter aktif' }}</span>
            @endif
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap w-100 justify-content-end">
            <button type="button"
                wire:click="resetFilter"
                wire:loading.attr="disabled"
                wire:target="resetFilter"
                data-bs-toggle="tooltip"
                data-bs-placement="top"
                data-bs-title="{{ __('table.filter_panel.reset') }}"
                title="{{ __('table.filter_panel.reset') }}"
                class="warga-filter-btn-reset btn btn-sm btn-outline-light flex-grow-1 flex-sm-grow-0">
                <span wire:loading.remove wire:target="resetFilter">
                    <em class="icon ni ni-reload me-1"></em>{{ __('common.actions.reset') }}
                </span>
                <span wire:loading wire:target="resetFilter" style="display: none;">
                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>{{ __('common.actions.processing') }}
                </span>
            </button>
            <button type="button"
                wire:click="$refresh"
                wire:loading.attr="disabled"
                wire:target="$refresh"
                data-bs-toggle="tooltip"
                data-bs-placement="top"
                data-bs-title="{{ __('table.filter_panel.apply') }}"
                title="{{ __('table.filter_panel.apply') }}"
                class="btn btn-sm btn-primary flex-grow-1 flex-sm-grow-0 shadow-sm">
                <span wire:loading.remove wire:target="$refresh">
                    <em class="icon ni ni-filter me-1"></em>{{ app()->getLocale() === 'en' ? 'Apply Filters' : 'Terapkan Filter' }}
                </span>
                <span wire:loading wire:target="$refresh" style="display: none;">
                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>{{ __('common.actions.processing') }}
                </span>
            </button>
            <button type="button"
                @click.prevent="closeWargaFilters($data, $wire)"
                data-bs-toggle="tooltip"
                data-bs-placement="top"
                data-bs-title="{{ __('table.filter_panel.close') }}"
                title="{{ __('table.filter_panel.close') }}"
                class="btn btn-sm btn-outline-light text-muted flex-grow-1 flex-sm-grow-0">
                <em class="icon ni ni-cross me-1"></em>{{ __('common.actions.close') }}
            </button>
        </div>
    </div>
</div>
