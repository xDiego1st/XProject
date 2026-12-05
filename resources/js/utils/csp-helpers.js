/**
 * Global CSP-Safe Helpers
 * Prevents Alpine CSP tokenizer/evaluator errors by avoiding inline arrow functions
 * and statement blocks in Blade HTML attributes.
 */

// SVG NaN & Negative Dimension Shield (Prevents ApexCharts/browser SVG warnings/errors)
(function () {
    if (typeof window === 'undefined' || window.__svgNanShieldInstalled) return;
    window.__svgNanShieldInstalled = true;

    function isInvalidSvgAttribute(name, value) {
        if (Number.isNaN(value) || value === 'NaN' || (typeof value === 'string' && value.indexOf('NaN') !== -1)) {
            return true;
        }
        if ((name === 'r' || name === 'rx' || name === 'ry' || name === 'width' || name === 'height') && (value < 0 || parseFloat(value) < 0)) {
            return true;
        }
        return false;
    }

    if (typeof Element !== 'undefined' && Element.prototype) {
        var originalSetAttribute = Element.prototype.setAttribute;
        Element.prototype.setAttribute = function (name, value) {
            var isSvg = (this instanceof SVGElement) ||
                (this.namespaceURI && this.namespaceURI.indexOf('svg') !== -1) ||
                ['svg', 'foreignobject', 'g', 'polygon', 'path', 'rect', 'circle', 'text', 'line'].indexOf((this.tagName || '').toLowerCase()) !== -1;
            if (isSvg && isInvalidSvgAttribute(name, value)) {
                return;
            }
            return originalSetAttribute.call(this, name, value);
        };

        if (Element.prototype.setAttributeNS) {
            var originalSetAttributeNS = Element.prototype.setAttributeNS;
            Element.prototype.setAttributeNS = function (ns, name, value) {
                var isSvg = (this instanceof SVGElement) ||
                    (this.namespaceURI && this.namespaceURI.indexOf('svg') !== -1) ||
                    ['svg', 'foreignobject', 'g', 'polygon', 'path', 'rect', 'circle', 'text', 'line'].indexOf((this.tagName || '').toLowerCase()) !== -1;
                if (isSvg && isInvalidSvgAttribute(name, value)) {
                    return;
                }
                return originalSetAttributeNS.call(this, ns, name, value);
            };
        }
    }
})();

// 1. SweetAlert Confirmation for Livewire actions
window.confirmAction = function(wire, method, arg = null, message = 'Yakin ingin melanjutkan tindakan ini?', isDanger = true) {
    if (typeof Swal === 'undefined') {
        if (window.toastMagic && typeof window.toastMagic.warning === 'function') {
            window.toastMagic.warning('Konfirmasi Tidak Tersedia', message);
        }
        return;
    }

    const i18n = (typeof window !== 'undefined' && window.__i18n) ? window.__i18n : {};
    const isSwal10Plus = typeof Swal.version === 'string' && !Swal.version.startsWith('9.');
    const closeProp = isSwal10Plus ? 'didClose' : 'onClose';

    const swalConfig = {
        title: i18n.are_you_sure || 'Apakah Anda Yakin?',
        text: message,
        icon: 'warning',
        showCancelButton: true,
        reverseButtons: true,
        scrollbarPadding: false,
        heightAuto: false,
        confirmButtonText: isDanger ? (i18n.confirm_delete || 'Ya, Hapus') : (i18n.confirm_proceed || 'Ya, Lanjutkan'),
        cancelButtonText: i18n.cancel || 'Batal',
        customClass: {
            confirmButton: isDanger ? 'btn btn-danger rounded-pill px-4' : 'btn btn-primary rounded-pill px-4',
            cancelButton: 'btn btn-outline-secondary rounded-pill px-4 me-2'
        },
        buttonsStyling: false
    };
    swalConfig[closeProp] = function() {
        if (typeof window.purgeOrphanedBackdrops === 'function') {
            window.purgeOrphanedBackdrops();
        }
    };

    Swal.fire(swalConfig).then(function(result) {
        if (result.isConfirmed) {
            if (arg !== undefined && arg !== null) {
                Array.isArray(arg) ? wire[method](...arg) : wire[method](arg);
            } else {
                wire[method]();
            }
        }
    });
};

window.confirmActionArgs = function(wire, method, message = 'Yakin ingin melanjutkan tindakan ini?', isDanger = true, ...args) {
    return window.confirmAction(wire, method, args, message, isDanger);
};

window.swalConfirmAction = window.confirmAction;

window.swalConfirm = function(target, message = '', isDanger = true, extraMessage = '', extraIsDanger = true) {
    const i18n = (typeof window !== 'undefined' && window.__i18n) ? window.__i18n : {};
    const defaultMsg = i18n.are_you_sure || 'Yakin ingin melanjutkan tindakan ini?';
    const resolvedMessage = message || defaultMsg;

    if (typeof target === 'function') {
        if (typeof Swal === 'undefined') {
            if (window.toastMagic && typeof window.toastMagic.warning === 'function') {
                window.toastMagic.warning('Konfirmasi Tidak Tersedia', resolvedMessage);
            }
            return;
        }
        const isSwal10Plus = typeof Swal.version === 'string' && !Swal.version.startsWith('9.');
        const closeProp = isSwal10Plus ? 'didClose' : 'onClose';

        const swalConfig = {
            title: i18n.are_you_sure || 'Apakah Anda Yakin?',
            text: resolvedMessage,
            icon: 'warning',
            showCancelButton: true,
            reverseButtons: true,
            scrollbarPadding: false,
            heightAuto: false,
            confirmButtonText: isDanger ? (i18n.confirm_delete || 'Ya, Hapus') : (i18n.confirm_proceed || 'Ya, Lanjutkan'),
            cancelButtonText: i18n.cancel || 'Batal',
            customClass: {
                confirmButton: isDanger ? 'btn btn-danger rounded-pill px-4' : 'btn btn-primary rounded-pill px-4',
                cancelButton: 'btn btn-outline-secondary rounded-pill px-4 me-2'
            },
            buttonsStyling: false
        };
        swalConfig[closeProp] = function() {
            if (typeof window.purgeOrphanedBackdrops === 'function') {
                window.purgeOrphanedBackdrops();
            }
        };

        Swal.fire(swalConfig).then(function(result) {
            if (result.isConfirmed) {
                target();
            }
        });
    } else if (target && typeof target === 'object' && typeof message === 'string') {
        // Overload: swalConfirm($wire, 'deleteService', '8', 'Pesan...', true)
        window.confirmAction(target, message, isDanger, extraMessage || defaultMsg, extraIsDanger);
    }
};

window.confirmBulkAction = function(wire, message = '') {
    const i18n = (typeof window !== 'undefined' && window.__i18n) ? window.__i18n : {};
    const resolvedMessage = message || i18n.are_you_sure || 'Yakin ingin memproses data yang dipilih?';
    if (wire && wire.bulkAction) {
        window.confirmAction(wire, 'bulkButton', null, resolvedMessage, true);
    } else if (wire && typeof wire.bulkButton === 'function') {
        wire.bulkButton();
    }
};

// Global Livewire SweetAlert Dispatch Listeners (100% CSP Safe)
if (typeof window !== 'undefined' && !window.__swalConfirmListenersInstalled) {
    window.__swalConfirmListenersInstalled = true;

    window.addEventListener('swal:confirm', function(event) {
        const detail = (event.detail && typeof event.detail === 'object' && event.detail.config) 
            ? event.detail 
            : (Array.isArray(event.detail) ? event.detail[0] : (event.detail || {}));
        
        const config = detail.config || {};
        const method = detail.method || '';
        const params = Array.isArray(detail.params) ? detail.params : [];
        const componentId = detail.componentId;
        const i18n = (typeof window !== 'undefined' && window.__i18n) ? window.__i18n : {};

        if (typeof Swal === 'undefined') {
            if (window.toastMagic && typeof window.toastMagic.warning === 'function') {
                window.toastMagic.warning(config.title || i18n.are_you_sure || 'Konfirmasi Tidak Tersedia', config.text || '');
            }
            return;
        }

        const isSwal10Plus = typeof Swal !== 'undefined' && Swal.version && !Swal.version.startsWith('9.');
        const closeProp = isSwal10Plus ? 'didClose' : 'onClose';

        const swalOptions = Object.assign({}, config);
        swalOptions[closeProp] = function() {
            if (typeof window.purgeOrphanedBackdrops === "function") {
                window.purgeOrphanedBackdrops();
            }
        };

        Swal.fire(swalOptions).then(function(res) {
            if (res.isConfirmed) {
                const comp = componentId && window.Livewire ? window.Livewire.find(componentId) : null;
                if (comp && typeof comp.call === 'function') {
                    comp.call(method, ...params);
                } else if (window.Livewire && typeof window.Livewire.dispatch === 'function') {
                    window.Livewire.dispatch(method, ...params);
                }
            }
        });
    });

    window.addEventListener('swal:confirmWithPassword', function(event) {
        const detail = (event.detail && typeof event.detail === 'object' && event.detail.config) 
            ? event.detail 
            : (Array.isArray(event.detail) ? event.detail[0] : (event.detail || {}));
        
        const baseConfig = detail.config || {};
        const method = detail.method || '';
        const params = Array.isArray(detail.params) ? detail.params : [];
        const componentId = detail.componentId;

        const isSwal10Plus = typeof Swal !== 'undefined' && Swal.version && !Swal.version.startsWith('9.');
        const closeProp = isSwal10Plus ? 'didClose' : 'onClose';

        const config = Object.assign({}, baseConfig, {
            preConfirm: function(password) {
                if (!password) {
                    Swal.showValidationMessage('Kata sandi tidak boleh kosong');
                    return false;
                }
                return password;
            }
        });
        config[closeProp] = function() {
            if (typeof window.purgeOrphanedBackdrops === "function") {
                window.purgeOrphanedBackdrops();
            }
        };

        Swal.fire(config).then(function(res) {
            if (res.isConfirmed && res.value) {
                const comp = componentId && window.Livewire ? window.Livewire.find(componentId) : null;
                if (comp && typeof comp.call === 'function') {
                    comp.call('verifyPasswordAndCall', res.value, method, params);
                }
            }
        });
    });
}

window.initSwiperCarousel = function(el, options = {}) {
    if (!el || typeof Swiper === 'undefined') return;
    setTimeout(function() {
        try {
            new Swiper(el, options);
        } catch (e) {
            console.warn('Swiper init error:', e);
        }
    }, 50);
};

// 2. Element Focus Helper
window.focusElement = function(el, delay = 50) {
    if (!el) return;
    if (delay > 0) {
        setTimeout(function() {
            try { el.focus(); if (typeof el.select === 'function') el.select(); } catch (e) {}
        }, delay);
    } else {
        try { el.focus(); if (typeof el.select === 'function') el.select(); } catch (e) {}
    }
};

// 3. Search Bar Toggle & Focus
window.toggleSearchAndFocus = function(data, refInput) {
    if (!data) return;
    data.showSearch = !data.showSearch;
    if (data.showSearch && refInput) {
        window.focusElement(refInput, 100);
    }
};

// 4. Clipboard Copy Helpers
window.copyToClipboardWithFeedback = function(el, text, successClass = 'text-success', duration = 1500) {
    if (navigator.clipboard && text) {
        navigator.clipboard.writeText(text);
        if (el && el.classList) {
            el.classList.add(successClass);
            setTimeout(function() {
                el.classList.remove(successClass);
            }, duration);
        }
    }
};

window.copyTextAndSetCopied = function(data, text, stateKey = 'copied', duration = 2000) {
    if (navigator.clipboard && text) {
        navigator.clipboard.writeText(text);
        if (data) {
            data[stateKey] = true;
            setTimeout(function() {
                data[stateKey] = false;
            }, duration);
        }
    }
};

// 5. Input Length Sync for Dinamis Fields
window.syncInputLength = function(data, refEl, delay = 800) {
    setTimeout(function() {
        if (data && refEl) {
            data.count = (refEl.value || '').length;
        }
    }, delay);
};

// 6. Confirms Password Window Event Handler
window.handlePasswordConfirmed = function(event, confirmableId, spanRef) {
    setTimeout(function() {
        if (event && event.detail && event.detail.id === confirmableId && spanRef) {
            spanRef.dispatchEvent(new CustomEvent('then', { bubbles: false }));
        }
    }, 250);
};

// 7. Storage Center Chart Inits & Renderers
function pollUntilReady(fnCheck, fnExec, delay = 50, retries = 15) {
    setTimeout(function poll() {
        if (fnCheck()) {
            fnExec();
        } else if (retries > 0) {
            retries--;
            setTimeout(poll, 100);
        }
    }, delay);
}

window.initStorageRadialGauge = function(el, percentage, status) {
    if (!el || typeof ApexCharts === 'undefined') return;
    if (el._apexChart) {
        try { el._apexChart.destroy(); } catch (e) {}
        el._apexChart = null;
    }
    el.innerHTML = '';

    let chartColor = '#0971fe';
    if (status === 'Warning') chartColor = '#f59e0b';
    if (status === 'Critical') chartColor = '#ef4444';

    const options = {
        series: [percentage],
        chart: {
            height: 250,
            width: '100%',
            type: 'radialBar',
            offsetY: -10,
            animations: { enabled: true }
        },
        plotOptions: {
            radialBar: {
                startAngle: -135,
                endAngle: 135,
                hollow: { size: '70%', background: 'transparent' },
                track: { background: '#f1f5f9', strokeWidth: '100%' },
                dataLabels: {
                    name: { fontSize: '13px', color: '#64748b', offsetY: -10, show: true, text: 'Terpakai' },
                    value: {
                        offsetY: 5,
                        fontSize: '28px',
                        fontWeight: 800,
                        color: '#1e293b',
                        formatter: function(val) { return val + '%'; }
                    }
                }
            }
        },
        fill: { colors: [chartColor] },
        stroke: { dashArray: 0 },
        labels: ['Terpakai']
    };

    el._apexChart = new ApexCharts(el, options);
    el._apexChart.render();
};

window.initOrphanedBarChart = function(el, categories, counts) {
    if (!el || typeof ApexCharts === 'undefined' || !counts || counts.length === 0) return;
    if (el._apexChart) {
        try { el._apexChart.destroy(); } catch (e) {}
        el._apexChart = null;
    }
    el.innerHTML = '';

    const options = {
        series: [{ name: 'Jumlah Berkas', data: counts }],
        chart: { type: 'bar', height: 160, width: '100%', toolbar: { show: false } },
        colors: ['#f59e0b'],
        plotOptions: { bar: { borderRadius: 4, horizontal: true, barHeight: '40%' } },
        dataLabels: { enabled: true },
        xaxis: { categories: categories },
        grid: { strokeDashArray: 3 }
    };

    el._apexChart = new ApexCharts(el, options);
    el._apexChart.render();
};

window.initUnusedAssetsChart = function(el, categories, counts) {
    if (!el || typeof ApexCharts === 'undefined' || !counts || counts.length === 0) return;
    if (el._apexChart) {
        try { el._apexChart.destroy(); } catch (e) {}
        el._apexChart = null;
    }
    el.innerHTML = '';

    const options = {
        series: [{ name: 'Aset Tak Terpakai', data: counts }],
        chart: { type: 'bar', height: 140, width: '100%', toolbar: { show: false } },
        colors: ['#8b5cf6'],
        plotOptions: { bar: { borderRadius: 4, horizontal: true, barHeight: '45%' } },
        dataLabels: {
            enabled: true,
            formatter: function(val) { return val + ' file'; }
        },
        xaxis: { categories: categories },
        grid: { strokeDashArray: 3 }
    };

    el._apexChart = new ApexCharts(el, options);
    el._apexChart.render();
};

window.initLogFilesChart = function(el, labels, sizes) {
    if (!el || typeof ApexCharts === 'undefined' || !sizes || sizes.length === 0) return;
    if (el._apexChart) {
        try { el._apexChart.destroy(); } catch (e) {}
        el._apexChart = null;
    }
    el.innerHTML = '';

    const options = {
        series: [{ name: 'Ukuran (MB)', data: sizes }],
        chart: { type: 'bar', height: 140, width: '100%', toolbar: { show: false } },
        colors: ['#ef4444'],
        plotOptions: { bar: { borderRadius: 4, horizontal: true, barHeight: '40%' } },
        dataLabels: {
            enabled: true,
            formatter: function(val) { return val + ' MB'; }
        },
        xaxis: { categories: labels }
    };

    el._apexChart = new ApexCharts(el, options);
    el._apexChart.render();
};

window.delayInitStorageRadialGauge = function(el, percentage, status, delay = 50) {
    pollUntilReady(
        () => typeof window.initStorageRadialGauge === 'function' && typeof ApexCharts !== 'undefined',
        () => window.initStorageRadialGauge(el, percentage, status),
        delay
    );
};

window.delayInitOrphanedBarChart = function(el, extensions, counts, delay = 50) {
    pollUntilReady(
        () => typeof window.initOrphanedBarChart === 'function' && typeof ApexCharts !== 'undefined',
        () => window.initOrphanedBarChart(el, extensions, counts),
        delay
    );
};

window.delayInitUnusedAssetsChart = function(el, dirs, counts, delay = 50) {
    pollUntilReady(
        () => typeof window.initUnusedAssetsChart === 'function' && typeof ApexCharts !== 'undefined',
        () => window.initUnusedAssetsChart(el, dirs, counts),
        delay
    );
};

window.delayInitLogFilesChart = function(el, filenames, sizes, delay = 50) {
    pollUntilReady(
        () => typeof window.initLogFilesChart === 'function' && typeof ApexCharts !== 'undefined',
        () => window.initLogFilesChart(el, filenames, sizes),
        delay
    );
};

// 8. Select Element Helper
window.selectElement = function(el, delay = 50) {
    if (!el) return;
    if (delay > 0) {
        setTimeout(function() {
            try { el.select(); } catch (e) {}
        }, delay);
    } else {
        try { el.select(); } catch (e) {}
    }
};

// 9. Dispatch DOM Event Helper
window.dispatchDomEvent = function(eventName, delay = 0) {
    if (delay > 0) {
        setTimeout(function() {
            window.dispatchEvent(new Event(eventName));
        }, delay);
    } else {
        window.dispatchEvent(new Event(eventName));
    }
};

// 10. Filter Panel Close Helper
window.closeWargaFilters = function(data, wire) {
    if (data && typeof data.showFilters !== 'undefined') {
        data.showFilters = false;
    }
    if (wire && typeof wire.set === 'function') {
        wire.set('showFilters', false);
    }
};

// 11. Public Theme Init Helper
window.initPublicTheme = function() {
    if (typeof window.applyPublicTheme === 'function') {
        window.applyPublicTheme(localStorage.getItem('public_theme') || 'blue');
    }
};

// 12. Profile Photo Preview Helper (with Strict Client-Side Image Validation)
window.handlePhotoPreview = function(data, inputEl) {
    if (!inputEl || !inputEl.files || !inputEl.files[0]) return;
    const file = inputEl.files[0];

    const allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
    const allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    const fileName = file.name || '';
    const fileExt = fileName.split('.').pop().toLowerCase();

    // Reject non-image extensions or MIME types immediately (PDF, docs, scripts, executables)
    if (!allowedMimes.includes(file.type) || !allowedExtensions.includes(fileExt)) {
        inputEl.value = '';
        if (data) {
            data.photoName = null;
            data.photoPreview = null;
        }
        const errMsg = 'Format berkas tidak diizinkan! Foto profil hanya boleh bertipe JPG, JPEG, PNG, atau WEBP (dokumen/PDF dan berkas skrip ditolak).';
        if (window.toastMagic && typeof window.toastMagic.error === 'function') {
            window.toastMagic.error('Format Berkas Ditolak', errMsg);
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Format Berkas Ditolak',
                text: errMsg,
                confirmButtonColor: '#6366f1'
            });
        }
        return;
    }

    // Reject files larger than 2MB
    const maxBytes = 2 * 1024 * 1024;
    if (file.size > maxBytes) {
        inputEl.value = '';
        if (data) {
            data.photoName = null;
            data.photoPreview = null;
        }
        const sizeMsg = 'Ukuran berkas terlalu besar! Maksimal ukuran foto profil adalah 2 MB (2.048 KB).';
        if (window.toastMagic && typeof window.toastMagic.error === 'function') {
            window.toastMagic.error('Ukuran Terlalu Besar', sizeMsg);
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Ukuran Terlalu Besar',
                text: sizeMsg,
                confirmButtonColor: '#6366f1'
            });
        }
        return;
    }

    if (data) {
        data.photoName = file.name;
    }
    const reader = new FileReader();
    reader.onload = function(e) {
        if (data) {
            data.photoPreview = e.target.result;
        }
    };
    reader.readAsDataURL(file);
};

// 13. Job Progress Countdown Alpine Component
window.jobProgressCountdown = function(wire, initial = 5) {
    return {
        countdown: initial,
        init() {
            const self = this;
            const timer = setInterval(function() {
                if (self.countdown > 1) {
                    self.countdown--;
                } else {
                    clearInterval(timer);
                    if (wire && typeof wire.clearJobProgress === 'function') {
                        wire.clearJobProgress();
                    }
                }
            }, 1000);
        }
    };
};

// 14. Table Select2 Filter Alpine Component
window.tableSelect2Filter = function(config) {
    return {
        init() {
            const self = this;
            this.$nextTick(function() {
                if (typeof $ === 'undefined' || !self.$el) return;
                const $select = $(self.$el);
                $select.select2({
                    dropdownCssClass: 'sm',
                    allowClear: true,
                    placeholder: config.placeholder || 'Pilih...'
                }).on('change', function(e) {
                    if (config.client) {
                        if (self.$data && self.$data.clientSearch) {
                            self.$data.clientSearch[config.key] = e.target.value;
                        }
                    } else if (self.$wire) {
                        self.$wire.set(config.modelKey, e.target.value, false);
                    }
                });

                if (config.client) {
                    if (self.$data && self.$data.clientSearch && self.$data.clientSearch[config.key]) {
                        $select.val(self.$data.clientSearch[config.key]).trigger('change.select2');
                    }
                } else if (config.initialValue) {
                    $select.val(config.initialValue).trigger('change.select2');
                }
            });
        }
    };
};

// 15. Searchable Select Alpine Component
window.searchableSelect = function(config) {
    return {
        open: false,
        search: '',
        value: config.value,
        options: config.options || [],
        highlightedIndex: -1,
        get filteredOptions() {
            if (!this.search || !this.search.trim()) return this.options;
            const term = this.search.toLowerCase();
            return this.options.filter(function(opt) {
                return (opt.label || '').toLowerCase().indexOf(term) !== -1;
            });
        },
        get selectedLabel() {
            const self = this;
            const found = this.options.find(function(opt) {
                return String(opt.value) === String(self.value);
            });
            return found ? found.label : '';
        },
        isSelected(opt) {
            if (!opt) return false;
            return String(opt.value) === String(this.value);
        },
        select(opt) {
            this.value = opt.value;
            this.open = false;
            this.search = '';
            this.highlightedIndex = -1;
        },
        clear() {
            this.value = '';
            this.search = '';
            this.highlightedIndex = -1;
        },
        toggle() {
            if (config.disabled) return;
            this.open = !this.open;
            if (this.open) {
                const self = this;
                this.$nextTick(function() {
                    if (self.$refs.searchInput) {
                        self.$refs.searchInput.focus();
                    }
                });
            }
        },
        highlightNext() {
            const list = this.filteredOptions;
            if (list.length === 0) return;
            this.highlightedIndex = (this.highlightedIndex + 1) % list.length;
        },
        highlightPrev() {
            const list = this.filteredOptions;
            if (list.length === 0) return;
            this.highlightedIndex = (this.highlightedIndex - 1 + list.length) % list.length;
            this.scrollHighlighted();
        },
        selectHighlighted() {
            const list = this.filteredOptions;
            if (this.highlightedIndex >= 0 && this.highlightedIndex < list.length) {
                this.select(list[this.highlightedIndex]);
            }
        },
        scrollHighlighted() {
            const self = this;
            this.$nextTick(function() {
                const el = self.$refs.optionsList?.children?.[self.highlightedIndex];
                if (el && typeof el.scrollIntoView === 'function') {
                    el.scrollIntoView({ block: 'nearest' });
                }
            });
        }
    };
};

// 16. Show Bootstrap Modal on Custom Window Event
window.showBootstrapModalOnEvent = function(event, targetModalId, elementId) {
    if (event && event.detail === targetModalId && typeof bootstrap !== 'undefined') {
        const el = document.getElementById(elementId);
        if (el) {
            const modal = bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
            modal.show();
        }
    }
};

window.showBootstrapModal = function(id) {
    const el = typeof id === 'string' ? document.getElementById(id) : id;
    if (el) {
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            const modal = bootstrap.Modal.getOrCreateInstance(el);
            modal.show();
        } else if (typeof $ !== 'undefined') {
            $(el).modal('show');
        }
    }
};

window.hideBootstrapModal = function(id) {
    const el = typeof id === 'string' ? document.getElementById(id) : id;
    if (el) {
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            const modal = bootstrap.Modal.getInstance(el);
            if (modal) modal.hide();
        } else if (typeof $ !== 'undefined') {
            $(el).modal('hide');
        }
    }
};

// 17. CSP-Safe Search Bar Close & Clear
window.clearSearchAndClose = function(data, wire, prop = 'textSearch') {
    if (data && typeof data === 'object') {
        data.showSearch = false;
    }
    if (wire && typeof wire.set === 'function') {
        wire.set(prop, '');
    }
};

// 18. CSP-Safe Repeatable Form Section Helper
window.prepareNewFormSection = function(sectionKey) {
    if (!sectionKey) return;
    window.dispatchEvent(new CustomEvent('collapse-all-sections', {
        detail: { key: sectionKey }
    }));
    window.__lastAddedSection = { key: sectionKey };
};

// 19. CSP-Safe File Drop Upload Helper
window.handleDroppedWireFile = function(data, wire, event, prop, flagKey = 'isDropping') {
    if (data && typeof data === 'object' && flagKey) {
        data[flagKey] = false;
    }
    const file = event && event.dataTransfer && event.dataTransfer.files ? event.dataTransfer.files[0] : null;
    if (file && wire && typeof wire.upload === 'function') {
        wire.upload(prop, file);
    }
};

// 20. CSP-Safe Client Column Filter Clear Helper
window.clearColumnFilter = function(data, key, inputId) {
    if (data && data.clientSearch) {
        data.clientSearch[key] = '';
    }
    if (inputId) {
        const el = document.getElementById(inputId);
        if (el && typeof window.$ !== 'undefined') {
            window.$(el).val('').trigger('change.select2');
        } else if (el) {
            el.value = '';
        }
    }
};

// 21. CSP-Safe Modal Close Helper (falls back to dispatching close-modal)
window.safeCloseModal = function(data, dispatchFn, modalId = null) {
    if (modalId && typeof dispatchFn === 'function') {
        dispatchFn('close-modal', modalId);
        return;
    }
    if (data && typeof data.closeModal === 'function') {
        data.closeModal();
        return;
    }
    if (typeof dispatchFn === 'function') {
        dispatchFn('close-modal');
    } else {
        window.dispatchEvent(new CustomEvent('close-modal', { detail: modalId ? { id: modalId } : {} }));
    }
};

// 22. CSP-Safe Alpine.data Components
window.jetstreamBanner = function(config = {}) {
    return {
        show: config.show !== undefined ? Boolean(config.show) : true,
        style: config.style || 'success',
        message: config.message || '',
        handleBannerMessage(event) {
            const detail = event && event.detail ? event.detail : {};
            this.style = detail.style || 'success';
            this.message = detail.message || '';
            this.show = true;
        },
        dismiss() {
            this.show = false;
        }
    };
};

window.dinamisCharCounter = function(model) {
    return {
        count: 0,
        init() {
            if (this.$wire && typeof this.$wire.get === 'function' && model) {
                const val = this.$wire.get(model);
                this.count = (val !== null && val !== undefined) ? String(val).length : 0;
            }
        }
    };
};

window.fileUploadsDropzone = function(initialFileName = null) {
    return {
        uploading: false,
        progress: 0,
        isDragging: false,
        fileName: initialFileName,
        onUploadStart() {
            this.uploading = true;
        },
        onUploadFinish() {
            this.uploading = false;
            this.progress = 0;
        },
        onUploadError() {
            this.uploading = false;
        },
        onUploadProgress(event) {
            this.progress = event && event.detail && event.detail.progress !== undefined ? event.detail.progress : 0;
        },
        onFileChange(event) {
            const files = event && event.target ? event.target.files : null;
            if (files && files[0]) {
                this.fileName = files[0].name;
            }
        },
        onDropFiles(event, inputRef) {
            this.isDragging = false;
            const dt = event && event.dataTransfer ? event.dataTransfer : null;
            if (!inputRef || !dt || !dt.files) return;
            inputRef.files = dt.files;
            inputRef.dispatchEvent(new Event('change', { bubbles: true }));
        }
    };
};

window.columnFlatpickrFilter = function(config = {}) {
    return {
        init() {
            const self = this;
            const el = this.$el;
            let attempts = 0;
            const checkFp = setInterval(function() {
                attempts++;
                if (typeof window.flatpickr !== 'undefined') {
                    clearInterval(checkFp);
                    if (el._flatpickr) return;
                    window.flatpickr(el, {
                        mode: 'range',
                        dateFormat: 'Y-m-d',
                        onChange: function(_selectedDates, dateStr) {
                            if (config.client) {
                                if (self.$data && self.$data.clientSearch && config.key) {
                                    self.$data.clientSearch[config.key] = dateStr;
                                }
                            } else if (self.$wire && config.modelKey) {
                                self.$wire.set(config.modelKey, dateStr, false);
                            }
                        }
                    });
                } else if (attempts > 80) {
                    clearInterval(checkFp);
                }
            }, 50);
        }
    };
};

window.sharedConfirmationModal = function(modalId) {
    return {
        open: false,
        handleOpen(event) {
            if (event && event.detail === modalId) {
                this.open = true;
            }
        },
        handleClose(event) {
            if (event && event.detail === modalId) {
                this.open = false;
            }
        }
    };
};

window.queueExceptionModal = function() {
    return {
        activeModalTab: 'trace',
        openExceptionModal() {
            this.activeModalTab = 'trace';
            window.showBootstrapModal('exceptionModal');
        },
        closeExceptionModal() {
            window.hideBootstrapModal('exceptionModal');
        }
    };
};

window.schedulerOutputModal = function() {
    return {
        commandTitle: '',
        outputText: '',
        openOutputModal(event) {
            const detail = event && event.detail ? event.detail : {};
            this.commandTitle = detail.command || '';
            this.outputText = detail.output || '';
            window.showBootstrapModal(this.$el);
        }
    };
};

window.tableToolbarSearch = function(wire, modelName, initialShow) {
    return {
        showSearch: Boolean(initialShow),
        toggleSearch() {
            this.showSearch = !this.showSearch;
            if (this.showSearch) {
                this.$nextTick(() => {
                    if (this.$refs.tableSearchInput) {
                        this.$refs.tableSearchInput.focus();
                    }
                });
            }
        },
        clearAndCloseSearch() {
            this.showSearch = false;
            if (wire && typeof wire.set === 'function' && modelName) {
                wire.set(modelName, '');
            }
        }
    };
};

// 23. Global Delegated CSP-Safe Event Listeners (Zero Inline HTML on* Attributes)
if (typeof document !== 'undefined' && !window.__cspDomDelegationBound) {
    window.__cspDomDelegationBound = true;

    const ALLOWED_CSP_CLICK_CALLS = new Set([
        'closeImagePreview',
        'toggleNotificationChime',
        'toggleTheme',
    ]);

    document.addEventListener('click', function(event) {
        const target = event.target;
        if (!target || typeof target.closest !== 'function') return;

        // 1. Submit closest form (e.g. Logout links)
        const submitFormEl = target.closest('[data-csp-submit-closest-form]');
        if (submitFormEl) {
            event.preventDefault();
            const form = submitFormEl.closest('form');
            if (form) form.submit();
            return;
        }

        // 2. Proxy click to target element by ID (e.g. hidden file inputs)
        const clickTargetEl = target.closest('[data-csp-click-target]');
        if (clickTargetEl) {
            const targetId = clickTargetEl.getAttribute('data-csp-click-target');
            if (targetId) {
                const inputEl = document.getElementById(targetId);
                if (inputEl) inputEl.click();
            }
            return;
        }

        // 3. Dispatch CustomEvent on window
        const dispatchEl = target.closest('[data-csp-dispatch]');
        if (dispatchEl) {
            const eventName = dispatchEl.getAttribute('data-csp-dispatch');
            if (eventName) {
                window.dispatchEvent(new CustomEvent(eventName));
            }
            return;
        }

        // 4. Smooth scroll to top
        const scrollTopEl = target.closest('[data-csp-scroll-top]');
        if (scrollTopEl) {
            event.preventDefault();
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }

        // 5. Native date picker showPicker
        const selfPickerEl = target.closest('[data-csp-show-picker="self"]');
        if (selfPickerEl) {
            if (typeof selfPickerEl.showPicker === 'function') {
                try { selfPickerEl.showPicker(); } catch (e) {}
            }
            event.stopPropagation();
            return;
        }

        const childPickerEl = target.closest('[data-csp-show-picker="child"]');
        if (childPickerEl) {
            const inputEl = childPickerEl.querySelector('input');
            if (inputEl && typeof inputEl.showPicker === 'function') {
                try { inputEl.showPicker(); } catch (e) {}
            } else if (inputEl) {
                inputEl.focus();
            }
            return;
        }

        // 6. Theme toggle fallback when Alpine is not loaded
        const themeFallbackEl = target.closest('[data-csp-theme-toggle-fallback]');
        if (themeFallbackEl && !window.Alpine && typeof window.toggleThemeWithWave === 'function') {
            event.preventDefault();
            window.toggleThemeWithWave(event);
            return;
        }

        // 7. Allowlisted named click handlers
        const callEl = target.closest('[data-csp-call]');
        if (callEl) {
            const fnName = callEl.getAttribute('data-csp-call');
            if (fnName && ALLOWED_CSP_CLICK_CALLS.has(fnName) && typeof window[fnName] === 'function') {
                window[fnName](callEl, event);
            }
        }
    });

    document.addEventListener('submit', function(event) {
        const form = event.target;
        if (form && form.hasAttribute && form.hasAttribute('data-csp-prevent-submit')) {
            event.preventDefault();
        }
    });

    document.addEventListener('change', function(event) {
        const el = event.target;
        if (!el || !el.getAttribute) return;

        const fnName = el.getAttribute('data-csp-call-change');
        if (fnName && ALLOWED_CSP_CLICK_CALLS.has(fnName) && typeof window[fnName] === 'function') {
            window[fnName](el, event);
        }
    });

    // Delegated header fullscreen toggle (replaces legacy Trezo custom.js)
    document.addEventListener('click', function(event) {
        const fsBtn = event.target && event.target.closest ? event.target.closest('#fullscreen-button, .fullscreen-btn') : null;
        if (!fsBtn) return;

        event.preventDefault();
        const isFullscreen = Boolean(
            document.fullscreenElement ||
            document.webkitFullscreenElement ||
            document.mozFullScreenElement ||
            document.msFullscreenElement
        );

        if (!isFullscreen) {
            const el = document.documentElement;
            if (el.requestFullscreen) {
                el.requestFullscreen().catch(() => {});
            } else if (el.webkitRequestFullscreen) {
                el.webkitRequestFullscreen();
            } else if (el.mozRequestFullScreen) {
                el.mozRequestFullScreen();
            } else if (el.msRequestFullscreen) {
                el.msRequestFullscreen();
            }
        } else {
            if (document.exitFullscreen) {
                document.exitFullscreen().catch(() => {});
            } else if (document.webkitExitFullscreen) {
                document.webkitExitFullscreen();
            } else if (document.mozCancelFullScreen) {
                document.mozCancelFullScreen();
            } else if (document.msExitFullscreen) {
                document.msExitFullscreen();
            }
        }
    });

    document.addEventListener('fullscreenchange', function() {
        const active = Boolean(document.fullscreenElement);
        document.querySelectorAll('#fullscreen-button, .fullscreen-btn').forEach(function(btn) {
            btn.classList.toggle('active', active);
            const icon = btn.querySelector('.material-symbols-outlined');
            if (icon) {
                icon.textContent = active ? 'fullscreen_exit' : 'fullscreen';
            }
        });
    });

    // Capture-phase image error fallback (replaces inline onerror)
    document.addEventListener('error', function(event) {
        const img = event.target;
        if (!img || img.tagName !== 'IMG' || !img.hasAttribute('data-csp-img-fallback-icon')) return;
        const iconName = img.getAttribute('data-csp-img-fallback-icon') || 'ni-img';
        const parent = img.parentElement;
        if (parent && /^[a-z0-9-]+$/i.test(iconName)) {
            const icon = document.createElement('em');
            icon.className = 'icon ni ' + iconName + ' text-muted fs-18px';
            parent.replaceChildren(icon);
        }
    }, true);
}
