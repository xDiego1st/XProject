@props([
    'name',
    'label' => null,
    'placeholder' => 'Pilih tanggal...',
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'min' => null,
    'max' => null,
    'helpText' => null,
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
        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
        </div>

        <input
            type="date"
            id="{{ $name }}"
            name="{{ $name }}"
            placeholder="{{ $placeholder }}"
            @if($min) min="{{ $min }}" @endif
            @if($max) max="{{ $max }}" @endif
            @if($required) required @endif
            @if($disabled) disabled @endif
            @if($readonly) readonly @endif
            {{ $attributes->whereDoesntStartWith('class') }}
            class="form-control block w-full rounded-lg border text-sm transition-colors duration-150 ease-in-out pl-10 pr-3 py-2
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
            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
            <span>{{ $message }}</span>
        </p>
    @enderror
</div>

