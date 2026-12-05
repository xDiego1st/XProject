@props([
    'fieldName' => 'share_location',
    'fieldAddress' => 'alamat_jalan',
    'model' => null,
    'value' => null,
    'isDisable' => false,
    'height' => '50vh',
    'compact' => true,
])

@php
    $uniqueId = 'map_v2_' . str_replace(['.', '[', ']', '-'], '_', $model ?? $fieldName) . '_' . substr(md5($model . $fieldName), 0, 8);
    $targetAddressModel = !empty($fieldAddress) ? (str_starts_with($fieldAddress, 'formdata.') ? $fieldAddress : 'formdata.' . $fieldAddress) : null;
    $vMapPicker = file_exists(public_path('assets/vendor/maplibre/map-picker-v2.js')) ? filemtime(public_path('assets/vendor/maplibre/map-picker-v2.js')) : '1.0';
@endphp

@once
    <link href="{{ asset('assets/vendor/maplibre/maplibre-gl.css') }}" rel="stylesheet" />
    <script @nonce src="{{ asset('assets/vendor/maplibre/maplibre-gl.js') }}"></script>
    <script @nonce src="{{ asset('assets/vendor/maplibre/map-picker-v2.js') }}?v={{ $vMapPicker }}"></script>
    <script @nonce>
        (function() {
            if (typeof window.mapPickerV2Component === 'undefined') {
                window.mapPickerV2Component = function(cfg) {
                    let pLat = null;
                    let pLng = null;
                    let hasExp = false;
                    if (cfg.value && typeof cfg.value === 'string' && cfg.value.includes(',')) {
                        let parts = cfg.value.split(',');
                        let parsedLat = parseFloat(parts[0].trim());
                        let parsedLng = parseFloat(parts[1].trim());
                        if (!isNaN(parsedLat) && !isNaN(parsedLng) && parsedLat !== 0 && parsedLng !== 0) {
                            pLat = parsedLat;
                            pLng = parsedLng;
                            hasExp = true;
                        }
                    }

                    return {
                        id: cfg.id || '',
                        model: cfg.model || '',
                        value: cfg.value || '',
                        fieldAddress: cfg.fieldAddress || '',
                        compact: typeof cfg.compact !== 'undefined' ? !!cfg.compact : true,
                        isDisable: !!cfg.isDisable,
                        map: null,
                        isLoaded: false,
                        isMoving: false,
                        isDropped: false,
                        isLocating: false,
                        isFullscreen: false,
                        activeLayer: 'satellite',
                        lat: pLat,
                        lng: pLng,
                        hasExplicitCoords: hasExp,
                        address: '',
                        accuracy: null,
                        isLoadingAddress: false,
                        isEditingAddress: false,
                        locationDenied: false,
                        locationError: null,
                        startEditAddress() {
                            if (!this.isDisable) {
                                this.isEditingAddress = true;
                                if (this.$refs.addressInput) {
                                    window.focusElement(this.$refs.addressInput);
                                }
                            }
                        },
                        handleEscape() {
                            if (this.isFullscreen) {
                                this.closeFullscreen();
                            }
                        },
                        get coordsText() {
                            if (!this.lat || !this.lng) return null;
                            return Number(this.lat).toFixed(6) + ', ' + Number(this.lng).toFixed(6);
                        },
                        init() {
                            let self = this;
                            function checkReady() {
                                if (window._realMapPickerV2Component) {
                                    let real = window._realMapPickerV2Component(cfg);
                                    Object.assign(self, real);
                                    if (typeof real.init === 'function') real.init.call(self);
                                } else {
                                    setTimeout(checkReady, 60);
                                }
                            }
                            checkReady();
                        },
                        openFullscreen() {
                            this.isFullscreen = true;
                            try {
                                history.pushState({ mapPickerFullscreen: true, id: this.id }, '');
                                this._onPopState = () => { if (this.isFullscreen) this.closeFullscreen(true); };
                                window.addEventListener('popstate', this._onPopState, { once: true });
                            } catch (e) {}
                        },
                        closeFullscreen(fromPopState = false) {
                            this.isFullscreen = false;
                            if (this._onPopState) {
                                window.removeEventListener('popstate', this._onPopState);
                                this._onPopState = null;
                            }
                            if (!fromPopState && history.state && history.state.mapPickerFullscreen) {
                                try { history.back(); } catch (e) {}
                            }
                        },
                        toggleFullscreen() { this.isFullscreen ? this.closeFullscreen() : this.openFullscreen(); },
                        switchLayer(layer) { this.activeLayer = layer; },
                        useMyLocation() {},
                        zoomIn() {},
                        zoomOut() {},
                        saveAddressToLivewire() {},
                        applyAndClose() {}
                    };
                };

                if (!document.getElementById('maplibre-gl-js')) {
                    let s1 = document.createElement('script');
                    s1.id = 'maplibre-gl-js';
                    s1.src = "{{ asset('assets/vendor/maplibre/maplibre-gl.js') }}";
                    document.head.appendChild(s1);
                }
                if (!document.getElementById('map-picker-v2-js')) {
                    let s2 = document.createElement('script');
                    s2.id = 'map-picker-v2-js';
                    s2.src = "{{ asset('assets/vendor/maplibre/map-picker-v2.js') }}?v={{ $vMapPicker }}";
                    document.head.appendChild(s2);
                }
            }
        })();
    </script>
    <style>
        .map-v2-compact-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 12px 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            transition: all 0.25s ease;
        }
        .map-v2-compact-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
        }
        .map-v2-icon-badge {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.25);
            flex-shrink: 0;
            font-size: 18px;
            transition: transform 0.2s ease;
        }
        .map-v2-compact-card:hover .map-v2-icon-badge {
            transform: scale(1.05);
        }
        .map-v2-btn-locating {
            background: #f8fafc !important;
            border: 1px solid #a7f3d0 !important;
            color: #059669 !important;
            cursor: wait !important;
            animation: mapPulseBorder 1.5s infinite;
        }
        @keyframes mapPulseBorder {
            0%, 100% {
                border-color: #a7f3d0;
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.2);
            }
            50% {
                border-color: #10b981;
                box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
            }
        }
        .map-v2-btn-action {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #ffffff !important;
            border: none !important;
            box-shadow: 0 3px 10px rgba(16, 185, 129, 0.28);
            transition: all 0.2s ease;
        }
        .map-v2-btn-action:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            box-shadow: 0 5px 14px rgba(16, 185, 129, 0.35);
            transform: translateY(-1px);
        }
        .map-v2-btn-action:active {
            transform: translateY(0);
        }
        @media (max-width: 575.98px) {
            .map-v2-compact-card {
                padding: 12px;
            }
            .map-v2-compact-actions {
                width: 100%;
                justify-content: flex-end;
                margin-top: 6px;
            }
            .map-v2-compact-actions .map-v2-btn-action,
            .map-v2-compact-actions .map-v2-btn-locating {
                flex: 1;
                justify-content: center;
            }
        }

        .shopee-v2-pin-img-wrapper {
            width: 32px !important;
            height: 44px !important;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            filter: drop-shadow(0 3px 6px rgba(0, 0, 0, 0.35));
            transition: all 0.2s ease;
            transform-origin: bottom center;
        }
        .shopee-v2-pin-img {
            width: 32px !important;
            height: 44px !important;
            max-width: 32px !important;
            max-height: 44px !important;
            object-fit: contain !important;
            display: block;
            user-select: none;
            -webkit-user-drag: none;
            pointer-events: none;
        }
        .shopee-v2-pin-shadow {
            width: 14px;
            height: 6px;
            background: radial-gradient(ellipse at center, rgba(0, 0, 0, 0.48) 0%, rgba(0, 0, 0, 0) 75%);
            border-radius: 50%;
            transition: all 0.22s ease;
            pointer-events: none;
        }
        .shopee-v2-pin-shadow.is-floating {
            transform: translate(-50%, -50%) scale(0.5) !important;
            opacity: 0.2 !important;
        }
        .shopee-v2-pin-ripple {
            width: 14px;
            height: 7px;
            border: 1.5px solid rgba(34, 197, 94, 0.8);
            border-radius: 50%;
            opacity: 0;
            pointer-events: none;
        }
        .shopee-v2-tooltip {
            font-size: 10px;
            padding: 3px 8px;
            border-radius: 6px;
            margin-bottom: 4px;
            opacity: 0;
            transform: translateY(4px);
            transition: all 0.2s ease;
            white-space: nowrap;
            pointer-events: none;
        }
        .shopee-v2-tooltip.show {
            opacity: 1;
            transform: translateY(0);
        }
        .shopee-v2-pin-box.is-floating .shopee-v2-pin-img-wrapper {
            transform: translateY(-16px) scale(1.08);
            filter: drop-shadow(0 14px 10px rgba(0, 0, 0, 0.35));
        }
        .leaflet-container img.leaflet-marker-icon,
        .leaflet-marker-icon {
            max-width: 32px !important;
            max-height: 44px !important;
            width: 32px !important;
            height: 44px !important;
            object-fit: contain !important;
        }

        /* ==========================================================================
           MODERN TRANSPARENT BLUE GLASS - FULLSCREEN UNIFIED APP HEADER
           ========================================================================== */
        .map-v2-fullscreen-header {
            position: absolute !important;
            top: 12px !important;
            left: 12px !important;
            right: 12px !important;
            max-width: 600px !important;
            margin: 0 auto !important;
            z-index: 65 !important;
            pointer-events: none !important;
        }

        .map-v2-glass-card {
            pointer-events: auto !important;
            background: rgba(15, 23, 42, 0.85) !important;
            backdrop-filter: blur(20px) saturate(190%) !important;
            -webkit-backdrop-filter: blur(20px) saturate(190%) !important;
            border: 1px solid rgba(56, 189, 248, 0.28) !important;
            border-radius: 14px !important;
            padding: 8px 12px !important;
            box-shadow: 0 16px 36px -8px rgba(2, 6, 23, 0.65),
                        0 0 25px -2px rgba(14, 165, 233, 0.2),
                        inset 0 1px 0 rgba(255, 255, 255, 0.12) !important;
            color: #ffffff !important;
            transition: all 0.25s ease !important;
        }

        .map-v2-glass-card:hover {
            border-color: rgba(56, 189, 248, 0.45) !important;
            box-shadow: 0 20px 42px -8px rgba(2, 6, 23, 0.75),
                        0 0 30px -2px rgba(14, 165, 233, 0.3),
                        inset 0 1px 0 rgba(255, 255, 255, 0.18) !important;
        }

        .map-v2-blue-icon-badge {
            width: 30px !important;
            height: 30px !important;
            border-radius: 8px !important;
            background: linear-gradient(135deg, #0284c7 0%, #2563eb 100%) !important;
            color: #ffffff !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            flex-shrink: 0 !important;
            font-size: 12px !important;
            box-shadow: 0 3px 8px rgba(14, 165, 233, 0.4) !important;
        }

        .map-v2-btn-edit-glass {
            background: rgba(56, 189, 248, 0.15) !important;
            color: #38bdf8 !important;
            border: 1px solid rgba(56, 189, 248, 0.35) !important;
            border-radius: 20px !important;
            font-size: 11px !important;
            padding: 3px 9px !important;
            font-weight: 600 !important;
            transition: all 0.2s ease !important;
            display: inline-flex !important;
            align-items: center !important;
        }
        .map-v2-btn-edit-glass:hover {
            background: rgba(56, 189, 248, 0.3) !important;
            color: #ffffff !important;
            box-shadow: 0 0 8px rgba(56, 189, 248, 0.4) !important;
        }

        .map-v2-btn-apply-blue {
            background: linear-gradient(135deg, #0284c7 0%, #2563eb 100%) !important;
            color: #ffffff !important;
            border: none !important;
            border-radius: 20px !important;
            padding: 4px 11px !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            box-shadow: 0 3px 10px rgba(37, 99, 235, 0.45) !important;
            transition: all 0.2s ease !important;
            display: inline-flex !important;
            align-items: center !important;
        }
        .map-v2-btn-apply-blue:hover {
            background: linear-gradient(135deg, #0369a1 0%, #1d4ed8 100%) !important;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.65) !important;
            transform: translateY(-1px) !important;
            color: #ffffff !important;
        }
        .map-v2-btn-apply-blue:active {
            transform: translateY(0) !important;
        }

        /* Tombol Close Rapi & Sejajar di dalam Baris Header */
        .map-v2-btn-close-inline {
            width: 28px !important;
            height: 28px !important;
            border-radius: 50% !important;
            background: rgba(255, 255, 255, 0.08) !important;
            border: 1px solid rgba(255, 255, 255, 0.16) !important;
            color: #cbd5e1 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 0 !important;
            font-size: 11px !important;
            transition: all 0.2s ease !important;
            flex-shrink: 0 !important;
            cursor: pointer !important;
        }
        .map-v2-btn-close-inline:hover {
            background: rgba(239, 68, 68, 0.25) !important;
            border-color: rgba(239, 68, 68, 0.5) !important;
            color: #f87171 !important;
            transform: scale(1.08) !important;
        }
        .map-v2-btn-close-inline:active {
            transform: scale(0.92) !important;
        }

        /* Tombol Aksi Simpan & Batal (Sama Besar, Compact & Rapi) */
        .map-v2-btn-edit-action {
            width: 76px !important;
            height: 28px !important;
            min-height: 28px !important;
            max-height: 28px !important;
            padding: 0 !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            border-radius: 8px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            line-height: 1 !important;
            box-sizing: border-box !important;
            transition: all 0.2s ease !important;
        }

        .map-v2-btn-batal {
            background: rgba(255, 255, 255, 0.08) !important;
            border: 1px solid rgba(255, 255, 255, 0.18) !important;
            color: #cbd5e1 !important;
        }
        .map-v2-btn-batal:hover {
            background: rgba(255, 255, 255, 0.16) !important;
            color: #ffffff !important;
        }

        .map-v2-btn-simpan {
            background: linear-gradient(135deg, #0284c7 0%, #2563eb 100%) !important;
            border: none !important;
            color: #ffffff !important;
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.4) !important;
        }
        .map-v2-btn-simpan:hover {
            background: linear-gradient(135deg, #0369a1 0%, #1d4ed8 100%) !important;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.6) !important;
        }

        /* Floating Titik Koordinat Kiri Bawah (Compact & Mobile-Friendly) */
        .map-v2-floating-coords {
            position: absolute !important;
            bottom: 18px !important;
            left: 16px !important;
            z-index: 50 !important;
            pointer-events: auto !important;
            background: rgba(15, 23, 42, 0.82) !important;
            backdrop-filter: blur(16px) saturate(180%) !important;
            -webkit-backdrop-filter: blur(16px) saturate(180%) !important;
            border: 1px solid rgba(56, 189, 248, 0.3) !important;
            border-radius: 24px !important;
            padding: 5px 12px !important;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.4), 0 0 12px rgba(14, 165, 233, 0.15) !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            transition: all 0.2s ease !important;
        }

        .map-v2-glass-input {
            background: rgba(15, 23, 42, 0.75) !important;
            border: 1px solid rgba(56, 189, 248, 0.4) !important;
            color: #ffffff !important;
            font-size: 12px !important;
            border-radius: 8px !important;
        }
        .map-v2-glass-input:focus {
            background: rgba(15, 23, 42, 0.92) !important;
            border-color: #38bdf8 !important;
            box-shadow: 0 0 12px rgba(56, 189, 248, 0.45) !important;
            color: #ffffff !important;
        }

        /* ==========================================================================
           TOMBOL KONTROL FLOATING MAP V2 (POJOK KANAN BAWAH)
           ========================================================================== */
        .map-v2-floating-controls {
            position: absolute !important;
            right: 18px !important;
            bottom: 18px !important;
            z-index: 50 !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            gap: 9px !important;
            pointer-events: auto !important;
            transition: bottom 0.25s ease, right 0.25s ease !important;
        }

        .map-v2-fullscreen .map-v2-floating-controls {
            bottom: 24px !important;
            right: 20px !important;
        }

        /* Tombol Bulat Kontrol Melayang Transparan Tema Biru */
        .map-v2-ctrl-btn {
            width: 42px !important;
            height: 42px !important;
            border-radius: 50% !important;
            background: rgba(15, 23, 42, 0.8) !important;
            backdrop-filter: blur(16px) saturate(180%) !important;
            -webkit-backdrop-filter: blur(16px) saturate(180%) !important;
            border: 1px solid rgba(56, 189, 248, 0.3) !important;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.35), 0 0 12px rgba(14, 165, 233, 0.15) !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            cursor: pointer !important;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
            padding: 0 !important;
            color: #38bdf8 !important;
        }

        .map-v2-ctrl-btn:hover {
            transform: scale(1.08) !important;
            background: rgba(15, 23, 42, 0.95) !important;
            box-shadow: 0 6px 20px rgba(14, 165, 233, 0.45) !important;
            border-color: #38bdf8 !important;
            color: #ffffff !important;
        }

        .map-v2-ctrl-btn:active {
            transform: scale(0.94) !important;
        }

        .map-v2-ctrl-btn:disabled {
            opacity: 0.6 !important;
            cursor: wait !important;
        }

        /* Widget Zoom Group (+ / -) Transparan Tema Biru */
        .map-v2-zoom-group {
            background: rgba(15, 23, 42, 0.8) !important;
            backdrop-filter: blur(16px) saturate(180%) !important;
            -webkit-backdrop-filter: blur(16px) saturate(180%) !important;
            border-radius: 14px !important;
            overflow: hidden !important;
            border: 1px solid rgba(56, 189, 248, 0.3) !important;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.35), 0 0 12px rgba(14, 165, 233, 0.15) !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            width: 42px !important;
        }

        .map-v2-zoom-btn {
            width: 42px !important;
            height: 36px !important;
            background: transparent !important;
            border: none !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            cursor: pointer !important;
            color: #94a3b8 !important;
            font-size: 13px !important;
            transition: all 0.15s ease !important;
            padding: 0 !important;
        }

        .map-v2-zoom-btn:hover {
            background: rgba(56, 189, 248, 0.2) !important;
            color: #38bdf8 !important;
        }

        .map-v2-zoom-btn:active {
            background: rgba(56, 189, 248, 0.35) !important;
        }

        .map-v2-zoom-divider {
            width: 30px !important;
            height: 1px !important;
            background: rgba(56, 189, 248, 0.25) !important;
        }

        @media (max-width: 575.98px) {
            .map-v2-fullscreen-header {
                top: 10px !important;
                left: 10px !important;
                right: 10px !important;
            }
            .map-v2-glass-card {
                padding: 7px 10px !important;
                border-radius: 12px !important;
            }
            .map-v2-floating-coords {
                bottom: 16px !important;
                left: 12px !important;
                padding: 4px 9px !important;
                gap: 5px !important;
            }
            .map-v2-fullscreen .map-v2-floating-controls {
                bottom: 16px !important;
                right: 12px !important;
                gap: 6px !important;
            }
        }

        /* 5 Quad-Ancestor Dark Mode Selectors for Map Picker Compact Card */
        .dark-mode .map-v2-compact-card,
        [data-theme="dark"] .map-v2-compact-card,
        [data-bs-theme="dark"] .map-v2-compact-card,
        html.dark-mode .map-v2-compact-card,
        body.dark-mode .map-v2-compact-card {
            background: #141c26 !important;
            border-color: #203247 !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.28) !important;
            color: #e2e8f0 !important;
        }

        .dark-mode .map-v2-compact-card:hover,
        [data-theme="dark"] .map-v2-compact-card:hover,
        [data-bs-theme="dark"] .map-v2-compact-card:hover,
        html.dark-mode .map-v2-compact-card:hover,
        body.dark-mode .map-v2-compact-card:hover {
            border-color: #2e435c !important;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.35) !important;
        }

        .dark-mode .map-v2-compact-card .text-dark,
        [data-theme="dark"] .map-v2-compact-card .text-dark,
        [data-bs-theme="dark"] .map-v2-compact-card .text-dark,
        html.dark-mode .map-v2-compact-card .text-dark,
        body.dark-mode .map-v2-compact-card .text-dark {
            color: #f1f5f9 !important;
        }

        .dark-mode .map-v2-compact-card .text-muted,
        [data-theme="dark"] .map-v2-compact-card .text-muted,
        [data-bs-theme="dark"] .map-v2-compact-card .text-muted,
        html.dark-mode .map-v2-compact-card .text-muted,
        body.dark-mode .map-v2-compact-card .text-muted,
        .dark-mode .map-v2-compact-card .map-v2-label-kicker,
        [data-theme="dark"] .map-v2-compact-card .map-v2-label-kicker,
        [data-bs-theme="dark"] .map-v2-compact-card .map-v2-label-kicker,
        html.dark-mode .map-v2-compact-card .map-v2-label-kicker,
        body.dark-mode .map-v2-compact-card .map-v2-label-kicker {
            color: #94a3b8 !important;
        }

        .dark-mode .map-v2-compact-card .badge.bg-success-subtle,
        [data-theme="dark"] .map-v2-compact-card .badge.bg-success-subtle,
        [data-bs-theme="dark"] .map-v2-compact-card .badge.bg-success-subtle,
        html.dark-mode .map-v2-compact-card .badge.bg-success-subtle,
        body.dark-mode .map-v2-compact-card .badge.bg-success-subtle {
            --bs-badge-color: #34d399;
            background-color: rgba(16, 185, 129, 0.16) !important;
            color: #34d399 !important;
            border-color: rgba(16, 185, 129, 0.34) !important;
        }

        .dark-mode .map-v2-compact-card .btn-light,
        [data-theme="dark"] .map-v2-compact-card .btn-light,
        [data-bs-theme="dark"] .map-v2-compact-card .btn-light,
        html.dark-mode .map-v2-compact-card .btn-light,
        body.dark-mode .map-v2-compact-card .btn-light {
            background-color: #192534 !important;
            border-color: #2b3d52 !important;
            color: #34d399 !important;
        }

        .dark-mode .map-v2-compact-card .btn-light:hover,
        [data-theme="dark"] .map-v2-compact-card .btn-light:hover,
        [data-bs-theme="dark"] .map-v2-compact-card .btn-light:hover,
        html.dark-mode .map-v2-compact-card .btn-light:hover,
        body.dark-mode .map-v2-compact-card .btn-light:hover {
            background-color: #203247 !important;
            border-color: #3b5370 !important;
        }

        .dark-mode .map-v2-btn-locating,
        [data-theme="dark"] .map-v2-btn-locating,
        [data-bs-theme="dark"] .map-v2-btn-locating,
        html.dark-mode .map-v2-btn-locating,
        body.dark-mode .map-v2-btn-locating {
            background: #192534 !important;
            border-color: rgba(16, 185, 129, 0.45) !important;
            color: #34d399 !important;
        }

        .dark-mode .map-v2-frame,
        [data-theme="dark"] .map-v2-frame,
        [data-bs-theme="dark"] .map-v2-frame,
        html.dark-mode .map-v2-frame,
        body.dark-mode .map-v2-frame {
            border-color: #203247 !important;
        }
    </style>
@endonce

<div class="map-picker-v2-container position-relative mb-2"
    id="wrap_{{ $uniqueId }}"
    wire:ignore
    x-data="mapPickerV2Component({
        id: '{{ $uniqueId }}',
        model: '{{ $model }}',
        value: {{ json_encode($value ?? '') }},
        fieldAddress: '{{ $targetAddressModel }}',
        isDisable: {{ $isDisable ? 'true' : 'false' }},
        compact: {{ $compact ? 'true' : 'false' }}
    })">

    <!-- ==========================================
         MODE COMPACT: CARD PREVIEW KOORDINAT & AKSI
         ========================================== -->
    <div x-show="compact" class="map-v2-compact-card mb-2" x-cloak>
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <!-- Sisi Kiri: Icon, Koordinat, Alamat, dan Akurasi -->
            <div class="d-flex align-items-center gap-3" style="min-width: 0; flex: 1 1 280px;">
                <div class="map-v2-icon-badge" :style="(locationDenied && !lat) ? 'background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important; box-shadow: 0 4px 10px rgba(239, 68, 68, 0.25) !important;' : ''">
                    <i class="fas" :class="(locationDenied && !lat) ? 'fa-map-marker-slash' : 'fa-map-marker-alt'"></i>
                </div>
                <div style="min-width: 0; flex: 1;">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="map-v2-label-kicker text-uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.6px; color: #64748b;">
                            Koordinat Titik Lokasi
                        </span>
                        <template x-if="accuracy && lat && lng">
                            <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace"
                                  style="font-size: 9.5px; padding: 2px 6px;"
                                  :title="'Akurasi sinyal GPS ±' + accuracy + ' meter'">
                                <i class="fas fa-signal me-1"></i><span x-text="'±' + accuracy + 'm'"></span>
                            </span>
                        </template>
                    </div>

                    <!-- Koordinat Lat, Lng / Status Lokasi Belum Terisi -->
                    <div class="d-flex align-items-center gap-2 mt-0.5">
                        <template x-if="lat && lng">
                            <div class="d-flex align-items-center gap-2">
                                <span class="font-monospace fw-bold text-dark" style="font-size: 13.5px;" x-text="coordsText"></span>
                                <button type="button" class="btn btn-sm btn-link text-muted p-0"
                                        @click="copyToClipboardWithFeedback($el, coordsText, 'text-success')"
                                        title="Salin Koordinat">
                                    <i class="far fa-copy" style="font-size: 12px;"></i>
                                </button>
                            </div>
                        </template>
                        <template x-if="!lat || !lng">
                            <div>
                                <template x-if="locationDenied || locationError">
                                    <span class="text-danger fw-semibold d-inline-flex align-items-center gap-1.5" style="font-size: 12.5px;">
                                        <i class="fas fa-exclamation-triangle text-danger"></i>
                                        <span x-text="locationError || 'Lokasi tidak ditemukan, silakan izinkan hak akses'"></span>
                                    </span>
                                </template>
                                <template x-if="!locationDenied && !locationError && isLocating">
                                    <span class="text-primary d-inline-flex align-items-center gap-1.5" style="font-size: 12px;">
                                        <span class="spinner-border spinner-border-sm text-primary" style="width: 12px; height: 12px;"></span>
                                        <span>Mendeteksi sinyal GPS...</span>
                                    </span>
                                </template>
                                <template x-if="!locationDenied && !locationError && !isLocating">
                                    <span class="text-muted fst-italic" style="font-size: 12px;">
                                        Titik lokasi belum ditentukan
                                    </span>
                                </template>
                            </div>
                        </template>
                    </div>

                    <!-- Alamat Terdeteksi / Status Petunjuk -->
                    <div class="d-flex align-items-center gap-2 mt-1" style="font-size: 11.5px;">
                        <template x-if="locationDenied && (!lat || !lng)">
                            <span class="text-muted d-inline-flex align-items-center gap-1">
                                <i class="fas fa-info-circle text-danger" style="font-size: 11px;"></i>
                                <span>Izin lokasi ditolak. Silakan klik <strong>Pilih di Peta</strong> untuk tentukan titik manual.</span>
                            </span>
                        </template>
                        <template x-if="!locationDenied || (lat && lng)">
                            <div class="d-flex align-items-center gap-1.5 text-muted text-truncate" style="max-width: 380px;">
                                <i class="fas fa-compass" style="font-size: 10.5px; color: #10b981;"></i>
                                <span class="text-truncate"
                                      x-text="address || (isLoadingAddress ? 'Mendeteksi alamat jalan...' : (isLocating ? 'Mendeteksi sinyal GPS...' : 'Geser peta untuk menentukan titik presisi'))">
                                </span>
                                <span x-show="isLoadingAddress" class="spinner-border spinner-border-sm text-success ms-1" style="width: 9px; height: 9px;"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Sisi Kanan: Tombol Aksi GPS & Ganti Koordinat / Fullscreen -->
            <div class="map-v2-compact-actions d-flex align-items-center gap-2 flex-shrink-0">
                <!-- Tombol Quick GPS -->
                <button type="button" x-show="!isDisable"
                        class="btn btn-sm btn-light border rounded-circle d-flex align-items-center justify-content-center shadow-xs"
                        style="width: 38px; height: 38px;"
                        @click="useMyLocation(false)"
                        :disabled="isLocating"
                        title="Deteksi Ulang GPS Saya">
                    <i class="fas fa-crosshairs text-success" :class="{ 'fa-spin': isLocating }" style="font-size: 14px;"></i>
                </button>

                <!-- Tombol Ganti Koordinat / Modal Fullscreen dengan Indikator Loading -->
                <button type="button"
                        class="btn btn-sm d-flex align-items-center gap-2 px-3 py-2 rounded-pill fw-semibold"
                        :class="isLocating ? 'map-v2-btn-locating' : 'map-v2-btn-action'"
                        @click="openFullscreen()"
                        :disabled="isDisable && !lat">
                    
                    <!-- Kondisi Saat Browser/GPS Sedang Mendeteksi Lokasi -->
                    <template x-if="isLocating">
                        <span class="d-inline-flex align-items-center gap-2">
                            <span class="spinner-border spinner-border-sm text-success" role="status" style="width: 13px; height: 13px;"></span>
                            <span style="font-size: 12.5px;">Mendeteksi Lokasi...</span>
                        </span>
                    </template>

                    <!-- Kondisi Normal / Siap -->
                    <template x-if="!isLocating">
                        <span class="d-inline-flex align-items-center gap-2">
                            <i class="fas" :class="isDisable ? 'fa-eye' : 'fa-map-marked-alt'" style="font-size: 13px;"></i>
                            <span style="font-size: 12.5px;" x-text="isDisable ? 'Lihat di Peta' : (lat && lng ? 'Ganti Koordinat' : 'Pilih di Peta')"></span>
                        </span>
                    </template>
                </button>
            </div>
        </div>
    </div>

    <!-- Frame Peta (Tampil inline jika bukan compact, atau fullscreen saat dibuka) -->
    <div class="map-v2-frame rounded-3 border"
        x-show="!compact || isFullscreen"
        :class="{ 'map-v2-fullscreen': isFullscreen }"
        style="height: {{ $height }}; background-color: #0d1117; position: relative;"
        @keydown.escape.window="handleEscape()"
        x-cloak>

        <!-- MapLibre GL Container -->
        <div id="map_{{ $uniqueId }}"
            style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 1;"></div>

        <!-- Loading Skeleton -->
        <div x-show="!isLoaded" x-cloak
            style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;
                   background: rgba(13,17,23,0.82); display: flex;
                   align-items: center; justify-content: center; z-index: 50;">
            <div style="text-align: center; color: #e2e8f0;">
                <div class="spinner-border text-success mb-2" style="width: 22px; height: 22px;" role="status"></div>
                <div style="font-size: 11.5px; opacity: 0.75; margin-top: 4px;">Memuat peta...</div>
            </div>
        </div>

        <!-- ========================================================
             COMPACT FULLSCREEN UNIFIED HEADER BAR:
             ALAMAT TERDETEKSI + EDIT + SELESAI + CLOSE (✕)
             ======================================================== -->
        <div x-show="isFullscreen" x-cloak x-transition class="map-v2-fullscreen-header">
            <div class="map-v2-glass-card">

                <!-- 1. MODE NORMAL (TAMPIL SAAT TIDAK SEDANG EDIT ALAMAT) -->
                <template x-if="!isEditingAddress">
                    <div class="d-flex align-items-center gap-2">
                        <!-- Icon Pin Lokasi -->
                        <div class="map-v2-blue-icon-badge">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>

                        <!-- Info Teks Alamat -->
                        <div style="flex: 1; min-width: 0; cursor: pointer;"
                             @click="startEditAddress()"
                             title="Klik untuk edit catatan alamat">
                            <div style="font-size: 8.5px; color: #38bdf8; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px; margin-bottom: 1px;">
                                <i class="fas" :class="(lat && lng) ? 'fa-compass me-1' : 'fa-map-pin me-1'"></i>
                                <span x-text="(lat && lng) ? 'Alamat Terdeteksi' : 'Tentukan Titik Lokasi'"></span>
                                <span x-show="isLoadingAddress" class="spinner-border spinner-border-sm ms-1 text-info" style="width: 7px; height: 7px;"></span>
                            </div>
                            <div class="text-white fw-semibold text-truncate" style="font-size: 12px; line-height: 1.25;"
                                 x-text="address || (isLoadingAddress ? 'Mendeteksi alamat...' : (isLocating ? 'Mendeteksi sinyal GPS...' : 'Geser peta untuk menentukan titik'))">
                            </div>
                        </div>

                        <!-- Grup Tombol Aksi: Edit, Selesai, dan Close Sejajar -->
                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                            <!-- Tombol Edit -->
                            <button type="button" x-show="!isDisable"
                                    class="btn btn-sm map-v2-btn-edit-glass"
                                    @click="startEditAddress()"
                                    title="Edit Catatan Alamat">
                                <i class="fas fa-pencil-alt me-1"></i> Edit
                            </button>

                            <!-- Tombol Selesai -->
                            <button type="button" x-show="!isDisable"
                                    @click="applyAndClose"
                                    class="btn btn-sm map-v2-btn-apply-blue"
                                    title="Terapkan Lokasi Ini">
                                <i class="fas fa-check-circle me-1"></i> Selesai
                            </button>

                            <!-- Tombol Tutup / Close (✕) — SEJAJAR & TERINTEGRASI -->
                            <button type="button"
                                    class="btn btn-sm map-v2-btn-close-inline"
                                    @click="closeFullscreen()"
                                    title="Tutup Layar Penuh">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </template>

                <!-- 2. MODE EDIT ALAMAT (TAMPIL HANYA SAAT KLIK EDIT) -->
                <template x-if="isEditingAddress && !isDisable">
                    <div>
                        <!-- Header Edit Baris -->
                        <div class="d-flex align-items-center justify-content-between mb-1.5">
                            <span style="font-size: 9.5px; color: #38bdf8; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">
                                <i class="fas fa-edit me-1"></i> Sesuaikan Catatan / Patokan Alamat:
                            </span>
                            <button type="button" class="btn btn-sm map-v2-btn-close-inline"
                                    @click="isEditingAddress = false" title="Batal Edit">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>

                        <!-- Input Alamat Mandiri -->
                        <div class="mb-2">
                            <input type="text"
                                   x-ref="addressInput"
                                   class="form-control form-control-sm map-v2-glass-input"
                                   placeholder="Nama jalan, nomor rumah, patokan..."
                                   x-model="address"
                                   @keydown.enter.prevent="saveAddressToLivewire(); isEditingAddress = false"
                                   @keydown.escape.prevent="isEditingAddress = false"
                                   style="padding: 5px 10px; font-size: 12px;">
                        </div>

                        <!-- Tombol Batal & Simpan: SAMA BESAR, COMPACT & RAPI -->
                        <div class="d-flex align-items-center justify-content-end gap-2">
                            <button type="button"
                                    class="btn btn-sm map-v2-btn-edit-action map-v2-btn-batal"
                                    @click="isEditingAddress = false">
                                <i class="fas fa-times me-1"></i> Batal
                            </button>
                            <button type="button"
                                    class="btn btn-sm map-v2-btn-edit-action map-v2-btn-simpan"
                                    @click="saveAddressToLivewire(); isEditingAddress = false">
                                <i class="fas fa-check me-1"></i> Simpan
                            </button>
                        </div>
                    </div>
                </template>

            </div>
        </div>

        <!-- ========================================================
             FLOATING TITIK KOORDINAT (SUDUT KIRI BAWAH MAP - COMPACT & MOBILE FRIENDLY)
             ======================================================== -->
        <div x-show="isFullscreen" x-cloak x-transition
             class="map-v2-floating-coords">
            <template x-if="lat && lng">
                <div class="d-inline-flex align-items-center gap-1.5">
                    <i class="fas fa-crosshairs" style="color: #38bdf8; font-size: 11px;"></i>
                    <span class="font-monospace fw-bold" style="font-size: 11px; color: #38bdf8; letter-spacing: 0.2px;" x-text="coordsText"></span>
                    <button type="button" class="btn btn-sm p-0 text-muted"
                            @click="copyToClipboardWithFeedback($el, coordsText, 'text-info')"
                            title="Salin Koordinat">
                        <i class="far fa-copy" style="font-size: 10px; color: #94a3b8;"></i>
                    </button>
                    <template x-if="accuracy">
                        <span class="badge font-monospace"
                              style="background: rgba(14, 165, 233, 0.2); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3); font-size: 9px; padding: 1.5px 5px;"
                              :title="'Akurasi GPS ±' + accuracy + ' meter'">
                            <span x-text="'±' + accuracy + 'm'"></span>
                        </span>
                    </template>
                </div>
            </template>
            <template x-if="!lat || !lng">
                <div class="d-inline-flex align-items-center gap-1.5">
                    <i class="fas fa-hand-pointer text-warning" style="font-size: 11px;"></i>
                    <span style="font-size: 10.5px; color: #fde047; font-weight: 600;">Geser peta untuk tentukan titik</span>
                </div>
            </template>
        </div>

        <!-- ========================
             SHOPEE STYLE CENTER PIN (CUSTOM PNG MARKER)
             ======================== -->
        <div style="position: absolute; top: 50%; left: 50%;
                    pointer-events: none; z-index: 20;">
            <!-- Shadow di titik koordinat lantai -->
            <div class="shopee-v2-pin-shadow"
                 :class="{ 'is-floating': isMoving && !isDisable }"
                 style="position: absolute; top: 0; left: 0; transform: translate(-50%, -50%);"></div>
            <div class="shopee-v2-pin-ripple" :class="{ 'pulse': isDropped && !isDisable }"
                 style="position: absolute; top: 0; left: 0; transform: translate(-50%, -50%);"></div>

            <!-- Pin berdiri tegak di atas koordinat -->
            <div class="shopee-v2-pin-box d-flex flex-column align-items-center"
                 :class="{ 'is-floating': isMoving && !isDisable, 'is-dropped': isDropped && !isDisable }"
                 style="position: absolute; bottom: 0; left: 0; transform: translate(-50%, 0); transform-origin: bottom center;">

                <div class="shopee-v2-tooltip badge bg-dark text-white shadow-sm"
                     :class="{ 'show': isMoving && !isDisable }">
                    <span x-text="isDisable ? 'Titik Lokasi' : 'Arahkan titik'"></span>
                </div>

                <!-- Marker Image: Berubah dinamis saat digeser -->
                <div class="shopee-v2-pin-img-wrapper">
                    <img :src="isMoving && !isDisable ? '{{ asset('images/marker_edit_polygon.png') }}' : '{{ asset('images/marker_in_polygon.png') }}'"
                         src="{{ asset('images/marker_in_polygon.png') }}"
                         class="shopee-v2-pin-img"
                         width="32" height="44"
                         alt="Marker Lokasi">
                </div>
            </div>
        </div>

        <!-- ========================
             BAR KOORDINAT KIRI BAWAH (MODE NORMAL / NON-FULLSCREEN)
             ======================== -->
        <div x-show="!isFullscreen"
             style="position: absolute; bottom: 8px; left: 8px; z-index: 25; pointer-events: none;">
            <div style="pointer-events: auto; display: flex; align-items: center; gap: 5px;">
                <span class="badge bg-white text-dark border shadow-sm font-monospace"
                      style="font-size: 9px; padding: 3px 7px;">
                    <i class="fas fa-crosshairs text-success me-1"></i>
                    <span x-text="coordsText"></span>
                </span>
                <template x-if="accuracy">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle shadow-sm font-monospace" style="font-size: 9px; padding: 3px 7px;" title="Akurasi GPS">
                        <i class="fas fa-signal me-1"></i><span x-text="accuracy + 'm'"></span>
                    </span>
                </template>
                <button type="button" @click="openFullscreen"
                        class="btn btn-sm bg-white border shadow-sm rounded-pill fw-semibold"
                        style="font-size: 9.5px; padding: 3px 10px; color: #0284c7;"
                        title="Perbesar peta & lihat alamat">
                    <i class="fas fa-expand-arrows-alt me-1"></i> Perbesar
                </button>
            </div>
        </div>

        <!-- ========================
             TOMBOL KONTROL KANAN BAWAH (BERJEJER DARI BAWAH KE ATAS)
             1. Paling Bawah: Zoom In / Zoom Out
             2. Di Atas Zoom: GPS Lokasi Saya
             3. Di Atas GPS: Switch Layer Satelit / Jalan
             4. Paling Atas: Toggle Fullscreen / Kecilkan
             ======================== -->
        <div class="map-v2-floating-controls">

            <!-- 4. Paling Atas: Toggle Fullscreen (Kecilkan / Layar Penuh) -->
            <button type="button" class="map-v2-ctrl-btn"
                @click="toggleFullscreen"
                :title="isFullscreen ? 'Kecilkan Peta (Keluar Layar Penuh)' : 'Layar Penuh'">
                <i class="fas" :class="isFullscreen ? 'fa-compress' : 'fa-expand'"
                   style="font-size: 13.5px; color: #38bdf8;"></i>
            </button>

            <!-- 3. Switch Layer Satelit / Jalan -->
            <button type="button" class="map-v2-ctrl-btn"
                @click="switchLayer(activeLayer === 'satellite' ? 'street' : 'satellite')"
                :title="activeLayer === 'satellite' ? 'Ganti ke Peta Jalan' : 'Ganti ke Satelit Hybrid'">
                <i class="fas" :class="activeLayer === 'satellite' ? 'fa-map' : 'fa-layer-group'"
                   style="font-size: 14px; color: #38bdf8;"></i>
            </button>

            <!-- 2. GPS Lokasi Saya (Hanya di mode interaktif) -->
            <button type="button" x-show="!isDisable" class="map-v2-ctrl-btn"
                @click="useMyLocation(false)" :disabled="isLocating" title="Deteksi Lokasi GPS Saya">
                <template x-if="!isLocating">
                    <i class="fas fa-crosshairs" style="font-size: 15px; color: #38bdf8;"></i>
                </template>
                <template x-if="isLocating">
                    <span class="spinner-border text-info" style="width: 14px; height: 14px;" role="status"></span>
                </template>
            </button>

            <!-- 1. Paling Bawah: Zoom In / Zoom Out Group -->
            <div class="map-v2-zoom-group">
                <button type="button" class="map-v2-zoom-btn" @click="zoomIn" title="Perbesar Peta">
                    <i class="fas fa-plus"></i>
                </button>
                <div class="map-v2-zoom-divider"></div>
                <button type="button" class="map-v2-zoom-btn" @click="zoomOut" title="Perkecil Peta">
                    <i class="fas fa-minus"></i>
                </button>
            </div>
        </div>

    </div>

    <!-- Hidden Input for Livewire -->
    @if ($model)
        <input type="hidden" wire:model="{{ $model }}" id="hidden_{{ $uniqueId }}">
    @endif
</div>
