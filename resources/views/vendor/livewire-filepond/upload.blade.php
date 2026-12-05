@props([
    'multiple' => false,
    'required' => false,
    'disabled' => false,
    'placeholder' => __('Drag & Drop your files or <span class="filepond--label-action"> Browse </span>'),

    // Aturan upload
    'maxSize' => '5MB',
    'maxTotalSize' => null,
    'maxFiles' => null,
    'acceptedTypes' => ['image/*', 'application/pdf'],

    // Nama event untuk clear (biar bisa di-scope per instance)
    'clearEvent' => 'clear-filepond', // contoh: 'clear-filepond-lampiran'
])

@php
    if (!($wireModelAttribute = $attributes->whereStartsWith('wire:model')->first())) {
        throw new Exception('You must wire:model to the filepond input.');
    }

    $pondProperties = $attributes->except([
        'class',
        'placeholder',
        'required',
        'disabled',
        'multiple',
        'wire:model',
        'maxSize',
        'maxTotalSize',
        'maxFiles',
        'acceptedTypes',
        'clearEvent',
    ]);

    $pondProperties = collect($pondProperties)
        ->mapWithKeys(fn($value, $key) => [Illuminate\Support\Str::camel($key) => $value])
        ->toArray();

    $pondLocalizations = __('livewire-filepond::filepond');

    $rulesParts = [];
    if ($maxSize) {
        $rulesParts[] = "Maks. <strong>{$maxSize}</strong> / file";
    }
    if ($maxTotalSize) {
        $rulesParts[] = "Total maks. <strong>{$maxTotalSize}</strong>";
    }
    if ($maxFiles) {
        $rulesParts[] = "Maks. <strong>{$maxFiles}</strong> file";
    }
    if (!empty($acceptedTypes)) {
        $printTypes = collect($acceptedTypes)
            ->map(function ($t) {
                if (str_contains($t, '/*')) {
                    return strtoupper(str_replace('/*', '', $t));
                }
                if (str_contains($t, '/')) {
                    return strtoupper(last(explode('/', $t)));
                }
                return strtoupper($t);
            })
            ->unique()
            ->values()
            ->implode(', ');
        $rulesParts[] = "Tipe: <strong>{$printTypes}</strong>";
    }
    $rulesText = implode(' • ', $rulesParts);
@endphp

<div class="{{ $attributes->get('class') }}" wire:ignore x-cloak x-data="livewireFilePondComponent({
    model: @entangle($wireModelAttribute),
    wireModel: '{{ $wireModelAttribute }}',
    isMultiple: {{ $multiple ? 'true' : 'false' }},
    placeholder: {{ json_encode($placeholder) }},
    required: {{ $required ? 'true' : 'false' }},
    disabled: {{ $disabled ? 'true' : 'false' }},
    maxSize: {{ json_encode($maxSize) }},
    maxTotalSize: {{ json_encode($maxTotalSize) }},
    maxFiles: {{ (int) $maxFiles }},
    acceptedTypes: {{ json_encode($acceptedTypes) }},
    localizations: {{ json_encode($pondLocalizations) }},
    properties: {{ json_encode($pondProperties) }},
    clearEvent: {{ json_encode($clearEvent) }}
})">
    <input type="file" x-ref="input">

    @if ($rulesText)
        <span class="badge bg-info center"> {!! $rulesText !!}</span>
    @endif
</div>
