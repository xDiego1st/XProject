@props([
    'type' => 'bar',
    'height' => 260,
    'withCard' => false,
    'titleWidth' => '180px',
])

@if ($withCard)
    <div class="admin-shimmer-surface p-3 p-md-4 mb-4" aria-hidden="true">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <span class="dash-shimmer d-block mb-1" style="width: {{ $titleWidth }}; height: 18px; border-radius: 6px;"></span>
                <span class="dash-shimmer d-block" style="width: 140px; height: 12px; border-radius: 4px;"></span>
            </div>
            <span class="dash-shimmer" style="width: 84px; height: 24px; border-radius: 999px;"></span>
        </div>
@endif

@if ($type === 'donut')
    <div class="dash-donut-shimmer-wrap" style="min-height: {{ (int) $height }}px;" aria-hidden="true">
        <span class="dash-shimmer" style="width: 170px; height: 170px; border-radius: 50%;"></span>
        <div class="d-flex gap-3 flex-wrap justify-content-center mt-3">
            <span class="dash-shimmer" style="width: 72px; height: 12px;"></span>
            <span class="dash-shimmer" style="width: 72px; height: 12px;"></span>
            <span class="dash-shimmer" style="width: 72px; height: 12px;"></span>
        </div>
    </div>
@else
    <div class="dash-chart-shimmer-wrap" style="min-height: {{ (int) $height }}px;" aria-hidden="true">
        <div class="dash-chart-shimmer-bars" style="height: {{ max(140, (int) $height - 45) }}px;">
            @foreach ([58, 82, 46, 91, 67, 75, 52, 86, 62, 70] as $h)
                <span class="dash-shimmer flex-grow-1" style="height: {{ $h }}%; border-radius: 6px 6px 2px 2px;"></span>
            @endforeach
        </div>
        <div class="d-flex justify-content-between gap-2 pt-2">
            @for ($i = 0; $i < 6; $i++)
                <span class="dash-shimmer" style="width: 44px; height: 11px;"></span>
            @endfor
        </div>
    </div>
@endif

@if ($withCard)
    </div>
@endif
