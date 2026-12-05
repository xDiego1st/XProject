/**
 * ProjectStarter Queue Monitor — CSP-Safe ES Module
 * Smart auto-refresh (auto-pauses during row selection, open modals, or hidden tabs),
 * Select2 filter synchronization, and clipboard copy helpers.
 */

const QM_INTERVAL_STORAGE_KEY = 'app_qm_poll_interval';

export function qmCopyText(el, text) {
    if (!text) return;

    const doFeedback = () => {
        if (!el) return;
        const icon = el.querySelector('em, i');
        if (!icon) return;
        const originalClass = icon.className;
        icon.className = 'icon ni ni-check text-success';
        setTimeout(() => {
            icon.className = originalClass;
        }, 1600);
    };

    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        navigator.clipboard.writeText(String(text)).then(doFeedback).catch(() => {});
        return;
    }

    try {
        const textarea = document.createElement('textarea');
        textarea.value = String(text);
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        doFeedback();
    } catch {
        // Ignore clipboard fallback error
    }
}

export function queueMonitorShell() {
    return {
        pollIntervalSec: 30,
        userPaused: false,
        modalOpen: false,
        tabHidden: false,
        hasActiveSelection: false,
        _timer: null,
        _visibilityHandler: null,
        _modalShowHandler: null,
        _modalHideHandler: null,
        _navigatingHandler: null,
        _syncQueueFilterHandler: null,
        _resetSelect2Handler: null,

        init() {
            const saved = parseInt(localStorage.getItem(QM_INTERVAL_STORAGE_KEY) || '30', 10);
            if ([0, 10, 30, 60, 300].includes(saved)) {
                this.pollIntervalSec = saved;
            }

            this.tabHidden = document.visibilityState === 'hidden';
            this._visibilityHandler = () => {
                this.tabHidden = document.visibilityState === 'hidden';
            };
            document.addEventListener('visibilitychange', this._visibilityHandler);

            this._modalShowHandler = () => {
                this.modalOpen = true;
            };
            this._modalHideHandler = () => {
                this.modalOpen = Boolean(document.querySelector('.modal.show'));
            };
            document.addEventListener('shown.bs.modal', this._modalShowHandler);
            document.addEventListener('hidden.bs.modal', this._modalHideHandler);

            this._navigatingHandler = () => {
                this.destroy();
            };
            document.addEventListener('livewire:navigating', this._navigatingHandler);

            if (this.$wire) {
                this.syncSelectionFlag();
                if (typeof this.$wire.watch === 'function') {
                    this.$wire.watch('selected', () => this.syncSelectionFlag());
                    this.$wire.watch('selectAllMatching', () => this.syncSelectionFlag());
                }

                this._syncQueueFilterHandler = this.$wire.on('qm-sync-filter-select2', (payload) => {
                    const queueVal = Array.isArray(payload) ? (payload[0]?.queue ?? '') : (payload?.queue ?? '');
                    this.$nextTick(() => this.syncFilterPanelSelect('filter_queue', queueVal));
                });

                this._resetSelect2Handler = this.$wire.on('reset-select2', () => {
                    this.$nextTick(() => {
                        this.syncFilterPanelSelect('filter_queue', '');
                        this.syncFilterPanelSelect('filter_connection', '');
                        this.syncFilterPanelSelect('filter_period', '');
                    });
                });
            }

            this.startPolling();
        },

        destroy() {
            if (this._timer) {
                clearInterval(this._timer);
                this._timer = null;
            }
            if (this._visibilityHandler) {
                document.removeEventListener('visibilitychange', this._visibilityHandler);
            }
            if (this._modalShowHandler) {
                document.removeEventListener('shown.bs.modal', this._modalShowHandler);
            }
            if (this._modalHideHandler) {
                document.removeEventListener('hidden.bs.modal', this._modalHideHandler);
            }
            if (this._navigatingHandler) {
                document.removeEventListener('livewire:navigating', this._navigatingHandler);
            }
            if (typeof this._syncQueueFilterHandler === 'function') {
                this._syncQueueFilterHandler();
            }
            if (typeof this._resetSelect2Handler === 'function') {
                this._resetSelect2Handler();
            }
        },

        syncSelectionFlag() {
            if (!this.$wire) {
                this.hasActiveSelection = false;
                return;
            }
            const selected = this.$wire.get('selected');
            const allMatching = Boolean(this.$wire.get('selectAllMatching'));
            this.hasActiveSelection = allMatching || (Array.isArray(selected) && selected.length > 0);
        },

        syncFilterPanelSelect(key, value) {
            const jq = window.jQuery || window.$;
            if (!jq) return;
            const selector = `[id^="${key}_select_"]`;
            jq(selector).each(function () {
                const el = jq(this);
                el.val(String(value ?? ''));
                if (el.hasClass('select2-hidden-accessible')) {
                    el.trigger('change.select2');
                }
            });
        },

        get isPollingPaused() {
            const hasSwal = Boolean(document.querySelector('.swal2-container'));
            return this.pollIntervalSec === 0 || this.userPaused || this.tabHidden || this.modalOpen || this.hasActiveSelection || hasSwal;
        },

        startPolling() {
            if (this._timer) {
                clearInterval(this._timer);
                this._timer = null;
            }
            if (this.pollIntervalSec === 0) {
                return;
            }
            this._timer = setInterval(() => {
                this.syncSelectionFlag();
                if (this.isPollingPaused || !this.$wire) return;
                if (typeof this.$wire.refreshNow === 'function') {
                    this.$wire.refreshNow();
                }
            }, Math.max(10, this.pollIntervalSec) * 1000);
        },

        setPollInterval(sec) {
            const parsed = parseInt(sec, 10);
            this.pollIntervalSec = [0, 10, 30, 60, 300].includes(parsed) ? parsed : 30;
            localStorage.setItem(QM_INTERVAL_STORAGE_KEY, String(this.pollIntervalSec));
            this.startPolling();
        },

        togglePause() {
            this.userPaused = !this.userPaused;
        }
    };
}
