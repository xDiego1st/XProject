{{-- Expressive HTTP Status Code Header & Category Pill --}}
<div class="xp-err-code-block xp-stagger-2">
    <div class="xp-err-pill" role="status" aria-label="Status HTTP {{ $error['status'] }} {{ $error['label'] }}">
        <span class="xp-err-pill-dot" aria-hidden="true"></span>
        <span class="xp-err-pill-eyebrow">{{ $error['eyebrow'] }}</span>
        <span class="xp-err-pill-sep" aria-hidden="true">•</span>
        <span class="xp-err-pill-label">{{ $error['category'] }}</span>
    </div>

    <div class="xp-err-code-row" aria-hidden="true">
        <span class="xp-err-code-prefix">HTTP</span>
        <span class="xp-err-code-number">{{ $error['status'] }}</span>
        <span class="xp-err-code-tag">{{ $error['label'] }}</span>
    </div>
</div>
