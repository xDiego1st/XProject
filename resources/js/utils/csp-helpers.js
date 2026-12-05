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
        if (confirm(message)) {
            if (arg !== undefined && arg !== null) {
                Array.isArray(arg) ? wire[method](...arg) : wire[method](arg);
            } else {
                wire[method]();
            }
        }
        return;
    }

    Swal.fire({
        title: 'Apakah Anda Yakin?',
        text: message,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: isDanger ? 'Ya, Hapus' : 'Ya, Lanjutkan',
        cancelButtonText: 'Batal',
        customClass: {
            confirmButton: isDanger ? 'btn btn-danger' : 'btn btn-primary',
            cancelButton: 'btn btn-light ms-1'
        },
        buttonsStyling: false
    }).then(function(result) {
        if (result.isConfirmed) {
            if (arg !== undefined && arg !== null) {
                Array.isArray(arg) ? wire[method](...arg) : wire[method](arg);
            } else {
                wire[method]();
            }
        }
    });
};

window.swalConfirmAction = window.confirmAction;

window.swalConfirm = function(target, message = 'Yakin ingin melanjutkan tindakan ini?', isDanger = true, extraMessage = '', extraIsDanger = true) {
    if (typeof target === 'function') {
        if (typeof Swal === 'undefined') {
            if (confirm(message)) target();
            return;
        }
        Swal.fire({
            title: 'Apakah Anda Yakin?',
            text: message,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: isDanger ? 'Ya, Hapus' : 'Ya, Lanjutkan',
            cancelButtonText: 'Batal',
            customClass: {
                confirmButton: isDanger ? 'btn btn-danger' : 'btn btn-primary',
                cancelButton: 'btn btn-light ms-1'
            },
            buttonsStyling: false
        }).then(function(result) {
            if (result.isConfirmed) {
                target();
            }
        });
    } else if (target && typeof target === 'object' && typeof message === 'string') {
        // Overload: swalConfirm($wire, 'deleteService', '8', 'Pesan...', true)
        window.confirmAction(target, message, isDanger, extraMessage || 'Yakin ingin melanjutkan tindakan ini?', extraIsDanger);
    }
};

window.confirmBulkAction = function(wire, message = 'Yakin ingin memproses data yang dipilih?') {
    if (wire && wire.bulkAction) {
        window.confirmAction(wire, 'bulkButton', null, message, true);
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

        if (typeof Swal === 'undefined') {
            if (confirm(config.text || config.title || 'Apakah Anda yakin?')) {
                const comp = componentId && window.Livewire ? window.Livewire.find(componentId) : null;
                if (comp && typeof comp.call === 'function') {
                    comp.call(method, ...params);
                }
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
        if (typeof window.ToastMagic !== 'undefined') {
            window.ToastMagic.show(errMsg, 'error');
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Format Berkas Ditolak',
                text: errMsg,
                confirmButtonColor: '#6366f1'
            });
        } else {
            alert(errMsg);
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
        if (typeof window.ToastMagic !== 'undefined') {
            window.ToastMagic.show(sizeMsg, 'error');
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Ukuran Terlalu Besar',
                text: sizeMsg,
                confirmButtonColor: '#6366f1'
            });
        } else {
            alert(sizeMsg);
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
