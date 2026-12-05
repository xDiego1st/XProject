const VALID_WEB_SETTINGS_TABS = [
    'site',
    'contact',
    'location',
    'loginpage',
    'tab-preloader',
    'smartnav',
    'usertoken',
];

const SAVEABLE_WEB_SETTINGS_TABS = [
    'site',
    'contact',
    'location',
    'loginpage',
    'tab-preloader',
];

export function webSettingsPage() {
    const hash = window.location.hash.replace('#', '');
    return {
        activeTab: VALID_WEB_SETTINGS_TABS.includes(hash) ? hash : 'site',
        showLegalEditors: false,
        openWelcomeMsg: false,

        init() {
            this.$nextTick(() => this.initTooltips());
        },

        setTab(tab) {
            if (!VALID_WEB_SETTINGS_TABS.includes(tab)) {
                return;
            }
            this.activeTab = tab;
            try {
                window.history.replaceState(null, '', '#' + tab);
            } catch (e) {
                // Ignore history restrictions
            }
        },

        isTab(tab) {
            return this.activeTab === tab;
        },

        get canQuickSave() {
            return SAVEABLE_WEB_SETTINGS_TABS.includes(this.activeTab);
        },

        toggleLegalEditors() {
            this.showLegalEditors = !this.showLegalEditors;
        },

        get legalToggleIcon() {
            return this.showLegalEditors ? 'ni-chevron-up' : 'ni-chevron-down';
        },

        get legalToggleLabel() {
            return this.showLegalEditors ? 'Tutup Editor' : 'Buka Editor';
        },

        toggleWelcomeMsg() {
            this.openWelcomeMsg = !this.openWelcomeMsg;
        },

        get welcomeToggleIcon() {
            return this.openWelcomeMsg ? 'ni-chevron-up' : 'ni-msg';
        },

        get welcomeToggleLabel() {
            return this.openWelcomeMsg ? 'Sembunyikan' : 'Atur Pesan';
        },

        initTooltips() {
            if (window.bootstrap && window.bootstrap.Tooltip && this.$el) {
                this.$el.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
                    if (!window.bootstrap.Tooltip.getInstance(el)) {
                        new window.bootstrap.Tooltip(el, {
                            trigger: 'hover focus',
                            container: 'body',
                        });
                    }
                });
            }
        },
    };
}

export function webSettingsImageUpload(wireProp, uploadErrorText = 'Terjadi kesalahan saat mengunggah gambar.') {
    return {
        isUploading: false,
        progress: 0,
        errorMessage: '',

        handleFileChange(event) {
            const input = event && event.target ? event.target : null;
            const file = input && input.files ? input.files[0] : null;
            if (!file) return;

            if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type) || file.name.toLowerCase().endsWith('.svg')) {
                this.errorMessage = 'Hanya gambar raster PNG, JPG, atau WEBP yang diizinkan.';
                input.value = '';
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                this.errorMessage = 'Ukuran gambar melebihi batas maksimal 2MB.';
                input.value = '';
                return;
            }

            this.errorMessage = '';
            this.isUploading = true;

            if (this.$wire && typeof this.$wire.upload === 'function') {
                this.$wire.upload(
                    wireProp,
                    file,
                    () => { this.isUploading = false; },
                    () => {
                        this.isUploading = false;
                        this.errorMessage = uploadErrorText;
                    },
                    (e) => {
                        this.progress = e && e.detail ? e.detail.progress : 0;
                    }
                );
            }
        },
    };
}
