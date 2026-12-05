@props([
    'title',
    'badge' => null,
    'badgeStyle' => null,
    'statusLabel' => null,
    'statusColor' => null,
    'theme' => null, // indigo, blue, teal, purple, emerald, cyan, rose, sky, amber, slate
    'icon' => 'ni-grid-alt',
    'iconGrad' => null,
    'description' => null,
    'moreLabel' => 'Menu aksi tambahan lainnya',
    'tooltip' => null,
])

@php
    $routeName = (string) (request()->route()?->getName() ?? '');
    $resolvedTheme = strtolower(trim((string) ($theme ?? '')));

    if ($resolvedTheme === '') {
        $resolvedTheme = match (true) {
            str_starts_with($routeName, 'admin.iam.'), str_contains($routeName, 'organization-units') => 'emerald',
            str_contains($routeName, 'security'), str_contains($routeName, 'audit'), str_contains($routeName, 'user-activity') => 'rose',
            str_starts_with($routeName, 'admin.system.storage.') => 'sky',
            str_contains($routeName, 'whatsapp'), str_contains($routeName, 'letter-formats') => 'teal',
            str_contains($routeName, 'campaigns') => 'purple',
            str_starts_with($routeName, 'admin.forms.') => 'blue',
            str_starts_with($routeName, 'admin.users.'), $routeName === 'admin.dashboard' => 'indigo',
            str_starts_with($routeName, 'admin.system.') => 'cyan',
            str_contains($routeName, 'settings'), str_contains($routeName, 'notification'), str_contains($routeName, 'signature'), str_contains($routeName, 'account') => 'amber',
            default => 'indigo',
        };
    }

    $validThemes = ['indigo', 'blue', 'teal', 'purple', 'emerald', 'cyan', 'rose', 'sky', 'amber', 'slate'];
    if (! in_array($resolvedTheme, $validThemes, true)) {
        $resolvedTheme = 'indigo';
    }

    $liveBadgeColor = $statusColor ?: match ($resolvedTheme) {
        'emerald', 'teal' => 'emerald',
        'rose' => 'rose',
        'amber' => 'amber',
        'purple' => 'purple',
        'cyan', 'sky', 'blue' => 'cyan',
        default => 'indigo',
    };

    $translatedTitle = ui_trans((string) $title);
    $translatedBadge = $badge !== null ? ui_trans((string) $badge) : null;
    $translatedStatusLabel = $statusLabel !== null ? ui_trans((string) $statusLabel) : null;
    $translatedDescription = $description !== null ? ui_trans((string) $description) : null;
    $translatedMoreLabel = ui_trans((string) $moreLabel);
    $translatedTooltip = $tooltip !== null ? ui_trans((string) $tooltip) : null;
@endphp

<div class="nk-block-head nk-block-head-sm mb-3 exec-header-wrap exec-hero-card theme-{{ $resolvedTheme }}">
    <div class="exec-hero-glow" aria-hidden="true"></div>

    <div class="nk-block-between g-3 flex-wrap align-items-center exec-hero-inner">
        {{-- Sisi Kiri: Ikon Modul, Eyebrow Status/Badge, Judul & Deskripsi --}}
        <div class="nk-block-head-content exec-hero-main-col">
            <div class="exec-hero-grid">
                <div class="exec-hero-icon-box" aria-hidden="true" @if ($iconGrad) style="background: {{ $iconGrad }};" @endif>
                    <em class="icon ni {{ $icon }}"></em>
                </div>

                <div class="exec-hero-heading-col min-w-0">
                    @if ($statusLabel || $badge || isset($badges))
                        <div class="d-flex align-items-center gap-1 mb-1 flex-wrap">
                            @if ($translatedStatusLabel)
                                <x-custom.badge.live-status :color="$liveBadgeColor" :label="$translatedStatusLabel" />
                            @endif

                            @if ($translatedBadge)
                                <span class="badge exec-hero-pill" @if ($badgeStyle) style="{{ $badgeStyle }}" @endif>
                                    <span class="exec-hero-pill-dot" aria-hidden="true"></span>
                                    <span>{{ $translatedBadge }}</span>
                                </span>
                            @endif

                            @if (isset($badges))
                                {{ $badges }}
                            @endif
                        </div>
                    @endif

                    <h2 class="nk-block-title page-title exec-hero-title">
                        <span>{{ $translatedTitle }}</span>@if ($translatedTooltip)<span class="exec-hero-tooltip-inline"><x-custom.tooltip-hint :text="$translatedTooltip" /></span>@endif
                    </h2>
                </div>

                @if ($translatedDescription)
                    <p class="exec-hero-desc">
                        {{ $translatedDescription }}
                    </p>
                @endif
            </div>
        </div>

        {{-- Sisi Kanan: Action Tools (Slot) --}}
        @if (isset($actions) || isset($moreActions))
            <div class="nk-block-head-content ms-auto exec-hero-actions-col">
                <div class="exec-header-actions">
                    @if (isset($actions))
                        {{ $actions }}
                    @endif

                    @if (isset($moreActions))
                        <div class="dropdown d-inline-block position-relative">
                            <button type="button"
                                class="btn exec-more-btn"
                                data-bs-toggle="dropdown"
                                data-bs-display="static"
                                data-bs-auto-close="true"
                                data-tooltip="{{ $translatedMoreLabel }}"
                                data-bs-placement="bottom"
                                aria-expanded="false"
                                aria-label="{{ $translatedMoreLabel }}">
                                <em class="icon ni ni-more-v"></em>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end exec-more-dropdown">
                                {{ $moreActions }}
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
