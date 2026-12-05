<div>
    @push('styles')
        <link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css" rel="stylesheet">
        <link rel="stylesheet" href="{{ asset('assets/css/editors/quill.css?ver=3.2.3') }}">
    @endpush

    @once
        <style>
            .ws-section-card {
                border: 1px solid #e2e8f0;
                border-radius: 14px;
                background-color: #ffffff;
                box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
                transition: border-color 0.18s ease, box-shadow 0.18s ease;
            }
            .ws-section-head {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                padding: 13px 18px;
                border-bottom: 1px solid #f1f5f9;
            }
            .ws-section-body {
                padding: 16px 18px;
            }
            .ws-help-tip {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 18px;
                height: 18px;
                border-radius: 999px;
                color: #64748b;
                background-color: #f1f5f9;
                font-size: 11px;
                cursor: help;
                transition: all 0.16s ease;
                flex-shrink: 0;
            }
            .ws-help-tip:hover {
                color: #ffffff;
                background-color: var(--app-primary, #4f46e5);
            }
            .ws-brand-card {
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                background-color: #ffffff;
                padding: 14px;
                display: flex;
                flex-direction: column;
                gap: 12px;
                transition: border-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
            }
            .ws-brand-card:hover {
                border-color: #cbd5e1;
                transform: translateY(-2px);
                box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
            }
            .ws-brand-stage {
                height: 84px;
                border-radius: 10px;
                background-color: #f8fafc;
                border: 1px solid #e2e8f0;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 10px;
                position: relative;
                overflow: hidden;
                cursor: pointer;
            }
            .ws-brand-stage.is-dark-stage {
                background-color: #0f172a;
                border-color: #203247;
            }
            .ws-brand-stage img {
                max-width: 100%;
                max-height: 100%;
                object-fit: contain;
            }
            .ws-brand-stage .ws-zoom-overlay {
                position: absolute;
                inset: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                background: rgba(15, 23, 42, 0.45);
                color: #ffffff;
                opacity: 0;
                transition: opacity 0.18s ease;
            }
            .ws-brand-stage:hover .ws-zoom-overlay {
                opacity: 1;
            }
            .ws-contact-card {
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                background-color: #ffffff;
                padding: 12px 14px;
                transition: border-color 0.18s ease, box-shadow 0.18s ease;
            }
            .ws-contact-card:hover {
                border-color: #cbd5e1;
                box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
            }
            .ws-contact-icon {
                width: 32px;
                height: 32px;
                border-radius: 9px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 16px;
                flex-shrink: 0;
            }
            .ws-tiktok-icon { color: #0f172a; }
            .ws-quill-wrap .ql-toolbar.ql-snow {
                border-top-left-radius: 10px;
                border-top-right-radius: 10px;
                border-color: #e2e8f0;
                background-color: #f8fafc;
            }
            .ws-quill-wrap .ql-container.ql-snow {
                border-bottom-left-radius: 10px;
                border-bottom-right-radius: 10px;
                border-color: #e2e8f0;
                background-color: #ffffff;
                min-height: 180px;
                font-family: inherit;
                font-size: 13px;
            }
            .ws-quill-wrap.is-compact .ql-container.ql-snow {
                min-height: 140px;
            }
            @media (max-width: 575.98px) {
                .ws-section-head, .ws-section-body { padding: 12px !important; }
            }
            /* 5 Quad-Ancestor Dark Mode Selectors */
            .dark-mode .ws-section-card, [data-theme="dark"] .ws-section-card, [data-bs-theme="dark"] .ws-section-card, html.dark-mode .ws-section-card, body.dark-mode .ws-section-card,
            .dark-mode .ws-brand-card, [data-theme="dark"] .ws-brand-card, [data-bs-theme="dark"] .ws-brand-card, html.dark-mode .ws-brand-card, body.dark-mode .ws-brand-card,
            .dark-mode .ws-contact-card, [data-theme="dark"] .ws-contact-card, [data-bs-theme="dark"] .ws-contact-card, html.dark-mode .ws-contact-card, body.dark-mode .ws-contact-card {
                background-color: #141c26 !important;
                border-color: #203247 !important;
            }
            .dark-mode .ws-section-head, [data-theme="dark"] .ws-section-head, [data-bs-theme="dark"] .ws-section-head, html.dark-mode .ws-section-head, body.dark-mode .ws-section-head {
                border-bottom-color: #203247 !important;
            }
            .dark-mode .ws-brand-stage:not(.is-dark-stage), [data-theme="dark"] .ws-brand-stage:not(.is-dark-stage), [data-bs-theme="dark"] .ws-brand-stage:not(.is-dark-stage), html.dark-mode .ws-brand-stage:not(.is-dark-stage), body.dark-mode .ws-brand-stage:not(.is-dark-stage) {
                background-color: #192534 !important;
                border-color: #2b3d52 !important;
            }
            .dark-mode .ws-help-tip, [data-theme="dark"] .ws-help-tip, [data-bs-theme="dark"] .ws-help-tip, html.dark-mode .ws-help-tip, body.dark-mode .ws-help-tip {
                background-color: #1e293b !important;
                color: #94a3b8 !important;
            }
            .dark-mode .ws-tiktok-icon, [data-theme="dark"] .ws-tiktok-icon, [data-bs-theme="dark"] .ws-tiktok-icon, html.dark-mode .ws-tiktok-icon, body.dark-mode .ws-tiktok-icon {
                color: #f8fafc !important;
            }
            .dark-mode .ws-quill-wrap .ql-toolbar.ql-snow, [data-theme="dark"] .ws-quill-wrap .ql-toolbar.ql-snow, [data-bs-theme="dark"] .ws-quill-wrap .ql-toolbar.ql-snow, html.dark-mode .ws-quill-wrap .ql-toolbar.ql-snow, body.dark-mode .ws-quill-wrap .ql-toolbar.ql-snow {
                background-color: #192534 !important;
                border-color: #2b3d52 !important;
            }
            .dark-mode .ws-quill-wrap .ql-toolbar.ql-snow .ql-stroke, [data-theme="dark"] .ws-quill-wrap .ql-toolbar.ql-snow .ql-stroke, [data-bs-theme="dark"] .ws-quill-wrap .ql-toolbar.ql-snow .ql-stroke, html.dark-mode .ws-quill-wrap .ql-toolbar.ql-snow .ql-stroke, body.dark-mode .ws-quill-wrap .ql-toolbar.ql-snow .ql-stroke {
                stroke: #cbd5e1 !important;
            }
            .dark-mode .ws-quill-wrap .ql-toolbar.ql-snow .ql-fill, [data-theme="dark"] .ws-quill-wrap .ql-toolbar.ql-snow .ql-fill, [data-bs-theme="dark"] .ws-quill-wrap .ql-toolbar.ql-snow .ql-fill, html.dark-mode .ws-quill-wrap .ql-toolbar.ql-snow .ql-fill, body.dark-mode .ws-quill-wrap .ql-toolbar.ql-snow .ql-fill {
                fill: #cbd5e1 !important;
            }
            .dark-mode .ws-quill-wrap .ql-toolbar.ql-snow .ql-picker-label, [data-theme="dark"] .ws-quill-wrap .ql-toolbar.ql-snow .ql-picker-label, [data-bs-theme="dark"] .ws-quill-wrap .ql-toolbar.ql-snow .ql-picker-label, html.dark-mode .ws-quill-wrap .ql-toolbar.ql-snow .ql-picker-label, body.dark-mode .ws-quill-wrap .ql-toolbar.ql-snow .ql-picker-label {
                color: #cbd5e1 !important;
            }
            .dark-mode .ws-quill-wrap .ql-container.ql-snow, [data-theme="dark"] .ws-quill-wrap .ql-container.ql-snow, [data-bs-theme="dark"] .ws-quill-wrap .ql-container.ql-snow, html.dark-mode .ws-quill-wrap .ql-container.ql-snow, body.dark-mode .ws-quill-wrap .ql-container.ql-snow {
                background-color: #0f172a !important;
                border-color: #2b3d52 !important;
                color: #f1f5f9 !important;
            }
        </style>
    @endonce

    @push('scripts')
        <script @nonce src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
        <script @nonce src="{{ asset('assets/js/libs/editors/quill.js?ver=3.2.3') }}"></script>
        <script @nonce>
            (function () {
                if (typeof window.webSettingsPage !== 'function') {
                    const VALID_TABS = ['site', 'contact', 'location', 'loginpage', 'tab-preloader', 'smartnav', 'usertoken'];
                    const SAVEABLE_TABS = ['site', 'contact', 'location', 'loginpage', 'tab-preloader'];
                    window.webSettingsPage = function () {
                        const hash = window.location.hash.replace('#', '');
                        return {
                            activeTab: VALID_TABS.includes(hash) ? hash : 'site',
                            showLegalEditors: false,
                            openWelcomeMsg: false,
                            init() { this.$nextTick(() => this.initTooltips()); },
                            setTab(tab) {
                                if (!VALID_TABS.includes(tab)) return;
                                this.activeTab = tab;
                                try { window.history.replaceState(null, '', '#' + tab); } catch (e) {}
                            },
                            isTab(tab) { return this.activeTab === tab; },
                            get canQuickSave() { return SAVEABLE_TABS.includes(this.activeTab); },
                            toggleLegalEditors() { this.showLegalEditors = !this.showLegalEditors; },
                            get legalToggleIcon() { return this.showLegalEditors ? 'ni-chevron-up' : 'ni-chevron-down'; },
                            get legalToggleLabel() { return this.showLegalEditors ? 'Tutup Editor' : 'Buka Editor'; },
                            toggleWelcomeMsg() { this.openWelcomeMsg = !this.openWelcomeMsg; },
                            get welcomeToggleIcon() { return this.openWelcomeMsg ? 'ni-chevron-up' : 'ni-msg'; },
                            get welcomeToggleLabel() { return this.openWelcomeMsg ? 'Sembunyikan' : 'Atur Pesan'; },
                            initTooltips() {
                                if (window.bootstrap && window.bootstrap.Tooltip && this.$el) {
                                    this.$el.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
                                        if (!window.bootstrap.Tooltip.getInstance(el)) {
                                            new window.bootstrap.Tooltip(el, { trigger: 'hover focus', container: 'body' });
                                        }
                                    });
                                }
                            },
                        };
                    };
                }

                if (typeof window.wsQuillEditor !== 'function') {
                    window.wsQuillEditor = function (wire, modelName, mode = 'full') {
                        return {
                            quill: null,
                            init() {
                                this.mountQuill(0);
                            },
                            mountQuill(attempt) {
                                if (typeof window.Quill === 'undefined') {
                                    if (attempt < 25) {
                                        setTimeout(() => this.mountQuill(attempt + 1), 120);
                                    }
                                    return;
                                }
                                const el = this.$refs.editorEl;
                                if (!el || el.dataset.wsQuillMounted === '1' || el.classList.contains('ql-container')) {
                                    return;
                                }
                                // Hapus toolbar duplikat jika ada sisa render sebelumnya
                                const parent = el.parentElement;
                                if (parent) {
                                    parent.querySelectorAll(':scope > .ql-toolbar').forEach((tb) => tb.remove());
                                }
                                el.dataset.wsQuillMounted = '1';

                                const toolbar = mode === 'notice'
                                    ? [
                                        ['bold', 'italic', 'underline'],
                                        [{ list: 'ordered' }, { list: 'bullet' }],
                                        ['link', 'clean'],
                                    ]
                                    : [
                                        [{ header: [1, 2, 3, false] }],
                                        ['bold', 'italic', 'underline', 'strike'],
                                        [{ list: 'ordered' }, { list: 'bullet' }],
                                        [{ align: [] }],
                                        ['blockquote', 'link', 'clean'],
                                    ];

                                this.quill = new window.Quill(el, {
                                    theme: 'snow',
                                    placeholder: mode === 'notice'
                                        ? 'Tulis pengumuman resmi halaman login...'
                                        : 'Ketik konten dokumen di sini...',
                                    modules: { toolbar },
                                });

                                const initialHtml = (wire && typeof wire.get === 'function')
                                    ? (wire.get(modelName) || '')
                                    : '';
                                if (initialHtml) {
                                    this.quill.root.innerHTML = initialHtml;
                                }

                                this.quill.on('text-change', () => {
                                    if (wire && typeof wire.set === 'function') {
                                        const html = this.quill.root.innerHTML;
                                        wire.set(modelName, html === '<p><br></p>' ? '' : html, false);
                                    }
                                });
                            },
                        };
                    };
                }

                const register = () => {
                    if (window.Alpine && typeof window.Alpine.data === 'function') {
                        window.Alpine.data('webSettingsPage', window.webSettingsPage);
                        window.Alpine.data('wsQuillEditor', window.wsQuillEditor);
                    }
                };
                register();
                document.addEventListener('alpine:init', register);
            })();
        </script>
    @endpush

    @php
        $contactChannels = [
            ['label' => 'Email', 'icon' => 'ni-mail', 'accent' => '#f59e0b', 'bg' => 'rgba(245,158,11,0.12)', 'nameModel' => 'email_name', 'valModel' => 'email', 'type' => 'email', 'valLabel' => 'Alamat Email', 'namePh' => 'Layanan Resmi', 'valPh' => 'kontak@domain.go.id', 'tip' => 'Alamat email resmi yang tampil di footer dan halaman kontak publik.'],
            ['label' => 'Telepon', 'icon' => 'ni-call', 'accent' => '#10b981', 'bg' => 'rgba(16,185,129,0.12)', 'nameModel' => 'phone_number_name', 'valModel' => 'phone_number', 'type' => 'text', 'valLabel' => 'Nomor Telepon', 'namePh' => 'Call Center', 'valPh' => '(0761) 123456', 'tip' => 'Nomor telepon kantor atau hotline layanan.'],
            ['label' => 'Faksimile', 'icon' => 'ni-printer', 'accent' => '#6366f1', 'bg' => 'rgba(99,102,241,0.12)', 'nameModel' => 'facsimile_name', 'valModel' => 'facsimile', 'type' => 'text', 'valLabel' => 'Nomor Faks', 'namePh' => 'Faks Kantor', 'valPh' => '(0761) 654321', 'tip' => 'Nomor faksimile resmi untuk korespondensi dokumen.'],
            ['label' => 'WhatsApp', 'icon' => 'ni-whatsapp', 'accent' => '#25D366', 'bg' => 'rgba(37,211,102,0.12)', 'nameModel' => 'whatsapp_name', 'valModel' => 'whatsapp', 'type' => 'text', 'valLabel' => 'Nomor WhatsApp', 'namePh' => 'Admin WA', 'valPh' => '62812xxxxxxx', 'tip' => 'Gunakan format internasional (misal 62812...) agar tautan chat langsung aktif.'],
            ['label' => 'Facebook', 'icon' => 'ni-facebook-f', 'accent' => '#1877F2', 'bg' => 'rgba(24,119,242,0.12)', 'nameModel' => 'facebook_name', 'valModel' => 'facebook', 'type' => 'text', 'valLabel' => 'Link Facebook', 'namePh' => 'Halaman Resmi', 'valPh' => 'https://facebook.com/...', 'tip' => 'URL profil atau halaman Facebook resmi instansi.'],
            ['label' => 'Instagram', 'icon' => 'ni-instagram', 'accent' => '#E1306C', 'bg' => 'rgba(225,48,108,0.12)', 'nameModel' => 'instagram_name', 'valModel' => 'instagram', 'type' => 'text', 'valLabel' => 'Link Instagram', 'namePh' => '@akunresmi', 'valPh' => 'https://instagram.com/...', 'tip' => 'URL akun Instagram resmi untuk ditampilkan di kanal sosial.'],
            ['label' => 'Twitter / X', 'icon' => 'ni-twitter', 'accent' => '#0ea5e9', 'bg' => 'rgba(14,165,233,0.12)', 'nameModel' => 'twitter_name', 'valModel' => 'twitter', 'type' => 'text', 'valLabel' => 'Link Twitter / X', 'namePh' => '@akunresmi', 'valPh' => 'https://x.com/...', 'tip' => 'URL akun Twitter / X resmi instansi.'],
            ['label' => 'Telegram', 'icon' => 'ni-telegram', 'accent' => '#0088cc', 'bg' => 'rgba(0,136,204,0.12)', 'nameModel' => 'telegram_name', 'valModel' => 'telegram', 'type' => 'text', 'valLabel' => 'Link Telegram', 'namePh' => 'Channel Resmi', 'valPh' => 'https://t.me/...', 'tip' => 'URL channel atau grup Telegram resmi.'],
            ['label' => 'YouTube', 'icon' => 'ni-youtube-fill', 'accent' => '#ef4444', 'bg' => 'rgba(239,68,68,0.12)', 'nameModel' => 'youtube_name', 'valModel' => 'youtube', 'type' => 'text', 'valLabel' => 'Link YouTube', 'namePh' => 'Channel Resmi', 'valPh' => 'https://youtube.com/...', 'tip' => 'URL kanal YouTube resmi untuk publikasi video.'],
            ['label' => 'Skype', 'icon' => 'ni-skype', 'accent' => '#00AFF0', 'bg' => 'rgba(0,175,240,0.12)', 'nameModel' => 'skype_name', 'valModel' => 'skype', 'type' => 'text', 'valLabel' => 'Link / ID Skype', 'namePh' => 'ID Skype', 'valPh' => 'live:username', 'tip' => 'ID atau tautan Skype bila masih digunakan sebagai kanal komunikasi.'],
            ['label' => 'TikTok', 'icon' => 'ni-tiktok', 'accent' => '', 'bg' => 'rgba(100,116,139,0.14)', 'nameModel' => 'tiktok_name', 'valModel' => 'tiktok', 'type' => 'text', 'valLabel' => 'Link TikTok', 'namePh' => '@akunresmi', 'valPh' => 'https://tiktok.com/@...', 'tip' => 'URL akun TikTok resmi instansi.', 'iconClass' => 'ws-tiktok-icon'],
            ['label' => 'LinkedIn', 'icon' => 'ni-linkedin', 'accent' => '#0077B5', 'bg' => 'rgba(0,119,181,0.12)', 'nameModel' => 'linkedin_name', 'valModel' => 'linkedin', 'type' => 'text', 'valLabel' => 'Link LinkedIn', 'namePh' => 'Organisasi', 'valPh' => 'https://linkedin.com/company/...', 'tip' => 'URL halaman LinkedIn resmi organisasi.'],
        ];

        $brandAssets = [
            ['key' => 'app_logo', 'badge' => 'Default', 'badgeClass' => 'bg-primary', 'title' => 'App Logo', 'src' => asset($current_app_logo), 'darkBox' => false, 'tip' => 'Logo utama cadangan untuk menu samping dan kop dokumen (PNG, JPG, atau WEBP).'],
            ['key' => 'app_icon', 'badge' => 'Favicon', 'badgeClass' => 'bg-info', 'title' => 'App Icon', 'src' => asset($current_app_icon), 'darkBox' => false, 'tip' => 'Ikon kotak kecil (rasio 1:1) yang tampil di pojok tab peramban internet.'],
            ['key' => 'app_logo_light', 'badge' => 'Light Mode', 'badgeClass' => 'bg-warning', 'title' => 'Logo Light', 'src' => asset($current_app_logo_light), 'darkBox' => false, 'tip' => 'Logo berwarna gelap/kontras khusus saat tampilan terang (Light Mode) aktif.'],
            ['key' => 'app_logo_dark', 'badge' => 'Dark Mode', 'badgeClass' => 'bg-dark', 'title' => 'Logo Dark', 'src' => asset($current_app_logo_dark), 'darkBox' => true, 'tip' => 'Logo berwarna terang/putih khusus saat tampilan gelap (Dark Mode) aktif.'],
        ];
    @endphp

    <div class="web-settings-wrapper w-100" x-data="webSettingsPage()">
        <div class="nk-content-body">
            <x-custom.table.executive-header
                theme="amber"
                statusLabel="Konfigurasi Aktif"
                title="Pengaturan Sistem & Website"
                badge="System Config"
                icon="ni-setting-alt"
                tooltip="Pusat pengaturan identitas aplikasi, tampilan warna, logo, kontak resmi, alamat kantor, halaman masuk, hingga aturan perpindahan menu."
                description="Kelola identitas aplikasi, aset brand, kontak, lokasi kantor, halaman login, preloader, dan navigasi cerdas dalam satu tempat.">
                <x-slot:actions>
                    <button type="button"
                        class="btn btn-primary btn-sm rounded-3 shadow-sm d-inline-flex align-items-center gap-1.5 px-3"
                        x-show="canQuickSave"
                        wire:click="updateSettings"
                        wire:loading.attr="disabled"
                        wire:target="updateSettings"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Simpan seluruh perubahan pengaturan sistem dan tampilan website pada tab ini"
                        title="Simpan seluruh perubahan pengaturan sistem dan tampilan website pada tab ini">
                        <span wire:loading.remove wire:target="updateSettings">
                            <em class="icon ni ni-save me-1"></em><span class="d-none d-sm-inline">Simpan Perubahan</span>
                        </span>
                        <span wire:loading wire:target="updateSettings" style="display: none;">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span class="d-none d-sm-inline">Menyimpan...</span>
                        </span>
                    </button>
                </x-slot:actions>
            </x-custom.table.executive-header>

            <div class="nk-block">
                <x-custom.tabs.scrollable-nav id="webManageTabs" card-class="mb-3">
                    <x-custom.tabs.tab-pill
                        alpine-active="isTab('site')"
                        @click="setTab('site')"
                        icon="ni-laptop"
                        icon-color="text-primary"
                        title="General"
                        theme="primary"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Atur nama aplikasi, skema warna, logo resmi, pesan sambutan, dan dokumen ketentuan layanan" />
                    <x-custom.tabs.tab-pill
                        alpine-active="isTab('contact')"
                        @click="setTab('contact')"
                        icon="ni-mail-fill"
                        icon-color="text-info"
                        title="Kontak & Sosial"
                        theme="cyan"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Atur alamat email, nomor telepon, WhatsApp, dan tautan media sosial resmi" />
                    <x-custom.tabs.tab-pill
                        alpine-active="isTab('location')"
                        @click="setTab('location')"
                        icon="ni-map-pin-fill"
                        icon-color="text-success"
                        title="Lokasi Kantor"
                        theme="emerald"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Atur alamat kantor pada kop surat, titik koordinat GPS, dan peta Google Maps" />
                    <x-custom.tabs.tab-pill
                        alpine-active="isTab('loginpage')"
                        @click="setTab('loginpage')"
                        icon="ni-signin"
                        icon-color="text-indigo"
                        title="Login Page"
                        theme="indigo"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Atur gambar banner samping, info promosi, dan pengumuman resmi di halaman masuk" />
                    <x-custom.tabs.tab-pill
                        alpine-active="isTab('tab-preloader')"
                        @click="setTab('tab-preloader')"
                        icon="ni-loader"
                        icon-color="text-purple"
                        title="Preloader"
                        theme="purple"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Atur animasi layar tunggu awal beserta teks dan gambar latarnya saat aplikasi dibuka" />
                    <x-custom.tabs.tab-pill
                        alpine-active="isTab('smartnav')"
                        @click="setTab('smartnav')"
                        icon="ni-compass"
                        icon-color="text-warning"
                        title="Smart Navigation"
                        theme="amber"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Atur jendela konfirmasi saat pengguna berpindah ke menu dengan tampilan layar berbeda" />
                    @role(['SUPER-ADMIN'])
                        <x-custom.tabs.tab-pill
                            alpine-active="isTab('usertoken')"
                            @click="setTab('usertoken')"
                            icon="ni-lock-alt"
                            icon-color="text-danger"
                            title="API Tokens"
                            theme="rose"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Kelola kunci akses API Token khusus untuk menghubungkan aplikasi dengan sistem luar" />
                    @endrole
                </x-custom.tabs.scrollable-nav>

                <div class="card card-bordered card-stretch">
                    {{-- =====================================================
                         TAB 1: GENERAL SETTINGS
                         ===================================================== --}}
                    <div x-show="isTab('site')" x-cloak>
                        <div class="card-inner">
                            <form id="form-general-settings" wire:submit.prevent="updateSettings" class="form-settings">
                                <div class="d-flex flex-column gap-3">
                                    {{-- ROW 1: BRAND ASSETS (4 Kolom Lapang — Tombol Tidak Terhimpit) --}}
                                    <div x-data="logoEditor()" x-init="initEditor()">
                                        <div class="ws-section-card">
                                            <div class="ws-section-head">
                                                <div class="d-flex align-items-center gap-2">
                                                    <em class="icon ni ni-img text-primary fs-16px"></em>
                                                    <h6 class="mb-0 fw-bold fs-14px web-settings-strong">Brand Assets</h6>
                                                </div>
                                                <x-custom.tooltip-hint text="Klik gambar logo untuk melihat ukuran penuh, atau tekan tombol Ubah untuk memotong dan mengganti gambar (PNG, JPG, atau WEBP maksimal 2MB)." />
                                            </div>
                                            <div class="ws-section-body">
                                                <div class="row g-3">
                                                    @foreach ($brandAssets as $asset)
                                                        <div class="col-12 col-sm-6 col-xl-3">
                                                            <div class="ws-brand-card h-100">
                                                                <div class="d-flex align-items-center justify-content-between gap-2">
                                                                    <span class="badge badge-dim {{ $asset['badgeClass'] }} rounded-pill fs-10px">{{ $asset['badge'] }}</span>
                                                                    <x-custom.tooltip-hint :text="$asset['tip']" />
                                                                </div>

                                                                <div class="ws-brand-stage {{ $asset['darkBox'] ? 'is-dark-stage' : '' }}"
                                                                    @click="openPreview('{{ $asset['src'] }}', '{{ $asset['title'] }}')"
                                                                    data-bs-toggle="tooltip"
                                                                    data-bs-title="Klik untuk memperbesar tampilan {{ $asset['title'] }}"
                                                                    title="Klik untuk memperbesar tampilan {{ $asset['title'] }}">
                                                                    <img src="{{ $asset['src'] }}" alt="{{ $asset['title'] }}">
                                                                    <div class="ws-zoom-overlay">
                                                                        <em class="icon ni ni-zoom-in fs-4"></em>
                                                                    </div>
                                                                </div>

                                                                <div class="fw-bold fs-13px web-settings-strong text-center text-truncate">{{ $asset['title'] }}</div>

                                                                <div class="d-flex align-items-center gap-2 mt-auto">
                                                                    <button type="button"
                                                                        class="btn btn-xs btn-primary flex-grow-1 d-inline-flex align-items-center justify-content-center gap-1 rounded-3"
                                                                        @click="openModal('{{ $asset['key'] }}')"
                                                                        data-bs-toggle="tooltip"
                                                                        data-bs-title="Pilih file gambar baru dan sesuaikan potongannya untuk {{ $asset['title'] }}"
                                                                        title="Pilih file gambar baru dan sesuaikan potongannya untuk {{ $asset['title'] }}">
                                                                        <em class="icon ni ni-camera-fill"></em><span>Ubah</span>
                                                                    </button>
                                                                    <button type="button"
                                                                        class="btn btn-xs btn-outline-secondary btn-icon rounded-3 flex-shrink-0"
                                                                        @click="openPreview('{{ $asset['src'] }}', '{{ $asset['title'] }}')"
                                                                        data-bs-toggle="tooltip"
                                                                        data-bs-title="Lihat pratinjau ukuran penuh {{ $asset['title'] }}"
                                                                        title="Lihat pratinjau ukuran penuh {{ $asset['title'] }}"
                                                                        aria-label="Preview ukuran penuh {{ $asset['title'] }}">
                                                                        <em class="icon ni ni-eye"></em>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Modal Editor Logo --}}
                                        <div class="modal fade" id="logoEditorModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" wire:ignore.self>
                                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                                <div class="modal-content web-settings-modal-content border-0 shadow-lg">
                                                    <div class="modal-header web-settings-modal-header border-bottom py-3">
                                                        <h5 class="modal-title fw-bold mb-0">Raster Logo Editor</h5>
                                                        <button type="button" class="btn-close" @click="closeModal"></button>
                                                    </div>
                                                    <div class="modal-body p-4">
                                                        <div x-show="!hasImage" class="text-center p-4 rounded cursor-pointer web-settings-dropzone" @click="$refs.fileInput.click()">
                                                            <em class="icon ni ni-upload-cloud fs-1 text-primary mb-2"></em>
                                                            <h6 class="text-primary mb-1">Klik untuk Memilih Gambar Raster</h6>
                                                            <p class="text-muted small mb-0">PNG, JPG, JPEG, WEBP (Maks 2MB, SVG ditolak)</p>
                                                            <input type="file" x-ref="fileInput" class="d-none" accept="image/png,image/jpeg,image/webp" @change="fileSelected">
                                                        </div>
                                                        <div x-show="uploadError" x-cloak style="display: none;" class="alert alert-danger mt-3 mb-0 py-2 small">
                                                            <em class="icon ni ni-alert-circle me-1"></em>
                                                            <span x-text="uploadError"></span>
                                                        </div>
                                                        <div x-show="hasImage" style="display: none;">
                                                            <div class="img-container w-100 bg-dark rounded mb-3 shadow-sm" style="height: 360px; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                                                                <img x-ref="imageElement" style="max-width: 100%; max-height: 100%;">
                                                            </div>
                                                            <div class="d-flex flex-wrap gap-2 justify-content-center">
                                                                <button type="button" class="btn btn-sm btn-outline-secondary" @click="rotate(-90)" data-bs-toggle="tooltip" data-bs-title="Putar posisi gambar 90 derajat ke arah kiri" title="Putar Kiri"><em class="icon ni ni-undo"></em> Kiri</button>
                                                                <button type="button" class="btn btn-sm btn-outline-secondary" @click="rotate(90)" data-bs-toggle="tooltip" data-bs-title="Putar posisi gambar 90 derajat ke arah kanan" title="Putar Kanan"><em class="icon ni ni-redo"></em> Kanan</button>
                                                                <button type="button" class="btn btn-sm btn-outline-info" @click="resetCropper" data-bs-toggle="tooltip" data-bs-title="Kembalikan posisi dan ukuran area potong ke kondisi semula" title="Reset"><em class="icon ni ni-reload"></em> Reset</button>
                                                                <button type="button" class="btn btn-sm btn-outline-danger" @click="cancelImage" data-bs-toggle="tooltip" data-bs-title="Batalkan gambar ini dan pilih file gambar lain dari perangkat Anda" title="Ganti Gambar"><em class="icon ni ni-trash"></em> Ganti Gambar</button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer border-top-0 pt-0">
                                                        <button type="button" class="btn btn-sm btn-light" @click="closeModal" data-bs-toggle="tooltip" data-bs-title="Tutup jendela pemotong gambar tanpa menyimpan">Batal</button>
                                                        <button type="button" class="btn btn-sm btn-success" @click="saveLogo" x-show="hasImage" :disabled="isSaving" data-bs-toggle="tooltip" data-bs-title="Simpan hasil potongan gambar ini sebagai logo aplikasi">
                                                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true" x-show="isSaving" style="display: none;"></span>
                                                            <span x-text="isSaving ? 'Menyimpan...' : 'Terapkan Logo'"></span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Modal Preview Brand Asset --}}
                                        <div class="modal fade" id="brandAssetPreviewModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
                                            <div class="modal-dialog modal-dialog-centered modal-md">
                                                <div class="modal-content web-settings-modal-content border-0 shadow-lg rounded-3">
                                                    <div class="modal-header web-settings-modal-header py-3 px-4 border-bottom d-flex align-items-center justify-content-between">
                                                        <div class="d-flex align-items-center gap-2">
                                                            <em class="icon ni ni-img text-primary fs-4"></em>
                                                            <h6 class="modal-title fw-bold web-settings-strong mb-0" x-text="previewTitle">Preview Brand Asset</h6>
                                                        </div>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body p-4 text-center">
                                                        <div class="p-3 rounded-3 d-flex align-items-center justify-content-center border web-settings-checkerboard">
                                                            <img :src="previewSrc" :alt="previewTitle" class="img-fluid rounded" style="max-height: 280px; object-fit: contain;">
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer web-settings-modal-header py-2 px-4 border-top d-flex justify-content-between align-items-center">
                                                        <a :href="previewSrc" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" data-bs-title="Buka gambar asli ukuran penuh di tab baru">
                                                            <em class="icon ni ni-external me-1"></em><span>Buka Penuh</span>
                                                        </a>
                                                        <button type="button" class="btn btn-sm btn-primary" data-bs-dismiss="modal" data-bs-toggle="tooltip" data-bs-title="Tutup jendela pratinjau logo">Tutup</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- ROW 2: IDENTITAS & FITUR LANJUTAN (Sejajar 2 Kolom) --}}
                                    <div class="row g-3">
                                        <div class="col-lg-7">
                                            <div class="ws-section-card h-100">
                                                <div class="ws-section-head">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <em class="icon ni ni-info-fill text-primary fs-16px"></em>
                                                        <h6 class="mb-0 fw-bold fs-14px web-settings-strong">Identitas &amp; Tema Aplikasi</h6>
                                                    </div>
                                                    <x-custom.tooltip-hint text="Informasi utama yang ditampilkan pada tab peramban internet, bagian atas layar, dan halaman beranda." />
                                                </div>
                                                <div class="ws-section-body">
                                                    <div class="row g-3">
                                                        <div class="col-sm-6">
                                                            <label class="form-label d-flex align-items-center gap-1.5" for="theme-skin-select">
                                                                <span>Theme Skin Variant</span>
                                                                <x-custom.tooltip-hint text="Pilih skema warna utama untuk tombol, menu aktif, dan sorotan tampilan aplikasi." />
                                                            </label>
                                                            <x-custom.forms.select2
                                                                model="theme_skin"
                                                                label=""
                                                                :allow-clear="false"
                                                                :required="true"
                                                                :data="[
                                                                    ['value' => 'blue', 'label' => 'Blue (Default)'],
                                                                    ['value' => 'emerald', 'label' => 'Emerald'],
                                                                    ['value' => 'indigo', 'label' => 'Indigo'],
                                                                    ['value' => 'slate', 'label' => 'Slate'],
                                                                ]"
                                                            />
                                                        </div>
                                                        <div class="col-sm-6">
                                                            <label class="form-label d-flex align-items-center gap-1.5" for="app-name-short">
                                                                <span>Short Name (Tab Browser)</span>
                                                                <x-custom.tooltip-hint text="Nama singkat aplikasi yang tampil pada judul tab peramban internet Anda." />
                                                            </label>
                                                            <input type="text" class="form-control" id="app-name-short" wire:model="app_name_short" placeholder="Misal: MyApp">
                                                        </div>
                                                        <div class="col-sm-6">
                                                            <label class="form-label d-flex align-items-center gap-1.5" for="dashboard-title">
                                                                <span>Dashboard Title</span>
                                                                <x-custom.tooltip-hint text="Judul sambutan utama di halaman beranda aplikasi." />
                                                            </label>
                                                            <input type="text" class="form-control" id="dashboard-title" wire:model="dashboard_title" placeholder="Welcome to Dashboard">
                                                        </div>
                                                        <div class="col-sm-6">
                                                            <label class="form-label d-flex align-items-center gap-1.5" for="dashboard-subtitle">
                                                                <span>Dashboard Description</span>
                                                                <x-custom.tooltip-hint text="Deskripsi singkat pendamping judul di halaman beranda." />
                                                            </label>
                                                            <input type="text" class="form-control" id="dashboard-subtitle" wire:model="dashboard_subtitle" placeholder="Deskripsi singkat...">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-lg-5">
                                            <div class="ws-section-card h-100">
                                                <div class="ws-section-head">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <em class="icon ni ni-setting text-primary fs-16px"></em>
                                                        <h6 class="mb-0 fw-bold fs-14px web-settings-strong">Fitur Lanjutan &amp; Operasional</h6>
                                                    </div>
                                                    <x-custom.tooltip-hint text="Pantau status mode perawatan sementara dan atur pesan sapaan sesuai kelompok peran pengguna." />
                                                </div>
                                                <div class="ws-section-body d-flex flex-column gap-3">
                                                    <div class="p-3 rounded-3 border web-settings-soft-panel d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                                            <span class="fw-semibold fs-13px web-settings-strong">Maintenance Mode</span>
                                                            @if ($maintenance_mode)
                                                                <x-custom.badge.live-status status="danger" label="Aktif" size="xs" />
                                                            @else
                                                                <x-custom.badge.live-status status="success" label="System Live" size="xs" />
                                                            @endif
                                                            <x-custom.tooltip-hint text="Saat mode pemeliharaan aktif, pengunjung umum melihat halaman perawatan sementara sedangkan admin tetap dapat mengakses sistem." />
                                                        </div>
                                                        <a href="{{ route('admin.system.overview') }}" wire:navigate
                                                            class="btn btn-xs btn-outline-primary rounded-pill d-inline-flex align-items-center gap-1"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-placement="top"
                                                            data-bs-title="Buka Pusat Kendali Sistem untuk menyalakan atau mematikan mode pemeliharaan sementara">
                                                            <em class="icon ni ni-shield-alert"></em><span>Kelola</span>
                                                        </a>
                                                    </div>

                                                    <div>
                                                        <div class="p-3 rounded-3 border web-settings-soft-panel d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                                <span class="fw-semibold fs-13px web-settings-strong">Welcome Messages</span>
                                                                <span class="badge web-settings-soft-chip rounded-pill fs-11px">{{ count($welcome_messages_config) }} Pesan</span>
                                                                <x-custom.tooltip-hint text="Atur kalimat sapaan dinamis di halaman beranda berdasarkan peran pengguna yang sedang masuk." />
                                                            </div>
                                                            <button type="button"
                                                                class="btn btn-xs btn-outline-primary rounded-pill d-inline-flex align-items-center gap-1"
                                                                @click="toggleWelcomeMsg"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-placement="top"
                                                                data-bs-title="Buka atau sembunyikan pengaturan pesan sambutan khusus untuk setiap peran pengguna">
                                                                <em class="icon ni" :class="welcomeToggleIcon"></em>
                                                                <span x-text="welcomeToggleLabel"></span>
                                                            </button>
                                                        </div>

                                                        <div x-show="openWelcomeMsg" x-cloak class="mt-2">
                                                            <div class="p-3 rounded-3 border web-settings-soft-panel">
                                                                @foreach ($welcome_messages_config as $index => $group)
                                                                    <div class="card card-bordered p-2.5 mb-2 shadow-none position-relative" wire:key="welcome-msg-{{ $index }}">
                                                                        <button type="button"
                                                                            class="btn btn-icon btn-xs btn-danger btn-dim rounded-circle position-absolute"
                                                                            style="top: -8px; right: -8px;"
                                                                            wire:click="removeMessageGroup({{ $index }})"
                                                                            wire:loading.attr="disabled"
                                                                            wire:target="removeMessageGroup({{ $index }})"
                                                                            data-bs-toggle="tooltip"
                                                                            data-bs-placement="top"
                                                                            data-bs-title="Hapus kelompok pesan sambutan ini"
                                                                            title="Hapus kelompok pesan sambutan ini">
                                                                            <span wire:loading.remove wire:target="removeMessageGroup({{ $index }})">
                                                                                <em class="icon ni ni-cross"></em>
                                                                            </span>
                                                                            <span wire:loading wire:target="removeMessageGroup({{ $index }})" style="display: none;">
                                                                                <span class="spinner-border spinner-border-sm" style="width: 10px; height: 10px;" role="status" aria-hidden="true"></span>
                                                                            </span>
                                                                        </button>
                                                                        <div class="form-group mb-2">
                                                                            <label class="form-label fs-11px text-secondary mb-1">Pesan #{{ $index + 1 }}</label>
                                                                            <textarea class="form-control form-control-sm" wire:model="welcome_messages_config.{{ $index }}.message" rows="2" placeholder="Ketik pesan sambutan..."></textarea>
                                                                        </div>
                                                                        <div class="d-flex flex-wrap gap-1 align-items-center">
                                                                            <span class="fs-11px text-muted me-1">Role:</span>
                                                                            @foreach ($roles as $role)
                                                                                @php $isActive = in_array($role, $group['roles']); @endphp
                                                                                <span class="badge {{ $isActive ? 'bg-primary text-white' : 'web-settings-soft-chip' }} cursor-pointer border px-2 py-1 user-select-none"
                                                                                    style="cursor: pointer;"
                                                                                    wire:click="toggleRoleInGroup({{ $index }}, '{{ $role }}')"
                                                                                    data-bs-toggle="tooltip"
                                                                                    data-bs-placement="top"
                                                                                    data-bs-title="Klik untuk {{ $isActive ? 'melepas' : 'memilih' }} peran {{ $role }} pada pesan sambutan ini">
                                                                                    {{ $role }}
                                                                                    @if ($isActive)<em class="icon ni ni-check-circle-fill ms-1"></em>@endif
                                                                                </span>
                                                                            @endforeach
                                                                        </div>
                                                                    </div>
                                                                @endforeach
                                                                <button type="button"
                                                                    class="btn btn-xs btn-dashed btn-outline-secondary w-100 mt-1"
                                                                    wire:click="addMessageGroup"
                                                                    wire:loading.attr="disabled"
                                                                    wire:target="addMessageGroup"
                                                                    data-bs-toggle="tooltip"
                                                                    data-bs-placement="top"
                                                                    data-bs-title="Tambahkan kartu pesan sambutan baru untuk peran pengguna lainnya">
                                                                    <span wire:loading.remove wire:target="addMessageGroup">
                                                                        <em class="icon ni ni-plus me-1"></em><span>Tambah Pesan Baru</span>
                                                                    </span>
                                                                    <span wire:loading wire:target="addMessageGroup" style="display: none;">
                                                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span>Menambahkan...</span>
                                                                    </span>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- ROW 3: DOKUMEN LEGAL (Single-Instance Anti-Duplicate Quill Editors) --}}
                                    <div class="ws-section-card">
                                        <div class="ws-section-head cursor-pointer" @click="toggleLegalEditors" style="cursor: pointer;">
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <em class="icon ni ni-file-docs text-primary fs-16px"></em>
                                                <h6 class="mb-0 fw-bold fs-14px web-settings-strong">Dokumen Legal (Terms &amp; Privacy Policy)</h6>
                                                <span class="badge web-settings-soft-chip rounded-pill fs-11px">Rich Text</span>
                                                <x-custom.tooltip-hint text="Klik baris judul ini untuk membuka atau menutup editor Syarat & Ketentuan serta Kebijakan Privasi aplikasi." />
                                            </div>
                                            <button type="button"
                                                class="btn btn-xs btn-outline-secondary rounded-pill d-inline-flex align-items-center gap-1"
                                                data-bs-toggle="tooltip"
                                                data-bs-placement="top"
                                                data-bs-title="Buka atau tutup kolom penulisan dokumen Syarat & Ketentuan serta Kebijakan Privasi">
                                                <em class="icon ni" :class="legalToggleIcon"></em>
                                                <span x-text="legalToggleLabel"></span>
                                            </button>
                                        </div>
                                        <div class="ws-section-body" x-show="showLegalEditors" x-cloak>
                                            <div class="row g-3">
                                                <div class="col-lg-6">
                                                    <div class="form-group mb-0" wire:ignore>
                                                        <label class="form-label d-flex align-items-center gap-1.5">
                                                            <span>Terms &amp; Condition</span>
                                                            <x-custom.tooltip-hint text="Naskah syarat dan ketentuan resmi penggunaan layanan aplikasi." />
                                                        </label>
                                                        <div class="ws-quill-wrap" x-data="wsQuillEditor($wire, 'terms_and_condition', 'full')">
                                                            <div x-ref="editorEl"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-6">
                                                    <div class="form-group mb-0" wire:ignore>
                                                        <label class="form-label d-flex align-items-center gap-1.5">
                                                            <span>Privacy Policy</span>
                                                            <x-custom.tooltip-hint text="Naskah kebijakan privasi mengenai bagaimana data pengguna dikelola dan dilindungi." />
                                                        </label>
                                                        <div class="ws-quill-wrap" x-data="wsQuillEditor($wire, 'privacy_policy', 'full')">
                                                            <div x-ref="editorEl"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end mt-3 pt-3 border-top">
                                    <button type="submit"
                                        class="btn btn-primary btn-sm rounded-3 px-4 shadow-sm d-inline-flex align-items-center gap-1.5"
                                        wire:loading.attr="disabled"
                                        wire:target="updateSettings"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="top"
                                        data-bs-title="Simpan pengaturan identitas aplikasi, warna tema, pesan sambutan, dan dokumen legal">
                                        <span wire:loading.remove wire:target="updateSettings">
                                            <em class="icon ni ni-save me-1"></em><span>Simpan General Settings</span>
                                        </span>
                                        <span wire:loading wire:target="updateSettings" style="display: none;">
                                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span>Menyimpan...</span>
                                        </span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- =====================================================
                         TAB 2: CONTACT & SOCIAL MEDIA
                         ===================================================== --}}
                    <div x-show="isTab('contact')" x-cloak>
                        <div class="card-inner">
                            <form wire:submit.prevent="updateSettings" class="form-settings">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <h5 class="title mb-0 fs-15px fw-bold web-settings-strong">Kontak &amp; Kanal Sosial Media</h5>
                                        <x-custom.tooltip-hint text="Isi hanya saluran komunikasi yang aktif. Kolom yang dikosongkan tidak akan ditampilkan di halaman publik." />
                                    </div>
                                    <span class="badge web-settings-soft-chip rounded-pill fs-11px">{{ count($contactChannels) }} Kanal</span>
                                </div>

                                <div class="row g-3">
                                    @foreach ($contactChannels as $channel)
                                        <div class="col-sm-6 col-lg-4 col-xl-3">
                                            <div class="ws-contact-card h-100">
                                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                                        <span class="ws-contact-icon" style="background: {{ $channel['bg'] }};">
                                                            <em class="icon ni {{ $channel['icon'] }} {{ $channel['iconClass'] ?? '' }}"
                                                                @if ($channel['accent'] !== '') style="color: {{ $channel['accent'] }};" @endif></em>
                                                        </span>
                                                        <span class="fw-bold fs-13px web-settings-strong text-truncate">{{ $channel['label'] }}</span>
                                                    </div>
                                                    <x-custom.tooltip-hint :text="$channel['tip']" />
                                                </div>
                                                <div class="d-flex flex-column gap-2">
                                                    <input type="text" class="form-control form-control-sm" wire:model="{{ $channel['nameModel'] }}" placeholder="Label: {{ $channel['namePh'] }}" aria-label="Label {{ $channel['label'] }}">
                                                    <input type="{{ $channel['type'] }}" class="form-control form-control-sm" wire:model="{{ $channel['valModel'] }}" placeholder="{{ $channel['valPh'] }}" aria-label="{{ $channel['valLabel'] }}">
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="d-flex justify-content-end mt-3 pt-3 border-top">
                                    <button type="submit"
                                        class="btn btn-primary btn-sm rounded-3 px-4 shadow-sm d-inline-flex align-items-center gap-1.5"
                                        wire:loading.attr="disabled"
                                        wire:target="updateSettings"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="top"
                                        data-bs-title="Simpan seluruh daftar alamat email, nomor telepon, dan tautan media sosial">
                                        <span wire:loading.remove wire:target="updateSettings"><em class="icon ni ni-save me-1"></em><span>Simpan Kontak</span></span>
                                        <span wire:loading wire:target="updateSettings" style="display: none;"><span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span>Menyimpan...</span></span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- =====================================================
                         TAB 3: LOCATION SETTINGS
                         ===================================================== --}}
                    <div x-show="isTab('location')" x-cloak>
                        <div class="card-inner">
                            <form id="form-location-settings" wire:submit.prevent="updateSettings" class="form-settings">
                                <div class="row g-3">
                                    <div class="col-lg-7">
                                        <div class="ws-section-card h-100">
                                            <div class="ws-section-head">
                                                <div class="d-flex align-items-center gap-2">
                                                    <em class="icon ni ni-map-pin-fill text-success fs-16px"></em>
                                                    <h6 class="mb-0 fw-bold fs-14px web-settings-strong">Alamat &amp; Koordinat Kantor</h6>
                                                </div>
                                                <x-custom.tooltip-hint text="Alamat dan koordinat kantor digunakan untuk kop dokumen resmi serta informasi peta lokasi publik." />
                                            </div>
                                            <div class="ws-section-body">
                                                <div class="row g-3">
                                                    <div class="col-12">
                                                        <label class="form-label d-flex align-items-center gap-1.5">
                                                            <span>Alamat Lengkap Kantor <span class="text-danger">*</span></span>
                                                            <x-custom.tooltip-hint text="Gunakan tombol Enter untuk baris baru (maksimal 2 baris) agar tercetak rapi pada kop dokumen resmi." />
                                                        </label>
                                                        <textarea class="form-control no-resize" wire:model="address" rows="2" placeholder="Contoh: Jl. Jenderal Sudirman No. 1"></textarea>
                                                    </div>
                                                    <div class="col-sm-4">
                                                        <label class="form-label d-flex align-items-center gap-1.5">
                                                            <span>Kode Pos <span class="text-danger">*</span></span>
                                                            <x-custom.tooltip-hint text="5 digit angka kode pos wilayah kantor." />
                                                        </label>
                                                        <div class="form-control-wrap">
                                                            <div class="form-icon form-icon-left"><em class="icon ni ni-map-pin"></em></div>
                                                            <input type="text" class="form-control font-monospace" wire:model="postal_code" placeholder="10110">
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-4">
                                                        <label class="form-label d-flex align-items-center gap-1.5">
                                                            <span>Kab. / Kota <span class="text-danger">*</span></span>
                                                            <x-custom.tooltip-hint text="Nama kota atau daerah wilayah administrasi tempat kantor berada." />
                                                        </label>
                                                        <div class="form-control-wrap">
                                                            <div class="form-icon form-icon-left"><em class="icon ni ni-building"></em></div>
                                                            <input type="text" class="form-control" wire:model="city" placeholder="Nama Kota">
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-4">
                                                        <label class="form-label d-flex align-items-center gap-1.5">
                                                            <span>Provinsi <span class="text-danger">*</span></span>
                                                            <x-custom.tooltip-hint text="Nama provinsi lokasi kantor." />
                                                        </label>
                                                        <div class="form-control-wrap">
                                                            <div class="form-icon form-icon-left"><em class="icon ni ni-map"></em></div>
                                                            <input type="text" class="form-control" wire:model="province" placeholder="Nama Provinsi">
                                                        </div>
                                                    </div>
                                                    <div class="col-12">
                                                        <label class="form-label d-flex align-items-center gap-1.5">
                                                            <span>Embed Google Maps <span class="text-danger">*</span></span>
                                                            <x-custom.tooltip-hint text="Tempel kode iframe atau alamat tautan src dari menu Bagikan -> Sematkan Peta pada Google Maps." />
                                                        </label>
                                                        <div class="form-control-wrap">
                                                            <div class="form-icon form-icon-left"><em class="icon ni ni-globe"></em></div>
                                                            <input type="text" class="form-control" wire:model.live.debounce.400ms="embed_maps" placeholder="https://www.google.com/maps/embed?pb=...">
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-6">
                                                        <label class="form-label d-flex align-items-center gap-1.5">
                                                            <span>Latitude <span class="text-danger">*</span></span>
                                                            <x-custom.tooltip-hint text="Titik garis lintang lokasi kantor dari Google Maps (contoh: -6.1753924)." />
                                                        </label>
                                                        <div class="form-control-wrap">
                                                            <div class="form-icon form-icon-left"><em class="icon ni ni-crosshair"></em></div>
                                                            <input type="text" class="form-control font-monospace" wire:model="latitude" placeholder="-6.1753924">
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-6">
                                                        <label class="form-label d-flex align-items-center gap-1.5">
                                                            <span>Longitude <span class="text-danger">*</span></span>
                                                            <x-custom.tooltip-hint text="Titik garis bujur lokasi kantor dari Google Maps (contoh: 106.8271528)." />
                                                        </label>
                                                        <div class="form-control-wrap">
                                                            <div class="form-icon form-icon-left"><em class="icon ni ni-crosshair"></em></div>
                                                            <input type="text" class="form-control font-monospace" wire:model="longitude" placeholder="106.8271528">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-lg-5">
                                        <div class="ws-section-card h-100 d-flex flex-column">
                                            <div class="ws-section-head">
                                                <div class="d-flex align-items-center gap-2">
                                                    <em class="icon ni ni-map text-success fs-16px"></em>
                                                    <h6 class="mb-0 fw-bold fs-14px web-settings-strong">Preview Peta</h6>
                                                </div>
                                                @if ($latitude && $longitude)
                                                    <a href="https://www.google.com/maps?q={{ $latitude }},{{ $longitude }}" target="_blank" rel="noopener noreferrer"
                                                        class="btn btn-xs btn-outline-primary rounded-pill d-inline-flex align-items-center gap-1"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-placement="top"
                                                        data-bs-title="Buka titik lokasi koordinat kantor secara langsung di Google Maps tab baru">
                                                        <em class="icon ni ni-external"></em><span>Google Maps</span>
                                                    </a>
                                                @endif
                                            </div>
                                            <div class="ws-section-body flex-grow-1 d-flex flex-column">
                                                @if ($embed_maps)
                                                    <div class="rounded-3 overflow-hidden border web-settings-map-preview flex-grow-1" style="min-height: 250px;">
                                                        <iframe src="{{ $embed_maps }}" width="100%" height="100%" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" style="border: 0; width: 100%; height: 100%; min-height: 250px;"></iframe>
                                                    </div>
                                                @else
                                                    <div class="border rounded-3 d-flex align-items-center justify-content-center web-settings-soft-panel text-muted flex-grow-1" style="min-height: 250px;">
                                                        <div class="text-center p-3">
                                                            <em class="icon ni ni-map text-secondary fs-2 mb-2"></em>
                                                            <p class="small mb-0">Preview peta tampil otomatis setelah embed link diisi.</p>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end mt-3 pt-3 border-top">
                                    <button type="submit"
                                        class="btn btn-primary btn-sm rounded-3 px-4 shadow-sm d-inline-flex align-items-center gap-1.5"
                                        wire:loading.attr="disabled"
                                        wire:target="updateSettings"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="top"
                                        data-bs-title="Simpan perubahan alamat kantor, titik koordinat GPS, dan peta lokasi">
                                        <span wire:loading.remove wire:target="updateSettings"><em class="icon ni ni-save me-1"></em><span>Simpan Lokasi</span></span>
                                        <span wire:loading wire:target="updateSettings" style="display: none;"><span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span>Menyimpan...</span></span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- =====================================================
                         TAB 4: LOGIN PAGE SETTINGS (WITH RICH TEXT NOTICE EDITOR)
                         ===================================================== --}}
                    <div x-show="isTab('loginpage')" x-cloak>
                        <div class="card-inner">
                            <form wire:submit.prevent="updateSettings" class="form-settings">
                                <div class="row g-3">
                                    {{-- Left: Banner & Promo CTA --}}
                                    <div class="col-lg-5">
                                        <div class="ws-section-card h-100">
                                            <div class="ws-section-head">
                                                <div class="d-flex align-items-center gap-2">
                                                    <em class="icon ni ni-signin text-indigo fs-16px"></em>
                                                    <h6 class="mb-0 fw-bold fs-14px web-settings-strong">Banner &amp; CTA Login</h6>
                                                </div>
                                                <x-custom.tooltip-hint text="Gambar latar samping beserta judul dan tautan informasi yang muncul di halaman masuk (Sign In)." />
                                            </div>
                                            <div class="ws-section-body d-flex flex-column gap-3">
                                                <div x-data="{ isUploading: false, progress: 0, errorMessage: '' }">
                                                    <div class="d-flex align-items-center gap-3 flex-wrap flex-sm-nowrap">
                                                        <div class="position-relative web-settings-soft-panel rounded-3 border d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0 cursor-pointer"
                                                            style="width: 96px; height: 124px;"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#bannerPreviewModal"
                                                            title="Klik untuk memperbesar preview banner">
                                                            @if ($login_banner)
                                                                <img src="{{ $login_banner->temporaryUrl() }}" alt="New Banner Preview" class="w-100 h-100" style="object-fit: cover;">
                                                                <span class="badge bg-success rounded-pill position-absolute top-0 end-0 m-1 fs-10px">New</span>
                                                            @else
                                                                <img src="{{ asset($current_login_banner) }}" alt="Current Banner" class="w-100 h-100" style="object-fit: cover;">
                                                            @endif
                                                            <div class="position-absolute w-100 h-100 web-settings-soft-panel bg-opacity-75 flex-column align-items-center justify-content-center" :class="isUploading ? 'd-flex' : 'd-none'" style="z-index: 10;">
                                                                <div class="spinner-border text-primary spinner-border-sm mb-1" role="status"></div>
                                                                <span class="fs-11px fw-bold text-primary" x-text="progress + '%'"></span>
                                                            </div>
                                                        </div>

                                                        <div class="flex-grow-1 w-100">
                                                            <div class="rounded-3 web-settings-dropzone p-3 text-center cursor-pointer" onclick="document.getElementById('login_banner_input').click()">
                                                                <em class="icon ni ni-upload-cloud fs-3 text-primary mb-1"></em>
                                                                <div class="fw-semibold fs-13px web-settings-strong">Unggah Banner Login</div>
                                                                <div class="text-muted fs-11px">Portrait PNG/JPG/WEBP • Maks 2MB</div>
                                                                <input type="file" id="login_banner_input" class="d-none" accept="image/png,image/jpeg,image/webp"
                                                                    @change="
                                                                        const file = $event.target.files[0];
                                                                        if (!file) return;
                                                                        if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type) || file.name.toLowerCase().endsWith('.svg')) {
                                                                            errorMessage = 'Hanya gambar raster PNG, JPG, atau WEBP yang diizinkan.';
                                                                            $event.target.value = '';
                                                                            return;
                                                                        }
                                                                        if (file.size > 2 * 1024 * 1024) {
                                                                            errorMessage = 'Ukuran gambar melebihi batas maksimal 2MB.';
                                                                            $event.target.value = '';
                                                                            return;
                                                                        }
                                                                        errorMessage = '';
                                                                        isUploading = true;
                                                                        $wire.upload('login_banner', file,
                                                                            () => { isUploading = false; },
                                                                            () => { isUploading = false; errorMessage = 'Terjadi kesalahan saat mengunggah gambar.'; },
                                                                            (e) => { progress = e.detail.progress; }
                                                                        );
                                                                    ">
                                                            </div>
                                                            <span class="text-danger fs-11px mt-1 d-block" x-show="errorMessage" style="display: none;"><em class="icon ni ni-alert-circle"></em> <span x-text="errorMessage"></span></span>
                                                            @error('login_banner')
                                                                <span class="text-danger fs-11px mt-1 d-block" x-show="!errorMessage"><em class="icon ni ni-alert-circle"></em> {{ $message }}</span>
                                                            @enderror
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="row g-2.5">
                                                    <div class="col-12">
                                                        <label class="form-label d-flex align-items-center gap-1" for="promo-title">
                                                            <span>Promo Title</span>
                                                            <x-custom.tooltip-hint text="Judul singkat yang tampil pada area banner samping di halaman masuk (login)." />
                                                        </label>
                                                        <input type="text" class="form-control" id="promo-title" wire:model="login_promo_title" placeholder="Judul promo...">
                                                    </div>
                                                    <div class="col-12">
                                                        <label class="form-label d-flex align-items-center gap-1" for="promo-link">
                                                            <span>Promo Link (CTA)</span>
                                                            <x-custom.tooltip-hint text="Tautan tujuan saat tombol informasi pada banner halaman login diklik pengguna." />
                                                        </label>
                                                        <input type="text" class="form-control" id="promo-link" wire:model="login_promo_link" placeholder="https://...">
                                                    </div>
                                                    <div class="col-12">
                                                        <label class="form-label d-flex align-items-center gap-1" for="promo-desc">
                                                            <span>Promo Description</span>
                                                            <x-custom.tooltip-hint text="Kalimat keterangan singkat di bawah judul banner pada halaman login." />
                                                        </label>
                                                        <textarea class="form-control" rows="2" id="promo-desc" wire:model="login_promo_desc" placeholder="Deskripsi pendek..."></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Right: Login Notice Banner with Rich Text Editor --}}
                                    <div class="col-lg-7">
                                        <div class="ws-section-card h-100">
                                            <div class="ws-section-head">
                                                <div class="d-flex align-items-center gap-2">
                                                    <em class="icon ni ni-bell text-indigo fs-16px"></em>
                                                    <h6 class="mb-0 fw-bold fs-14px web-settings-strong">Login Notice Banner</h6>
                                                </div>
                                                <div class="custom-control custom-switch custom-control-sm"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-placement="top"
                                                    data-bs-title="Nyalakan untuk menampilkan pengumuman resmi saat pengguna membuka halaman login">
                                                    <input type="checkbox" class="custom-control-input" id="login-notice-enabled" wire:model="login_notice_enabled">
                                                    <label class="custom-control-label fs-12px fw-semibold" for="login-notice-enabled">Aktifkan</label>
                                                </div>
                                            </div>
                                            <div class="ws-section-body">
                                                <div class="row g-3">
                                                    <div class="col-sm-8">
                                                        <label class="form-label d-flex align-items-center gap-1.5" for="login-notice-title">
                                                            <span>Judul Notice</span>
                                                            <x-custom.tooltip-hint text="Judul utama jendela pengumuman resmi di halaman masuk." />
                                                        </label>
                                                        <input type="text" class="form-control" id="login-notice-title" wire:model="login_notice_title" placeholder="Pemberitahuan Sistem">
                                                    </div>
                                                    <div class="col-sm-4">
                                                        <label class="form-label d-flex align-items-center gap-1.5" for="login-notice-version">
                                                            <span>Versi</span>
                                                            <x-custom.tooltip-hint text="Ganti kode versi (misal v2) agar pengumuman tampil ulang ke semua pengguna." />
                                                        </label>
                                                        <input type="text" class="form-control font-monospace" id="login-notice-version" wire:model="login_notice_version" placeholder="v1">
                                                    </div>
                                                    <div class="col-12" wire:ignore>
                                                        <label class="form-label d-flex align-items-center gap-1.5">
                                                            <span>Isi Pesan Notice (Rich Text • HTML Aman)</span>
                                                            <x-custom.tooltip-hint text="Tulis isi pengumuman menggunakan huruf tebal, miring, daftar poin, atau tautan yang aman." />
                                                        </label>
                                                        <div class="ws-quill-wrap is-compact" x-data="wsQuillEditor($wire, 'login_notice_message', 'notice')">
                                                            <div x-ref="editorEl"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end mt-3 pt-3 border-top">
                                    <button type="submit"
                                        class="btn btn-primary btn-sm rounded-3 px-4 shadow-sm d-inline-flex align-items-center gap-1.5"
                                        wire:loading.attr="disabled"
                                        wire:target="updateSettings"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="top"
                                        data-bs-title="Simpan pengaturan gambar banner dan pengumuman halaman login">
                                        <span wire:loading.remove wire:target="updateSettings"><em class="icon ni ni-save me-1"></em><span>Simpan Login Page</span></span>
                                        <span wire:loading wire:target="updateSettings" style="display: none;"><span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span>Menyimpan...</span></span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- =====================================================
                         TAB 5: PRELOADER SETTINGS
                         ===================================================== --}}
                    <div x-show="isTab('tab-preloader')" x-cloak>
                        <div class="card-inner">
                            <form wire:submit.prevent="updateSettings" class="form-settings">
                                <div class="row g-3">
                                    <div class="col-lg-5">
                                        <div class="ws-section-card h-100">
                                            <div class="ws-section-head">
                                                <div class="d-flex align-items-center gap-2">
                                                    <em class="icon ni ni-loader text-purple fs-16px"></em>
                                                    <h6 class="mb-0 fw-bold fs-14px web-settings-strong">Konfigurasi Preloader</h6>
                                                </div>
                                                <div class="custom-control custom-switch custom-control-sm"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-placement="top"
                                                    data-bs-title="Nyalakan atau matikan tampilan animasi tunggu saat halaman pertama kali dimuat">
                                                    <input type="checkbox" class="custom-control-input" id="preloader-status" wire:model="preloader_status">
                                                    <label class="custom-control-label fs-12px fw-semibold" for="preloader-status">Aktif</label>
                                                </div>
                                            </div>
                                            <div class="ws-section-body d-flex flex-column gap-3">
                                                <div>
                                                    <label class="form-label d-flex align-items-center gap-1.5" for="preloader-text">
                                                        <span>Preloader Text</span>
                                                        <x-custom.tooltip-hint text="Teks utama yang tampil selama animasi pemuatan awal." />
                                                    </label>
                                                    <input type="text" class="form-control" id="preloader-text" wire:model="preloader_text" placeholder="Memuat Aplikasi...">
                                                </div>
                                                <div>
                                                    <label class="form-label d-flex align-items-center gap-1.5" for="preloader-subtext">
                                                        <span>Preloader Subtext</span>
                                                        <x-custom.tooltip-hint text="Teks keterangan tambahan di bawah teks utama preloader." />
                                                    </label>
                                                    <input type="text" class="form-control" id="preloader-subtext" wire:model="preloader_subtext" placeholder="Mohon tunggu sebentar...">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-lg-7">
                                        <div class="ws-section-card h-100" x-data="{ isUploading: false, progress: 0, errorMessage: '' }">
                                            <div class="ws-section-head">
                                                <div class="d-flex align-items-center gap-2">
                                                    <em class="icon ni ni-img text-purple fs-16px"></em>
                                                    <h6 class="mb-0 fw-bold fs-14px web-settings-strong">Preloader Background (16:9)</h6>
                                                </div>
                                                <x-custom.tooltip-hint text="Gambar latar belakang layar tunggu pembuka. Rasio mendatar 16:9 direkomendasikan (PNG, JPG, atau WEBP maksimal 2MB)." />
                                            </div>
                                            <div class="ws-section-body">
                                                <div class="row g-3 align-items-center">
                                                    <div class="col-sm-6">
                                                        <div class="position-relative web-settings-soft-panel rounded-3 border d-flex align-items-center justify-content-center overflow-hidden shadow-xs" style="width: 100%; aspect-ratio: 16/9;">
                                                            @if ($preloader_bg)
                                                                <img src="{{ $preloader_bg->temporaryUrl() }}" alt="New Preloader BG" class="w-100 h-100" style="object-fit: cover;">
                                                                <span class="badge bg-success rounded-pill position-absolute top-0 end-0 m-1.5 fs-10px">New</span>
                                                            @else
                                                                <img src="{{ asset($current_preloader_bg) }}" alt="Current Preloader BG" class="w-100 h-100" style="object-fit: cover;">
                                                            @endif
                                                            <div class="position-absolute w-100 h-100 web-settings-soft-panel bg-opacity-75 flex-column align-items-center justify-content-center" :class="isUploading ? 'd-flex' : 'd-none'" style="z-index: 10;">
                                                                <div class="spinner-border text-primary spinner-border-sm mb-1" role="status"></div>
                                                                <span class="fs-11px fw-bold text-primary" x-text="progress + '%'"></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-6">
                                                        <div class="upload-zone web-settings-dropzone rounded-3 p-3 text-center cursor-pointer" onclick="document.getElementById('preloader_bg_input').click()">
                                                            <em class="icon ni ni-upload-cloud fs-2 text-primary mb-1"></em>
                                                            <div class="fw-semibold fs-13px web-settings-strong mb-1">Unggah Background</div>
                                                            <p class="text-muted fs-11px mb-0">JPG, PNG, WEBP • Maks 2MB (SVG ditolak)</p>
                                                            <input type="file" id="preloader_bg_input" class="d-none" accept="image/png,image/jpeg,image/webp"
                                                                @change="
                                                                    const file = $event.target.files[0];
                                                                    if (!file) return;
                                                                    if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type) || file.name.toLowerCase().endsWith('.svg')) {
                                                                        errorMessage = 'Hanya gambar raster PNG, JPG, atau WEBP yang diizinkan.';
                                                                        $event.target.value = '';
                                                                        return;
                                                                    }
                                                                    if (file.size > 2 * 1024 * 1024) {
                                                                        errorMessage = 'Ukuran gambar melebihi batas maksimal 2MB.';
                                                                        $event.target.value = '';
                                                                        return;
                                                                    }
                                                                    errorMessage = '';
                                                                    isUploading = true;
                                                                    $wire.upload('preloader_bg', file,
                                                                        () => { isUploading = false; },
                                                                        () => { isUploading = false; errorMessage = 'Gagal mengunggah gambar.'; },
                                                                        (e) => { progress = e.detail.progress; }
                                                                    );
                                                                ">
                                                        </div>
                                                        <span class="text-danger fs-11px mt-1 d-block" x-show="errorMessage" style="display: none;"><em class="icon ni ni-alert-circle"></em> <span x-text="errorMessage"></span></span>
                                                        @error('preloader_bg')
                                                            <span class="text-danger fs-11px mt-1 d-block"><em class="icon ni ni-alert-circle"></em> {{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end mt-3 pt-3 border-top">
                                    <button type="submit"
                                        class="btn btn-primary btn-sm rounded-3 px-4 shadow-sm d-inline-flex align-items-center gap-1.5"
                                        wire:loading.attr="disabled"
                                        wire:target="updateSettings"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="top"
                                        data-bs-title="Simpan pengaturan animasi layar tunggu awal beserta gambar latarnya">
                                        <span wire:loading.remove wire:target="updateSettings"><em class="icon ni ni-save me-1"></em><span>Simpan Preloader</span></span>
                                        <span wire:loading wire:target="updateSettings" style="display: none;"><span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span>Menyimpan...</span></span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- TAB 6: SMART NAVIGATION --}}
                    <div x-show="isTab('smartnav')" x-cloak>
                        <div class="card-inner">
                            <livewire:platform.settings.smart-navigation-settings />
                        </div>
                    </div>

                    {{-- TAB 7: API TOKENS --}}
                    @role(['SUPER-ADMIN'])
                        <div x-show="isTab('usertoken')" x-cloak>
                            <div class="card-inner">
                                @livewire('api.api-token-manager')
                            </div>
                        </div>
                    @endrole
                </div>
            </div>
        </div>

        {{-- Banner Preview Modal --}}
        <div class="modal fade" tabindex="-1" id="bannerPreviewModal" wire:ignore.self>
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content bg-transparent border-0 shadow-none">
                    <div class="modal-header border-0 pb-0 justify-content-end">
                        <button type="button" class="btn-close btn-close-white fs-3" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body text-center p-0">
                        @if ($login_banner)
                            <img src="{{ $login_banner->temporaryUrl() }}" class="img-fluid rounded shadow-lg" alt="New Banner Preview">
                        @else
                            <img src="{{ asset($current_login_banner) }}" class="img-fluid rounded shadow-lg" alt="Current Banner">
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
