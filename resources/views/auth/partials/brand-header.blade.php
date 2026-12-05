@php
    $appName = config('platform.name', config('app.name', 'ProjectStarter'));
    $appIcon = 'assets/images/logo-default.svg';

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('web_settings')) {
            $appName = (string) \App\Models\WebSettings::get('app_name_short', $appName);
            $appIcon = (string) \App\Models\WebSettings::get('app_icon', $appIcon);
        }
    } catch (\Throwable) {
        // Fallback to config defaults
    }
@endphp

<div class="auth-brand-header">
    <a href="{{ url('/') }}" class="auth-brand-link">
        <img class="auth-brand-logo" src="{{ asset($appIcon) }}" alt="{{ $appName }}">
        <span class="auth-brand-name">{{ $appName }}</span>
    </a>
</div>
