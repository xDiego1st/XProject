@props([
    'name',
    'label' => null,
    'options' => [],
    'placeholder' => 'Pilih salah satu...',
    'required' => false,
    'disabled' => false,
    'helpText' => null,
    'clearable' => true,
])

@php
    $errorKey = $attributes->wire('model')->value() ?: $name;
    $hasError = $errors->has($errorKey);

    // Normalize options into array of ['value' => ..., 'label' => ...]
    $normalizedOptions = [];
    foreach ($options as $key => $val) {
        if (is_array($val) || is_object($val)) {
            $valArr = (array) $val;
            $normalizedOptions[] = [
                'value' => (string) ($valArr['value'] ?? $valArr['id'] ?? $key),
                'label' => (string) ($valArr['label'] ?? $valArr['name'] ?? $valArr['title'] ?? reset($valArr)),
            ];
        } else {
            $normalizedOptions[] = [
                'value' => (string) $key,
                'label' => (string) $val,
            ];
        }
    }
@endphp

<div
    {{ $attributes->only('class')->class(['form-group mb-3 relative']) }}
    x-data="searchableSelect({ value: @entangle($attributes->wire('model')), options: {{ json_encode($normalizedOptions) }}, disabled: {{ $disabled ? 'true' : 'false' }} })"
    x-on:click.outside="open = false"
    x-on:keydown.escape.window="open = false"
>
    @if($label)
        <label for="{{ $name }}" class="form-label text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1 block">
            {{ $label }}
            @if($required)
                <span class="text-red-500 font-bold">*</span>
            @endif
        </label>
    @endif

    {{-- Trigger Button --}}
    <div
        type="button"
        id="{{ $name }}"
        x-on:click="toggle()"
        tabindex="0"
        class="form-control flex items-center justify-between w-full rounded-lg border text-sm py-2 px-3 cursor-pointer select-none transition-colors duration-150 ease-in-out
            {{ $hasError
                ? 'border-red-500 text-red-900 focus:border-red-500 focus:ring-red-500 dark:border-red-500'
                : 'border-slate-300 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 focus:border-primary-500 focus:ring-primary-500' }}
            {{ $disabled ? 'bg-slate-100 text-slate-400 dark:bg-slate-700 cursor-not-allowed' : 'bg-white' }}"
    >
        <span x-text="selectedLabel || '{{ $placeholder }}'" :class="!selectedLabel ? 'text-slate-400 dark:text-slate-500' : 'text-slate-800 dark:text-slate-100'"></span>

        <div class="flex items-center gap-1.5 ml-2">
            @if($clearable)
                <button
                    type="button"
                    x-show="value && !{{ $disabled ? 'true' : 'false' }}"
                    x-cloak
                    x-on:click.stop="clear()"
                    class="p-0.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 rounded"
                    title="Hapus pilihan"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            @endif
            <svg class="w-4 h-4 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </div>
    </div>

    {{-- Dropdown Menu --}}
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute z-50 left-0 right-0 mt-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg shadow-xl overflow-hidden"
    >
        {{-- Search Input --}}
        <div class="p-2 border-b border-slate-100 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/50">
            <div class="relative">
                <input
                    x-ref="searchInput"
                    type="text"
                    x-model="search"
                    x-on:keydown.down.prevent="highlightNext()"
                    x-on:keydown.up.prevent="highlightPrev()"
                    x-on:keydown.enter.prevent="selectHighlighted()"
                    placeholder="Cari..."
                    class="w-full text-xs pl-8 pr-3 py-1.5 rounded border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500"
                />
                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
        </div>

        {{-- Options List --}}
        <ul
            x-ref="optionsList"
            class="max-h-56 overflow-y-auto py-1 text-sm divide-y divide-slate-50 dark:divide-slate-700/50"
        >
            <template x-for="(opt, idx) in filteredOptions" :key="opt.value">
                <li
                    x-on:click="select(opt)"
                    x-on:mouseenter="highlightedIndex = idx"
                    :class="{
                        'bg-primary-50 text-primary-700 dark:bg-primary-900/30 dark:text-primary-300': highlightedIndex === idx || String(opt.value) === String(value),
                        'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700': highlightedIndex !== idx && String(opt.value) !== String(value)
                    }"
                    class="px-3 py-2 cursor-pointer flex items-center justify-between transition-colors"
                >
                    <span x-text="opt.label"></span>
                    <svg
                        x-show="String(opt.value) === String(value)"
                        class="w-4 h-4 text-primary-600 dark:text-primary-400"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </li>
            </template>
            <li
                x-show="filteredOptions.length === 0"
                class="px-3 py-3 text-center text-xs text-slate-400 dark:text-slate-500"
            >
                Tidak ditemukan data yang cocok
            </li>
        </ul>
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

