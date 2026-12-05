{{-- Smart Contextual Recovery Actions (No-JS Safe + Progressive Enhancement) --}}
<div class="xp-err-actions xp-stagger-4" role="group" aria-label="Tindakan pemulihan yang tersedia">
    @foreach ($error['actions'] as $action)
        @php
            $isPrimary = ($action['variant'] ?? 'secondary') === 'primary';
            $actionType = $action['action'] ?? 'link';
            $icon = $action['icon'] ?? 'home';
        @endphp

        <a href="{{ $action['href'] }}"
           class="xp-btn {{ $isPrimary ? 'xp-btn--primary' : 'xp-btn--secondary' }}"
           @if ($actionType !== 'link') data-error-action="{{ $actionType }}" @endif
           @if ($isPrimary) data-mascot-react="true" @endif>
            <span class="xp-btn-icon" aria-hidden="true">
                @switch($icon)
                    @case('dashboard')
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                        @break
                    @case('home')
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/></svg>
                        @break
                    @case('login')
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                        @break
                    @case('refresh')
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><polyline points="21 3 21 9 15 9"/></svg>
                        @break
                    @case('status')
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                        @break
                    @default
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                @endswitch
            </span>
            <span>{{ $action['label'] }}</span>
        </a>
    @endforeach
</div>
