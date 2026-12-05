@props([
    'fieldName' => 'koordinat',
    'fieldAddress' => '',
    'model' => null,
    'isDisable' => false,
    'height' => '280px',
])

@script
    <script @nonce>
        Alpine.data('mapPickerComponent', (config) => {
            return {
                fieldName: config.fieldName || 'koordinat',
                fieldAddress: config.fieldAddress || '',
                model: config.model || '',
                isDisable: !!config.isDisable,
                map: null,
                marker: null,
                showLocationNotice: false,
                locationMessage: '',
                noticeClass: 'bg-success',
                noticeTimeout: null,
                lc: null,
                hasAutoGeocoded: false,

                showNotice(msg, type, timeout) {
                    type = type || 'success';
                    timeout = timeout || 2500;
                    this.locationMessage = msg;
                    this.noticeClass = type === 'error' ? 'bg-danger' : (type === 'warning' ? 'bg-warning' :
                        'bg-success');
                    this.showLocationNotice = true;
                    if (this.noticeTimeout) clearTimeout(this.noticeTimeout);
                    this.noticeTimeout = setTimeout(() => {
                        this.showLocationNotice = false;
                    }, timeout);
                },

                init() {
                    const loadDependency = (id, src, type = 'script') => {
                        return new Promise((resolve) => {
                            if (type === 'style') {
                                if (!document.getElementById(id)) {
                                    const link = document.createElement('link');
                                    link.id = id;
                                    link.rel = 'stylesheet';
                                    link.href = src;
                                    document.head.appendChild(link);
                                }
                                return resolve();
                            }

                            // Script dependencies check
                            if (id === 'leaflet-js' && typeof L !== 'undefined') {
                                return resolve();
                            }
                            if (id === 'leaflet-locate-js' && typeof L !== 'undefined' && L.Control && L
                                .Control.Locate) {
                                return resolve();
                            }
                            if (id === 'leaflet-geocoder-js' && typeof L !== 'undefined' && L.Control &&
                                L.Control.Geocoder) {
                                return resolve();
                            }
                            if (id === 'leaflet-fullscreen-js' && typeof L !== 'undefined' && L
                                .Control && L.Control.FullScreen) {
                                return resolve();
                            }

                            const existing = document.getElementById(id);
                            if (existing) {
                                if (existing.getAttribute('data-loaded') === 'true') {
                                    return resolve();
                                }
                                existing.addEventListener('load', () => resolve(), {
                                    once: true
                                });
                                existing.addEventListener('error', () => resolve(), {
                                    once: true
                                });
                                setTimeout(resolve, 800);
                                return;
                            }

                            const script = document.createElement('script');
                            script.id = id;
                            script.src = src;
                            script.async = true;
                            script.onload = () => {
                                script.setAttribute('data-loaded', 'true');
                                resolve();
                            };
                            script.onerror = () => {
                                console.warn('[MapPicker] Dependency failed to load:', src);
                                resolve();
                            };
                            document.head.appendChild(script);
                            setTimeout(resolve, 4000);
                        });
                    };

                    const loadAll = async () => {
                        // 1. Stylesheets
                        loadDependency('leaflet-css', 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css',
                            'style');
                        loadDependency('leaflet-locate-css',
                            'https://cdn.jsdelivr.net/npm/leaflet.locatecontrol/dist/L.Control.Locate.min.css',
                            'style');
                        loadDependency('leaflet-geocoder-css',
                            'https://cdn.jsdelivr.net/npm/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.css',
                            'style');
                        loadDependency('leaflet-fullscreen-css',
                            'https://cdnjs.cloudflare.com/ajax/libs/leaflet.fullscreen/4.0.0/Control.FullScreen.min.css',
                            'style');

                        // 2. Leaflet Core
                        if (typeof L === 'undefined') {
                            await loadDependency('leaflet-js',
                                'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js');
                        }

                        // 3. Plugins
                        await Promise.all([
                            loadDependency('leaflet-locate-js',
                                'https://cdn.jsdelivr.net/npm/leaflet.locatecontrol/dist/L.Control.Locate.min.js'
                            ),
                            loadDependency('leaflet-geocoder-js',
                                'https://cdn.jsdelivr.net/npm/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.js'
                            ),
                            loadDependency('leaflet-fullscreen-js',
                                'https://cdnjs.cloudflare.com/ajax/libs/leaflet.fullscreen/4.0.0/Control.FullScreen.min.js'
                            )
                        ]);

                        this.setupMap();
                    };

                    setTimeout(loadAll, 60);
                },

                setupMap() {
                    const mapEl = this.$refs.mapCanvas || document.getElementById('map_' + this.fieldName);
                    if (!mapEl || typeof L === 'undefined') {
                        setTimeout(() => this.setupMap(), 150);
                        return;
                    }

                    let lat = 0.5136699;
                    let lng = 101.4055546;

                    let currentVal = null;
                    try {
                        if (this.$wire && this.model) {
                            currentVal = this.$wire.get(this.model);
                        }
                    } catch (e) {}
                    if (!currentVal && this.$refs.latlngInput) {
                        currentVal = this.$refs.latlngInput.value;
                    }

                    const applyCoordinates = (val) => {
                        if (val && typeof val === 'string' && val.includes(',')) {
                            const parts = val.split(',');
                            const dLat = parseFloat(parts[0].trim());
                            const dLng = parseFloat(parts[1].trim());
                            if (!isNaN(dLat) && !isNaN(dLng)) {
                                if (this.map) this.map.setView([dLat, dLng], 20);
                                if (this.marker) this.marker.setLatLng([dLat, dLng]);
                                if (this.$refs.latlngInput) {
                                    this.$refs.latlngInput.classList.remove('is-invalid');
                                    this.$refs.latlngInput.classList.add('border-primary');
                                }
                            } else {
                                if (this.$refs.latlngInput) this.$refs.latlngInput.classList.add('is-invalid');
                                this.showNotice('Format Koordinat Salah!', 'error');
                            }
                        }
                    };

                    if (this.map) {
                        try {
                            this.map.remove();
                        } catch (e) {}
                        this.map = null;
                    }
                    if (mapEl._leaflet_id) {
                        try {
                            delete mapEl._leaflet_id;
                        } catch (e) {}
                    }

                    const googleSat = L.tileLayer('https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}', {
                        minZoom: 14,
                        maxNativeZoom: 22,
                        maxZoom: 25,
                        attribution: '© Google Maps'
                    });
                    const googleHybrid = L.tileLayer('https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
                        minZoom: 14,
                        maxNativeZoom: 22,
                        maxZoom: 25,
                        attribution: '© Google Maps'
                    });
                    const googleStreets = L.tileLayer('https://mt1.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
                        minZoom: 14,
                        maxNativeZoom: 22,
                        maxZoom: 25,
                        attribution: '© Google Maps'
                    });
                    const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        minZoom: 14,
                        maxNativeZoom: 19,
                        maxZoom: 25,
                        attribution: '© OSM'
                    });

                    this.map = L.map(mapEl, {
                        zoomControl: false,
                        layers: [googleHybrid],
                        minZoom: 14,
                        maxZoom: 25
                    }).setView([lat, lng], 20);

                    L.control.zoom({
                        position: 'bottomright'
                    }).addTo(this.map);

                    L.control.layers({
                        'Satelit HD (Google)': googleSat,
                        'Satelit + Jalan (Hybrid)': googleHybrid,
                        'Peta Jalan (Google)': googleStreets,
                        'OpenStreetMap': osm
                    }).addTo(this.map);

                    if (typeof L.control.fullscreen !== 'undefined') {
                        L.control.fullscreen({
                            position: 'topright'
                        }).addTo(this.map);
                    }

                    L.control.scale({
                        imperial: false,
                        position: 'bottomleft'
                    }).addTo(this.map);

                    if (!this.isDisable && typeof L.control.locate !== 'undefined') {
                        const lc = L.control.locate({
                            position: 'bottomleft',
                            flyTo: false,
                            keepCurrentZoomLevel: true,
                            icon: 'fas fa-crosshairs',
                            locateOptions: {
                                maxZoom: 20,
                                enableHighAccuracy: true,
                                timeout: 5000,
                                maximumAge: 10000
                            },
                            strings: {
                                title: 'Lacak posisi saya!',
                                popup: 'Akurasi {distance} {unit}'
                            },
                            onLocationError: (err, control) => {
                                this.showNotice('GPS tidak aktif / Ditolak', 'error');
                            }
                        });
                        this.lc = lc;
                        lc.addTo(this.map);

                        // Auto locate hanya jika koordinat masih kosong
                        setTimeout(() => {
                            if (typeof lc !== 'undefined') {
                                let initialVal = null;
                                try {
                                    if (this.$wire && this.model) initialVal = this.$wire.get(this.model);
                                } catch (e) {}
                                if (!initialVal && this.$refs.latlngInput) initialVal = this.$refs
                                    .latlngInput.value;

                                if (!initialVal || initialVal.trim() === '') {
                                    lc.start();
                                }
                            }
                        }, 800);
                    } else if (this.isDisable) {
                        const CenterControl = L.Control.extend({
                            options: {
                                position: 'bottomleft'
                            },
                            onAdd: (map) => {
                                const container = L.DomUtil.create('div',
                                    'leaflet-bar leaflet-control');
                                const btn = L.DomUtil.create('a', '', container);
                                const icon = L.DomUtil.create('i', 'fas fa-crosshairs', btn);
                                icon.style.lineHeight = '30px';
                                btn.href = '#';
                                btn.title = 'Pusatkan ke Koordinat';

                                btn.onclick = (e) => {
                                    e.preventDefault();
                                    e.stopPropagation();
                                    if (this.marker) {
                                        map.setView(this.marker.getLatLng(), 20);
                                        this.showNotice('Peta dipusatkan ke koordinat', 'success');
                                    }
                                };
                                return container;
                            }
                        });
                        new CenterControl().addTo(this.map);
                    }

                    const pulseIcon = L.icon({
                        iconUrl: '/images/marker_in_polygon.png',
                        iconSize: [25, 38],
                        iconAnchor: [12, 38]
                    });

                    this.marker = L.marker([lat, lng], {
                        draggable: !this.isDisable,
                        autoPan: true,
                        icon: pulseIcon
                    }).addTo(this.map);

                    if (!this.isDisable && typeof L.Control.Geocoder !== 'undefined') {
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
                            this.showNotice('Ditemukan: ' + e.geocode.name.split(',')[0], 'success');
                        }).addTo(this.map);

                        setTimeout(() => {
                            const geocoderIcons = document.querySelectorAll('#map_' + this.fieldName +
                                ' .leaflet-control-geocoder-icon');
                            geocoderIcons.forEach(btn => {
                                btn.innerHTML = '';
                                const iconElem = document.createElement('i');
                                iconElem.className = 'fas fa-search';
                                iconElem.style.fontSize = '18px';
                                iconElem.style.color = '#4f46e5';
                                btn.appendChild(iconElem);
                            });
                        }, 500);
                    }

                    if (typeof currentVal === 'string') {
                        applyCoordinates(currentVal);
                    } else if (currentVal instanceof Promise) {
                        currentVal.then(applyCoordinates);
                    } else if (this.$refs.latlngInput && this.$refs.latlngInput.value) {
                        applyCoordinates(this.$refs.latlngInput.value);
                    }

                    // Event: Marker digeser manual
                    this.marker.on('dragend', (e) => {
                        if (this.isDisable) return;
                        if (this.lc) this.lc.stop();
                        this.showLocationNotice = false;
                        if (this.noticeTimeout) clearTimeout(this.noticeTimeout);
                        const position = e.target.getLatLng();
                        this.updateLivewire(position.lat, position.lng);
                    });

                    // Event: Klik pada peta
                    this.map.on('click', (e) => {
                        if (this.isDisable) return;
                        if (this.lc) this.lc.stop();
                        this.showLocationNotice = false;
                        if (this.noticeTimeout) clearTimeout(this.noticeTimeout);
                        this.marker.setLatLng(e.latlng);
                        this.updateLivewire(e.latlng.lat, e.latlng.lng);
                    });

                    // Event: Lokasi GPS ditemukan
                    this.map.on('locationfound', (e) => {
                        this.map.setView(e.latlng, 20); // Pindahkan view peta secara eksplisit
                        this.marker.setLatLng(e.latlng);
                        this.updateLivewire(e.latlng.lat, e.latlng.lng);

                        const radius = e.accuracy ? Math.round(e.accuracy) : 0;
                        this.showNotice(radius ? 'Akurasi ' + radius + 'm' : 'Lokasi Ditemukan', 'success',
                            2500);

                        // Hentikan pelacakan seketika agar aktif hanya sekali saja
                        if (this.lc) {
                            this.lc.stop();
                        }
                    });

                    // Event: Pelacakan posisi dimulai
                    this.map.on('locatestart', () => {
                        // Batasi pelacakan hanya 5 detik lalu otomatis mati
                        setTimeout(() => {
                            if (this.lc) {
                                this.lc.stop();
                            }
                        }, 5000);
                    });

                    // Event: Pelacakan posisi dimatikan
                    this.map.on('locatedeactivate', () => {
                        this.showLocationNotice = false;
                        if (this.noticeTimeout) clearTimeout(this.noticeTimeout);
                    });

                    if (this.$refs.latlngInput) {
                        this.$refs.latlngInput.addEventListener('change', (e) => {
                            applyCoordinates(e.target.value);
                        });
                    }

                    setTimeout(() => {
                        if (this.map) this.map.invalidateSize();
                    }, 300);
                    setTimeout(() => {
                        if (this.map) this.map.invalidateSize();
                    }, 800);
                    if (window.ResizeObserver) {
                        const ro = new ResizeObserver(() => {
                            if (this.map) this.map.invalidateSize();
                        });
                        ro.observe(mapEl);
                    }
                },

                updateLivewire(lat, lng) {
                    const coordString = lat.toFixed(7) + ',' + lng.toFixed(7);
                    if (this.$refs.latlngInput) {
                        this.$refs.latlngInput.value = coordString;
                    }

                    try {
                        if (this.$wire && this.model) {
                            this.$wire.set(this.model, coordString);
                        } else if (typeof $wire !== 'undefined' && this.model) {
                            $wire.set(this.model, coordString);
                        }
                    } catch (e) {
                        if (this.$refs.latlngInput) {
                            this.$refs.latlngInput.dispatchEvent(new Event('input', {
                                bubbles: true
                            }));
                        }
                    }

                    // Trigger reverse geocoding
                    this.triggerReverseGeocode(lat, lng);
                },

                triggerReverseGeocode(lat, lng) {
                    // ATURAN:
                    // 1. Dilakukan HANYA SEKALI saja.
                    // 2. Berlaku KETIKA inputan alamat belum terisi (kosong).
                    // 3. Jika sudah terisi atau user ingin mengubahnya, jangan timpa!
                    if (this.hasAutoGeocoded) {
                        return;
                    }

                    let addressField = this.fieldAddress;
                    if (!addressField) {
                        this.hasAutoGeocoded = true;
                        return;
                    }

                    let modelName = this.model || '';
                    let actualAddressModel = addressField;
                    if (modelName && modelName.includes('.')) {
                        const parts = modelName.split('.');
                        parts[parts.length - 1] = addressField;
                        actualAddressModel = parts.join('.');
                    }

                    // 1. Cek apakah field alamat di Livewire sudah terisi
                    let isAddressFilled = false;
                    try {
                        if (this.$wire) {
                            const currentVal = this.$wire.get(actualAddressModel);
                            if (currentVal && typeof currentVal === 'string' && currentVal.trim() !== '') {
                                isAddressFilled = true;
                            }
                        }
                    } catch (e) {}

                    // 2. Cek apakah elemen input / textarea di DOM sudah ada isinya
                    const addrInputId = 'txt_' + actualAddressModel.replace(/[\.\[\]]/g, '_');
                    let addrInput = document.getElementById(addrInputId);
                    if (!addrInput) {
                        addrInput = document.querySelector('textarea[name="' + addressField + '"], input[name="' +
                            addressField + '"]');
                    }
                    if (!addrInput) {
                        addrInput = document.querySelector('[wire\\:model*="' + addressField + '"]');
                    }
                    if (!addrInput && this.$refs.mapCanvas) {
                        const container = this.$refs.mapCanvas.closest(
                            '.bk-section-box, .repeater-box, .modal-body, form, .container') || document;
                        addrInput = container.querySelector('.address-input') ||
                            container.querySelector('textarea[name*="alamat"], input[name*="alamat"]');
                    }

                    if (addrInput && addrInput.value && addrInput.value.trim() !== '') {
                        isAddressFilled = true;
                    }

                    if (isAddressFilled) {
                        // User sudah mengisi alamat manual atau data tersimpan, jangan timpa!
                        this.hasAutoGeocoded = true;
                        return;
                    }

                    // Tandai langsung agar request tidak dipanggil berulang kali
                    this.hasAutoGeocoded = true;

                    const handleResult = (address, data) => {
                        if (!address) return;

                        // Bersihkan akhiran ", Indonesia" agar lebih ringkas
                        address = address.replace(/, Indonesia$/i, '').trim();

                        // Pastikan user tidak sempat mengetik saat request geocode sedang berjalan
                        if (addrInput && addrInput.value && addrInput.value.trim() !== '') {
                            return;
                        }
                        if (this.$wire) {
                            try {
                                const currentVal = this.$wire.get(actualAddressModel);
                                if (currentVal && typeof currentVal === 'string' && currentVal.trim() !== '') {
                                    return;
                                }
                            } catch (e) {}
                        }

                        // 1. Isi elemen DOM
                        if (addrInput) {
                            addrInput.value = address;
                            addrInput.dispatchEvent(new Event('input', {
                                bubbles: true
                            }));
                            addrInput.dispatchEvent(new Event('change', {
                                bubbles: true
                            }));
                        }

                        // 2. Isi Livewire
                        try {
                            if (this.$wire) {
                                this.$wire.set(actualAddressModel, address);
                            }
                        } catch (e) {
                            console.warn('[MapPicker] Livewire set failed:', e);
                        }

                        // 3. Sinkronisasi Kelurahan & Kecamatan jika ada dan masih kosong
                        if (data && data.address) {
                            const kelurahan = data.address.suburb || data.address.village || data.address
                                .neighbourhood || '';
                            const kecamatan = data.address.city_district || data.address.district || data
                                .address.subdistrict || '';

                            if (kelurahan) {
                                const kelModel = modelName.includes('.') ?
                                    modelName.split('.').slice(0, -1).concat('alamat_kelurahan').join('.') :
                                    'alamat_kelurahan';
                                const kelId = 'txt_' + kelModel.replace(/[\.\[\]]/g, '_');
                                const kelEl = document.getElementById(kelId) ||
                                    document.querySelector('input[name="alamat_kelurahan"]') ||
                                    document.querySelector('[wire\\:model*="alamat_kelurahan"]');
                                if (kelEl && (!kelEl.value || kelEl.value.trim() === '')) {
                                    kelEl.value = kelurahan;
                                    kelEl.dispatchEvent(new Event('input', {
                                        bubbles: true
                                    }));
                                    kelEl.dispatchEvent(new Event('change', {
                                        bubbles: true
                                    }));
                                    if (this.$wire) {
                                        try {
                                            this.$wire.set(kelModel, kelurahan);
                                        } catch (e) {}
                                    }
                                }
                            }

                            if (kecamatan) {
                                const kecModel = modelName.includes('.') ?
                                    modelName.split('.').slice(0, -1).concat('alamat_kecamatan').join('.') :
                                    'alamat_kecamatan';
                                const kecId = 'txt_' + kecModel.replace(/[\.\[\]]/g, '_');
                                const kecEl = document.getElementById(kecId) ||
                                    document.querySelector('input[name="alamat_kecamatan"]') ||
                                    document.querySelector('[wire\\:model*="alamat_kecamatan"]');
                                if (kecEl && (!kecEl.value || kecEl.value.trim() === '')) {
                                    kecEl.value = kecamatan;
                                    kecEl.dispatchEvent(new Event('input', {
                                        bubbles: true
                                    }));
                                    kecEl.dispatchEvent(new Event('change', {
                                        bubbles: true
                                    }));
                                    if (this.$wire) {
                                        try {
                                            this.$wire.set(kecModel, kecamatan);
                                        } catch (e) {}
                                    }
                                }
                            }
                        }
                    };

                    const apiUrl = '/api/geocode/reverse?lat=' + lat + '&lon=' + lng;
                    fetch(apiUrl)
                        .then(res => {
                            if (!res.ok) throw new Error('Status: ' + res.status);
                            return res.json();
                        })
                        .then(data => {
                            if (data && data.display_name) {
                                handleResult(data.display_name, data);
                            } else {
                                throw new Error('Empty display_name');
                            }
                        })
                        .catch(err => {
                            fetch('https://nominatim.openstreetmap.org/reverse?format=json&lat=' + lat +
                                    '&lon=' + lng)
                                .then(r => r.json())
                                .then(osmData => {
                                    if (osmData && osmData.display_name) {
                                        handleResult(osmData.display_name, osmData);
                                    }
                                })
                                .catch(e => console.error('[MapPicker] Reverse geocode failed completely:', e));
                        });
                }
            };
        });
    </script>
@endscript

<div class="map-box" wire:ignore data-field="{{ $fieldName }}" data-field-address="{{ $fieldAddress }}"
    x-data="mapPickerComponent({
        fieldName: '{{ $fieldName }}',
        fieldAddress: '{{ $fieldAddress }}',
        model: '{{ $model }}',
        isDisable: {{ $isDisable ? 'true' : 'false' }}
    })">

    <div class="position-relative">
        <div x-show="showLocationNotice" x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 transform translate-y-[-10px]"
            x-transition:enter-end="opacity-100 transform translate-y-0"
            x-transition:leave="transition ease-in duration-300"
            x-transition:leave-start="opacity-100 transform translate-y-0"
            x-transition:leave-end="opacity-0 transform translate-y-[-10px]"
            class="position-absolute shadow-sm d-flex align-items-center" :class="noticeClass"
            style="display: none; top: 12px; left: 50%; transform: translateX(-50%); z-index: 1000; padding: 3px 10px; border-radius: 20px; font-size: 11px; color: #fff; font-weight: 500; white-space: nowrap; pointer-events: none; max-width: 80%; overflow: hidden; text-overflow: ellipsis;">
            <i class="fas fa-map-marker-alt me-1" style="font-size: 10px;"></i>
            <span x-text="locationMessage" style="font-size: 10.5px;"></span>
        </div>

        <div x-ref="mapCanvas" id="map_{{ $fieldName }}" class="map-canvas shadow-sm"
            style="border-radius: 12px; border: 1px solid #e2e8f0; height: {{ $height }}; z-index: 1; overflow: hidden; background: #f8fafc;">
        </div>
    </div>
    

    <!-- Bottom Actions & Input -->
    <div class="mt-3 p-3 rounded-3" style="background: rgba(241, 245, 249, 0.5); border: 1px solid #e2e8f0;">
        <label class="form-label text-muted small fw-bold mb-1" style="letter-spacing: 0.5px;">
            <i class="fas fa-map-marker-alt me-1 text-primary"></i> Titik Koordinat
        </label>
        <div class="input-group input-group-lg shadow-sm" style="border-radius: 12px; overflow: hidden;">
            <span class="input-group-text bg-white border-end-0 text-primary">
                <i class="fas fa-crosshairs"></i>
            </span>
            <input x-ref="latlngInput" type="text" class="form-control border-start-0 ps-0 bg-white"
                wire:model.debounce.500ms="{{ $model }}" placeholder="Latitude, Longitude"
                @disabled($isDisable) style="font-family: monospace; font-size: 15px;">
        </div>
        @if (!$isDisable)
            <div class="mt-3 p-3 rounded shadow-sm"
                style="background-color: #fffbeb; border: 1px solid #fde68a; border-left: 4px solid #f59e0b;">
                <div class="d-flex align-items-start">
                    <i class="fas fa-info-circle fs-5 me-2" style="color: #f59e0b; margin-top: 1px;"></i>
                    <div style="font-size: 13px; color: #92400e; line-height: 1.6;">
                        <strong>Petunjuk Pengisian Titik Koordinat:</strong>
                        <ul class="ps-3 mb-0 mt-1" style="list-style-type: disc;">
                            <li class="mb-1">Gunakan fitur <strong>Lacak Posisi</strong> (ikon target di kiri bawah
                                peta)
                                untuk mendeteksi lokasi awal Anda.</li>
                            <li>Tingkat akurasi GPS dapat bervariasi. Mohon <strong>geser pin secara manual</strong> dan
                                pastikan letak marker berada <strong>tepat di tengah atap bangunan</strong> objek survei
                                untuk akurasi data yang maksimal.</li>
                        </ul>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
