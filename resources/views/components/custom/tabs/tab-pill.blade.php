@props([
    'active' => false,
    'alpineActive' => null, // optional Alpine expression e.g. "activeTab === 'profile'"
    'icon' => null,
    'iconColor' => 'text-primary',
    'title' => '',
    'chip' => null,
    'chipTheme' => 'primary',
    'count' => null,
    'theme' => 'primary', // 'primary', 'indigo', 'emerald'/'success', 'purple', 'amber'/'warning', 'rose'/'danger', 'cyan'/'info'
    'tag' => null,
    'href' => null,
    'wireTarget' => null,
    'tooltip' => null,
])

@php
    $elementTag = $tag ?? ($href ? 'a' : 'button');
    $resolvedTarget = $wireTarget ?? $attributes->get('wire:click');
    $resolvedTooltip = $tooltip ?? $attributes->get('data-bs-title');
    $resolvedTooltip = $resolvedTooltip !== null ? ui_trans((string) $resolvedTooltip) : null;
    $title = ui_trans((string) $title);
    $chip = $chip !== null ? ui_trans((string) $chip) : null;
    $normalizedTheme = match (strtolower(trim((string) $theme))) {
        'emerald', 'success' => 'emerald',
        'purple', 'violet' => 'purple',
        'amber', 'warning' => 'amber',
        'rose', 'danger', 'red' => 'rose',
        'cyan', 'info', 'sky' => 'cyan',
        'indigo' => 'indigo',
        default => 'primary',
    };
    $themeClass = $normalizedTheme !== 'primary' ? 'is-' . $normalizedTheme : '';
@endphp

<{{ $elementTag }}
    @if ($elementTag === 'button') type="button" @endif
    @if ($href) href="{{ $href }}" @endif
    @if ($resolvedTarget) wire:loading.attr="disabled" wire:target="{{ $resolvedTarget }}" @endif
    @if ($alpineActive) :class="{ 'active': {{ $alpineActive }} }" @endif
    @if ($resolvedTooltip && ! $attributes->has('data-bs-toggle')) data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="{{ $resolvedTooltip }}" @endif
    {{ $attributes->merge(['class' => trim('table-tab-pill ' . $themeClass . ($active ? ' active' : ''))]) }}>
    @if ($resolvedTarget)
        <span wire:loading.remove wire:target="{{ $resolvedTarget }}">
            @if ($icon)
                <em class="tab-icon icon ni {{ $icon }} {{ $active ? '' : $iconColor }}"></em>
            @endif
        </span>
        <span wire:loading wire:target="{{ $resolvedTarget }}" style="display: none;">
            <span class="spinner-border spinner-border-sm" style="width: 13px; height: 13px;" role="status" aria-hidden="true"></span>
        </span>
    @elseif ($icon)
        <em class="tab-icon icon ni {{ $icon }} {{ $active ? '' : $iconColor }}"></em>
    @endif
    <span class="tab-title">{{ $title }}</span>
    @if ($chip)
        <span class="tab-chip {{ $active ? '' : 'badge-soft-' . $chipTheme }}">
            {{ $chip }}
        </span>
    @endif
    @if ($count !== null && $count !== '')
        <span class="tab-counter">{{ is_numeric($count) ? format_number((int) $count) : $count }}</span>
    @endif
</{{ $elementTag }}>
