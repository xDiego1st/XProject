/**
 * MapPickerV2 - Component MapLibre GL JS untuk Livewire & AlpineJS
 * Google Satellite Hybrid Tiles (lyrs=y) dengan referensi map tracking.
 * Shopee / Gojek Center Pin Melayang (Float & Bounce Animation).
 * Robust container detection, ResizeObserver, and georeverse coding.
 */
(function () {
    'use strict';

    function ensureMapLibre(callback) {
        if (typeof maplibregl !== 'undefined') {
            callback();
            return;
        }

        let existing = document.querySelector('script[src*="maplibre-gl"]');
        if (!existing) {
            let link = document.createElement('link');
            link.id = 'maplibre-gl-css-dyn';
            link.rel = 'stylesheet';
            link.href = 'https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css';
            document.head.appendChild(link);

            let script = document.createElement('script');
            script.id = 'maplibre-gl-js-dyn';
            script.src = 'https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js';
            script.onload = () => callback();
            document.head.appendChild(script);
        } else {
            let poll = setInterval(() => {
                if (typeof maplibregl !== 'undefined') {
                    clearInterval(poll);
                    callback();
                }
            }, 80);
            setTimeout(() => clearInterval(poll), 6000);
        }
    }

    function createMapPickerV2Component(config) {
        return {
            id: config.id || '',
            model: config.model || '',
            value: config.value || '',
            fieldAddress: config.fieldAddress || '',
            compact: typeof config.compact !== 'undefined' ? !!config.compact : true,
            isDisable: !!config.isDisable,
            map: null,
            isLoaded: false,
            isMoving: false,
            isDropped: false,
            isLocating: false,
            isFullscreen: false,
            activeLayer: 'satellite', // 'satellite' | 'street'

            lat: null,
            lng: null,
            address: '',
            accuracy: null,
            hasExplicitCoords: false,
            hasAutoLocated: false,
            isLoadingAddress: false,
            isEditingAddress: false,
            locationDenied: false,
            locationError: null,
            lastReverseCoords: null,
            reverseAbortController: null,
            resizeObserver: null,

            get coordsText() {
                if (!this.lat || !this.lng) return null;
                return Number(this.lat).toFixed(6) + ', ' + Number(this.lng).toFixed(6);
            },

            init() {
                this.initCoordinates();

                // Inisialisasi MapLibre langsung jika BUKAN mode compact (mode inline map)
                if (!this.compact) {
                    this.$nextTick(() => {
                        this.initMapLibre();
                    });
                }

                let wire = this.getWire();
                if (this.model && wire) {
                    this.$watch('$wire.' + this.model, (newVal) => {
                        if (!newVal || this.isMoving) return;
                        this.parseAndFlyToCoords(newVal);
                    });
                }

                // Auto-detect geolokasi GPS saat form pertama kali dimuat jika belum ada titik koordinat awal
                if (!this.hasExplicitCoords && !this.isDisable && !this.hasAutoLocated) {
                    this.hasAutoLocated = true;
                    this.useMyLocation(true);
                } else if (this.lat && this.lng && !this.address) {
                    this.reverseGeocode(this.lat, this.lng);
                }

                if (this.fieldAddress && wire) {
                    this.$watch('$wire.' + this.fieldAddress, (newAddr) => {
                        if (newAddr && !this.address && !this.isEditingAddress) {
                            this.address = newAddr;
                        }
                    });
                }

                window.addEventListener('resize', () => {
                    if (this.map) this.map.resize();
                });

                window.addEventListener('refreshMapPicker', () => {
                    setTimeout(() => {
                        if (this.map) {
                            this.map.resize();
                            this.initCoordinates();
                        }
                    }, 150);
                });

                window.addEventListener('map-picker:set-coords', (e) => {
                    let coords = (e.detail && e.detail.coords) ? e.detail.coords : (typeof e.detail === 'string' ? e.detail : null);
                    let address = (e.detail && e.detail.address) ? e.detail.address : null;
                    let skipReverse = (e.detail && typeof e.detail.skipReverse !== 'undefined') ? e.detail.skipReverse : true;
                    if (coords) {
                        setTimeout(() => {
                            this.parseAndFlyToCoords(coords, skipReverse);
                            if (address) {
                                this.address = address;
                                let wire = this.getWire();
                                if (this.fieldAddress && wire) {
                                    wire.set(this.fieldAddress, address, false);
                                }
                                document.querySelectorAll('.address-input, textarea[name="alamat_jalan"]').forEach(el => {
                                    el.value = address;
                                    el.dispatchEvent(new Event('input', { bubbles: true }));
                                });
                            }
                        }, 100);
                    }
                });

                window.addEventListener('map-picker:set-address', (e) => {
                    let address = (e.detail && e.detail.address) ? e.detail.address : (typeof e.detail === 'string' ? e.detail : null);
                    if (address) {
                        this.address = address;
                        let wire = this.getWire();
                        if (this.fieldAddress && wire) {
                            wire.set(this.fieldAddress, address, false);
                        }
                        document.querySelectorAll('.address-input, textarea[name="alamat_jalan"]').forEach(el => {
                            el.value = address;
                            el.dispatchEvent(new Event('input', { bubbles: true }));
                        });
                    }
                });
            },

            getWire() {
                if (this.$wire) return this.$wire;
                if (typeof $wire !== 'undefined' && $wire) return $wire;
                return null;
            },

            initCoordinates() {
                let wire = this.getWire();
                let initialVal = this.value || (wire && this.model ? wire.get(this.model) : null);

                if (!initialVal) {
                    let hiddenInput = document.getElementById('hidden_' + this.id);
                    if (hiddenInput && hiddenInput.value) {
                        initialVal = hiddenInput.value;
                    }
                }

                if (initialVal && typeof initialVal === 'string' && initialVal.includes(',')) {
                    let parts = initialVal.split(',');
                    let pLat = parseFloat(parts[0].trim());
                    let pLng = parseFloat(parts[1].trim());
                    if (!isNaN(pLat) && !isNaN(pLng) && pLat !== 0 && pLng !== 0) {
                        this.lat = pLat;
                        this.lng = pLng;
                        this.hasExplicitCoords = true;
                        this.locationDenied = false;
                        this.locationError = null;
                    } else {
                        this.lat = null;
                        this.lng = null;
                        this.hasExplicitCoords = false;
                    }
                } else {
                    this.lat = null;
                    this.lng = null;
                    this.hasExplicitCoords = false;
                }

                let initialAddr = (wire && this.fieldAddress) ? wire.get(this.fieldAddress) : null;
                if (initialAddr && typeof initialAddr === 'string') {
                    this.address = initialAddr.trim();
                }
            },

            syncCoordsToWire() {
                if (this.isDisable) return;
                if (!this.model) return;
                let formatted = (this.lat && this.lng && !isNaN(this.lat) && !isNaN(this.lng))
                    ? (Number(this.lat).toFixed(6) + ',' + Number(this.lng).toFixed(6))
                    : '';
                let wire = this.getWire();
                if (wire) {
                    wire.set(this.model, formatted, false);
                }
                let hiddenInput = document.getElementById('hidden_' + this.id);
                if (hiddenInput) {
                    hiddenInput.value = formatted;
                    hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
                }
            },

            parseAndFlyToCoords(coordsStr, skipReverse = false) {
                if (!coordsStr || typeof coordsStr !== 'string' || !coordsStr.includes(',')) return;
                let parts = coordsStr.split(',');
                let nLat = parseFloat(parts[0].trim());
                let nLng = parseFloat(parts[1].trim());
                if (isNaN(nLat) || isNaN(nLng)) return;

                if (!this.lat || !this.lng || Math.abs(nLat - this.lat) > 0.00005 || Math.abs(nLng - this.lng) > 0.00005) {
                    this.lat = nLat;
                    this.lng = nLng;
                    this.hasExplicitCoords = true;
                    this.locationDenied = false;
                    this.locationError = null;
                    if (this.map) {
                        this.map.flyTo({
                            center: [nLng, nLat],
                            zoom: Math.max(this.map.getZoom(), 16),
                            essential: true
                        });
                    }
                    if (!skipReverse) {
                        this.reverseGeocode(nLat, nLng);
                    }
                }
            },

            initMapLibre(retryCount = 0) {
                ensureMapLibre(() => {
                    const container = document.getElementById('map_' + this.id);
                    if (!container) {
                        if (retryCount < 25) {
                            setTimeout(() => this.initMapLibre(retryCount + 1), 120);
                        } else {
                            console.warn('[MapPickerV2] Element container tidak ditemukan:', 'map_' + this.id);
                            this.isLoaded = true;
                        }
                        return;
                    }

                    if (this.map) {
                        this.map.resize();
                        return;
                    }

                    // Style Peta dengan Google Satellite Hybrid (lyrs=y) & Google Street (lyrs=m)
                    const mapStyle = {
                        version: 8,
                        sources: {
                            'google-sat': {
                                type: 'raster',
                                tiles: [
                                    'https://mt0.google.com/vt/lyrs=y&x={x}&y={y}&z={z}',
                                    'https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}',
                                    'https://mt2.google.com/vt/lyrs=y&x={x}&y={y}&z={z}',
                                    'https://mt3.google.com/vt/lyrs=y&x={x}&y={y}&z={z}'
                                ],
                                tileSize: 256,
                                attribution: '&copy; Google Maps'
                            },
                            'google-streets': {
                                type: 'raster',
                                tiles: [
                                    'https://mt0.google.com/vt/lyrs=m&x={x}&y={y}&z={z}',
                                    'https://mt1.google.com/vt/lyrs=m&x={x}&y={y}&z={z}',
                                    'https://mt2.google.com/vt/lyrs=m&x={x}&y={y}&z={z}',
                                    'https://mt3.google.com/vt/lyrs=m&x={x}&y={y}&z={z}'
                                ],
                                tileSize: 256,
                                attribution: '&copy; Google Maps'
                            }
                        },
                        layers: [
                            {
                                id: 'google-sat-layer',
                                type: 'raster',
                                source: 'google-sat',
                                minzoom: 0,
                                maxzoom: 22,
                                layout: {
                                    visibility: this.activeLayer === 'satellite' ? 'visible' : 'none'
                                }
                            },
                            {
                                id: 'google-streets-layer',
                                type: 'raster',
                                source: 'google-streets',
                                minzoom: 0,
                                maxzoom: 22,
                                layout: {
                                    visibility: this.activeLayer === 'street' ? 'visible' : 'none'
                                }
                            }
                        ]
                    };

                    let initialCenter = [
                        (this.lng && !isNaN(this.lng)) ? this.lng : 101.447779,
                        (this.lat && !isNaN(this.lat)) ? this.lat : 0.507068
                    ];
                    let initialZoom = (this.lat && this.lng) ? 16.5 : 14.5;

                    try {
                        this.map = new maplibregl.Map({
                            container: container,
                            style: mapStyle,
                            center: initialCenter,
                            zoom: initialZoom,
                            pitchWithRotate: false,
                            dragRotate: false,
                            interactive: !this.isDisable,
                            attributionControl: false
                        });

                        // Event saat peta berhasil load
                        this.map.on('load', () => {
                            this.isLoaded = true;
                            this.map.resize();

                            // Langsung auto-locate saat map tampil jika belum pernah
                            if (!this.isDisable && !this.hasAutoLocated && !this.hasExplicitCoords) {
                                this.hasAutoLocated = true;
                                this.useMyLocation(true);
                            } else if (this.lat && this.lng) {
                                this.reverseGeocode(this.lat, this.lng);
                            }
                        });

                        // Fallback safety timeout agar shimmer 'Memuat peta...' tidak pernah stuck
                        setTimeout(() => {
                            this.isLoaded = true;
                            if (this.map) {
                                this.map.resize();
                            }
                        }, 900);

                        // Pasang ResizeObserver agar saat elemen muncul/di-resize, peta langsung fit
                        if (window.ResizeObserver && container) {
                            this.resizeObserver = new ResizeObserver(() => {
                                if (this.map && container.clientWidth > 0 && container.clientHeight > 0) {
                                    this.map.resize();
                                }
                            });
                            this.resizeObserver.observe(container);
                        }

                        // SHOPEE STYLE CENTER PIN DRAGGING
                        this.map.on('movestart', () => {
                            if (this.isDisable) return;
                            this.isMoving = true;
                            this.isDropped = false;
                        });

                        this.map.on('move', () => {
                            if (this.isDisable) return;
                            if (!this.map) return;
                            let center = this.map.getCenter();
                            this.lat = center.lat;
                            this.lng = center.lng;
                            this.hasExplicitCoords = true;
                            this.locationDenied = false;
                            this.locationError = null;
                        });

                        this.map.on('moveend', () => {
                            if (this.isDisable) return;
                            this.isMoving = false;
                            this.isDropped = true;
                            setTimeout(() => this.isDropped = false, 500);

                            let center = this.map.getCenter();
                            this.lat = center.lat;
                            this.lng = center.lng;
                            this.hasExplicitCoords = true;
                            this.locationDenied = false;
                            this.locationError = null;

                            this.syncCoordsToWire();
                            this.reverseGeocode(this.lat, this.lng);
                        });

                    } catch (err) {
                        console.error('[MapPickerV2] Gagal instansiasi MapLibre:', err);
                        this.isLoaded = true;
                    }
                });
            },

            switchLayer(layerName) {
                this.activeLayer = layerName;
                if (!this.map || !this.map.isStyleLoaded()) return;

                if (this.map.getLayer('google-sat-layer')) {
                    this.map.setLayoutProperty(
                        'google-sat-layer',
                        'visibility',
                        layerName === 'satellite' ? 'visible' : 'none'
                    );
                }
                if (this.map.getLayer('google-streets-layer')) {
                    this.map.setLayoutProperty(
                        'google-streets-layer',
                        'visibility',
                        layerName === 'street' ? 'visible' : 'none'
                    );
                }
            },

            reverseGeocode(lat, lng) {
                let coordsKey = lat.toFixed(5) + ',' + lng.toFixed(5);
                if (this.lastReverseCoords === coordsKey) return;
                this.lastReverseCoords = coordsKey;

                if (this.reverseAbortController) {
                    this.reverseAbortController.abort();
                }
                this.reverseAbortController = new AbortController();

                this.isLoadingAddress = true;
                const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`;

                fetch(url, {
                    signal: this.reverseAbortController.signal,
                    headers: { 'Accept-Language': 'id,en-US;q=0.8' }
                })
                    .then(res => res.json())
                    .then(data => {
                        this.isLoadingAddress = false;
                        if (data && data.display_name) {
                            let cleanAddr = this.formatAddress(data);
                            this.address = cleanAddr;

                            let wire = this.getWire();
                            if (this.fieldAddress && wire) {
                                wire.set(this.fieldAddress, cleanAddr, false);
                            }
                        }
                    })
                    .catch(err => {
                        if (err.name !== 'AbortError') {
                            this.isLoadingAddress = false;
                        }
                    });
            },

            formatAddress(data) {
                if (!data) return '';
                let addr = data.address || {};
                let road = addr.road || addr.pedestrian || addr.residential || addr.street || addr.neighbourhood || '';
                let subdistrict = addr.suburb || addr.village || addr.quarter || addr.hamlet || '';
                let city = addr.city || addr.town || addr.county || 'Pekanbaru';

                let parts = [];
                if (road) parts.push(road);
                if (subdistrict && subdistrict !== road) parts.push(subdistrict);
                if (city) parts.push(city);

                if (parts.length > 0) {
                    return parts.join(', ');
                }
                return data.display_name.split(',').slice(0, 3).join(', ').trim();
            },

            saveAddressToLivewire() {
                this.isEditingAddress = false;
                let wire = this.getWire();
                if (this.fieldAddress && wire) {
                    wire.set(this.fieldAddress, this.address, false);
                }
            },

            useMyLocation(isAuto = false) {
                if (!navigator.geolocation) {
                    this.isLocating = false;
                    this.locationDenied = true;
                    this.locationError = 'Fitur Geolocation GPS tidak didukung browser ini.';
                    if (!isAuto) alert(this.locationError);
                    return;
                }
                this.isLocating = true;
                this.locationError = null;
                this.locationDenied = false;

                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        this.isLocating = false;
                        this.hasExplicitCoords = true;
                        this.locationDenied = false;
                        this.locationError = null;
                        let uLat = pos.coords.latitude;
                        let uLng = pos.coords.longitude;
                        this.lat = uLat;
                        this.lng = uLng;
                        this.accuracy = Math.round(pos.coords.accuracy);

                        if (this.map) {
                            this.map.flyTo({
                                center: [uLng, uLat],
                                zoom: 17,
                                essential: true
                            });
                        }

                        this.syncCoordsToWire();
                        this.reverseGeocode(uLat, uLng);
                    },
                    (error) => {
                        this.isLocating = false;
                        let alertMsg = 'Lokasi tidak ditemukan, silakan izinkan hak akses lokasi.';
                        if (error && error.code === 1) { // PERMISSION_DENIED
                            this.locationDenied = true;
                            this.locationError = 'Lokasi tidak ditemukan, silakan izinkan hak akses';
                            alertMsg = 'Lokasi tidak ditemukan, silakan izinkan hak akses lokasi pada browser/perangkat Anda.';
                        } else if (error && error.code === 2) { // POSITION_UNAVAILABLE
                            this.locationDenied = false;
                            this.locationError = 'Sinyal lokasi/GPS tidak tersedia pada perangkat.';
                            alertMsg = 'Sinyal lokasi/GPS tidak tersedia pada perangkat Anda.';
                        } else if (error && error.code === 3) { // TIMEOUT
                            this.locationDenied = false;
                            this.locationError = 'Waktu deteksi lokasi habis. Silakan coba lagi.';
                            alertMsg = 'Waktu deteksi lokasi GPS habis. Silakan coba lagi.';
                        } else {
                            this.locationDenied = true;
                            this.locationError = 'Lokasi tidak ditemukan, silakan izinkan hak akses';
                        }

                        // Jika belum pernah memilih titik secara manual, pastikan lat/lng tetap null
                        if (!this.hasExplicitCoords) {
                            this.lat = null;
                            this.lng = null;
                            this.accuracy = null;
                            this.syncCoordsToWire();
                        }

                        if (!isAuto) {
                            alert(alertMsg);
                        }
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            },

            zoomIn() {
                if (this.map) this.map.zoomIn({ duration: 250 });
            },

            zoomOut() {
                if (this.map) this.map.zoomOut({ duration: 250 });
            },

            openFullscreen() {
                this.isFullscreen = true;
                document.body.classList.add('map-v2-is-fullscreen');

                // Tangani navigasi tombol kembali (Back Button) di HP agar tidak keluar dari halaman
                try {
                    let stateObj = { mapPickerFullscreen: true, id: this.id };
                    history.pushState(stateObj, '');
                    this._onPopState = (e) => {
                        if (this.isFullscreen) {
                            // User menekan tombol back HP: tutup fullscreen map saja tanpa pindah halaman
                            this.closeFullscreen(true);
                        }
                    };
                    window.addEventListener('popstate', this._onPopState);
                } catch (err) {
                    console.warn('[MapPickerV2] pushState not available', err);
                }

                this.$nextTick(() => {
                    if (!this.map) {
                        this.initMapLibre();
                    } else {
                        setTimeout(() => {
                            if (this.map) {
                                this.map.resize();
                                this.map.setCenter([this.lng, this.lat]);
                            }
                        }, 120);
                    }
                });
            },

            closeFullscreen(fromPopState = false) {
                this.isFullscreen = false;
                document.body.classList.remove('map-v2-is-fullscreen');

                // Lepas event listener popstate
                if (this._onPopState) {
                    window.removeEventListener('popstate', this._onPopState);
                    this._onPopState = null;
                }

                // Jika ditutup via UI (bukan tombol back fisik HP), kembalikan state history
                if (!fromPopState) {
                    try {
                        if (history.state && history.state.mapPickerFullscreen) {
                            history.back();
                        }
                    } catch (err) {}
                }

                this.saveAddressToLivewire();
            },

            toggleFullscreen() {
                if (this.isFullscreen) {
                    this.closeFullscreen();
                } else {
                    this.openFullscreen();
                }
            },

            applyAndClose() {
                if ((!this.lat || !this.lng) && this.map) {
                    let center = this.map.getCenter();
                    this.lat = center.lat;
                    this.lng = center.lng;
                    this.hasExplicitCoords = true;
                    this.locationDenied = false;
                    this.locationError = null;
                }
                this.syncCoordsToWire();
                this.saveAddressToLivewire();
                this.closeFullscreen();
            }
        };
    }

    function registerAlpineData() {
        if (window.Alpine && typeof window.Alpine.data === 'function') {
            window.Alpine.data('mapPickerV2Component', createMapPickerV2Component);
        }
    }

    // Expose secara global
    window._realMapPickerV2Component = createMapPickerV2Component;
    window.mapPickerV2Component = createMapPickerV2Component;

    // Registrasi ke Alpine langsung jika sudah ada
    registerAlpineData();

    // Registrasi pada event-event Alpine & Livewire lifecycle
    document.addEventListener('alpine:init', registerAlpineData);
    document.addEventListener('livewire:init', registerAlpineData);
    document.addEventListener('livewire:initialized', registerAlpineData);
    document.addEventListener('livewire:navigated', registerAlpineData);
})();
