@props([
    'model',
    'label',
    'labelDetail' => null,
    'labelOption' => null,
    'data',
    'placeholder' => null,
    'allowClear' => null,
    'required' => false,
    'disabled' => false,
    'multiple' => false,
    'tags' => false,
    'isLive' => true,
    'isReactive' => false,
])

@php
    $options = is_array($data) ? $data : data_get($this, $data, []);
    $componentId = method_exists($this, 'getId') ? $this->getId() : (method_exists($this, 'id') ? $this->id() : 'cmp');
    $id = str_replace(['.', '[', ']'], '_', $model) . '_' . $componentId;
    $currentValue = data_get($this, $model);

    $cleanLabel = ui_trans(trim((string) $label));
    $selectPrefix = app()->getLocale() === 'en' ? 'Select ' : 'Pilih ';
    $placeholderText = ! empty($placeholder)
        ? ui_trans((string) $placeholder)
        : (preg_match('/^(pilih|select)\s/i', $cleanLabel) ? $cleanLabel . '...' : $selectPrefix . $cleanLabel);

    $resolvedAllowClear = $multiple
        ? false
        : ($allowClear !== null ? (bool) $allowClear : ! $required);

    $normalizedMultiValues = is_array($currentValue)
        ? array_values(array_filter(
            array_map(static fn ($v) => $v === null ? '' : (string) $v, $currentValue),
            static fn ($v) => $v !== ''
        ))
        : [];

    $optionsHash = md5(json_encode([$options, (bool) $multiple, (bool) $disabled, (bool) $resolvedAllowClear]));
    $isFieldLive = (bool) ($isLive || $isReactive);

    $jsEscape = static fn (string $value): string => str_replace(["\\", "'", "\r", "\n"], ["\\\\", "\\'", '', ' '], $value);
@endphp

<div class="w-100 position-relative dinamis-select2-wrap {{ $multiple ? 'is-multiple' : 'is-single' }} @error($model) select2-has-error @enderror"
    wire:ignore
    wire:key="select2-wrapper-{{ $id }}-{{ $optionsHash }}"
    x-data="select2Field({ model: '{{ $jsEscape((string) $model) }}', label: '{{ $jsEscape($cleanLabel) }}', placeholder: '{{ $jsEscape($placeholderText) }}', tags: {{ $tags ? 'true' : 'false' }}, multiple: {{ $multiple ? 'true' : 'false' }}, allowClear: {{ $resolvedAllowClear ? 'true' : 'false' }}, isLive: {{ $isFieldLive ? 'true' : 'false' }} })">
    <select
        x-ref="select"
        @disabled($disabled)
        class="form-select js-select2"
        data-placeholder="{{ $placeholderText }}"
        data-search="on"
        data-key="{{ $model }}"
        id="{{ $id }}"
        {{ $multiple ? 'multiple' : '' }}>
        @if (! $multiple)
            <option value=""></option>
        @endif
        @foreach ($options as $b)
            @php
                $val = (string) ($b['value'] ?? '');
                if ($multiple) {
                    $isSelected = $val !== '' && in_array($val, $normalizedMultiValues, true);
                } else {
                    $isSelected = $val !== ''
                        ? ($val === (string) $currentValue)
                        : ((string) $currentValue === '');
                }
            @endphp
            <option value="{{ $val }}" {{ $isSelected ? 'selected' : '' }}>{{ $b['label'] ?? '-' }}</option>
        @endforeach
    </select>
</div>
