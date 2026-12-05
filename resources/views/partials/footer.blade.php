<footer class="nk-footer mt-auto app-admin-footer">
    <div class="container-fluid">
        <div class="nk-footer-wrap d-flex flex-column flex-md-row align-items-center justify-content-between gap-2 text-center text-md-start">
            <div class="nk-footer-copyright min-w-0">
                <p class="mb-0 fs-13px lh-base app-footer-copy">
                    &copy; {{ date('Y') }}
                    <button type="button"
                        class="nk-footer-brand-trigger nk-footer-brand-trigger-name"
                        data-csp-dispatch="open-admin-brand-modal"
                        title="Lihat informasi aplikasi &amp; pengembang">
                        {{ config('app.name') }}
                    </button>
                    <span class="mx-1 app-footer-sep">|</span>
                    {{ __('navigation.footer.powered_by') }}
                    <button type="button"
                        class="nk-footer-brand-trigger"
                        data-csp-dispatch="open-admin-brand-modal"
                        title="Lihat informasi aplikasi &amp; pengembang">
                        <span class="nk-footer-brand-trigger-dot" aria-hidden="true"></span>
                        <span>{{ config('platform.name', 'ProjectStarter') }}</span>
                    </button>
                </p>
            </div>

            <div class="nk-footer-links flex-shrink-0">
                <ul class="nav nav-sm align-items-center justify-content-center justify-content-md-end mb-0 p-0">
                    <li class="nav-item d-flex align-items-center">
                        <button type="button"
                            class="nk-footer-tagline-trigger"
                            data-csp-dispatch="open-admin-brand-modal"
                            title="Lihat informasi aplikasi &amp; pengembang">
                            <i class="ni ni-calendar-check me-1"></i>
                            <span>{{ config('app.name') }}</span>
                            <span class="mx-1">&bull;</span>
                            <span class="nk-footer-tagline-text">{{ config('platform.tagline', 'Enterprise Application Platform') }}</span>
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</footer>

<x-custom.modal.admin-brand-info />

<a href="#" id="backToTop" data-csp-scroll-top aria-label="{{ __('navigation.footer.back_to_top') }}"
    style="position: fixed; bottom: max(20px, calc(16px + env(safe-area-inset-bottom))); right: max(16px, env(safe-area-inset-right)); width: 42px; height: 42px; background: #3f51b5; color: #ffffff; border-radius: 50%; display: none; align-items: center; justify-content: center; text-decoration: none; box-shadow: 0 4px 12px rgba(63, 81, 181, 0.3); z-index: 999; border: none; transition: opacity 0.3s ease;">
    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
        <path fill-rule="evenodd"
            d="M8 12a.5.5 0 0 0 .5-.5V5.707l2.146 2.147a.5.5 0 0 0 .708-.708l-3-3a.5.5 0 0 0-.708 0l-3 3a.5.5 0 1 0 .708.708L7.5 5.707V11.5a.5.5 0 0 0 .5.5z" />
    </svg>
</a>
