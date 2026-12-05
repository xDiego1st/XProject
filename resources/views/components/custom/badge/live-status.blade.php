@props([
    'color' => null,         // success/emerald, teal, warning/amber, danger/rose, info/cyan, indigo, purple, secondary/slate
    'status' => null,        // alias for color or status code
    'pulse' => true,         // animate pulse ping
    'dot' => true,           // show dot indicator
    'icon' => null,          // optional icon class (e.g. 'ni-shield-check')
    'size' => 'sm',          // xs, sm, md
    'theme' => 'light',      // light (soft adaptive Dual-Theme with 5 Quad-Ancestor Dark Mode), dark (dark hero translucent glow)
    'label' => null,
    'uppercase' => false,    // default false so casing follows provided label
])

@php
    $rawInput = (string) ($color ?? $status ?? 'secondary');
    $cleaned = strtolower(trim(str_replace(['bg-', 'text-dark', 'text-white'], '', $rawInput)));

    $colorKey = match ($cleaned) {
        'emerald', 'green', 'success', 'completed', 'approved', 'issued', 'active' => 'emerald',
        'teal' => 'teal',
        'amber', 'yellow', 'orange', 'warning', 'pending', 'draft' => 'amber',
        'rose', 'red', 'danger', 'cancelled', 'canceled', 'rejected', 'failed', 'error' => 'rose',
        'cyan', 'blue-light', 'sky', 'info' => 'cyan',
        'indigo', 'primary', 'blue', 'in_progress', 'processing' => 'indigo',
        'purple', 'violet' => 'purple',
        'secondary', 'slate', 'neutral', 'dark', 'gray', 'grey', 'black', 'inactive' => 'slate',
        default => 'slate',
    };

    $darkPalettes = [
        'emerald' => 'background: rgba(16, 185, 129, 0.16); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.35);',
        'teal'    => 'background: rgba(20, 184, 166, 0.16); color: #2dd4bf; border: 1px solid rgba(45, 212, 191, 0.35);',
        'amber'   => 'background: rgba(245, 158, 11, 0.16); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.35);',
        'rose'    => 'background: rgba(239, 68, 68, 0.16); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.35);',
        'cyan'    => 'background: rgba(6, 182, 212, 0.16); color: #38bdf8; border: 1px solid rgba(6, 182, 212, 0.35);',
        'indigo'  => 'background: rgba(99, 102, 241, 0.16); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.35);',
        'purple'  => 'background: rgba(168, 85, 247, 0.16); color: #c084fc; border: 1px solid rgba(168, 85, 247, 0.35);',
        'slate'   => 'background: rgba(148, 163, 184, 0.16); color: #cbd5e1; border: 1px solid rgba(148, 163, 184, 0.35);',
    ];

    $isLight = ($theme === 'light');
    $paletteStyle = $isLight ? '' : ($darkPalettes[$colorKey] ?? $darkPalettes['slate']);

    $sizes = [
        'xs' => 'font-size: 10.5px; padding: 2.5px 8px; gap: 5px;',
        'sm' => 'font-size: 11px; padding: 4px 12px; gap: 6px;',
        'md' => 'font-size: 12px; padding: 6px 14px; gap: 7px;',
    ];
    $sizeStyle = $sizes[$size] ?? $sizes['sm'];
    $casingStyle = $uppercase ? 'text-transform: uppercase; letter-spacing: 0.5px;' : 'text-transform: none; letter-spacing: 0.2px;';

    $badgeClasses = trim('badge badge-live-status ' . ($isLight ? "badge-soft-{$colorKey}" : 'rounded-pill'));
@endphp

<span {{ $attributes->merge([
    'class' => $badgeClasses,
    'data-badge-variant' => $theme,
    'style' => "display: inline-flex; align-items: center; justify-content: center; vertical-align: middle; line-height: 1; border-radius: 9999px; font-weight: 700; user-select: none; {$casingStyle} {$paletteStyle} {$sizeStyle}"
]) }}>
    @if ($dot)
        <span class="dot badge-dot-wrap flex-shrink-0 align-self-center" style="position: relative; display: inline-flex; align-items: center; justify-content: center; width: 8px; height: 8px; margin: 0; top: 0; background: transparent;" aria-hidden="true">
            @if ($pulse)
                <span class="badge-dot-pulse-ring" style="position: absolute; inset: 0; width: 100%; height: 100%; border-radius: 50%; background-color: currentColor; opacity: 0.75; animation: live-badge-ping 1.6s cubic-bezier(0, 0, 0.2, 1) infinite;"></span>
            @endif
            <span class="badge-dot-core" style="position: relative; width: 6px; height: 6px; border-radius: 50%; background-color: currentColor; display: block;"></span>
        </span>
    @elseif ($icon)
        @php
            $isFa = str_starts_with($icon, 'fa');
            $iconClass = $isFa ? $icon : 'icon ni ' . $icon;
        @endphp
        <em class="{{ $iconClass }}" style="font-size: 1.1em; line-height: 1; flex-shrink: 0; align-self: center;" aria-hidden="true"></em>
    @endif

    <span class="align-self-center" style="display: inline-block; line-height: 1;">
        {{ $label !== null ? ui_trans((string) $label) : $slot }}
    </span>
</span>
