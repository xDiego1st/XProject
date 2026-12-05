@props([
    'status' => null,
    'key' => null,
    'size' => 'md', // sm, md, lg
    'showIcon' => true,
])

@php
    $statusValue = (string) ($status ?? $key ?? '');
    $cfg = \App\Helpers\StatusHelper::getConfig($statusValue);
    
    // Map status color to Tailwind-friendly classes
    $colorMap = [
        'bg-primary' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800',
        'bg-secondary' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
        'bg-success' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800',
        'bg-danger' => 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/40 dark:text-red-300 dark:border-red-800',
        'bg-warning' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800',
        'bg-info' => 'bg-cyan-50 text-cyan-700 border-cyan-200 dark:bg-cyan-950/40 dark:text-cyan-300 dark:border-cyan-800',
        'bg-dark' => 'bg-gray-800 text-gray-100 border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:border-gray-800',
    ];

    $rawColor = $cfg['color'] ?? 'bg-secondary';
    $themeClass = $colorMap[$rawColor] ?? 'bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700';

    $sizeClasses = [
        'sm' => 'text-[11px] px-2 py-0.5 gap-1',
        'md' => 'text-xs px-2.5 py-1 gap-1.5',
        'lg' => 'text-sm px-3.5 py-1.5 gap-2 font-semibold',
    ];
    $sizeClass = $sizeClasses[$size] ?? $sizeClasses['md'];

    $label = $cfg['label'] ?: strtoupper(str_replace('_', ' ', $statusValue));
    $icon = $cfg['icon'] ?: 'fas fa-info-circle';
    $description = $cfg['description'] ?? '';
@endphp

<span
    {{ $attributes->merge(['class' => "inline-flex items-center rounded-full border font-medium leading-none select-none {$themeClass} {$sizeClass}"]) }}
    @if($description) title="{{ $description }}" @endif
>
    @if($showIcon && $icon)
        <i class="{{ $icon }} flex-shrink-0 text-[0.85em]"></i>
    @endif
    <span class="truncate">{{ $label }}</span>
</span>

