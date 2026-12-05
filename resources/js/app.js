import './theme-manager';
import './ui/navigation-transitions.js';
import './ui/modal.js';
import './bootstrap';
import './utils/csp-helpers.js';
import './modules/iam/iam-access-editor.js';
import './modules/settings/logo-editor.js';
import './modules/auth/login-controller.js';
import './modules/dashboard/super-admin-dashboard.js';
import { dinamisCameraField } from './components/dinamis-camera-field.js';
import { select2Field } from './components/select2-field.js';
import { dinamisDateField } from './components/dinamis-date-field.js';
import { dinamisErrorToast } from './components/dinamis-error-toast.js';
import { userBulkSelect } from './components/user-bulk-select.js';
import { livewireFilePondComponent } from './components/livewire-filepond.js';
import { quillEditorComponent } from './components/quill-editor.js';
import { flatpickrFilterComponent } from './components/flatpickr-filter.js';
import { tableSelectionComponent } from './components/table-selection.js';
import { securityOtpModalComponent } from './components/security-otp-modal.js';
import { scrollableTabs } from './components/scrollable-tabs.js';
import { queueMonitorShell, qmCopyText } from './components/queue-monitor.js';
import { schedulerTaskDock } from './components/scheduler-task-dock.js';
import importWizardDropzone, { importWizardSelect2, importEditRowModal } from './components/import-wizard-dropzone.js';
import { paginationJump, paginationPerPageSelect } from './components/pagination-jump.js';
import { commandPaletteShell } from './components/command-palette.js';
import { webSettingsPage, webSettingsImageUpload } from './modules/settings/web-settings-page.js';
import { formBuilderStudio, fbsConditionRule } from './components/form-builder-studio.js';

window.dinamisCameraField = dinamisCameraField;
window.select2Field = select2Field;
window.dinamisDateField = dinamisDateField;
window.dinamisErrorToast = dinamisErrorToast;
window.userBulkSelect = userBulkSelect;
window.livewireFilePondComponent = livewireFilePondComponent;
window.quillEditorComponent = quillEditorComponent;
window.flatpickrFilterComponent = flatpickrFilterComponent;
window.tableSelectionComponent = tableSelectionComponent;
window.securityOtpModalComponent = securityOtpModalComponent;
window.scrollableTabs = scrollableTabs;
window.queueMonitorShell = queueMonitorShell;
window.qmCopyText = qmCopyText;
window.schedulerTaskDock = schedulerTaskDock;
window.importWizardDropzone = importWizardDropzone;
window.importWizardSelect2 = importWizardSelect2;
window.importEditRowModal = importEditRowModal;
window.paginationJump = paginationJump;
window.paginationPerPageSelect = paginationPerPageSelect;
window.commandPaletteShell = commandPaletteShell;
window.webSettingsPage = webSettingsPage;
window.webSettingsImageUpload = webSettingsImageUpload;
window.formBuilderStudio = formBuilderStudio;
window.fbsConditionRule = fbsConditionRule;

window.safeEntangle = function(id, prop, isLive = false) {
    if (typeof window.Livewire === 'undefined') return {};
    const component = window.Livewire.find(id);
    if (!component) return {};
    const ent = component.entangle(prop);
    return isLive ? ent.live : ent;
};

window.formatNumber = function(n) {
    return new Intl.NumberFormat('id-ID').format(Number(n) || 0);
};

window.animatedCounter = function(target = 0, duration = 1200) {
    return {
        count: 0,
        target: Number(target) || 0,
        init() {
            const end = this.target;
            let startTimestamp = null;
            const step = (timestamp) => {
                if (!startTimestamp) startTimestamp = timestamp;
                const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                const ease = 1 - Math.pow(1 - progress, 4);
                this.count = Math.floor(ease * end);
                if (progress < 1) {
                    window.requestAnimationFrame(step);
                } else {
                    this.count = end;
                }
            };
            window.requestAnimationFrame(step);
        }
    };
};

export function confirmPasswordModal() {
    return {
        show: false,
        showPassword: false,
        init: function() {
            if (this.$wire) {
                this.show = Boolean(this.$wire.get('confirmingPassword'));
                if (typeof this.$wire.watch === 'function') {
                    this.$wire.watch('confirmingPassword', (val) => {
                        this.show = Boolean(val);
                    });
                }
            }
            this.$watch('show', (val) => {
                if (val) {
                    this.showPassword = false;
                    this.$nextTick(() => {
                        if (this.$refs.confirmable_password) {
                            this.$refs.confirmable_password.focus();
                        }
                    });
                }
            });
        },
        close: function() {
            this.show = false;
            this.showPassword = false;
            if (this.$wire) {
                if (typeof this.$wire.set === 'function') {
                    this.$wire.set('confirmablePassword', '');
                }
                if (typeof this.$wire.stopConfirmingPassword === 'function') {
                    this.$wire.stopConfirmingPassword();
                }
            }
        }
    };
}

export function actionMessage(onEvent) {
    return {
        shown: false,
        timeout: null,
        init() {
            if (this.$wire) {
                this.$wire.on(onEvent, () => {
                    clearTimeout(this.timeout);
                    this.shown = true;
                    this.timeout = setTimeout(() => {
                        this.shown = false;
                    }, 2000);
                });
            }
        }
    };
}

export function globalAppScope() {
    const baseScope = {
        Livewire: typeof window !== 'undefined' ? window.Livewire : undefined,
        show: false,
        open: false,
        JSON: {
            parse: (...args) => JSON.parse(...args),
            stringify: (...args) => JSON.stringify(...args),
        },
        Math: {
            round: (...args) => Math.round(...args),
            floor: (...args) => Math.floor(...args),
            ceil: (...args) => Math.ceil(...args),
            min: (...args) => Math.min(...args),
            max: (...args) => Math.max(...args),
            abs: (...args) => Math.abs(...args),
        },
        quillEditorComponent: (...args) => (window.quillEditorComponent ? window.quillEditorComponent(...args) : {}),
        flatpickrFilterComponent: (...args) => (window.flatpickrFilterComponent ? window.flatpickrFilterComponent(...args) : {}),
        tableSelectionComponent: (...args) => (window.tableSelectionComponent ? window.tableSelectionComponent(...args) : {}),
        securityOtpModalComponent: (...args) => (window.securityOtpModalComponent ? window.securityOtpModalComponent(...args) : {}),
        schedulerTaskDock: (...args) => (window.schedulerTaskDock ? window.schedulerTaskDock(...args) : {}),
        appModal: (...args) => (window.appModal ? window.appModal(...args) : { open: false, closeModal: () => {} }),
        confirmPasswordModal: (...args) => (window.confirmPasswordModal ? window.confirmPasswordModal(...args) : { show: false, close: () => {} }),
        close: () => {},
        animatedCounter: (...args) => (window.animatedCounter ? window.animatedCounter(...args) : { count: 0 }),
        safeEntangle: (...args) => (window.safeEntangle ? window.safeEntangle(...args) : {}),
        $safeEntangle: (...args) => (window.safeEntangle ? window.safeEntangle(...args) : {}),
        formatNumber: (...args) => (window.formatNumber ? window.formatNumber(...args) : ''),
        $formatNumber: (...args) => (window.formatNumber ? window.formatNumber(...args) : ''),
        logoEditor: (...args) => (window.logoEditor ? window.logoEditor(...args) : {}),
        iamAccessEditor: (...args) => (window.iamAccessEditor ? window.iamAccessEditor(...args) : {}),
        mapPickerV2Component: (...args) => (window.mapPickerV2Component ? window.mapPickerV2Component(...args) : {}),
        livewireFilePondComponent: (...args) => (window.livewireFilePondComponent ? window.livewireFilePondComponent(...args) : {}),
        confirmAction: (...args) => (window.confirmAction ? window.confirmAction(...args) : null),
        confirmActionArgs: (...args) => (window.confirmActionArgs ? window.confirmActionArgs(...args) : null),
        swalConfirm: (...args) => (window.swalConfirm ? window.swalConfirm(...args) : null),
        confirmBulkAction: (...args) => (window.confirmBulkAction ? window.confirmBulkAction(...args) : null),
        focusElement: (...args) => (window.focusElement ? window.focusElement(...args) : null),
        selectElement: (...args) => (window.selectElement ? window.selectElement(...args) : null),
        toggleSearchAndFocus: (...args) => (window.toggleSearchAndFocus ? window.toggleSearchAndFocus(...args) : null),
        copyTextAndSetCopied: (...args) => (window.copyTextAndSetCopied ? window.copyTextAndSetCopied(...args) : null),
        copyToClipboardWithFeedback: (...args) => (window.copyToClipboardWithFeedback ? window.copyToClipboardWithFeedback(...args) : null),
        syncInputLength: (...args) => (window.syncInputLength ? window.syncInputLength(...args) : null),
        handlePasswordConfirmed: (...args) => (window.handlePasswordConfirmed ? window.handlePasswordConfirmed(...args) : null),
        dispatchDomEvent: (...args) => (window.dispatchDomEvent ? window.dispatchDomEvent(...args) : null),
        hydrateFilterPanelSelect2: (el) => {
            setTimeout(() => {
                if (typeof window.autoHydrateSelect2 === 'function') {
                    window.autoHydrateSelect2(el || document);
                }
            }, 30);
        },
        closeWargaFilters: (...args) => (window.closeWargaFilters ? window.closeWargaFilters(...args) : null),
        initPublicTheme: (...args) => (window.initPublicTheme ? window.initPublicTheme(...args) : null),
        handlePhotoPreview: (...args) => (window.handlePhotoPreview ? window.handlePhotoPreview(...args) : null),
        delayInitStorageRadialGauge: (...args) => (window.delayInitStorageRadialGauge ? window.delayInitStorageRadialGauge(...args) : null),
        delayInitOrphanedBarChart: (...args) => (window.delayInitOrphanedBarChart ? window.delayInitOrphanedBarChart(...args) : null),
        delayInitUnusedAssetsChart: (...args) => (window.delayInitUnusedAssetsChart ? window.delayInitUnusedAssetsChart(...args) : null),
        delayInitLogFilesChart: (...args) => (window.delayInitLogFilesChart ? window.delayInitLogFilesChart(...args) : null),
        initStorageRadialGauge: (...args) => (window.initStorageRadialGauge ? window.initStorageRadialGauge(...args) : null),
        initOrphanedBarChart: (...args) => (window.initOrphanedBarChart ? window.initOrphanedBarChart(...args) : null),
        initUnusedAssetsChart: (...args) => (window.initUnusedAssetsChart ? window.initUnusedAssetsChart(...args) : null),
        initLogFilesChart: (...args) => (window.initLogFilesChart ? window.initLogFilesChart(...args) : null),
        showBootstrapModal: (...args) => (window.showBootstrapModal ? window.showBootstrapModal(...args) : null),
        hideBootstrapModal: (...args) => (window.hideBootstrapModal ? window.hideBootstrapModal(...args) : null),
        schedulerTaskDock: (...args) => (window.schedulerTaskDock ? window.schedulerTaskDock(...args) : {}),
        queueMonitorShell: (...args) => (window.queueMonitorShell ? window.queueMonitorShell(...args) : {}),
        qmCopyText: (...args) => (window.qmCopyText ? window.qmCopyText(...args) : null),
        importWizardDropzone: (...args) => (window.importWizardDropzone ? window.importWizardDropzone(...args) : {}),
        importWizardSelect2: (...args) => (window.importWizardSelect2 ? window.importWizardSelect2(...args) : {}),
        importEditRowModal: (...args) => (window.importEditRowModal ? window.importEditRowModal(...args) : {}),
        clearSearchAndClose: (...args) => (window.clearSearchAndClose ? window.clearSearchAndClose(...args) : null),
        prepareNewFormSection: (...args) => (window.prepareNewFormSection ? window.prepareNewFormSection(...args) : null),
        handleDroppedWireFile: (...args) => (window.handleDroppedWireFile ? window.handleDroppedWireFile(...args) : null),
        clearColumnFilter: (...args) => (window.clearColumnFilter ? window.clearColumnFilter(...args) : null),
        safeCloseModal: (...args) => (window.safeCloseModal ? window.safeCloseModal(...args) : null),
        webSettingsImageUpload: (...args) => (window.webSettingsImageUpload ? window.webSettingsImageUpload(...args) : {}),
        jetstreamBanner: (...args) => (window.jetstreamBanner ? window.jetstreamBanner(...args) : {}),
        dinamisCharCounter: (...args) => (window.dinamisCharCounter ? window.dinamisCharCounter(...args) : {}),
        fileUploadsDropzone: (...args) => (window.fileUploadsDropzone ? window.fileUploadsDropzone(...args) : {}),
        columnFlatpickrFilter: (...args) => (window.columnFlatpickrFilter ? window.columnFlatpickrFilter(...args) : {}),
        sharedConfirmationModal: (...args) => (window.sharedConfirmationModal ? window.sharedConfirmationModal(...args) : {}),
        queueExceptionModal: (...args) => (window.queueExceptionModal ? window.queueExceptionModal(...args) : {}),
        schedulerOutputModal: (...args) => (window.schedulerOutputModal ? window.schedulerOutputModal(...args) : {}),
        tableToolbarSearch: (...args) => (window.tableToolbarSearch ? window.tableToolbarSearch(...args) : {}),
        formBuilderStudio: (...args) => (window.formBuilderStudio ? window.formBuilderStudio(...args) : {}),
        fbsConditionRule: (...args) => (window.fbsConditionRule ? window.fbsConditionRule(...args) : {}),
    };

    const blockedProps = new Set([
        'undefined', 'null', 'constructor', 'prototype', '__proto__',
        'eval', 'Function', 'document', 'window', 'globalThis', 'top', 'parent', 'location',
        // Native window methods that must never be auto-invoked as getters
        'open', 'close', 'focus', 'blur', 'print', 'stop', 'alert', 'confirm', 'prompt'
    ]);

    return new Proxy(baseScope, {
        has(target, prop) {
            if (prop in target) return true;
            if (typeof prop === 'string' && !blockedProps.has(prop) && prop in window) {
                return true;
            }
            if (typeof prop === 'string' && prop.startsWith('$')) {
                const stripped = prop.slice(1);
                if (stripped in target || (!blockedProps.has(stripped) && stripped in window)) {
                    return true;
                }
            }
            return false;
        },
        get(target, prop, receiver) {
            if (prop in target) {
                return Reflect.get(target, prop, receiver);
            }
            if (typeof prop === 'string' && !blockedProps.has(prop) && prop in window) {
                const val = window[prop];
                if (typeof val === 'function') {
                    return (...args) => val.apply(window, args);
                }
                return val;
            }
            if (typeof prop === 'string' && prop.startsWith('$')) {
                const stripped = prop.slice(1);
                if (stripped in target) {
                    return Reflect.get(target, stripped, receiver);
                }
                if (!blockedProps.has(stripped) && stripped in window) {
                    const val = window[stripped];
                    if (typeof val === 'function') {
                        return (...args) => val.apply(window, args);
                    }
                    return val;
                }
            }
            return Reflect.get(target, prop, receiver);
        }
    });
}

window.globalAppScope = globalAppScope;
window.confirmPasswordModal = confirmPasswordModal;
window.actionMessage = actionMessage;

function registerAlpineComponents() {
    if (typeof window.Alpine !== 'undefined') {
        window.Alpine.data('globalAppScope', globalAppScope);
        if (window.iamAccessEditor) window.Alpine.data('iamAccessEditor', window.iamAccessEditor);
        window.Alpine.data('dinamisCameraField', dinamisCameraField);
        window.Alpine.data('select2Field', select2Field);
        window.Alpine.data('dinamisDateField', dinamisDateField);
        window.Alpine.data('dinamisErrorToast', dinamisErrorToast);
        window.Alpine.data('userBulkSelect', userBulkSelect);
        window.Alpine.data('confirmPasswordModal', confirmPasswordModal);
        window.Alpine.data('actionMessage', actionMessage);
        window.Alpine.data('livewireFilePondComponent', livewireFilePondComponent);
        if (window.jobProgressCountdown) window.Alpine.data('jobProgressCountdown', window.jobProgressCountdown);
        if (window.tableSelect2Filter) window.Alpine.data('tableSelect2Filter', window.tableSelect2Filter);
        if (window.searchableSelect) window.Alpine.data('searchableSelect', window.searchableSelect);
        if (window.mapPickerV2Component) window.Alpine.data('mapPickerV2Component', window.mapPickerV2Component);
        window.Alpine.data('quillEditorComponent', quillEditorComponent);
        window.Alpine.data('flatpickrFilterComponent', flatpickrFilterComponent);
        window.Alpine.data('tableSelectionComponent', tableSelectionComponent);
        window.Alpine.data('securityOtpModalComponent', securityOtpModalComponent);
        window.Alpine.data('animatedCounter', window.animatedCounter);
        window.Alpine.data('scrollableTabs', scrollableTabs);
        window.Alpine.data('queueMonitorShell', queueMonitorShell);
        window.Alpine.data('schedulerTaskDock', schedulerTaskDock);
        window.Alpine.data('importWizardDropzone', importWizardDropzone);
        window.Alpine.data('importWizardSelect2', importWizardSelect2);
        window.Alpine.data('importEditRowModal', importEditRowModal);
        window.Alpine.data('paginationJump', paginationJump);
        window.Alpine.data('paginationPerPageSelect', paginationPerPageSelect);
        window.Alpine.data('webSettingsPage', webSettingsPage);
        window.Alpine.data('webSettingsImageUpload', webSettingsImageUpload);
        window.Alpine.data('formBuilderStudio', formBuilderStudio);
        window.Alpine.data('fbsConditionRule', fbsConditionRule);
        if (window.jetstreamBanner) window.Alpine.data('jetstreamBanner', window.jetstreamBanner);
        if (window.dinamisCharCounter) window.Alpine.data('dinamisCharCounter', window.dinamisCharCounter);
        if (window.fileUploadsDropzone) window.Alpine.data('fileUploadsDropzone', window.fileUploadsDropzone);
        if (window.columnFlatpickrFilter) window.Alpine.data('columnFlatpickrFilter', window.columnFlatpickrFilter);
        if (window.sharedConfirmationModal) window.Alpine.data('sharedConfirmationModal', window.sharedConfirmationModal);
        if (window.queueExceptionModal) window.Alpine.data('queueExceptionModal', window.queueExceptionModal);
        if (window.schedulerOutputModal) window.Alpine.data('schedulerOutputModal', window.schedulerOutputModal);
        if (window.tableToolbarSearch) window.Alpine.data('tableToolbarSearch', window.tableToolbarSearch);

        // Register Alpine Magics for CSP compatibility
        window.Alpine.magic('safeEntangle', () => (id, prop, isLive = false) => window.safeEntangle(id, prop, isLive));
        window.Alpine.magic('formatNumber', () => (n) => window.formatNumber(n));
        window.Alpine.magic('Livewire', () => window.Livewire);
        window.Alpine.magic('JSON', () => ({
            parse: (...args) => JSON.parse(...args),
            stringify: (...args) => JSON.stringify(...args),
        }));
        window.Alpine.magic('Math', () => ({
            round: (...args) => Math.round(...args),
            floor: (...args) => Math.floor(...args),
            ceil: (...args) => Math.ceil(...args),
            min: (...args) => Math.min(...args),
            max: (...args) => Math.max(...args),
            abs: (...args) => Math.abs(...args),
        }));

        // Register Alpine Magics for CSP compatibility
        const helperNames = [
            'confirmAction',
            'swalConfirm',
            'confirmBulkAction',
            'focusElement',
            'selectElement',
            'toggleSearchAndFocus',
            'copyTextAndSetCopied',
            'copyToClipboardWithFeedback',
            'syncInputLength',
            'handlePasswordConfirmed',
            'dispatchDomEvent',
            'closeWargaFilters',
            'initPublicTheme',
            'handlePhotoPreview',
            'delayInitStorageRadialGauge',
            'delayInitOrphanedBarChart',
            'delayInitUnusedAssetsChart',
            'delayInitLogFilesChart',
            'initStorageRadialGauge',
            'initOrphanedBarChart',
            'initUnusedAssetsChart',
            'initLogFilesChart',
            'clearSearchAndClose',
            'prepareNewFormSection',
            'handleDroppedWireFile',
            'clearColumnFilter',
            'safeCloseModal',
        ];

        helperNames.forEach((name) => {
            window.Alpine.magic(name, () => (...args) => {
                if (typeof window[name] === 'function') {
                    return window[name](...args);
                }
                return typeof window[name] !== 'undefined' ? window[name] : null;
            });
        });
    }
}

registerAlpineComponents();
document.addEventListener('alpine:init', registerAlpineComponents);

/**
 * Animated Circle Theme Toggle Alpine Controller
 * Implements View Transitions API & Web Animations API clipPath with Livewire navigation guards.
 */
function registerThemeToggleComponent() {
    const Alpine = window.Alpine;
    if (!Alpine || Alpine.__themeToggleRegistered) return;
    Alpine.__themeToggleRegistered = true;

    Alpine.data('themeToggle', () => ({
        isDark: false,
        _themeObserver: null,
        _storageHandler: null,
        _navigatedHandler: null,
        _themeChangedHandler: null,

        init() {
            this.updateState();

            // Pantau perubahan atribut class / data-theme pada <html> (MutationObserver)
            if (typeof MutationObserver !== 'undefined' && typeof document !== 'undefined') {
                this._themeObserver = new MutationObserver(() => this.updateState());
                this._themeObserver.observe(document.documentElement, {
                    attributes: true,
                    attributeFilter: ['class', 'data-theme', 'data-bs-theme']
                });
            }

            // Sinkronisasi lintas tab browser via Storage Event
            this._storageHandler = (e) => {
                if (e.key === 'app_theme' || e.key === 'theme' || e.key === 'trezo_theme' || e.key === 'dashlite_theme') {
                    this.updateState();
                }
            };
            window.addEventListener('storage', this._storageHandler);

            // Sinkronisasi setelah navigasi Livewire selesai
            this._navigatedHandler = () => this.updateState();
            document.addEventListener('livewire:navigated', this._navigatedHandler);

            // Reaksi instan ketika tema berganti via Theme Manager
            this._themeChangedHandler = (e) => {
                if (e.detail?.theme) {
                    this.isDark = (e.detail.theme === 'dark');
                } else {
                    this.updateState();
                }
            };
            window.addEventListener('app:theme-changed', this._themeChangedHandler);
        },

        destroy() {
            if (this._themeObserver) {
                this._themeObserver.disconnect();
                this._themeObserver = null;
            }
            if (this._storageHandler) {
                window.removeEventListener('storage', this._storageHandler);
            }
            if (this._navigatedHandler) {
                document.removeEventListener('livewire:navigated', this._navigatedHandler);
            }
            if (this._themeChangedHandler) {
                window.removeEventListener('app:theme-changed', this._themeChangedHandler);
            }
        },

        updateState() {
            try {
                const stored = localStorage.getItem('app_theme') || localStorage.getItem('trezo_theme') || localStorage.getItem('dashlite_theme') || localStorage.getItem('theme');
                if (stored === 'dark' || stored === 'light') {
                    this.isDark = (stored === 'dark');
                    return;
                }
            } catch (e) { }

            this.isDark = document.documentElement.classList.contains('dark-mode') ||
                document.documentElement.getAttribute('data-theme') === 'dark' ||
                Boolean(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        },

        toggle(event) {
            if (window.__APP_THEME_MANAGER__?.toggle) {
                window.__APP_THEME_MANAGER__.toggle(event);
            } else if (window.toggleTheme) {
                window.toggleTheme(event);
            } else if (window.toggleThemeWithWave) {
                window.toggleThemeWithWave(event);
            }
        }
    }));
}

document.addEventListener('alpine:init', registerThemeToggleComponent);
if (window.Alpine) {
    registerThemeToggleComponent();
}

/**
 * ProjectStarter Mobile Responsive Refactor v2 - Admin Workflow 5-Step Target Protocol
 */
window.scrollAndHighlight = function (targetSelector, options = {}) {
    if (!targetSelector) return;
    const targetEl = document.querySelector(targetSelector);
    if (!targetEl) return;

    const offset = options.offset || 80;
    const elementPosition = targetEl.getBoundingClientRect().top;
    const offsetPosition = elementPosition + window.pageYOffset - offset;

    // 1. Smooth Scroll
    window.scrollTo({
        top: offsetPosition,
        behavior: 'smooth'
    });

    // 2. Pulse Highlight
    targetEl.classList.remove('action-highlight-pulse');
    void targetEl.offsetWidth; // Force reflow
    targetEl.classList.add('action-highlight-pulse');

    // 3. Auto-focus focusable input
    const focusable = targetEl.querySelector('input:not([type="hidden"]), select, textarea, button.btn-primary');
    if (focusable) {
        setTimeout(() => focusable.focus(), 350);
    }

    // 4. Remove pulse class after animation finishes
    setTimeout(() => {
        targetEl.classList.remove('action-highlight-pulse');
    }, 2800);
};

// Global Livewire Listener for highlight-target
document.addEventListener('livewire:initialized', () => {
    Livewire.on('highlight-target', (event) => {
        const target = typeof event === 'object' && event.target ? event.target : event;
        if (target) {
            setTimeout(() => window.scrollAndHighlight(target), 100);
        }
    });
});


