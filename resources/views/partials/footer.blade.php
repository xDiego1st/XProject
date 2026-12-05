<div class="nk-footer mt-auto sticky-bottom"
    style="border-top: 1px solid #e5e9f2; box-shadow: 0 -4px 10px rgba(0,0,0,0.04); position: sticky; bottom: 0; z-index: 990; padding-bottom: max(16px, env(safe-area-inset-bottom));">
    <div class="container-fluid">
        <div class="nk-footer-wrap"
            style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">

            <div class="nk-footer-copyright"
                style="flex: 1 1 300px; text-align: inherit; display: flex; justify-content: center; md-justify-content: flex-start;">
                <p style="margin: 0; font-size: 13px; color: #526484; line-height: 1.5; width: 100%;">
                    &copy; {{ date('Y') }}
                    <button type="button"
                        class="nk-footer-brand-trigger nk-footer-brand-trigger-name"
                        onclick="window.dispatchEvent(new CustomEvent('open-admin-brand-modal'))"
                        title="Lihat informasi aplikasi &amp; pengembang">
                        {{ config('app.name') }}
                    </button>
                    <span style="margin: 0 4px; color: #dbdfea;">|</span>
                    Powered by
                    <button type="button"
                        class="nk-footer-brand-trigger"
                        onclick="window.dispatchEvent(new CustomEvent('open-admin-brand-modal'))"
                        title="Lihat informasi aplikasi &amp; pengembang">
                        <span class="nk-footer-brand-trigger-dot" aria-hidden="true"></span>
                        <span>{{ config('platform.name', 'ProjectStarter') }}</span>
                    </button>
                </p>
            </div>

            <div class="nk-footer-links"
                style="flex: 1 1 auto; display: flex; justify-content: right; padding-right: 20px;">
                <ul class="nav nav-sm"
                    style="list-style: none; display: flex; align-items: center; margin: 0; padding: 0;">
                    <li class="nav-item" style="display: flex; align-items: center;">
                        <button type="button"
                            class="nk-footer-tagline-trigger"
                            onclick="window.dispatchEvent(new CustomEvent('open-admin-brand-modal'))"
                            title="Lihat informasi aplikasi &amp; pengembang">
                            <i class="ni ni-calendar-check" style="margin-right: 3px;"></i>
                            <span>{{ config('app.name') }}</span>
                            <span style="margin: 0 3px;">&bull;</span>
                            <span class="nk-footer-tagline-text">{{ config('platform.tagline', 'Enterprise Application Platform') }}</span>
                        </button>
                    </li>
                </ul>
            </div>

        </div>
    </div>
</div>

<x-custom.modal.admin-brand-info />

<a href="#" id="backToTop" onclick="window.scrollTo({top: 0, behavior: 'smooth'}); return false;"
    style="position: fixed; bottom: max(84px, calc(76px + env(safe-area-inset-bottom))); right: 20px; width: 38px; height: 38px; background: #3f51b5; color: #ffffff; border-radius: 50%; display: none; align-items: center; justify-content: center; text-decoration: none; box-shadow: 0 4px 12px rgba(63, 81, 181, 0.3); z-index: 999; border: none; transition: opacity 0.3s ease;">
    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
        <path fill-rule="evenodd"
            d="M8 12a.5.5 0 0 0 .5-.5V5.707l2.146 2.147a.5.5 0 0 0 .708-.708l-3-3a.5.5 0 0 0-.708 0l-3 3a.5.5 0 1 0 .708.708L7.5 5.707V11.5a.5.5 0 0 0 .5.5z" />
    </svg>
</a>
