/**
 * ProjectStarter Reusable Client-Side Modal System
 * High-performance Alpine.js modal controller with zero server latency on open/close,
 * keyboard accessibility (Escape, focus trap, restore), and smooth transitions.
 */

export function registerModalComponent() {
    const Alpine = window.Alpine;
    if (!Alpine || Alpine.__appModalRegistered) return;
    Alpine.__appModalRegistered = true;

    const modalFactory = (config = {}) => ({
        open: false,
        id: config.id || '',
        persistent: Boolean(config.persistent),
        closeOnBackdrop: config.closeOnBackdrop !== undefined ? Boolean(config.closeOnBackdrop) : !config.persistent,
        closeOnEscape: config.closeOnEscape !== undefined ? Boolean(config.closeOnEscape) : !config.persistent,
        autofocus: config.autofocus !== undefined ? Boolean(config.autofocus) : true,
        lastFocusedEl: null,

        init() {
            this.$watch('open', (isOpen) => {
                if (isOpen) {
                    this.onOpen();
                } else {
                    this.onClose();
                }
            });

            if (typeof this.$cleanup === 'function') {
                this.$cleanup(() => {
                    if (this.open) {
                        this.open = false;
                        this.unlockScroll();
                    }
                });
            }
        },

        destroy() {
            if (this.open) {
                this.open = false;
                this.unlockScroll();
            }
        },

        openModal(payload = null) {
            this.open = true;
            if (payload && typeof payload === 'object') {
                this.$dispatch('modal-payload-received', { id: this.id, payload });
            }
        },

        closeModal() {
            this.open = false;
        },

        resolveEventTarget(detail) {
            if (typeof detail === 'string') return detail;
            if (Array.isArray(detail)) {
                const first = detail[0];
                if (typeof first === 'string') return first;
                return (first && (first.id || first.targetId)) || null;
            }
            if (detail && typeof detail === 'object') {
                return detail.id || detail.targetId || null;
            }
            return null;
        },

        handleOpenEvent(event) {
            const d = event ? event.detail : null;
            const target = this.resolveEventTarget(d);
            if (target === this.id) {
                this.openModal(d);
            }
        },

        handleCloseEvent(event) {
            const d = event ? event.detail : null;
            const target = this.resolveEventTarget(d);
            if (!target || target === this.id) {
                this.closeModal();
            }
        },

        onOpen() {
            try {
                this.lastFocusedEl = document.activeElement;
            } catch (err) {
                this.lastFocusedEl = null;
            }

            this.lockScroll();

            if (this.autofocus) {
                this.$nextTick(() => {
                    this.trapInitialFocus();
                });
            }

            this.$dispatch('modal-opened', { id: this.id });
        },

        onClose() {
            this.unlockScroll();

            if (this.lastFocusedEl && typeof this.lastFocusedEl.focus === 'function') {
                this.$nextTick(() => {
                    try {
                        this.lastFocusedEl.focus();
                    } catch (err) { }
                });
            }

            this.$dispatch('modal-closed', { id: this.id });
        },

        lockScroll() {
            if (typeof document === 'undefined') return;
            document.body.classList.add('modal-open');
            document.body.style.overflow = 'hidden';
        },

        unlockScroll() {
            if (typeof document === 'undefined') return;
            // Only unlock if no other active modal is still marked open
            const otherActiveModals = Array.from(
                document.querySelectorAll('[data-app-modal][data-modal-open="true"]')
            ).filter((el) => el.id !== this.id);

            if (otherActiveModals.length === 0) {
                document.body.classList.remove('modal-open');
                document.body.style.removeProperty('overflow');
                document.body.style.overflow = '';
                if (document.documentElement) {
                    document.documentElement.classList.remove('modal-open');
                    document.documentElement.style.removeProperty('overflow');
                    document.documentElement.style.overflow = '';
                }
            }
        },

        trapInitialFocus() {
            const panel = this.$refs.modalPanel || this.$el;
            if (!panel) return;

            // Search for explicit autofocus element first
            const autofocusTarget = panel.querySelector('[autofocus]:not([disabled])');
            if (autofocusTarget && typeof autofocusTarget.focus === 'function') {
                autofocusTarget.focus();
                return;
            }

            // Fallback to first interactive element
            const focusables = panel.querySelectorAll(
                'input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), button:not([disabled]), [tabindex]:not([tabindex="-1"])'
            );
            if (focusables.length > 0 && typeof focusables[0].focus === 'function') {
                focusables[0].focus();
            } else if (panel && typeof panel.focus === 'function') {
                panel.focus();
            }
        },

        handleBackdropClick(e) {
            if (!this.persistent && this.closeOnBackdrop && e.target === e.currentTarget) {
                this.closeModal();
            }
        },

        handleKeyDown(e) {
            if (!this.open) return;

            // 1. Escape key handling
            if (e.key === 'Escape' || e.key === 'Esc') {
                if (!this.persistent && this.closeOnEscape) {
                    e.preventDefault();
                    e.stopPropagation();
                    this.closeModal();
                    return;
                }
            }

            // 2. Focus Trap on Tab / Shift+Tab
            if (e.key === 'Tab') {
                const panel = this.$refs.modalPanel || this.$el;
                if (!panel) return;

                const focusables = Array.from(
                    panel.querySelectorAll(
                        'button:not([disabled]), [href], input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
                    )
                ).filter((el) => el.offsetParent !== null); // only visible elements

                if (focusables.length === 0) {
                    e.preventDefault();
                    return;
                }

                const first = focusables[0];
                const last = focusables[focusables.length - 1];

                if (e.shiftKey) {
                    if (document.activeElement === first) {
                        e.preventDefault();
                        last.focus();
                    }
                } else {
                    if (document.activeElement === last) {
                        e.preventDefault();
                        first.focus();
                    }
                }
            }
        }
    });

    Alpine.data('appModal', modalFactory);
    window.appModal = modalFactory;
}

// Global browser helpers for opening & closing modals
window.openModal = function (id, payload = null) {
    if (!id) return;
    const detail = payload && typeof payload === 'object' ? { id, ...payload } : { id };
    window.dispatchEvent(new CustomEvent('open-modal', { detail }));
};

window.closeModal = function (id = null) {
    const detail = id ? { id } : {};
    window.dispatchEvent(new CustomEvent('close-modal', { detail }));
};

// Auto register with Alpine
document.addEventListener('alpine:init', registerModalComponent);
if (window.Alpine) {
    registerModalComponent();
}

// Global Livewire 4 event bridge & Navigation Scroll Unlock Supervisor
if (typeof document !== 'undefined') {
    document.addEventListener('livewire:initialized', () => {
        if (window.Livewire) {
            window.Livewire.on('open-modal', (param) => {
                const target = Array.isArray(param) ? param[0] : param;
                const id = typeof target === 'object' && target !== null && (target.id || target.targetId) ? (target.id || target.targetId) : (typeof target === 'string' ? target : null);
                if (id) {
                    window.openModal(id, typeof target === 'object' ? target : null);
                }
            });

            window.Livewire.on('close-modal', (param) => {
                const target = Array.isArray(param) ? param[0] : param;
                const id = typeof target === 'object' && target !== null && (target.id || target.targetId) ? (target.id || target.targetId) : (typeof target === 'string' ? target : null);
                window.closeModal(id);
            });
        }
    });

    const forceUnlockScroll = () => {
        setTimeout(() => {
            const hasVisibleModal = document.querySelector(
                '[data-app-modal][data-modal-open="true"], .modal.show:not([style*="display: none"]), .modal.d-block:not([style*="display: none"]), .swal2-container.swal2-shown'
            );
            if (!hasVisibleModal) {
                document.body.classList.remove('modal-open');
                document.body.style.removeProperty('overflow');
                document.body.style.overflow = '';
                if (document.documentElement) {
                    document.documentElement.classList.remove('modal-open');
                    document.documentElement.style.removeProperty('overflow');
                    document.documentElement.style.overflow = '';
                }
            }
        }, 10);
    };

    document.addEventListener('livewire:navigating', forceUnlockScroll);
    document.addEventListener('livewire:navigated', forceUnlockScroll);
    window.addEventListener('popstate', forceUnlockScroll);
    window.addEventListener('pageshow', forceUnlockScroll);
}

