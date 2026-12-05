@props([
    'text',
    'placement' => 'top',
    'light' => false,
    'icon' => 'ni-help',
])

@if (! empty($text))
    <span tabindex="0"
        role="button"
        class="app-tooltip-hint {{ $light ? 'is-on-dark' : '' }}"
        data-bs-toggle="tooltip"
        data-bs-placement="{{ $placement }}"
        data-bs-title="{{ $text }}"
        title="{{ $text }}"
        aria-label="{{ $text }}">
        <em class="icon ni {{ $icon }}"></em>
    </span>
@endif
