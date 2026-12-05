@props(['key', 'type' => 'text', 'options' => [], 'placeholder' => '', 'debounce' => '400ms', 'client' => false])

@php
    $modelKey = "columnSearch.{$key}";
    // We check if value is set to show clear button
    $hasValue =
        array_key_exists($key, $this->columnSearch ?? []) &&
        $this->columnSearch[$key] !== '' &&
        $this->columnSearch[$key] !== null;
@endphp

<div class="form-control-wrap w-100 column-filter-wrap">
    @if ($type === 'text')
        <input type="text" class="form-control form-control-sm column-filter-input"
            placeholder="{{ $placeholder ?: 'Cari...' }}"
            @if ($client) x-model="clientSearch.{{ $key }}"
            @else
                wire:model="{{ $modelKey }}" @endif>
    @elseif ($type === 'date')
        <input type="text" class="form-control form-control-sm column-filter-input flatpickr-input"
            placeholder="{{ $placeholder ?: 'Pilih Tanggal...' }}" x-data x-init="var el = $el;
            var attempts = 0;
            var checkFp = setInterval(function() {
                attempts++;
                if (typeof flatpickr !== 'undefined') {
                    clearInterval(checkFp);
                    if (el._flatpickr) return;
                    flatpickr(el, {
                        mode: 'range',
                        dateFormat: 'Y-m-d',
                        onChange: function(selectedDates, dateStr, instance) {
                            @if ($client) $data.clientSearch.{{ $key }} = dateStr;
                            @else
                                @this.set('{{ $modelKey }}', dateStr, false); @endif
                        }
                    });
                } else if (attempts > 80) {
                    clearInterval(checkFp);
                }
            }, 50);"
            @if ($client) x-model="clientSearch.{{ $key }}"
            @else
                wire:model="{{ $modelKey }}" @endif>
    @elseif ($type === 'select' || $type === 'boolean')
        <select class="form-select form-select-sm column-filter-select"
            @if ($client) x-model="clientSearch.{{ $key }}"
            @else
                wire:model="{{ $modelKey }}" @endif>
            <option value="">{{ $placeholder ?: 'Semua' }}</option>
            @foreach ($options as $item)
                @php
                    $val = is_array($item) ? $item['value'] ?? $item : $item;
                    $lbl = is_array($item) ? $item['label'] ?? $item : $item;
                @endphp
                <option value="{{ $val }}">{{ $lbl }}</option>
            @endforeach
        </select>
    @elseif ($type === 'select2')
        <div wire:ignore>
            <select class="form-select form-select-sm js-select2-filter" data-search="on"
                data-placeholder="{{ $placeholder ?: 'Pilih...' }}" id="filter_{{ str_replace('.', '_', $key) }}"
                x-data="tableSelect2Filter({ placeholder: '{{ $placeholder ?: 'Pilih...' }}', client: {{ $client ? 'true' : 'false' }}, key: '{{ $key }}', modelKey: '{{ $modelKey }}', initialValue: {{ json_encode($client ? null : ($this->columnSearch[$key] ?? '')) }} })">
                <option value=""></option>
                @foreach ($options as $item)
                    @php
                        $val = is_array($item) ? $item['value'] ?? $item : $item;
                        $lbl = is_array($item) ? $item['label'] ?? $item : $item;
                    @endphp
                    <option value="{{ $val }}">{{ $lbl }}</option>
                @endforeach
            </select>
        </div>
    @endif

    @if ($client)
        <a href="#" x-show="clientSearch.{{ $key }}"
            @click.prevent="clientSearch.{{ $key }} = ''; if(document.getElementById('filter_{{ str_replace('.', '_', $key) }}')) { $(document.getElementById('filter_{{ str_replace('.', '_', $key) }}')).val('').trigger('change.select2'); }"
            class="form-icon form-icon-right text-danger clear-btn" title="Reset Field"
            style="cursor: pointer; z-index: 5; opacity: 0.7; display: none;">
            <em class="icon ni ni-cross-sm"></em>
        </a>
    @else
        @if ($hasValue)
            <a href="#" wire:click.prevent="$set('{{ $modelKey }}', null)"
                class="form-icon form-icon-right text-danger clear-btn" title="Reset Field"
                style="cursor: pointer; z-index: 5; opacity: 0.7;">
                <em class="icon ni ni-cross-sm"></em>
            </a>
        @endif
    @endif
</div>



@once
    @push('styles')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    @endpush

    @push('scripts')
        <script @nonce src="https://cdn.jsdelivr.net/npm/flatpickr" data-navigate-once></script>
        <script @nonce>
            document.addEventListener('livewire:initialized', () => {
                Livewire.hook('morph.updated', ({
                    el,
                    component
                }) => {
                    // No global re-init needed if using x-init with Alpine
                    // as wire:ignore protects the element.
                });

                Livewire.on('resetColumnFilters', () => {
                    // When filters are reset, clear select2 and flatpickr instances
                    $('.js-select2-filter').val(null).trigger('change.select2');

                    $('.flatpickr-input').each(function() {
                        if (this._flatpickr) {
                            this._flatpickr.clear();
                        }
                    });
                });
            });
        </script>
    @endpush
@endonce
