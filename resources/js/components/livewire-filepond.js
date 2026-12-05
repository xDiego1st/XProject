/**
 * Livewire FilePond Alpine Component
 * CSP-safe wrapper replacing inline FilePond initialization scripts in Blade.
 */

export function livewireFilePondComponent(config) {
    return {
        model: config.model,
        isMultiple: !!config.isMultiple,
        files: [],
        pond: null,

        async loadModel() {
            if (!this.model) return;
            if (typeof URLtoFile === 'undefined') return;
            if (this.isMultiple) {
                const urls = Object.values(this.model);
                for (const url of urls) {
                    try {
                        this.files.push(await URLtoFile(url));
                    } catch (e) {}
                }
                return;
            }
            try {
                this.files.push(await URLtoFile(this.model));
            } catch (e) {}
        },

        clearPond() {
            if (this.pond) {
                this.pond.removeFiles();
            }
            this.model = this.isMultiple ? [] : null;
        },

        async init() {
            const self = this;
            await this.loadModel();

            if (typeof LivewireFilePond === 'undefined' || !this.$refs.input) return;
            const instance = LivewireFilePond.create(this.$refs.input);
            this.pond = instance;

            instance.setOptions({
                allowMultiple: this.isMultiple,
                server: {
                    process: function(fieldName, file, metadata, load, error, progress) {
                        if (self.$wire) {
                            self.$wire.upload(config.wireModel, file, load, error, progress);
                        }
                    },
                    revert: function(uniqueId, load) {
                        if (self.$wire) {
                            self.$wire.removeUpload(config.wireModel, uniqueId, load);
                        }
                    }
                },
                labelIdle: config.placeholder || '',
                required: !!config.required,
                disabled: !!config.disabled
            });

            if (config.localizations) {
                instance.setOptions(config.localizations);
            }

            const validationOptions = {
                allowFileSizeValidation: true,
                allowFileTypeValidation: true,
                labelMaxFileSizeExceeded: 'Ukuran file terlalu besar',
                labelMaxFileSize: 'Ukuran maks. per file: {filesize}',
                labelMaxTotalFileSizeExceeded: 'Total ukuran file melebihi batas',
                labelMaxTotalFileSize: 'Total ukuran maks.: {filesize}',
                labelFileTypeNotAllowed: 'Tipe file tidak diizinkan',
                fileValidateTypeLabelExpectedTypes: 'Tipe diizinkan: {allButLastType}{lastType}',
                fileValidateTypeLabelExpectedTypesMap: {
                    'image/*': 'Gambar',
                    'video/*': 'Video',
                    'audio/*': 'Audio',
                    'application/pdf': 'PDF'
                },
                labelIdle: config.placeholder || ''
            };

            if (config.maxSize) validationOptions.maxFileSize = config.maxSize;
            if (config.maxTotalSize) validationOptions.maxTotalFileSize = config.maxTotalSize;
            if (config.acceptedTypes && config.acceptedTypes.length) validationOptions.acceptedFileTypes = config.acceptedTypes;
            if (config.maxFiles) validationOptions.maxFiles = parseInt(config.maxFiles, 10);

            instance.setOptions(validationOptions);

            if (config.properties) {
                instance.setOptions(config.properties);
            }

            if (this.files.length) {
                instance.addFiles(this.files);
            }

            if (config.clearEvent) {
                window.addEventListener(config.clearEvent, function() {
                    self.clearPond();
                });
            }

            this.$watch('model', function(val) {
                if (!val || (Array.isArray(val) && val.length === 0)) {
                    if (self.pond && self.pond.getFiles().length) {
                        self.pond.removeFiles();
                    }
                }
            });
        }
    };
}

