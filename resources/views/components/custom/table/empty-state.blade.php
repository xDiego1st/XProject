@props([
    'colspan' => 6,
    'icon' => 'ni-inbox',
    'title' => null,
    'description' => null,
])

@php
    $resolvedTitle = $title !== null ? ui_trans((string) $title) : __('table.empty_state.default_title');
    $resolvedDescription = $description !== null ? ui_trans((string) $description) : __('table.empty_state.default_desc');
@endphp

<tr>
    <td colspan="{{ $colspan }}" class="text-center py-5">
        <div class="empty-state-wrap d-flex flex-column align-items-center justify-content-center">
            <div class="stat-icon-wrap bg-light text-muted rounded-circle mb-3 d-inline-flex align-items-center justify-content-center"
                style="width: 64px; height: 64px;">
                <em class="icon ni {{ $icon }} fs-28px text-secondary"></em>
            </div>
            <h6 class="fw-bold text-dark mb-1">{{ $resolvedTitle }}</h6>
            <p class="text-muted small mb-3" style="max-width: 360px;">
                {{ $resolvedDescription }}
            </p>
            @if ($slot->isNotEmpty())
                <div>
                    {{ $slot }}
                </div>
            @endif
        </div>
    </td>
</tr>
