/**
 * Universal Import Wizard Dropzone, Select2 & Modal CSP-Safe Alpine Helpers
 */
export default function importWizardDropzone() {
    return {
        isDragging: false,
        isDragOver: false,
        isUploading: false,
        uploadProgress: 0,
        selectedFiles: [],

        formatBytes(bytes) {
            const num = Number(bytes) || 0;
            if (num <= 0) return '0 B';
            const units = ['B', 'KB', 'MB', 'GB'];
            const exp = Math.min(units.length - 1, Math.floor(Math.log(num) / Math.log(1024)));
            const val = num / Math.pow(1024, exp);
            return `${val >= 10 || exp === 0 ? val.toFixed(0) : val.toFixed(1)} ${units[exp]}`;
        },

        handleFiles(fileList) {
            if (!fileList || fileList.length === 0) {
                this.selectedFiles = [];
                return;
            }
            this.selectedFiles = Array.from(fileList).map((f) => ({
                name: f.name,
                sizeLabel: this.formatBytes(f.size),
            }));
        },

        handleDragOver(event) {
            if (event && typeof event.preventDefault === 'function') {
                event.preventDefault();
            }
            this.isDragging = true;
            this.isDragOver = true;
        },

        handleDragLeave(event) {
            if (event && typeof event.preventDefault === 'function') {
                event.preventDefault();
            }
            this.isDragging = false;
            this.isDragOver = false;
        },

        handleDrop(event) {
            if (event && typeof event.preventDefault === 'function') {
                event.preventDefault();
            }
            this.isDragging = false;
            this.isDragOver = false;
            const dt = event && event.dataTransfer ? event.dataTransfer : null;
            if (!dt || !dt.files || dt.files.length === 0 || !this.$refs.fileInput) {
                return;
            }
            this.handleFiles(dt.files);
            this.$refs.fileInput.files = dt.files;
            this.$refs.fileInput.dispatchEvent(new Event('change', { bubbles: true }));
        },

        onUploadStart() {
            this.isUploading = true;
            this.uploadProgress = 8;
        },

        onUploadProgress(event) {
            const pct = event && event.detail && event.detail.progress !== undefined
                ? Number(event.detail.progress)
                : 0;
            this.uploadProgress = Math.max(8, Math.min(100, pct));
        },

        onUploadFinish() {
            this.uploadProgress = 100;
            setTimeout(() => {
                this.isUploading = false;
            }, 350);
        },

        onUploadError() {
            this.isUploading = false;
            this.uploadProgress = 0;
        },

        selectedFileNamesLabel() {
            if (!this.selectedFiles || this.selectedFiles.length === 0) {
                return 'Mengirim data berkas ke penyimpanan server...';
            }
            return this.selectedFiles.map((f) => f.name).join(', ');
        },

        get uploadingLabel() {
            return this.selectedFileNamesLabel();
        },

        clearSelection() {
            this.selectedFiles = [];
            this.uploadProgress = 0;
            this.isUploading = false;
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
        },
    };
}

export function importWizardSelect2(config = {}) {
    return {
        _retryTimer: null,
        _destroyed: false,
        _eventNamespace: `.iwSelect2_${Math.random().toString(36).slice(2, 9)}`,

        init() {
            const mount = (attempt = 0) => {
                if (this._destroyed || !this.$refs.select || !document.body.contains(this.$refs.select)) {
                    return;
                }

                const jq = window.jQuery || window.$;
                if (!jq || !jq.fn || typeof jq.fn.select2 !== 'function') {
                    if (attempt < 40) {
                        this._retryTimer = setTimeout(() => mount(attempt + 1), 50);
                    }
                    return;
                }

                const $el = jq(this.$refs.select);
                if ($el.hasClass('select2-hidden-accessible')) {
                    try {
                        $el.select2('destroy');
                    } catch (e) {}
                }

                const modalParent = $el.closest('.modal');
                const backdropParent = $el.closest('.import-wizard-backdrop');
                const options = {
                    width: '100%',
                    minimumResultsForSearch: 0,
                    dropdownAutoWidth: false,
                };
                if (modalParent && modalParent.length) {
                    options.dropdownParent = modalParent;
                } else if (backdropParent && backdropParent.length) {
                    options.dropdownParent = backdropParent;
                }

                $el.select2(options);
                $el.off(`change${this._eventNamespace}`).on(`change${this._eventNamespace}`, (e) => {
                    const val = e.target.value;
                    if (!this.$wire) {
                        return;
                    }

                    if (config.mode === 'property' && config.model) {
                        this.$wire.set(config.model, val, config.live !== undefined ? Boolean(config.live) : true);
                    } else if (config.mode === 'profile') {
                        this.$wire.applyMappingProfile(val ? Number(val) : null);
                    } else if (config.mode === 'mapping' && config.colLetter) {
                        this.$wire.updateMappingTarget(config.colLetter, val);
                    } else if (config.mode === 'lookup' && config.pairKey) {
                        if (val !== '') {
                            this.$wire.resolveLookupPair(config.pairKey, val);
                        }
                    }
                });
            };

            mount(0);
        },

        destroy() {
            this._destroyed = true;
            if (this._retryTimer) {
                clearTimeout(this._retryTimer);
                this._retryTimer = null;
            }
            try {
                const jq = window.jQuery || window.$;
                if (jq && this.$refs.select) {
                    const $el = jq(this.$refs.select);
                    $el.off(`change${this._eventNamespace}`);
                    if ($el.hasClass('select2-hidden-accessible')) {
                        $el.select2('destroy');
                    }
                }
            } catch (e) {}
        },
    };
}

export function importEditRowModal() {
    return {
        modalInstance: null,
        _onOpen: null,
        _onClose: null,

        init() {
            const el = this.$el;
            this._onOpen = () => {
                if (window.bootstrap && window.bootstrap.Modal) {
                    this.modalInstance = window.bootstrap.Modal.getOrCreateInstance(el);
                    this.modalInstance.show();
                }
            };
            this._onClose = () => {
                if (this.modalInstance) {
                    this.modalInstance.hide();
                }
            };
            window.addEventListener('open-import-edit-row-modal', this._onOpen);
            window.addEventListener('close-import-edit-row-modal', this._onClose);
        },

        destroy() {
            if (this._onOpen) {
                window.removeEventListener('open-import-edit-row-modal', this._onOpen);
            }
            if (this._onClose) {
                window.removeEventListener('close-import-edit-row-modal', this._onClose);
            }
            if (this.modalInstance && typeof this.modalInstance.dispose === 'function') {
                try {
                    this.modalInstance.dispose();
                } catch (e) {}
            }
            this.modalInstance = null;
        },
    };
}
