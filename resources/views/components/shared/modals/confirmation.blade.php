@props([
    'id' => null,
    'title' => 'Konfirmasi Aksi',
    'message' => 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
    'confirmText' => 'Ya, Lanjutkan',
    'cancelText' => 'Batal',
    'confirmVariant' => 'danger', // danger, warning, primary, success
    'confirmAction' => null,
    'maxWidth' => 'md',
])

@php
    $modalId = $id ?? 'confirmation-modal-' . Str::random(6);
    $wireModel = $attributes->wire('model');

    $variantStyles = [
        'danger' => [
            'icon_bg' => 'bg-red-100 dark:bg-red-950/40 text-red-600 dark:text-red-400',
            'btn' => 'bg-red-600 hover:bg-red-700 text-white focus:ring-red-500 shadow-sm shadow-red-200 dark:shadow-none',
            'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>',
        ],
        'warning' => [
            'icon_bg' => 'bg-amber-100 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400',
            'btn' => 'bg-amber-600 hover:bg-amber-700 text-white focus:ring-amber-500 shadow-sm shadow-amber-200 dark:shadow-none',
            'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        ],
        'primary' => [
            'icon_bg' => 'bg-primary-100 dark:bg-primary-950/40 text-primary-600 dark:text-primary-400',
            'btn' => 'bg-primary-600 hover:bg-primary-700 text-white focus:ring-primary-500 shadow-sm shadow-primary-200 dark:shadow-none',
            'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        ],
        'success' => [
            'icon_bg' => 'bg-emerald-100 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400',
            'btn' => 'bg-emerald-600 hover:bg-emerald-700 text-white focus:ring-emerald-500 shadow-sm shadow-emerald-200 dark:shadow-none',
            'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>',
        ],
    ];

    $currentVariant = $variantStyles[$confirmVariant] ?? $variantStyles['danger'];

    $maxWidthClasses = [
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
    ];
    $dialogMaxWidthClass = $maxWidthClasses[$maxWidth] ?? 'max-w-md';
@endphp

<div
    @if ($wireModel)
        x-data="{ open: @entangle($attributes->wire('model')).live }"
        x-show="open"
        x-cloak
        x-on:keydown.escape.window="open = false"
        x-trap.noscroll="open"
    @else
        x-data="{ open: false }"
        x-show="open"
        x-cloak
        x-on:open-modal.window="if ($event.detail === '{{ $modalId }}') open = true"
        x-on:close-modal.window="if ($event.detail === '{{ $modalId }}') open = false"
        x-on:keydown.escape.window="open = false"
    @endif
    id="{{ $modalId }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $modalId }}-title"
    class="fixed inset-0 z-[10050] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity overflow-y-auto"
    {{ $attributes->except(['wire:model']) }}
>
    <div
        x-show="open"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl border border-slate-200 dark:border-slate-700 w-full {{ $dialogMaxWidthClass }} overflow-hidden my-auto"
    >
        <div class="p-5">
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0 flex items-center justify-center w-12 h-12 rounded-full {{ $currentVariant['icon_bg'] }}">
                    {!! $currentVariant['icon'] !!}
                </div>
                <div class="flex-1 min-w-0">
                    <h3 id="{{ $modalId }}-title" class="text-base font-bold text-slate-900 dark:text-slate-100 leading-6">
                        {{ $title }}
                    </h3>
                    <div class="mt-2 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                        {{ $slot->isEmpty() ? $message : $slot }}
                    </div>
                </div>
            </div>
        </div>

        <div class="px-5 py-3.5 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-700 flex justify-end gap-2.5">
            <button
                type="button"
                x-on:click="open = false"
                class="px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 border border-slate-300 dark:border-slate-600 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-slate-400"
            >
                {{ $cancelText }}
            </button>

            @if($confirmAction)
                <button
                    type="button"
                    wire:click="{{ $confirmAction }}"
                    x-on:click="open = false"
                    class="px-4 py-2 text-xs font-semibold rounded-lg transition-colors focus:outline-none focus:ring-2 {{ $currentVariant['btn'] }}"
                >
                    {{ $confirmText }}
                </button>
            @else
                <button
                    type="button"
                    {{ $attributes->whereStartsWith('wire:click') }}
                    x-on:click="open = false"
                    class="px-4 py-2 text-xs font-semibold rounded-lg transition-colors focus:outline-none focus:ring-2 {{ $currentVariant['btn'] }}"
                >
                    {{ $confirmText }}
                </button>
            @endif
        </div>
    </div>
</div>

