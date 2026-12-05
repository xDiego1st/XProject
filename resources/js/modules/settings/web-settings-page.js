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
