@props([
    'count' => 6,
    'col' => 'col-md-6 col-xl-4',
    'rowClass' => 'row g-3 mb-4',
])

<div class="{{ $rowClass }}" aria-hidden="true">
    @for ($i = 0; $i < (int) $count; $i++)
        <div class="{{ $col }}">
            <div class="admin-shimmer-surface admin-shimmer-grid-card h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="dash-shimmer flex-shrink-0" style="width: 42px; height: 42px; border-radius: 10px;"></span>
                        <div class="flex-grow-1 min-w-0">
                            <span class="dash-shimmer d-block mb-1" style="width: 72%; height: 16px; border-radius: 5px;"></span>
                            <span class="dash-shimmer d-block" style="width: 48%; height: 12px; border-radius: 4px;"></span>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4"><span class="dash-shimmer d-block w-100" style="height: 44px; border-radius: 8px;"></span></div>
                        <div class="col-4"><span class="dash-shimmer d-block w-100" style="height: 44px; border-radius: 8px;"></span></div>
                        <div class="col-4"><span class="dash-shimmer d-block w-100" style="height: 44px; border-radius: 8px;"></span></div>
                    </div>
                </div>
                <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                    <span class="dash-shimmer" style="width: 76px; height: 18px; border-radius: 999px;"></span>
                    <span class="dash-shimmer" style="width: 92px; height: 14px; border-radius: 4px;"></span>
                </div>
            </div>
        </div>
    @endfor
</div>
