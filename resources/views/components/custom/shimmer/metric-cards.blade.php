@props([
    'count' => 4,
    'col' => 'col-6 col-md-3',
    'rowClass' => 'row g-3 mb-4',
])

<div class="{{ $rowClass }}" aria-hidden="true">
    @for ($i = 0; $i < (int) $count; $i++)
        <div class="{{ $col }}">
            <div class="admin-shimmer-metric-card h-100 d-flex align-items-center justify-content-between gap-2">
                <div class="min-w-0 flex-grow-1">
                    <span class="dash-shimmer d-block mb-2" style="width: 68%; max-width: 120px; height: 11px; border-radius: 4px;"></span>
                    <span class="dash-shimmer d-block mb-2" style="width: 48%; max-width: 82px; height: 24px; border-radius: 6px;"></span>
                    <span class="dash-shimmer d-block" style="width: 78%; max-width: 140px; height: 11px; border-radius: 4px;"></span>
                </div>
                <span class="dash-shimmer flex-shrink-0" style="width: 42px; height: 42px; border-radius: 12px;"></span>
            </div>
        </div>
    @endfor
</div>
