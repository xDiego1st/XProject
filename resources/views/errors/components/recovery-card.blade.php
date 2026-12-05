{{-- Contextual Helpful Guidance, Real Retry-After Banner & Safe Maintenance Notice --}}
<section class="xp-recovery-card xp-stagger-5" aria-labelledby="xp-recovery-heading">
    @if (! empty($error['maintenanceNotice']))
        <div class="xp-context-banner xp-context-banner--maintenance" role="note">
            <span class="xp-context-banner-icon" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            </span>
            <div>
                <strong class="xp-context-banner-title">Pengumuman Pemeliharaan</strong>
                <p class="xp-context-banner-text">{{ $error['maintenanceNotice'] }}</p>
            </div>
        </div>
    @endif

    @if (! empty($error['retryAfterSeconds']))
        <div class="xp-context-banner xp-context-banner--retry" role="status" aria-live="polite" data-retry-after="{{ (int) $error['retryAfterSeconds'] }}">
            <span class="xp-context-banner-icon" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </span>
            <div>
                <strong class="xp-context-banner-title">Waktu Tunggu Disarankan (Retry-After)</strong>
                <p class="xp-context-banner-text">
                    Silakan coba kembali dalam
                    <span class="xp-retry-countdown" data-retry-countdown>{{ (int) $error['retryAfterSeconds'] }}</span> detik.
                </p>
            </div>
        </div>
    @endif

    <div class="xp-recovery-head">
        <h2 id="xp-recovery-heading" class="xp-recovery-title">Langkah yang Dapat Anda Lakukan</h2>
        <span class="xp-recovery-reassurance">{{ $error['reassurance'] }}</span>
    </div>

    <ul class="xp-recovery-list">
        @foreach ($error['hints'] as $hint)
            <li class="xp-recovery-item">
                <span class="xp-recovery-bullet" aria-hidden="true">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                </span>
                <span>{{ $hint }}</span>
            </li>
        @endforeach
    </ul>
</section>
