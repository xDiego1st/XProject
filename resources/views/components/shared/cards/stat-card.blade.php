@props([
    'title',
    'value' => 0,
    'icon' => null,
    'color' => 'primary', // primary, emerald, amber, rose, indigo, slate
    'trend' => null,
    'trendUp' => true,
    'subtitle' => null,
    'filterAction' => null,
    'href' => null,
])

@php
    $colorThemes = [
        'primary' => [
            'icon_bg' => 'bg-primary-50 dark:bg-primary-950/50 text-primary-600 dark:text-primary-400',
            'border' => 'hover:border-primary-300 dark:hover:border-primary-700',
            'badge' => 'text-primary-700 bg-primary-50 dark:text-primary-300 dark:bg-primary-900/30',
        ],
        'emerald' => [
            'icon_bg' => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400',
            'border' => 'hover:border-emerald-300 dark:hover:border-emerald-700',
            'badge' => 'text-emerald-700 bg-emerald-50 dark:text-emerald-300 dark:bg-emerald-900/30',
        ],
        'amber' => [
            'icon_bg' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400',
            'border' => 'hover:border-amber-300 dark:hover:border-amber-700',
            'badge' => 'text-amber-700 bg-amber-50 dark:text-amber-300 dark:bg-amber-900/30',
        ],
        'rose' => [
            'icon_bg' => 'bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400',
            'border' => 'hover:border-rose-300 dark:hover:border-rose-700',
            'badge' => 'text-rose-700 bg-rose-50 dark:text-rose-300 dark:bg-rose-900/30',
        ],
        'indigo' => [
            'icon_bg' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400',
            'border' => 'hover:border-indigo-300 dark:hover:border-indigo-700',
            'badge' => 'text-indigo-700 bg-indigo-50 dark:text-indigo-300 dark:bg-indigo-900/30',
        ],
        'slate' => [
            'icon_bg' => 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400',
            'border' => 'hover:border-slate-300 dark:hover:border-slate-600',
            'badge' => 'text-slate-700 bg-slate-100 dark:text-slate-300 dark:bg-slate-800',
        ],
    ];

    $theme = $colorThemes[$color] ?? $colorThemes['primary'];
    $tag = $href ? 'a' : ($filterAction ? 'button' : 'div');
@endphp

<{{ $tag }}
    @if($href) href="{{ $href }}" @endif
    @if($filterAction) wire:click="{{ $filterAction }}" type="button" @endif
    {{ $attributes->merge(['class' => "block w-full text-left p-4 sm:p-5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-xs transition-all duration-200 {$theme['border']} " . ($filterAction || $href ? 'cursor-pointer hover:shadow-md' : '')]) }}
>
    <div class="flex items-center justify-between">
        <span class="text-xs sm:text-sm font-medium text-slate-500 dark:text-slate-400 truncate">{{ $title }}</span>
        @if($icon)
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-lg flex items-center justify-center flex-shrink-0 {{ $theme['icon_bg'] }}">
                <i class="{{ $icon }} text-base sm:text-lg"></i>
            </div>
        @endif
    </div>

    <div class="mt-3 flex items-baseline justify-between gap-2">
        <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-slate-100 tracking-tight">
            {{ is_numeric($value) ? number_format($value, 0, ',', '.') : $value }}
        </div>

        @if($trend !== null)
            <span class="inline-flex items-center text-xs font-semibold px-2 py-0.5 rounded-full {{ $trendUp ? 'text-emerald-700 bg-emerald-50 dark:text-emerald-300 dark:bg-emerald-900/30' : 'text-rose-700 bg-rose-50 dark:text-rose-300 dark:bg-rose-900/30' }}">
                @if($trendUp)
                    <svg class="w-3 h-3 mr-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                @else
                    <svg class="w-3 h-3 mr-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0v-8m0 8l-8-8-4 4-6-6"/></svg>
                @endif
                {{ $trend }}
            </span>
        @endif
    </div>

    @if($subtitle)
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 truncate">{{ $subtitle }}</p>
    @endif
</{{ $tag }}>

