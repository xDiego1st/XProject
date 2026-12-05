/**
 * Dinamis Camera Field Alpine Component
 * Handles camera preview, capture, file uploads, and UI synchronization with Livewire state.
 */
export function dinamisCameraField(model) {
    return {
        model: model,
        get isUpdate() {
            try {
                const ids = this.$wire.get('ids');
                return ids !== null && ids !== '' && ids !== undefined;
            } catch (e) {
                return false;
            }
        },
        init() {
            const processVal = (v) => {
                if (v && Array.isArray(v) && v.length > 0) v = v[0];
                if (v && typeof v === 'string' && v.length > 5) {
                    this.updateUI(v);
                } else if (!v || v === '') {
                    this.resetUI();
                }
            };

            // Initial value from Livewire
            try {
                const val = this.$wire.get(this.model);
                if (val instanceof Promise) {
                    val.then(v => processVal(v));
                } else {
                    processVal(val);
                }
            } catch (e) {}

            // Watch for Livewire state changes to keep UI in sync
            this.$watch(() => {
                try {
                    return this.$wire.get(this.model);
                } catch (e) {
                    return null;
                }
            }, (value) => {
                if (value instanceof Promise) {
                    value.then(v => processVal(v));
                } else {
                    processVal(value);
                }
            });
        },
        updateUI(dataUrl) {
            const preview = this.$root.querySelector('.camera-preview');
            const placeholder = this.$root.querySelector('.camera-placeholder');

            if (preview) {
                let src = dataUrl;
                if (typeof src === 'string' && src.length > 0) {
                    if (!src.startsWith('data:') && !src.startsWith('http://') && !src.startsWith('https://') && !src.startsWith('/')) {
                        src = '/storage/' + src;
                    }
                }
                preview.src = src;
                preview.classList.remove('d-none');
            }
            if (placeholder) {
                placeholder.classList.add('d-none');
            }
        },
        resetUI() {
            const preview = this.$root.querySelector('.camera-preview');
            const placeholder = this.$root.querySelector('.camera-placeholder');

            if (preview) {
                preview.src = '';
                preview.classList.add('d-none');
            }

            if (placeholder) {
                placeholder.classList.remove('d-none');
            }
        },
        updateModel(val) {
            try {
                this.$wire.set(this.model, val, false);
            } catch (e) {}
        },
        handleFrameClick() {
            if (this.isUpdate) {
                this.triggerUpload();
            } else {
                this.$dispatch('open-global-camera', {
                    onCapture: (data) => {
                        this.updateModel(data);
                        this.updateUI(data);
                    }
                });
            }
        },
        triggerUpload() {
            const input = this.$root.querySelector('.hidden-file-input');
            if (input) input.click();
        },
        handleUpload(event) {
            const file = event.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = (e) => {
                const dataUrl = e.target.result;
                this.updateModel(dataUrl);
                this.updateUI(dataUrl);
            };
            reader.readAsDataURL(file);
        },
        resetPhoto() {
            this.updateModel('');
            const fileInput = this.$root.querySelector('.hidden-file-input');
            if (fileInput) fileInput.value = '';
            this.resetUI();
        },
        viewFullscreen() {
            const preview = this.$root.querySelector('.camera-preview');
            if (preview && preview.src && !preview.classList.contains('d-none')) {
                window.dispatchEvent(new CustomEvent('open-image-viewer', { detail: { src: preview.src } }));
            }
        }
    };
}

