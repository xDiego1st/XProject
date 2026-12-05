@props([
    'rows' => 6,
    'cols' => 5,
    'withToolbar' => true,
    'withHeader' => false,
    'hasAvatar' => false,
    'hasCheckbox' => false,
])

<div class="w-100" aria-hidden="true">
    @if ($withHeader)
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="dash-shimmer" style="width: 220px; height: 26px; border-radius: 8px;"></span>
                    <span class="dash-shimmer" style="width: 96px; height: 20px; border-radius: 999px;"></span>
                </div>
                <span class="dash-shimmer d-block" style="width: 290px; max-width: 100%; height: 14px; border-radius: 4px;"></span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="dash-shimmer" style="width: 110px; height: 34px; border-radius: 999px;"></span>
                <span class="dash-shimmer" style="width: 125px; height: 34px; border-radius: 999px;"></span>
            </div>
        </div>
    @endif

    <div class="admin-shimmer-surface overflow-hidden">
        @if ($withToolbar)
            <div class="admin-shimmer-toolbar px-3 px-md-4 py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="dash-shimmer" style="width: 210px; height: 34px; border-radius: 8px;"></span>
                    <span class="dash-shimmer d-none d-sm-inline-block" style="width: 86px; height: 34px; border-radius: 8px;"></span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="dash-shimmer" style="width: 72px; height: 34px; border-radius: 8px;"></span>
                    <span class="dash-shimmer" style="width: 34px; height: 34px; border-radius: 8px;"></span>
                    <span class="dash-shimmer" style="width: 34px; height: 34px; border-radius: 8px;"></span>
                </div>
            </div>
        @endif

        <div class="admin-shimmer-thead px-3 px-md-4 py-2 d-none d-md-flex align-items-center justify-content-between gap-3">
            @for ($c = 0; $c < (int) $cols; $c++)
                <span class="dash-shimmer" style="width: {{ $c === 0 ? '14%' : ($c === ((int) $cols - 1) ? '10%' : '16%') }}; height: 12px; border-radius: 4px;"></span>
            @endfor
        </div>

        <div class="px-3 px-md-4">
            @for ($r = 0; $r < (int) $rows; $r++)
                <div class="admin-shimmer-tr py-3 d-flex align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3 flex-grow-1 min-w-0">
                        @if ($hasCheckbox)
                            <span class="dash-shimmer flex-shrink-0" style="width: 18px; height: 18px; border-radius: 4px;"></span>
                        @endif
                        @if ($hasAvatar)
                            <span class="dash-shimmer flex-shrink-0" style="width: 40px; height: 40px; border-radius: 10px;"></span>
                        @endif
                        <div class="d-flex flex-wrap align-items-center gap-3 flex-grow-1 min-w-0">
                            <div style="min-width: 120px;">
                                <span class="dash-shimmer d-block mb-1" style="width: 115px; height: 14px; border-radius: 4px;"></span>
                                <span class="dash-shimmer d-block" style="width: 82px; height: 11px; border-radius: 4px;"></span>
                            </div>
                            @for ($c = 1; $c < max(2, (int) $cols - 1); $c++)
                                <div class="d-none {{ $c >= 3 ? 'd-lg-block' : 'd-md-block' }}" style="min-width: 90px;">
                                    <span class="dash-shimmer d-block" style="width: {{ 70 + (($c * 17) % 45) }}px; height: 16px; border-radius: 6px;"></span>
                                </div>
                            @endfor
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <span class="dash-shimmer d-none d-sm-inline-block" style="width: 78px; height: 22px; border-radius: 999px;"></span>
                        <span class="dash-shimmer" style="width: 58px; height: 28px; border-radius: 8px;"></span>
                    </div>
                </div>
            @endfor
        </div>

        <div class="px-3 px-md-4 py-3 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
            <span class="dash-shimmer" style="width: 170px; height: 14px; border-radius: 4px;"></span>
            <div class="d-flex align-items-center gap-1">
                <span class="dash-shimmer" style="width: 30px; height: 30px; border-radius: 8px;"></span>
                <span class="dash-shimmer" style="width: 30px; height: 30px; border-radius: 8px;"></span>
                <span class="dash-shimmer" style="width: 30px; height: 30px; border-radius: 8px;"></span>
                <span class="dash-shimmer" style="width: 30px; height: 30px; border-radius: 8px;"></span>
            </div>
        </div>
    </div>
</div>
