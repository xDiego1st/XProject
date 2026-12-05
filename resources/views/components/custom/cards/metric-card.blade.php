@props([
    'title',
    'value' => 0,
    'subtitle' => null,
    'theme' => 'primary', // primary, success, info, warning, danger, purple, indigo, cyan
    'icon' => 'ni-activity',
    'col' => 'col-6 col-md-3',
    'tooltip' => null,
])

@php
    $validThemes = ['primary', 'success', 'info', 'warning', 'danger', 'purple', 'indigo', 'cyan'];
    $t = in_array($theme, $validThemes, true) ? $theme : 'primary';
    $subtitleColorClass = match($t) {
        'purple' => 'text-purple',
        'indigo' => 'text-indigo',
        'cyan' => 'text-info',
        default => "text-{$t}",
    };
    $translatedTitle = ui_trans((string) $title);
    $translatedSubtitle = $subtitle !== null ? ui_trans((string) $subtitle) : null;
    $translatedTooltip = $tooltip !== null ? ui_trans((string) $tooltip) : null;
@endphp

@if ($col)
<div class="{{ $col }}">
@endif
    <div {{ $attributes->merge(['class' => "user-stat-card stat-{$t} h-100"]) }}>
        <div class="d-flex align-items-center justify-content-between h-100">
            <div class="min-w-0 flex-grow-1">
                <div class="d-flex align-items-center justify-content-between gap-1">
                    <span class="d-block text-muted text-uppercase fs-11px fw-bold tracking-wider text-truncate" title="{{ $translatedTitle }}">
                        {{ $translatedTitle }}
                    </span>
                    @if ($translatedTooltip)
                        <x-custom.tooltip-hint :text="$translatedTooltip" placement="top" />
                    @endif
                </div>
                <h4 class="mb-0 text-dark fw-bold fs-24px mt-1 text-truncate">
                    {{ is_int($value) ? format_number($value) : $value }}
                </h4>
                @if ($translatedSubtitle)
                    <span class="{{ $subtitleColorClass }} fs-11px fw-semibold mt-1 d-block text-truncate w-100" title="{{ $translatedSubtitle }}">
                        {{ $translatedSubtitle }}
                    </span>
                @endif
            </div>
            <div class="stat-icon-wrap bg-grad-{{ $t }} flex-shrink-0 ms-2">
                <em class="icon ni {{ $icon }}"></em>
            </div>
        </div>
    </div>
@if ($col)
</div>
@endif
