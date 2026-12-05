@props(['kk', 'warga'])

<div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
    <div class="d-flex align-items-center bg-white rounded-pill px-2 py-1 shadow-sm" style="border: 1px solid #f2f3f7;">
        <div class="bg-primary-dim text-primary rounded-circle d-flex align-items-center justify-content-center me-1"
            style="width: 20px; height: 20px;">
            <em class="icon ni ni-users" style="font-size: 11px;"></em>
        </div>
        <span class="fw-bold text-dark me-1" style="font-size: 12px;">{{ number_format($kk) }}</span>
        <span class="text-muted" style="font-size: 10px; font-weight: 500; text-transform: uppercase;">KK</span>
    </div>
    <div class="d-flex align-items-center bg-white rounded-pill px-2 py-1 shadow-sm" style="border: 1px solid #f2f3f7;">
        <div class="bg-info-dim text-info rounded-circle d-flex align-items-center justify-content-center me-1"
            style="width: 20px; height: 20px;">
            <em class="icon ni ni-user" style="font-size: 11px;"></em>
        </div>
        <span class="fw-bold text-dark me-1" style="font-size: 12px;">{{ number_format($warga) }}</span>
        <span class="text-muted" style="font-size: 10px; font-weight: 500; text-transform: uppercase;">Warga</span>
    </div>
</div>
