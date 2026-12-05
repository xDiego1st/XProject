@props([
    'name',
    'label' => null,
    'type' => 'text',
    'placeholder' => '',
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'helpText' => null,
    'icon' => null,
])

@php
    $errorKey = $attributes->wire('model')->value() ?: $name;
    $hasError = $errors->has($errorKey);
@endphp

<div {{ $attributes->only('class')->class(['form-group mb-3']) }}>
    @if($label)
        <label for="{{ $name }}" class="form-label text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1 block">
            {{ $label }}
            @if($required)
                <span class="text-red-500 font-bold">*</span>
            @endif
        </label>
    @endif

    <div class="relative rounded-lg shadow-sm">
        @if($icon)
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                <em class="{{ $icon }}"></em>
            </div>
        @endif

        <input
            type="{{ $type }}"
            id="{{ $name }}"
            name="{{ $name }}"
            placeholder="{{ $placeholder }}"
            @if($required) required @endif
            @if($disabled) disabled @endif
            @if($readonly) readonly @endif
            {{ $attributes->whereDoesntStartWith('class') }}
            class="form-control block w-full rounded-lg border text-sm transition-colors duration-150 ease-in-out
                {{ $icon ? 'pl-10' : 'pl-3' }} pr-3 py-2
                {{ $hasError
                    ? 'border-red-500 text-red-900 focus:border-red-500 focus:ring-red-500 dark:border-red-500'
                    : 'border-slate-300 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 focus:border-primary-500 focus:ring-primary-500' }}
                {{ $disabled || $readonly ? 'bg-slate-100 text-slate-500 dark:bg-slate-700 cursor-not-allowed' : '' }}"
        />
    </div>

    @if($helpText && !$hasError)
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $helpText }}</p>
    @endif

    @error($errorKey)
        <p class="mt-1 text-xs text-red-600 dark:text-red-400 flex items-center gap-1">
            <em class="ni ni-alert-circle text-xs"></em>
            <span>{{ $message }}</span>
        </p>
    @enderror
</div>

