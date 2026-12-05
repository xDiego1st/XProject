@php
    $noticeEnabled = false;
    $noticeTitle = 'Pemberitahuan Sistem';
    $noticeHTML = '';
    $noticeVersion = 'v1';
    $appName = config('platform.name', config('app.name', 'ProjectStarter'));

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('web_settings')) {
            $noticeEnabled = \App\Models\WebSettings::bool('login_notice_enabled', false);
            $noticeTitle = (string) \App\Models\WebSettings::get('login_notice_title', 'Pemberitahuan Sistem ' . $appName);
            $noticeHTML = \App\Platform\Auth\Support\HtmlNoticeSanitizer::sanitize(
                (string) \App\Models\WebSettings::get('login_notice_message', '')
            );
            $noticeVersion = (string) \App\Models\WebSettings::get('login_notice_version', 'v1');
            $appName = (string) \App\Models\WebSettings::get('app_name_short', $appName);
        }
    } catch (\Throwable) {
        $noticeEnabled = false;
    }

    $shownKey = "login_notice_ack_{$noticeVersion}";
    $alreadyShownSes = session()->get($shownKey, false);
    $cookieSeen = request()->cookie('login_notice_seen');
    $alreadyShown = $alreadyShownSes || $cookieSeen === $noticeVersion;
    $previewNotice = request()->has('preview_notice') || request()->has('notice');
    $autoShow = ($previewNotice || ! $alreadyShown) && ! request()->has('no_notice');
@endphp

@if ($noticeEnabled && $noticeHTML !== '')
    <div x-data="loginNoticeModal"
         data-should-auto-show="{{ $autoShow ? 'true' : 'false' }}"
         data-notice-version="{{ $noticeVersion }}"
         data-ack-url="{{ route('notice.ack') }}"
         data-csrf-token="{{ csrf_token() }}"
         @open-login-notice.window="show()"
         @keydown.escape.window="hide()"
         x-cloak>

        <div class="login-notice-backdrop"
             x-show="open"
             x-transition.opacity
             @click="hide()"></div>

        <div class="login-notice-modal"
             x-show="open"
             @click.self="hide()"
             role="dialog"
             aria-modal="true"
             aria-labelledby="loginNoticeTitle">

            <div class="login-notice-dialog" x-show="open" x-transition>
                <div class="login-notice-card">
                    <div class="login-notice-header">
                        <div class="notice-meta-bar">
                            <span class="notice-badge-pulse">
                                <span class="notice-pulse-dot"></span>
                                <span>Pemberitahuan Sistem</span>
                            </span>

                            <button type="button" class="notice-close-btn" @click="hide()" aria-label="Tutup Pemberitahuan" title="Tutup">
                                <em class="icon ni ni-cross"></em>
                            </button>
                        </div>

                        <h4 class="notice-header-title" id="loginNoticeTitle">{{ $noticeTitle }}</h4>
                        <p class="notice-header-sub">Informasi resmi penggunaan sistem {{ $appName }}</p>
                    </div>

                    <div class="login-notice-body">
                        <div class="login-notice">
                            {!! $noticeHTML !!}
                        </div>
                    </div>

                    <div class="login-notice-footer">
                        <button type="button" class="auth-secondary-btn w-auto px-3" @click="hide()">
                            Nanti Saja
                        </button>
                        <button type="button"
                                class="auth-submit-btn w-auto px-4"
                                :disabled="acknowledging"
                                @click="ack()">
                            <span x-show="!acknowledging" class="notice-ack-content">
                                <span>Saya Mengerti</span>
                                <em class="icon ni ni-arrow-right"></em>
                            </span>
                            <span x-show="acknowledging" x-cloak style="display: none;" class="notice-ack-loading">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                <span>Menyimpan...</span>
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
