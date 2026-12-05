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

            const Toast = window.Swal ? Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3500,
                timerProgressBar: true
            }) : null;

            let currentVal = this.$wire.get(wireModelName);

            const applyCoordinates = (val) => {
                if (val && typeof val === 'string' && val.includes(',')) {
                    const parts = val.split(',');
                    const dLat = parseFloat(parts[0].trim());
                    const dLng = parseFloat(parts[1].trim());
                    if (!isNaN(dLat) && !isNaN(dLng)) {
                        this.map.setView([dLat, dLng], 20);
                        this.marker.setLatLng([dLat, dLng]);
                        this.$refs.latlngInput.classList.remove('is-invalid');
                        this.$refs.latlngInput.classList.add('border-primary');
                    } else {
                        this.$refs.latlngInput.classList.add('is-invalid');
                        if (Toast) Toast.fire({ icon: 'error', title: 'Format Koordinat Salah!' });
                    }
                }
            };

            if (this.map) this.map.remove();

            const googleSat = L.tileLayer('https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}', { minZoom: 20, maxNativeZoom: 22, maxZoom: 25 });
            const googleStreets = L.tileLayer('https://mt1.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', { minZoom: 20, maxNativeZoom: 22, maxZoom: 25 });
            const googleHybrid = L.tileLayer('https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', { minZoom: 20, maxNativeZoom: 22, maxZoom: 25 });

            this.map = L.map(this.$refs.mapCanvas, {
                zoomControl: false,
                layers: [googleHybrid],
                minZoom: 20,
                maxZoom: 25
            }).setView([lat, lng], 22);

            L.control.zoom({ position: 'bottomright' }).addTo(this.map);

            L.control.layers({
                "Satelit HD (Google)": googleSat,
                "Satelit + Jalan (Hybrid)": googleHybrid,
                "Peta Jalan (Google)": googleStreets
            }).addTo(this.map);

            if (typeof L.control.fullscreen !== 'undefined') {
                L.control.fullscreen({ position: 'topright' }).addTo(this.map);
            }

            L.control.scale({ imperial: false, position: 'bottomleft' }).addTo(this.map);

            if (typeof L.control.locate !== 'undefined') {
                const lc = L.control.locate({
                    position: 'bottomleft',
                    flyTo: false,
                    keepCurrentZoomLevel: true,
                    icon: 'icon ni ni-crosshair',
                    locateOptions: { maxZoom: 22, enableHighAccuracy: true },
                    strings: { title: "Lacak posisi saya!", popup: 'Akurasi {distance} {unit}' },
                    onLocationError: function (err, control) {
                        if (Toast) {
                            Toast.fire({
                                icon: 'warning',
                                title: 'Lokasi Gagal Dilacak',
                                text: 'Pastikan GPS Anda aktif dan berikan izin lokasi pada browser.'
                            });
                        } else {
                            alert('Gagal Melacak Lokasi. Pastikan GPS aktif dan izinkan akses lokasi di browser/perangkat Anda.');
                        }
                    }
                });
                lc.addTo(this.map);

                const checkAndStartLocate = (val) => {
                    if (!val || (typeof val === 'string' && val.trim() === '')) {
                        lc.start();
                    }
                };

                if (currentVal instanceof Promise) {
                    currentVal.then(checkAndStartLocate);
                } else {
                    checkAndStartLocate(currentVal);
                }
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

            if (typeof L.Control.Geocoder !== 'undefined') {
                L.Control.geocoder({
                    defaultMarkGeocode: false,
                    placeholder: 'Ketik alamat...',
                    position: 'topleft',
                    geocoder: L.Control.Geocoder.nominatim({
                        geocodingQueryParams: {
                            countrycodes: 'id',
                            viewbox: '101.3,-0.1,101.6,0.7',
                            bounded: 1
                        }
                    })
                }).on('markgeocode', (e) => {
                    const center = e.geocode.center;
                    this.map.fitBounds(e.geocode.bbox);
                    this.marker.setLatLng(center);
                    this.updateLivewire(center.lat, center.lng);
                    if (Toast) {
                        Toast.fire({
                            icon: 'success',
                            title: 'Tempat Ditemukan!',
                            text: e.geocode.name.split(',')[0]
                        });
                    }
                }).addTo(this.map);

                // Inject custom NIO icon
                setTimeout(() => {
                    const geocoderIcons = document.querySelectorAll('.leaflet-control-geocoder-icon');
                    geocoderIcons.forEach(btn => {
                        btn.innerHTML = '<em class="icon ni ni-search" style="font-size: 20px; color: #4f46e5;"></em>';
                    });
                }, 500);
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

            this.map.on('locationfound', (e) => {
                this.marker.setLatLng(e.latlng);
                this.updateLivewire(e.latlng.lat, e.latlng.lng);
                if (Toast) {
                    const radius = e.accuracy ? Math.round(e.accuracy) : 0;
                    Toast.fire({
                        icon: 'info',
                        title: 'Lokasi Otomatis Ditemukan',
                        text: radius ? `Akurasi hingga ${radius} meter.` : ''
                    });
                }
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
            console.log("Global Camera openCamera Triggered!");
            console.log("Setting isOpen to true...");
            // Mencegah double-modal jika ada 2 instance akibat Livewire
            if (document.querySelectorAll('.camera-modal').length > 1) {
                if (this.$root !== document.querySelectorAll('.camera-modal')[0]) return;
            }
            this.onCaptureCallback = detail.onCapture;
            this.isOpen = true;
            if (this.$root) this.$root.style.display = 'block';
            try {
                this.stopStream();
                if (!navigator.mediaDevices?.getUserMedia) {
                    alert("Browser tidak support kamera");
                    this.isOpen = false;
                    if (this.$root) this.$root.style.display = 'none';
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
            if (this.$root) this.$root.style.display = 'none';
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
                    try { wire.set(this.model, dataUrl); } catch (err) { }
                    this.updateUI(dataUrl);
                };
                reader.readAsDataURL(file);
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

        if (window.select2Field) {
            Alpine.data('select2Field', window.select2Field);
        } else {
            Alpine.data('select2Field', ({ model, label, tags }) => ({
                isInternalChange: false,
                init() {
                    let el = $(this.$refs.select);
                    let dropdownParent = el.closest('.modal');
                    let select2Options = {
                        width: '100%',
                        placeholder: el.data('placeholder') || 'Select ' + label,
                        allowClear: true,
                        tags: !!tags
                    };
                    if (dropdownParent.length) {
                        select2Options.dropdownParent = dropdownParent;
                    }

                    setTimeout(() => {
                        if (typeof $ !== 'undefined' && $.fn && $.fn.select2) {
                            el.select2(select2Options);
                        }
                    }, 50);

                    el.on('change', () => {
                        if (this.isInternalChange) return;
                        try { this.$wire.set(model, el.val()); } catch (e) {}
                    });

                    const syncValFromLivewire = (newVal) => {
                        if (newVal === undefined || newVal === null) newVal = '';
                        let currentVal = el.val();
                        let targetVal = String(newVal);
                        if (currentVal !== targetVal) {
                            this.isInternalChange = true;
                            if (targetVal && el.find('option[value=\'' + CSS.escape(targetVal) + '\']').length === 0) {
                                el.append(new Option(targetVal, targetVal, true, true));
                            }
                            el.val(targetVal).trigger('change.select2');
                            setTimeout(() => { this.isInternalChange = false; }, 60);
                        }
                    };

                    const handleReinit = () => {
                        setTimeout(() => {
                            if (typeof $ !== 'undefined' && $.fn && $.fn.select2 && !el.hasClass('select2-hidden-accessible')) {
                                el.select2(select2Options);
                            }
                            try { syncValFromLivewire(this.$wire.get(model)); } catch (e) {}
                        }, 100);
                    };

                    window.addEventListener('scroll-to-validation-error', () => {
                        if (el.hasClass('select2-hidden-accessible')) { el.select2('close'); }
                    });
                    window.addEventListener('reinitselect2', handleReinit);
                    window.addEventListener('reinitSelect2', handleReinit);
                    window.addEventListener('select2:sync-values', () => {
                        try { syncValFromLivewire(this.$wire.get(model)); } catch (e) {}
                    });

                    window.addEventListener('refreshDynamicSelectbox2', (e) => {
                        let detail = Array.isArray(e.detail) ? e.detail[0] : e.detail;
                        if (detail && detail.model === model) {
                            const { options, selectedValue } = detail;
                            if (el.hasClass('select2-hidden-accessible')) {
                                el.select2('destroy');
                            }
                            el.empty();
                            el.append(new Option(el.data('placeholder') || 'Select ' + label, '', false, false));
                            if (options && typeof options === 'object') {
                                let optList = Array.isArray(options) ? options : Object.values(options);
                                optList.forEach(opt => {
                                    let val = (opt && typeof opt === 'object') ? (opt.value !== undefined ? opt.value : (opt.id !== undefined ? opt.id : opt)) : opt;
                                    let txt = (opt && typeof opt === 'object') ? (opt.label !== undefined ? opt.label : (opt.name !== undefined ? opt.name : val)) : opt;
                                    el.append(new Option(txt, val));
                                });
                            }
                            el.select2(select2Options);
                            this.isInternalChange = true;
                            if (selectedValue !== undefined && selectedValue !== null && selectedValue !== '') {
                                let targetVal = String(selectedValue);
                                if (el.find('option[value=\'' + CSS.escape(targetVal) + '\']').length === 0) {
                                    el.append(new Option(targetVal, targetVal, true, true));
                                }
                                el.val(targetVal).trigger('change.select2');
                            } else {
                                el.val('').trigger('change.select2');
                            }
                            setTimeout(() => { this.isInternalChange = false; }, 60);
                        }
                    });
                }
            }));
        }

        if (window.publicSelect2Field) {
            Alpine.data('publicSelect2Field', window.publicSelect2Field);
        } else {
            Alpine.data('publicSelect2Field', ({ model, placeholder, disabled, isLive }) => ({
                loaded: typeof jQuery !== 'undefined' && typeof jQuery.fn !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined',
                isInternalChange: false,
                _cleanup: null,
                init() {
                    const checkAndInit = () => {
                        if (typeof jQuery !== 'undefined' && typeof jQuery.fn !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined') {
                            this.loaded = true;
                            this.$nextTick(() => { this.initSelect2(); });
                            return true;
                        }
                        return false;
                    };
                    if (!checkAndInit()) {
                        const interval = setInterval(() => {
                            if (checkAndInit()) clearInterval(interval);
                        }, 50);
                        setTimeout(() => clearInterval(interval), 4000);
                    }
                },
                initSelect2() {
                    const $ = window.jQuery || window.$;
                    if (!this.$refs.select || !$) return;
                    let el = $(this.$refs.select);
                    let options = {
                        width: '100%',
                        placeholder: placeholder || 'Pilih Opsi',
                        dropdownParent: $(this.$refs.ignoreWrapper),
                        disabled: !!disabled
                    };
                    setTimeout(() => {
                        if (typeof el.select2 === 'function') {
                            el.select2(options);
                            let initialVal = this.$wire.get(model);
                            if (initialVal) {
                                this.isInternalChange = true;
                                el.val(initialVal).trigger('change.select2');
                                setTimeout(() => { this.isInternalChange = false; }, 60);
                            }
                        }
                    }, 60);
                    el.on('select2:open', () => {
                        $(this.$refs.wrapper).addClass('is-open');
                        $(this.$refs.ignoreWrapper).addClass('is-open');
                        $(this.$el).closest('[class*=col-]').addClass('has-open-select2');
                        $(this.$el).closest('.bk-card').addClass('has-open-select2');
                        $(this.$el).closest('.bk-section-box').addClass('has-open-select2');
                    });
                    el.on('select2:close', () => {
                        $(this.$refs.wrapper).removeClass('is-open');
                        $(this.$refs.ignoreWrapper).removeClass('is-open');
                        $(this.$el).closest('[class*=col-]').removeClass('has-open-select2');
                        $(this.$el).closest('.bk-card').removeClass('has-open-select2');
                        $(this.$el).closest('.bk-section-box').removeClass('has-open-select2');
                    });
                    el.on('change', () => {
                        if (this.isInternalChange) return;
                        let currentVal = el.val();
                        let wireVal = this.$wire.get(model);
                        if (wireVal !== currentVal) {
                            this.$wire.set(model, currentVal, !!isLive);
                        }
                    });
                    const syncValFromLivewire = (newVal) => {
                        if (newVal === undefined || newVal === null) newVal = '';
                        let currentVal = el.val();
                        if (currentVal !== String(newVal)) {
                            this.isInternalChange = true;
                            if (newVal && el.find("option[value='" + CSS.escape(newVal) + "']").length === 0) {
                                el.append(new Option(newVal, newVal, true, true));
                            }
                            el.val(newVal).trigger('change.select2');
                            setTimeout(() => { this.isInternalChange = false; }, 60);
                        }
                    };
                    window.addEventListener('select2:sync-values', () => syncValFromLivewire(this.$wire.get(model)));
                    window.addEventListener('reinitSelect2', () => syncValFromLivewire(this.$wire.get(model)));
                    window.addEventListener('scroll-to-validation-error', () => { if (el.hasClass('select2-hidden-accessible')) el.select2('close'); });
                    window.addEventListener('trigger-validation-toast', () => { if (el.hasClass('select2-hidden-accessible')) el.select2('close'); });
                    window.addEventListener('refreshDynamicSelectbox2', (e) => {
                        let detail = Array.isArray(e.detail) ? e.detail[0] : e.detail;
                        if (detail && detail.model === model) {
                            if (el.hasClass('select2-hidden-accessible')) el.select2('destroy');
                            el.empty();
                            el.append(new Option(placeholder || 'Pilih Opsi', ''));
                            if (detail.options) {
                                let optList = Array.isArray(detail.options) ? detail.options : Object.values(detail.options);
                                optList.forEach(opt => {
                                    let val = (opt && typeof opt === 'object') ? (opt.value !== undefined ? opt.value : (opt.id !== undefined ? opt.id : opt)) : opt;
                                    let txt = (opt && typeof opt === 'object') ? (opt.label !== undefined ? opt.label : (opt.name !== undefined ? opt.name : opt)) : opt;
                                    el.append(new Option(txt, val));
                                });
                            }
                            let targetVal = detail.selectedValue !== undefined ? detail.selectedValue : (this.$wire.get(model) || '');
                            if (targetVal && el.find("option[value='" + CSS.escape(targetVal) + "']").length === 0) {
                                el.append(new Option(targetVal, targetVal, true, true));
                            }
                            el.val(targetVal);
                            if (detail.disabled !== undefined) {
                                el.prop('disabled', detail.disabled);
                                options.disabled = detail.disabled;
                            } else if (detail.options && (detail.options.length > 0 || (typeof detail.options === 'object' && Object.keys(detail.options).length > 0))) {
                                el.prop('disabled', false);
                                options.disabled = false;
                            }
                            el.select2(options);
                        }
                    });
                    this._cleanup = () => {
                        if (el && el.hasClass('select2-hidden-accessible')) el.select2('destroy');
                    };
                },
                destroy() {
                    if (typeof this._cleanup === 'function') this._cleanup();
                }
            }));
        }

        if (window.dinamisDateField) {
            Alpine.data('dinamisDateField', window.dinamisDateField);
        } else {
            Alpine.data('dinamisDateField', (model) => ({
                formatDate(val) {
                    if (!val) return '';
                    val = String(val).trim();
                    if (/^\d{4}-\d{2}-\d{2}$/.test(val)) return val;
                    let match = val.match(/^(\d{2})[\/\-](\d{2})[\/\-](\d{4})/);
                    if (match) return `${match[3]}-${match[2]}-${match[1]}`;
                    let d = new Date(val);
                    if (!isNaN(d.getTime())) {
                        let m = (d.getMonth() + 1).toString().padStart(2, '0');
                        let day = d.getDate().toString().padStart(2, '0');
                        return `${d.getFullYear()}-${m}-${day}`;
                    }
                    return val;
                },
                init() {
                    let original = this.$wire.get(model);
                    if (original) {
                        let formatted = this.formatDate(original);
                        if (formatted && formatted !== original) {
                            this.$wire.set(model, formatted, false);
                        }
                    }
                    this.$watch(() => this.$wire.get(model), (value) => {
                        if (value) {
                            let formatted = this.formatDate(value);
                            if (formatted !== value) {
                                this.$wire.set(model, formatted, false);
                            }
                        }
                    });
                }
            }));
        }

        if (window.dinamisErrorToast) {
            Alpine.data('dinamisErrorToast', window.dinamisErrorToast);
        } else {
            Alpine.data('dinamisErrorToast', () => ({
                showToast() {
                    const $ = window.jQuery || window.$;
                    if ($ && $.fn && $.fn.select2) {
                        $('.select2-hidden-accessible').select2('close');
                    }
                    const el = this.$refs.toastMsg;
                    const msgContent = el ? el.innerHTML.trim() : '';
                    if (!msgContent) return;
                    this.$dispatch('toastMagic', {
                        status: 'error',
                        title: 'Validasi Gagal',
                        message: msgContent,
                        options: { html: true, timeOut: 5000, closeButton: true }
                    });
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
                console.log("Global Camera openCamera Triggered!");
                console.log("Setting isOpen to true...");
                // Mencegah double-modal jika ada 2 instance akibat Livewire
                if (document.querySelectorAll('.camera-modal').length > 1) {
                    if (this.$root !== document.querySelectorAll('.camera-modal')[0]) return;
                }
                this.onCaptureCallback = detail.onCapture;
                this.isOpen = true;
                if (this.$root) this.$root.style.display = 'block';
                try {
                    this.stopStream();
                    if (!navigator.mediaDevices?.getUserMedia) {
                        alert("Browser tidak support kamera");
                        this.isOpen = false;
                        if (this.$root) this.$root.style.display = 'none';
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
                if (this.$root) this.$root.style.display = 'none';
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

<div id="imgViewer" class="img-viewer" style="display: none;" x-data="{ isOpen: false, src: '' }" x-show="isOpen" @open-image-viewer.window="isOpen = true; src = $event.detail.src; $el.style.display = 'block';" >
    <div class="img-viewer-toolbar">
        <button class="img-viewer-close" @click="isOpen = false; src = ''; $root.style.display = 'none';" >
            <em class="icon ni ni-cross"></em>
        </button>
    </div>
    <img class="img-viewer-img" :src="src" />
</div>
        `;
        document.body.appendChild(container);
        if (window.Alpine) {
            window.Alpine.initTree(container);
        }
    }
};

injectModals();
// Also inject on Livewire navigation just in case
document.addEventListener('livewire:navigated', injectModals);

