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
