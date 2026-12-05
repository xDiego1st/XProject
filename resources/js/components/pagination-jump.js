export function paginationJump(currentPage = 1, lastPage = 1, pageName = 'page') {
    return {
        open: false,
        search: '',
        currentPage: Number(currentPage) || 1,
        lastPage: Number(lastPage) || 1,
        pageName: String(pageName || 'page'),

        toggleDropdown() {
            this.open = !this.open;
            if (this.open) {
                this.search = '';
                this.$nextTick(() => {
                    if (this.$refs.searchInput) {
                        this.$refs.searchInput.focus();
                    }
                });
            }
        },

        closeDropdown() {
            this.open = false;
        },

        get filteredPages() {
            const q = String(this.search || '').trim();
            const results = [];
            const maxItems = 60;

            if (!q) {
                let start = 1;
                let end = Math.min(this.lastPage, maxItems);
                if (this.currentPage > 30 && this.lastPage > maxItems) {
                    start = Math.max(1, this.currentPage - 25);
                    end = Math.min(this.lastPage, start + maxItems - 1);
                }
                for (let i = start; i <= end; i++) {
                    results.push(i);
                }
                return results;
            }

            for (let i = 1; i <= this.lastPage; i++) {
                if (String(i).includes(q)) {
                    results.push(i);
                    if (results.length >= maxItems) {
                        break;
                    }
                }
            }

            return results;
        },

        get hasNoResults() {
            return this.filteredPages.length === 0;
        },

        isCurrentPage(p) {
            return Number(p) === this.currentPage;
        },

        itemClass(p) {
            return Number(p) === this.currentPage ? 'is-active' : '';
        },

        goToPage(p) {
            this.open = false;
            this.search = '';
            if (this.$wire && typeof this.$wire.gotoPage === 'function') {
                this.$wire.gotoPage(p, this.pageName);
            }
        },

        selectOnEnter() {
            const q = String(this.search || '').trim();
            const num = parseInt(q, 10);
            if (!Number.isNaN(num) && num >= 1 && num <= this.lastPage) {
                this.goToPage(num);
                return;
            }
            const list = this.filteredPages;
            if (list.length > 0) {
                this.goToPage(list[0]);
            }
        },
    };
}

export function paginationPerPageSelect(modelName = 'perPage', initialVal = 10) {
    return {
        _retryTimer: null,
        _internal: false,
        init() {
            const mount = (attempt = 0) => {
                const selectEl = this.$refs.select;
                if (!selectEl || !document.body.contains(selectEl)) {
                    return;
                }

                const jq = window.jQuery || window.$;
                if (!jq || !jq.fn || typeof jq.fn.select2 !== 'function') {
                    if (attempt < 40) {
                        this._retryTimer = setTimeout(() => mount(attempt + 1), 50);
                    }
                    return;
                }

                const $el = jq(selectEl);
                if ($el.hasClass('select2-hidden-accessible')) {
                    try {
                        $el.select2('destroy');
                    } catch (e) {}
                }

                $el.select2({
                    width: '112px',
                    dropdownAutoWidth: false,
                    minimumResultsForSearch: 0,
                    allowClear: false,
                    dropdownCssClass: 'custom-pag-s2-dropdown',
                });

                this._internal = true;
                $el.val(String(initialVal)).trigger('change.select2');
                setTimeout(() => {
                    this._internal = false;
                }, 50);

                $el.off('.pagPerPage').on('change.pagPerPage', () => {
                    if (this._internal) {
                        return;
                    }
                    const val = parseInt(String($el.val() || ''), 10);
                    if (!Number.isNaN(val) && val > 0 && this.$wire && typeof this.$wire.set === 'function') {
                        this.$wire.set(modelName, val);
                    }
                });
            };

            this._retryTimer = setTimeout(() => mount(0), 20);

            if (this.$wire && typeof this.$wire.$watch === 'function') {
                try {
                    this.$wire.$watch(modelName, (newVal) => {
                        const jq = window.jQuery || window.$;
                        if (!jq || !this.$refs.select) {
                            return;
                        }
                        const $el = jq(this.$refs.select);
                        const target = String(newVal || '');
                        if (target && String($el.val()) !== target) {
                            this._internal = true;
                            $el.val(target).trigger('change.select2');
                            setTimeout(() => {
                                this._internal = false;
                            }, 50);
                        }
                    });
                } catch (e) {}
            }
        },
        destroy() {
            if (this._retryTimer) {
                clearTimeout(this._retryTimer);
                this._retryTimer = null;
            }
            try {
                const jq = window.jQuery || window.$;
                if (jq && this.$refs.select) {
                    const $el = jq(this.$refs.select);
                    $el.off('.pagPerPage');
                    if ($el.hasClass('select2-hidden-accessible')) {
                        $el.select2('destroy');
                    }
                }
            } catch (e) {}
        },
    };
}
