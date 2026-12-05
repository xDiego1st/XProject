function initDinamisAlpineComponents() {
    if (window.DinamisAlpineComponentsInitialized) return;
    const alpineInstance = typeof Alpine !== 'undefined' ? Alpine : (window.Alpine || null);
    if (!alpineInstance) return;

    window.DinamisAlpineComponentsInitialized = true;

    // ==========================================
    // SECTION ROW CONTROLLER (dinamis-form)
    // ==========================================
    alpineInstance.data('sectionRow', (key, index) => ({
        rowKey: `section_${key}_${index}`,
        open: false,
        highlight: false,

        init() {
            const saved = localStorage.getItem(this.rowKey);
            this.open = saved !== null ? JSON.parse(saved) : false;

            window.addEventListener('collapse-all-sections', (e) => {
                if (e.detail.key === key) {
                    this.open = false;
                    localStorage.setItem(this.rowKey, false);
                }
            });

            this.$el.addEventListener('expand-me', () => {
                this.open = true;
                localStorage.setItem(this.rowKey, true);
            });

            if (window.__lastAddedSection && window.__lastAddedSection.key === key) {
                this.open = true;
                this.highlight = true;
                localStorage.setItem(this.rowKey, true);

                this.$nextTick(() => {
                    const modalParent = this.$el.closest('.modal');
                    if (modalParent) {
                        this.$el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    } else {
                        const header = this.$root.querySelector('.card-header');
                        if (header) {
                            const yOffset = -120;
                            const y = header.getBoundingClientRect().top + window.pageYOffset + yOffset;
                            window.scrollTo({
                                top: y,
                                behavior: 'smooth'
                            });
                        }
                    }
                    setTimeout(() => {
                        this.highlight = false;
                    }, 10000);
                });

                window.__lastAddedSection = null;
            }
        },

        toggle() {
            const willOpen = !this.open;
            window.dispatchEvent(new CustomEvent('collapse-all-sections', {
                detail: { key }
            }));

            if (!willOpen) {
                this.open = false;
                localStorage.setItem(this.rowKey, false);
                return;
            }

            this.open = true;
            localStorage.setItem(this.rowKey, true);
        }
    }));

    // ==========================================
    // JSON REPEATER CONTROLLER (dinamis-field)
    // ==========================================
    alpineInstance.data('jsonRepeater', (wire, key) => ({
        sectionKey: 'section_' + key,
        sectionOpen: true,

        init() {
            const saved = localStorage.getItem(this.sectionKey);
            this.sectionOpen = saved !== null ? JSON.parse(saved) : true;

            this.$el.addEventListener('expand-me', () => {
                this.sectionOpen = true;
                localStorage.setItem(this.sectionKey, true);
            });
        },

        toggleSection() {
            this.sectionOpen = !this.sectionOpen;
            localStorage.setItem(this.sectionKey, this.sectionOpen);
        },

        async addRow(path) {
            // Tutup semua row lain terlebih dahulu
            window.dispatchEvent(new CustomEvent('collapse-all-rows', {
                detail: { path }
            }));

            // Tandai untuk row baru yang akan datang
            window.__lastAddedRow = {
                path: path,
                time: Date.now()
            };

            try {
                await wire.addRepeaterRow(path);
            } catch (err) {
                console.error("Error adding row:", err);
            }
        }
    }));

    // ==========================================
    // ROW ITEM CONTROLLER (dinamis-field)
    // ==========================================
    alpineInstance.data('rowItem', (path, index) => ({
        key: `row_${path}_${index}`,
        open: false,
        highlight: false,

        init() {
            if (index === 0) {
                this.open = true;
            } else {
                const saved = localStorage.getItem(this.key);
                this.open = saved !== null ? JSON.parse(saved) : false;
            }

            window.addEventListener('collapse-all-rows', (e) => {
                if (e.detail.path === path) {
                    this.open = false;
                    localStorage.setItem(this.key, false);
                }
            });

            this.$el.addEventListener('expand-me', () => {
                this.open = true;
                localStorage.setItem(this.key, true);
            });

            if (window.__lastAddedRow && window.__lastAddedRow.path === path) {
                this.open = true;
                this.highlight = true;
                localStorage.setItem(this.key, true);

                this.$nextTick(() => {
                    const modalParent = this.$el.closest('.modal');
                    if (modalParent) {
                        this.$el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    } else {
                        const yOffset = -60;
                        const y = this.$el.getBoundingClientRect().top + window.scrollY + yOffset;
                        window.scrollTo({
                            top: y,
                            behavior: 'smooth'
                        });
                    }

                    setTimeout(() => {
                        this.highlight = false;
                    }, 10000);
                });

                window.__lastAddedRow = null;
            }
        },

        toggle() {
            this.open = !this.open;
            localStorage.setItem(this.key, this.open);
        }
    }));

    // ==========================================
    // MAP PICKER DINAMIS (dinamis-field)
    // ==========================================
    alpineInstance.data('mapPickerDinamis', (wireModelName) => ({
        map: null,
        marker: null,

        init() {
            // Kita gunakan logic MapPicker global jika ada, jika tidak buat logic fallback
            const loadLeaflet = () => {
                if (window.MapPicker) {
                    window.MapPicker.loadDependencies(() => {
                        this.setupMap();
                    });
                } else if (typeof L === 'undefined') {
                    if (!document.getElementById('leaflet-css')) {
                        const link = document.createElement('link');
                        link.id = 'leaflet-css';
                        link.rel = 'stylesheet';
                        link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                        document.head.appendChild(link);
                    }
                    if (!document.getElementById('leaflet-js')) {
                        const script = document.createElement('script');
                        script.id = 'leaflet-js';
                        script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                        script.onload = () => { this.setupMap(); };
                        document.head.appendChild(script);
                    } else {
                        setTimeout(loadLeaflet, 100);
                    }
                } else {
                    this.setupMap();
                }
            };

            setTimeout(loadLeaflet, 100);
        },

        setupMap() {
            let lat = 0.5136699;
            let lng = 101.4055546;

            let currentVal = this.$wire.get(wireModelName);

            const applyCoordinates = (val) => {
                if (val && typeof val === 'string' && val.includes(',')) {
                    const parts = val.split(',');
                    const dLat = parseFloat(parts[0].trim());
                    const dLng = parseFloat(parts[1].trim());
                    if (!isNaN(dLat) && !isNaN(dLng)) {
                        this.map.setView([dLat, dLng], 18);
                        this.marker.setLatLng([dLat, dLng]);
                    }
                }
            };

            if (this.map) this.map.remove();

            const googleSat = L.tileLayer('https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}', { maxZoom: 22 });
            const googleStreets = L.tileLayer('https://mt1.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', { maxZoom: 22 });

            this.map = L.map(this.$refs.mapCanvas, {
                zoomControl: false,
                layers: [googleStreets]
            }).setView([lat, lng], 16);

            L.control.zoom({ position: 'bottomright' }).addTo(this.map);

            L.control.layers({
                "Peta Jalan (Google)": googleStreets,
                "Satelit HD (Google)": googleSat
            }).addTo(this.map);

            if (typeof L.control.locate !== 'undefined') {
                L.control.locate({
                    position: 'bottomright',
                    flyTo: true,
                    icon: 'icon ni ni-crosshair',
                    strings: { title: "Lacak posisi saya!" }
                }).addTo(this.map);
            }

            const pulseIcon = L.icon({
                iconUrl: '/images/marker_in_polygon.png',
                iconSize: [25, 38],
                iconAnchor: [12, 38]
            });

            this.marker = L.marker([lat, lng], {
                draggable: true,
                autoPan: true,
                icon: pulseIcon
            }).addTo(this.map);

            if (typeof L.Control.geocoder !== 'undefined') {
                L.Control.geocoder({
                    defaultMarkGeocode: false,
                    placeholder: "Cari alamat...",
                    position: 'topleft'
                }).on('markgeocode', (e) => {
                    const center = e.geocode.center;
                    this.map.fitBounds(e.geocode.bbox);
                    this.marker.setLatLng(center);
                    this.updateLivewire(center.lat, center.lng);
                }).addTo(this.map);
            }

            if (typeof currentVal === 'string') {
                applyCoordinates(currentVal);
            } else if (currentVal instanceof Promise) {
                currentVal.then(applyCoordinates);
            }

            this.marker.on('dragend', (e) => {
                const position = e.target.getLatLng();
                this.updateLivewire(position.lat, position.lng);
            });

            this.map.on('click', (e) => {
                this.marker.setLatLng(e.latlng);
                this.updateLivewire(e.latlng.lat, e.latlng.lng);
            });

            this.$refs.latlngInput.addEventListener('change', (e) => {
                applyCoordinates(e.target.value);
            });

            // Handle invalidation for modals
            setTimeout(() => { if (this.map) this.map.invalidateSize(); }, 300);
            setTimeout(() => { if (this.map) this.map.invalidateSize(); }, 800);

            if (window.ResizeObserver) {
                const ro = new ResizeObserver(() => {
                    if (this.map) this.map.invalidateSize();
                });
                ro.observe(this.$refs.mapCanvas);
            }
        },

        updateLivewire(lat, lng) {
            const coordString = lat.toFixed(7) + ',' + lng.toFixed(7);
            this.$refs.latlngInput.value = coordString;
            this.$wire.set(wireModelName, coordString);
        }
    }));
}

// Hook events & fallback polling
if (typeof Alpine !== 'undefined' || typeof window.Alpine !== 'undefined') {
    initDinamisAlpineComponents();
}
document.addEventListener('alpine:init', initDinamisAlpineComponents);
document.addEventListener('livewire:init', initDinamisAlpineComponents);
document.addEventListener('livewire:navigated', initDinamisAlpineComponents);
document.addEventListener('DOMContentLoaded', initDinamisAlpineComponents);

(function () {
    var checkAttempts = 0;
    var checkInterval = setInterval(function () {
        checkAttempts++;
        if (typeof Alpine !== 'undefined' || typeof window.Alpine !== 'undefined') {
            initDinamisAlpineComponents();
            clearInterval(checkInterval);
        }
        if (checkAttempts > 100) {
            clearInterval(checkInterval);
        }
    }, 50);
})();
document.addEventListener('alpine:init', () => {
    Alpine.data('globalCamera', () => ({
        isOpen: false,
        stream: null,
        devices: [],
        index: 0,
        flipped: false,
        onCaptureCallback: null,

        async openCamera(detail) {
            // Mencegah double-modal jika ada 2 instance akibat Livewire
            if (document.querySelectorAll('.camera-modal').length > 1) {
                if (this.$root !== document.querySelectorAll('.camera-modal')[0]) return;
            }
            this.onCaptureCallback = detail.onCapture;
            this.isOpen = true;
            try {
                this.stopStream();
                if (!navigator.mediaDevices?.getUserMedia) {
                    alert("Browser tidak support kamera");
                    this.isOpen = false;
                    return;
                }
                this.devices = (await navigator.mediaDevices.enumerateDevices()).filter(d => d.kind === "videoinput");
                this.index = 0;
                await this.startStream(this.devices[this.index]?.deviceId);
            } catch (err) {
                console.error(err);
                alert("Tidak bisa akses kamera");
                this.closeCamera();
            }
        },

        async startStream(deviceId) {
            this.stopStream();
            const constraints = {
                video: deviceId ? { deviceId: { exact: deviceId } } : { facingMode: "environment" }
            };
            try {
                this.stream = await navigator.mediaDevices.getUserMedia(constraints);
                this.$refs.video.srcObject = this.stream;
            } catch (err) {
                console.error("Gagal start stream", err);
                alert("Gagal start kamera: " + err.message);
            }
        },

        stopStream() {
            if (this.stream) {
                this.stream.getTracks().forEach(t => t.stop());
            }
            if (this.$refs.video) {
                this.$refs.video.srcObject = null;
            }
            this.stream = null;
        },

        closeCamera() {
            this.stopStream();
            this.isOpen = false;
        },

        async switchCamera() {
            if (!this.devices.length || this.devices.length <= 1) {
                alert("Hanya 1 kamera tersedia");
                return;
            }
            this.index = (this.index + 1) % this.devices.length;
            await this.startStream(this.devices[this.index].deviceId);
        },

        capturePhoto() {
            const video = this.$refs.video;
            const canvas = this.$refs.canvas;
            if (!video || !canvas) return;

            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            const ctx = canvas.getContext("2d");

            if (this.flipped) {
                ctx.translate(canvas.width, 0);
                ctx.scale(-1, 1);
            }
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

            const image = canvas.toDataURL("image/jpeg", 0.78);
            if (this.onCaptureCallback) {
                this.onCaptureCallback(image);
            }
            this.closeCamera();
        }
    }));
});

// =========================
// SCROLL & HIGHLIGHT VALIDATION ERROR
// =========================
window.addEventListener('scroll-to-validation-error', event => {
    const errorKeys = event.detail.errors || [];
    if (errorKeys.length === 0) return;

    let targetEl = null;
    for (const key of errorKeys) {
        const keysToTry = [key];
        if (!key.startsWith('formdata.')) {
            keysToTry.push('formdata.' + key);
        } else {
            keysToTry.push(key.replace(/^formdata\./, ''));
        }

        for (const k of keysToTry) {
            targetEl = document.querySelector(
                `[data-key="${k}"], [wire\\:model="${k}"], [wire\\:model\\.blur="${k}"], [wire\\:model\\.defer="${k}"], [wire\\:model\\.live="${k}"], [wire\\:model\\.debounce\\.500ms="${k}"]`
            );

            if (!targetEl) {
                targetEl = document.querySelector(`[name="${k}"]`);
            }

            if (targetEl) break;
        }

        if (targetEl) break;
    }

    if (targetEl) {
        setTimeout(() => {
            // Close any currently open select2 dropdowns so they don't cover the validation error or toast!
            if (typeof $ !== 'undefined' && $.fn && $.fn.select2) {
                $('.select2-hidden-accessible').select2('close');
            }

            targetEl.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });

            if (targetEl.classList.contains('select2-hidden-accessible')) {
                const s2Container = $(targetEl).next('.select2-container');
                const selection = s2Container.find('.select2-selection');
                selection.addClass('has-error is-invalid border-danger');
                selection.css({
                    'transition': 'all 0.3s ease-in-out',
                    'box-shadow': '0 0 0 4px rgba(239, 68, 68, 0.4)',
                    'border-color': '#ef4444'
                });
                setTimeout(() => {
                    selection.css('box-shadow', '');
                }, 3500);
            } else {
                targetEl.focus({ preventScroll: true });
                targetEl.style.transition = 'box-shadow 0.3s ease-in-out, border-color 0.3s ease-in-out';
                targetEl.style.boxShadow = '0 0 0 4px rgba(239, 68, 68, 0.4)';
                targetEl.style.borderColor = '#ef4444';
                setTimeout(() => {
                    targetEl.style.boxShadow = '';
                }, 3500);
            }
        }, 300);
    }
});

var registerAlpineComponents = function () {
    if (typeof Alpine === 'undefined') return;

    if (!window._alpineCameraRegistered) {
        window._alpineCameraRegistered = true;

        Alpine.data('cameraField', (wire, model) => ({
            model: model,
            init() {
                try {
                    const val = wire.get(this.model);
                    if (val && typeof val === 'string' && val.length > 10) {
                        this.updateUI(val);
                    }
                } catch (e) {
                    // Ignore if wire.get fails
                }
            },
            updateUI(dataUrl) {
                const preview = this.$root.querySelector('.camera-preview');
                const placeholder = this.$root.querySelector('.camera-placeholder');
                if (preview) {
                    preview.src = dataUrl;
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
            openCamera() {
                window.dispatchEvent(new CustomEvent('open-global-camera', {
                    detail: {
                        onCapture: (dataUrl) => {
                            try { wire.set(this.model, dataUrl); } catch (e) { }
                            this.updateUI(dataUrl);
                        }
                    }
                }));
            },
            viewFullscreen() {
                const preview = this.$root.querySelector('.camera-preview');
                if (preview && preview.src) {
                    window.dispatchEvent(new CustomEvent('open-image-viewer', { detail: { src: preview.src } }));
                }
            },
            resetPhoto() {
                try { wire.set(this.model, null); } catch (e) { }
                this.resetUI();
            }
        }));

        if (window.dinamisCameraField) {
            Alpine.data('dinamisCameraField', window.dinamisCameraField);
        } else {
            Alpine.data('dinamisCameraField', (model) => ({
                model: model,
                get isUpdate() {
                    try {
                        const ids = this.$wire.get('ids');
                        return ids !== null && ids !== '' && ids !== undefined;
                    } catch (e) { return false; }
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
                    try {
                        const val = this.$wire.get(this.model);
                        if (val instanceof Promise) val.then(v => processVal(v));
                        else processVal(val);
                    } catch (e) {}
                    this.$watch(() => {
                        try { return this.$wire.get(this.model); } catch (e) { return null; }
                    }, (value) => {
                        if (value instanceof Promise) value.then(v => processVal(v));
                        else processVal(value);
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
                    if (placeholder) placeholder.classList.add('d-none');
                },
                resetUI() {
                    const preview = this.$root.querySelector('.camera-preview');
                    const placeholder = this.$root.querySelector('.camera-placeholder');
                    if (preview) { preview.src = ''; preview.classList.add('d-none'); }
                    if (placeholder) placeholder.classList.remove('d-none');
                },
                updateModel(val) {
                    try { this.$wire.set(this.model, val, false); } catch (e) {}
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
            }));
        }

        Alpine.data('globalCamera', () => ({
            isOpen: false,
            stream: null,
            devices: [],
            index: 0,
            flipped: false,
            onCaptureCallback: null,

            async openCamera(detail) {
                // Mencegah double-modal jika ada 2 instance akibat Livewire
                if (document.querySelectorAll('.camera-modal').length > 1) {
                    if (this.$root !== document.querySelectorAll('.camera-modal')[0]) return;
                }
                this.onCaptureCallback = detail.onCapture;
                this.isOpen = true;
                try {
                    this.stopStream();
                    if (!navigator.mediaDevices?.getUserMedia) {
                        alert("Browser tidak support kamera");
                        this.isOpen = false;
                        return;
                    }
                    this.devices = (await navigator.mediaDevices.enumerateDevices()).filter(d => d.kind === "videoinput");
                    this.index = 0;
                    await this.startStream(this.devices[this.index]?.deviceId);
                } catch (err) {
                    console.error(err);
                    alert("Tidak bisa akses kamera");
                    this.closeCamera();
                }
            },

            async startStream(deviceId) {
                this.stopStream();
                const constraints = {
                    video: deviceId ? { deviceId: { exact: deviceId } } : { facingMode: "environment" }
                };
                try {
                    this.stream = await navigator.mediaDevices.getUserMedia(constraints);
                    this.$refs.video.srcObject = this.stream;
                } catch (err) {
                    console.error("Gagal start stream", err);
                    alert("Gagal start kamera: " + err.message);
                }
            },

            stopStream() {
                if (this.stream) {
                    this.stream.getTracks().forEach(t => t.stop());
                }
                if (this.$refs.video) {
                    this.$refs.video.srcObject = null;
                }
                this.stream = null;
            },

            closeCamera() {
                this.stopStream();
                this.isOpen = false;
            },

            async switchCamera() {
                if (!this.devices.length || this.devices.length <= 1) {
                    alert("Hanya 1 kamera tersedia");
                    return;
                }
                this.index = (this.index + 1) % this.devices.length;
                await this.startStream(this.devices[this.index].deviceId);
            },

            capturePhoto() {
                const video = this.$refs.video;
                const canvas = this.$refs.canvas;
                if (!video || !canvas) return;

                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                const ctx = canvas.getContext("2d");

                if (this.flipped) {
                    ctx.translate(canvas.width, 0);
                    ctx.scale(-1, 1);
                }
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

                const image = canvas.toDataURL("image/jpeg", 0.78);
                if (this.onCaptureCallback) {
                    this.onCaptureCallback(image);
                }
                this.closeCamera();
            }
        }));
    }
};

document.addEventListener('alpine:init', registerAlpineComponents);
// If Alpine is already loaded (e.g. injected dynamically by Livewire)
if (window.Alpine) {
    registerAlpineComponents();
}
console.log("dinamis-form-alpine.js is loaded!");
// Removed problematic global click listener that was hijacking cam-open and cam-view and dispatching empty detail, which overrode the valid onCapture callback.
window.addEventListener('open-global-camera', () => {
    console.log("Event open-global-camera received on window!");
});
// Inject Global Modals
var injectModals = function () {
    if (!document.getElementById('globalCameraModalContainer')) {
        const container = document.createElement('div');
        container.id = 'globalCameraModalContainer';
        container.innerHTML = `
<div id="cameraModal" class="camera-modal" style="display: none;" x-data="globalCamera" x-show="isOpen" @open-global-camera.window="openCamera($event.detail)">
    <div class="cam-top">
        <button class="cam-btn close-camera" @click="closeCamera">
            <em class="icon ni ni-cross"></em>
        </button>
    </div>
    <video x-ref="video" class="camera-stream" autoplay playsinline :style="flipped ? 'transform: scaleX(-1)' : ''"></video>
    <canvas x-ref="canvas" class="camera-canvas d-none"></canvas>
    <div class="cam-bottom">
        <button class="cam-btn switch-btn" title="Ganti Kamera" @click="switchCamera">
            <em class="icon ni ni-reload"></em>
        </button>
        <button class="cam-capture capture-btn" title="Ambil Foto" @click="capturePhoto">
            <em class="icon ni ni-camera-fill"></em>
        </button>
        <button class="cam-btn flip-btn" title="Flip Kamera" @click="flipped = !flipped">
            <em class="icon ni ni-repeat"></em>
        </button>
    </div>
</div>

<div id="imgViewer" class="img-viewer" style="display: none;" x-data="{ isOpen: false, src: '' }" x-show="isOpen" @open-image-viewer.window="isOpen = true; src = $event.detail.src">
    <div class="img-viewer-toolbar">
        <button class="img-viewer-close" @click="isOpen = false; src = ''">
            <em class="icon ni ni-cross"></em>
        </button>
    </div>
    <img class="img-viewer-img" :src="src" />
</div>
        `;
        document.body.appendChild(container);
    }
};

injectModals();
// Also inject on Livewire navigation just in case
document.addEventListener('livewire:navigated', injectModals);

