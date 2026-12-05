/**
 * Select2 Field Alpine Component
 * Integrates Select2 jQuery plugin with Livewire 3/4 CSP Evaluator safely.
 */
export function select2Field({ model, label = '', placeholder = '', tags = false, multiple = false, allowClear = null, isLive = true }) {
    return {
        isInternalChange: false,
        _mounted: false,
        _retryTimer: null,
        _handlers: {},

        init() {
            const getJq = () => window.jQuery || window.$;
            const selectEl = this.$refs.select;
            if (!selectEl) {
                return;
            }

            const isMultiple = Boolean(multiple || selectEl.multiple);
            const resolvedAllowClear = isMultiple
                ? false
                : (allowClear !== null && allowClear !== undefined ? Boolean(allowClear) : true);
            const cleanLabel = String(label || '').trim();
            const defaultPlaceholder = /^pilih\s/i.test(cleanLabel) ? `${cleanLabel}...` : `Pilih ${cleanLabel}`;
            const placeholderText = String(placeholder || selectEl.getAttribute('data-placeholder') || defaultPlaceholder);

            const normalizeMulti = (val) => {
                if (Array.isArray(val)) {
                    return val
                        .map((v) => (v === null || v === undefined ? '' : String(v)))
                        .filter((v) => v !== '');
                }
                if (val !== null && val !== undefined && String(val) !== '') {
                    return [String(val)];
                }
                return [];
            };

            const arraysEqual = (a, b) => a.length === b.length && a.every((v, i) => v === b[i]);

            const getEl = () => {
                const jq = getJq();
                return jq ? jq(selectEl) : null;
            };

            const getSelect2Options = () => {
                const el = getEl();
                const dropdownParent = el ? el.closest('.modal') : null;
                const opts = {
                    width: '100%',
                    dropdownAutoWidth: false,
                    minimumResultsForSearch: 0,
                    placeholder: placeholderText,
                    allowClear: resolvedAllowClear,
                    closeOnSelect: !isMultiple,
                    tags: Boolean(tags),
                };
                if (dropdownParent && dropdownParent.length) {
                    opts.dropdownParent = dropdownParent;
                }
                return opts;
            };

            const syncValFromLivewire = (newVal) => {
                if (newVal && typeof newVal.then === 'function') {
                    newVal.then((resolved) => syncValFromLivewire(resolved));
                    return;
                }

                const el = getEl();
                if (!el || !el.length) {
                    return;
                }

                if (isMultiple) {
                    const targetArr = normalizeMulti(newVal);
                    const currentArr = normalizeMulti(el.val());

                    if (!arraysEqual(currentArr, targetArr)) {
                        this.isInternalChange = true;
                        if (tags) {
                            targetArr.forEach((itemVal) => {
                                if (itemVal !== '' && el.find('option[value="' + CSS.escape(itemVal) + '"]').length === 0) {
                                    el.append(new Option(itemVal, itemVal, true, true));
                                }
                            });
                        }
                        el.val(targetArr).trigger('change.select2');
                        setTimeout(() => {
                            this.isInternalChange = false;
                        }, 60);
                    }
                    return;
                }

                const targetVal = (newVal === undefined || newVal === null) ? '' : String(newVal);
                const rawCurrent = el.val();
                const currentVal = (rawCurrent === undefined || rawCurrent === null) ? '' : String(rawCurrent);

                if (currentVal !== targetVal) {
                    this.isInternalChange = true;
                    if (targetVal !== '' && el.find('option[value="' + CSS.escape(targetVal) + '"]').length === 0) {
                        el.append(new Option(targetVal, targetVal, true, true));
                    }
                    el.val(targetVal).trigger('change.select2');
                    setTimeout(() => {
                        this.isInternalChange = false;
                    }, 60);
                }
            };

            const mountSelect2 = (attempt = 0) => {
                if (!this.$refs.select || !document.body.contains(this.$refs.select)) {
                    return;
                }

                const jq = getJq();
                if (!jq || !jq.fn || typeof jq.fn.select2 !== 'function') {
                    if (attempt < 40) {
                        this._retryTimer = setTimeout(() => mountSelect2(attempt + 1), 50);
                    }
                    return;
                }

                const el = jq(this.$refs.select);
                if (!this._mounted) {
                    if (el.hasClass('select2-hidden-accessible')) {
                        try {
                            el.select2('destroy');
                        } catch (e) {}
                    }
                    el.select2(getSelect2Options());
                } else if (!el.hasClass('select2-hidden-accessible')) {
                    el.select2(getSelect2Options());
                }

                if (!this._mounted) {
                    this._mounted = true;
                    let clearSyncPending = false;

                    el.off('.select2Field')
                        .on('select2:unselecting.select2Field select2:clearing.select2Field', () => {
                            el.data('s2-unselecting', true);
                        })
                        .on('select2:opening.select2Field', (e) => {
                            if (el.data('s2-unselecting')) {
                                el.removeData('s2-unselecting');
                                e.preventDefault();
                            }
                        })
                        .on('select2:clear.select2Field', () => {
                            if (this.isInternalChange) {
                                return;
                            }
                            clearSyncPending = true;
                            setTimeout(() => {
                                clearSyncPending = false;
                            }, 80);
                            try {
                                this.$wire.set(model, isMultiple ? [] : '', Boolean(isLive));
                            } catch (e) {}
                        })
                        .on('change.select2Field', () => {
                            if (this.isInternalChange || clearSyncPending) {
                                return;
                            }
                            try {
                                if (isMultiple) {
                                    this.$wire.set(model, normalizeMulti(el.val()), Boolean(isLive));
                                } else {
                                    const val = el.val();
                                    this.$wire.set(model, (val === null || val === undefined) ? '' : String(val), Boolean(isLive));
                                }
                            } catch (e) {}
                        });
                }

                try {
                    syncValFromLivewire(this.$wire.get(model));
                } catch (e) {}
            };

            this._retryTimer = setTimeout(() => mountSelect2(0), 25);

            const handleReinit = () => {
                setTimeout(() => mountSelect2(0), 60);
            };

            const handleScrollError = () => {
                const el = getEl();
                if (el && el.hasClass('select2-hidden-accessible')) {
                    el.select2('close');
                }
            };

            const handleSyncValues = () => {
                try {
                    syncValFromLivewire(this.$wire.get(model));
                } catch (e) {}
            };

            const handleRefreshDynamic = (e) => {
                const detail = Array.isArray(e.detail) ? e.detail[0] : e.detail;
                if (!detail || detail.model !== model) {
                    return;
                }

                const jq = getJq();
                if (!jq || !jq.fn || typeof jq.fn.select2 !== 'function') {
                    return;
                }

                const el = jq(selectEl);
                const { options, selectedValue } = detail;

                if (el.hasClass('select2-hidden-accessible')) {
                    el.select2('destroy');
                }

                el.empty();
                if (!isMultiple) {
                    el.append(new Option('', '', false, false));
                }

                if (options && typeof options === 'object') {
                    const optList = Array.isArray(options) ? options : Object.values(options);
                    optList.forEach((opt) => {
                        const val = (opt && typeof opt === 'object')
                            ? (opt.value !== undefined ? opt.value : (opt.id !== undefined ? opt.id : opt))
                            : opt;
                        const txt = (opt && typeof opt === 'object')
                            ? (opt.label !== undefined ? opt.label : (opt.name !== undefined ? opt.name : val))
                            : opt;
                        if (isMultiple && (val === null || val === undefined || String(val) === '')) {
                            return;
                        }
                        el.append(new Option(txt, val));
                    });
                }

                el.select2(getSelect2Options());

                this.isInternalChange = true;
                if (isMultiple) {
                    const targetArr = normalizeMulti(selectedValue);
                    if (tags) {
                        targetArr.forEach((itemVal) => {
                            if (el.find('option[value="' + CSS.escape(itemVal) + '"]').length === 0) {
                                el.append(new Option(itemVal, itemVal, true, true));
                            }
                        });
                    }
                    el.val(targetArr).trigger('change.select2');
                } else if (selectedValue !== undefined && selectedValue !== null && selectedValue !== '') {
                    const targetVal = String(selectedValue);
                    if (el.find('option[value="' + CSS.escape(targetVal) + '"]').length === 0) {
                        el.append(new Option(targetVal, targetVal, true, true));
                    }
                    el.val(targetVal).trigger('change.select2');
                } else {
                    el.val('').trigger('change.select2');
                }

                setTimeout(() => {
                    this.isInternalChange = false;
                }, 60);
            };

            this._handlers = {
                scrollError: handleScrollError,
                reinit: handleReinit,
                syncValues: handleSyncValues,
                refreshDynamic: handleRefreshDynamic,
            };

            window.addEventListener('scroll-to-validation-error', handleScrollError);
            window.addEventListener('reinitselect2', handleReinit);
            window.addEventListener('reinitSelect2', handleReinit);
            window.addEventListener('select2:sync-values', handleSyncValues);
            window.addEventListener('reset-filter-select2', handleSyncValues);
            window.addEventListener('refreshDynamicSelectbox2', handleRefreshDynamic);

            if (this.$wire && typeof this.$wire.$watch === 'function') {
                try {
                    this._unwatch = this.$wire.$watch(model, (val) => {
                        syncValFromLivewire(val);
                    });
                } catch (e) {}
            }
        },

        destroy() {
            if (this._retryTimer) {
                clearTimeout(this._retryTimer);
                this._retryTimer = null;
            }
            if (typeof this._unwatch === 'function') {
                try { this._unwatch(); } catch (e) {}
                this._unwatch = null;
            }

            if (this._handlers.scrollError) {
                window.removeEventListener('scroll-to-validation-error', this._handlers.scrollError);
            }
            if (this._handlers.reinit) {
                window.removeEventListener('reinitselect2', this._handlers.reinit);
                window.removeEventListener('reinitSelect2', this._handlers.reinit);
            }
            if (this._handlers.syncValues) {
                window.removeEventListener('select2:sync-values', this._handlers.syncValues);
                window.removeEventListener('reset-filter-select2', this._handlers.syncValues);
            }
            if (this._handlers.refreshDynamic) {
                window.removeEventListener('refreshDynamicSelectbox2', this._handlers.refreshDynamic);
            }

            try {
                const jq = window.jQuery || window.$;
                if (jq && this.$refs.select) {
                    const el = jq(this.$refs.select);
                    el.off('.select2Field');
                    if (el.hasClass('select2-hidden-accessible')) {
                        el.select2('destroy');
                    }
                }
            } catch (e) {}
        }
    };
}
