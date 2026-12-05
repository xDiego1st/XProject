@php
    $accent = $data['accent'] ?? 'indigo';
    $icon = $data['icon'] ?? 'ni-grid-alt';
    $subtitle = $data['subtitle'] ?? '';
    $metrics = is_array($data['metrics'] ?? null) ? $data['metrics'] : [];
    $actionUrl = $data['action_url'] ?? null;
    $actionLabel = $data['action_label'] ?? 'Detail';

    $accentIconClass = match ($accent) {
        'emerald' => 'bg-success-dim text-success',
        'rose' => 'bg-danger-dim text-danger',
        'amber' => 'bg-warning-dim text-warning',
        'cyan' => 'bg-info-dim text-info',
        'purple' => 'bg-purple-dim text-purple',
        default => 'bg-primary-dim text-primary',
    };
@endphp

<div class="dash-card h-100 p-3 d-flex flex-column justify-content-between">
    <div>
        <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0 {{ $accentIconClass }}"
                    style="width: 36px; height: 36px;">
                    <em class="icon ni {{ $icon }} fs-18px"></em>
                </span>
                <div class="min-w-0">
                    <h6 class="dash-heading fw-bold fs-14px mb-0 text-truncate">{{ $title }}</h6>
                    @if ($subtitle !== '')
                        <p class="text-muted fs-11px mb-0 text-truncate" title="{{ $subtitle }}">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>
            @if ($actionUrl)
                <a href="{{ $actionUrl }}" wire:navigate
                    class="btn btn-xs dash-shortcut-pill rounded-pill px-2.5 flex-shrink-0">
                    <span>{{ $actionLabel }}</span>
                    <em class="icon ni ni-arrow-right ms-1"></em>
                </a>
            @endif
        </div>

        <div class="row g-2">
            @foreach ($metrics as $metric)
                @php
                    $tone = $metric['tone'] ?? 'indigo';
                    $valClass = match ($tone) {
                        'emerald' => 'text-success',
                        'rose' => 'text-danger',
                        'amber' => 'text-warning',
                        'cyan' => 'text-info',
                        'slate' => 'text-muted',
                        default => 'text-primary',
                    };
                @endphp
                <div class="col-4">
                    <div class="p-2 rounded-3 border dash-divider text-center">
                        <div class="fw-bolder fs-16px {{ $valClass }}">{{ $metric['value'] ?? '0' }}</div>
                        <div class="text-muted fs-10px text-truncate mt-0.5" title="{{ $metric['label'] ?? '' }}">
                            {{ $metric['label'] ?? '' }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
