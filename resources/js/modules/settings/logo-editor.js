/**
 * Logo Editor Alpine Component & CropperJS Integration
 * Manages modal image cropping, aspect ratio, rotate, reset, and raster-only base64 transmission to Livewire.
 */
export function logoEditor() {
    return {
        modal: null,
        cropper: null,
        hasImage: false,
        isSaving: false,
        uploadError: '',
        editTarget: 'app_logo',
        previewModal: null,
        previewSrc: '',
        previewTitle: '',

        initEditor() {
            const editorEl = document.getElementById('logoEditorModal');
            if (editorEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                this.modal = bootstrap.Modal.getInstance(editorEl) || new bootstrap.Modal(editorEl);
            }
            const previewEl = document.getElementById('brandAssetPreviewModal');
            if (previewEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                this.previewModal = bootstrap.Modal.getInstance(previewEl) || new bootstrap.Modal(previewEl);
            }

            window.addEventListener('logo-updated', () => {
                this.isSaving = false;
                this.closeModal();
            });
        },

        openPreview(src, title) {
            this.previewSrc = src;
            this.previewTitle = title;
            if (!this.previewModal) {
                const previewEl = document.getElementById('brandAssetPreviewModal');
                if (previewEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    this.previewModal = bootstrap.Modal.getInstance(previewEl) || new bootstrap.Modal(previewEl);
                }
            }
            if (this.previewModal) {
                this.previewModal.show();
            }
        },

        openModal(target = 'app_logo') {
            this.editTarget = target;
            this.uploadError = '';
            if (!this.modal) {
                const editorEl = document.getElementById('logoEditorModal');
                if (editorEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    this.modal = bootstrap.Modal.getInstance(editorEl) || new bootstrap.Modal(editorEl);
                }
            }
            if (this.modal) {
                this.modal.show();
            }
            this.cancelImage();
        },

        closeModal() {
            if (this.modal) {
                this.modal.hide();
            }
            if (this.cropper) {
                this.cropper.destroy();
                this.cropper = null;
            }
        },

        fileSelected(event) {
            const file = event.target.files[0];
            if (!file) return;

            this.uploadError = '';
            const allowedTypes = ['image/png', 'image/jpeg', 'image/webp'];
            const lowerName = (file.name || '').toLowerCase();

            if (!allowedTypes.includes(file.type) || lowerName.endsWith('.svg')) {
                this.uploadError = 'Format berkas ditolak. Hanya gambar raster PNG, JPG, JPEG, atau WEBP yang diizinkan (SVG tidak diperbolehkan).';
                event.target.value = '';
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                this.uploadError = 'Ukuran gambar melebihi batas maksimal 2MB.';
                event.target.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = (e) => {
                if (this.$refs.imageElement) {
                    this.$refs.imageElement.src = e.target.result;
                }
                this.hasImage = true;

                this.$nextTick(() => {
                    this.initCropper();
                });
            };
            reader.readAsDataURL(file);
        },

        initCropper() {
            if (typeof Cropper === 'undefined') {
                console.warn('CropperJS library is not available.');
                return;
            }
            if (this.cropper) {
                this.cropper.destroy();
            }
            if (this.$refs.imageElement) {
                this.cropper = new Cropper(this.$refs.imageElement, {
                    viewMode: 1,
                    dragMode: 'move',
                    autoCropArea: 0.9,
                    restore: false,
                    guides: true,
                    center: true,
                    highlight: false,
                    cropBoxMovable: true,
                    cropBoxResizable: true,
                    toggleDragModeOnDblclick: false,
                });
            }
        },

        rotate(degree) {
            if (this.cropper) this.cropper.rotate(degree);
        },

        resetCropper() {
            if (this.cropper) this.cropper.reset();
        },

        cancelImage() {
            this.hasImage = false;
            this.uploadError = '';
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
            if (this.cropper) {
                this.cropper.destroy();
                this.cropper = null;
            }
        },

        saveLogo() {
            if (!this.cropper) return;
            this.isSaving = true;

            const canvas = this.cropper.getCroppedCanvas({
                maxWidth: 1024,
                maxHeight: 1024
            });

            const base64data = canvas.toDataURL('image/png');
            Promise.resolve(this.$wire.updateLogoFromBase64(base64data, this.editTarget))
                .catch(() => {
                    this.isSaving = false;
                });
        }
    };
}

if (typeof window !== 'undefined') {
    window.logoEditor = logoEditor;
    if (window.Alpine) {
        window.Alpine.data('logoEditor', logoEditor);
    } else {
        document.addEventListener('alpine:init', () => {
            window.Alpine.data('logoEditor', logoEditor);
        });
    }
}
