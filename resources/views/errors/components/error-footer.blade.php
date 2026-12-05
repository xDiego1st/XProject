{{-- Enterprise Metadata, Traceable Correlation Reference ID & Support Links --}}
<footer class="xp-err-footer xp-stagger-6" role="contentinfo">
    <div class="xp-err-meta-group">
        <div class="xp-err-meta-item">
            <span class="xp-err-meta-label">Platform</span>
            <span class="xp-err-meta-value">{{ $error['appName'] }}</span>
        </div>

        <span class="xp-err-meta-divider" aria-hidden="true"></span>

        <div class="xp-err-meta-item">
            <span class="xp-err-meta-label">Waktu Kejadian</span>
            <time class="xp-err-meta-value">{{ $error['timestamp'] }} ({{ $error['timezone'] }})</time>
        </div>

        @if (! empty($error['referenceId']))
            <span class="xp-err-meta-divider" aria-hidden="true"></span>

            <div class="xp-err-meta-item">
                <span class="xp-err-meta-label">Reference ID</span>
                <button type="button"
                        class="xp-ref-copy-btn"
                        data-copy-ref="{{ $error['referenceId'] }}"
                        aria-label="Salin Reference ID {{ $error['referenceId'] }}"
                        title="Klik untuk menyalin Correlation ID lengkap">
                    <code>{{ $error['referenceShort'] }}</code>
                    <svg class="xp-ref-copy-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                    <span class="xp-ref-copy-status" data-copy-feedback aria-live="polite"></span>
                </button>
            </div>
        @endif
    </div>

    @if (! empty($error['supportLinks']))
        <nav class="xp-err-support-nav" aria-label="Tautan bantuan dan status">
            @foreach ($error['supportLinks'] as $link)
                <a href="{{ $link['href'] }}" class="xp-err-support-link">
                    {{ $link['label'] }}
                </a>
            @endforeach
        </nav>
    @endif
</footer>
