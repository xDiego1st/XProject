/**
 * Form Builder Studio — Alpine & Delegated Drag-and-Drop Controller
 * Strict CSP-safe, zero duplicate listeners across Livewire morphs.
 */

const GUIDE_STORAGE_KEY = 'xproject_fbs_guide_dismissed';

export function fbsConditionRule(operatorModel, initialEmpty = false) {
    return {
        isEmptyOp: Boolean(initialEmpty),
        _unwatch: null,
        init() {
            if (this.$wire && typeof this.$wire.$watch === 'function' && operatorModel) {
                try {
                    this._unwatch = this.$wire.$watch(operatorModel, (val) => {
                        this.isEmptyOp = val === 'empty' || val === 'not_empty';
                    });
                } catch (e) {}
            }
        },
        destroy() {
            if (typeof this._unwatch === 'function') {
                try { this._unwatch(); } catch (e) {}
                this._unwatch = null;
            }
        },
    };
}

export function formBuilderStudio(config = {}) {
    return {
        componentId: config.componentId || null,
        paletteQuery: '',
        inspectorTab: 'general',
        previewViewport: 'desktop',
        showGuide: false,
        paletteOpen: false,
        inspectorOpen: false,

        _draggedSectionKey: null,
        _draggedFieldUuid: null,
        _draggedFieldSection: null,

        init() {
            try {
                this.showGuide = localStorage.getItem(GUIDE_STORAGE_KEY) !== '1';
            } catch (e) {
                this.showGuide = false;
            }

            this.bindDelegatedDragAndDrop();
            this.bindSnapshotModalListener();
        },

        toggleGuide() {
            this.showGuide = !this.showGuide;
            try {
                localStorage.setItem(GUIDE_STORAGE_KEY, this.showGuide ? '0' : '1');
            } catch (e) {
                // Ignore storage quota errors
            }
        },

        matchesPalette(needle) {
            const q = this.paletteQuery.trim().toLowerCase();
            if (!q) return true;
            return String(needle || '').includes(q);
        },

        categoryHasMatch(needles) {
            const q = this.paletteQuery.trim().toLowerCase();
            if (!q) return true;
            return Array.isArray(needles) && needles.some((n) => String(n || '').includes(q));
        },

        anyPaletteMatch() {
            const q = this.paletteQuery.trim().toLowerCase();
            if (!q) return true;
            const buttons = this.$root ? this.$root.querySelectorAll('.fbs-palette-btn') : [];
            return Array.from(buttons).some((btn) => btn.style.display !== 'none');
        },

        openPaletteDrawer() {
            this.inspectorOpen = false;
            this.paletteOpen = true;
        },

        openInspectorDrawer() {
            this.paletteOpen = false;
            this.inspectorOpen = true;
        },

        openInspectorOnMobile() {
            if (window.innerWidth < 992) {
                this.paletteOpen = false;
                this.inspectorOpen = true;
            }
        },

        closeMobileDrawers() {
            this.paletteOpen = false;
            this.inspectorOpen = false;
        },

        bindSnapshotModalListener() {
            if (window.__fbsSnapshotModalBound) return;
            window.__fbsSnapshotModalBound = true;

            const register = () => {
                if (typeof window.Livewire === 'undefined') return;
                window.Livewire.on('open-version-snapshot-modal', () => {
                    const el = document.getElementById('versionSnapshotModal');
                    if (el && typeof window.bootstrap !== 'undefined') {
                        window.bootstrap.Modal.getOrCreateInstance(el).show();
                    }
                });
            };

            if (typeof window.Livewire !== 'undefined') {
                register();
            } else {
                document.addEventListener('livewire:init', register, { once: true });
            }
        },

        bindDelegatedDragAndDrop() {
            const root = this.$root;
            if (!root || root.dataset.fbsDndBound === '1') return;
            root.dataset.fbsDndBound = '1';

            root.addEventListener('dragstart', (e) => {
                const fieldEl = e.target.closest('.fbs-field-node[data-field-uuid]');
                if (fieldEl && root.contains(fieldEl)) {
                    e.stopPropagation();
                    this._draggedFieldUuid = fieldEl.getAttribute('data-field-uuid');
                    this._draggedFieldSection = fieldEl.getAttribute('data-section-index');
                    this._draggedSectionKey = null;
                    if (e.dataTransfer) e.dataTransfer.effectAllowed = 'move';
                    return;
                }

                const secEl = e.target.closest('.fbs-section-card[data-section-key]');
                if (secEl && e.target === secEl && root.contains(secEl)) {
                    this._draggedSectionKey = secEl.getAttribute('data-section-key');
                    this._draggedFieldUuid = null;
                    this._draggedFieldSection = null;
                    if (e.dataTransfer) e.dataTransfer.effectAllowed = 'move';
                }
            });

            root.addEventListener('dragover', (e) => {
                if (this._draggedFieldUuid) {
                    const targetField = e.target.closest('.fbs-field-node[data-field-uuid]');
                    if (targetField && targetField.getAttribute('data-section-index') === this._draggedFieldSection) {
                        e.preventDefault();
                    }
                    return;
                }

                if (this._draggedSectionKey) {
                    const targetSec = e.target.closest('.fbs-section-card[data-section-key]');
                    if (targetSec) {
                        e.preventDefault();
                    }
                }
            });

            root.addEventListener('drop', (e) => {
                if (this._draggedFieldUuid) {
                    const targetField = e.target.closest('.fbs-field-node[data-field-uuid]');
                    if (!targetField) return;
                    e.stopPropagation();
                    e.preventDefault();

                    const secIdx = targetField.getAttribute('data-section-index');
                    const targetUuid = targetField.getAttribute('data-field-uuid');
                    if (secIdx !== this._draggedFieldSection || !targetUuid || targetUuid === this._draggedFieldUuid) {
                        this._draggedFieldUuid = null;
                        return;
                    }

                    const listEl = root.querySelector(`.fbs-fields-list[data-section-index="${secIdx}"]`);
                    if (listEl) {
                        const uuids = Array.from(listEl.querySelectorAll(':scope > .fbs-field-node[data-field-uuid]'))
                            .map((el) => el.getAttribute('data-field-uuid'))
                            .filter(Boolean);
                        const fromIdx = uuids.indexOf(this._draggedFieldUuid);
                        const toIdx = uuids.indexOf(targetUuid);
                        if (fromIdx > -1 && toIdx > -1 && this.$wire) {
                            uuids.splice(fromIdx, 1);
                            uuids.splice(toIdx, 0, this._draggedFieldUuid);
                            this.$wire.reorderFields(parseInt(secIdx, 10), uuids);
                        }
                    }

                    this._draggedFieldUuid = null;
                    this._draggedFieldSection = null;
                    return;
                }

                if (this._draggedSectionKey) {
                    const targetSec = e.target.closest('.fbs-section-card[data-section-key]');
                    if (!targetSec) return;
                    e.preventDefault();

                    const targetKey = targetSec.getAttribute('data-section-key');
                    const canvas = root.querySelector('[data-fbs-canvas="true"]');
                    if (canvas && targetKey && targetKey !== this._draggedSectionKey) {
                        const keys = Array.from(canvas.querySelectorAll(':scope > .fbs-section-card[data-section-key]'))
                            .map((el) => el.getAttribute('data-section-key'))
                            .filter(Boolean);
                        const fromIdx = keys.indexOf(this._draggedSectionKey);
                        const toIdx = keys.indexOf(targetKey);
                        if (fromIdx > -1 && toIdx > -1 && this.$wire) {
                            keys.splice(fromIdx, 1);
                            keys.splice(toIdx, 0, this._draggedSectionKey);
                            this.$wire.reorderSections(keys);
                        }
                    }

                    this._draggedSectionKey = null;
                }
            });

            root.addEventListener('dragend', () => {
                this._draggedSectionKey = null;
                this._draggedFieldUuid = null;
                this._draggedFieldSection = null;
            });
        },
    };
}
