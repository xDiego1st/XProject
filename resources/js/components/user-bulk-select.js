export function userBulkSelect(selectId) {
    return {
        bulkActionVal: '',
        init() {
            this.initSelect2();
            if (this.$wire) {
                this.$wire.watch('withTrash', () => {
                    this.$nextTick(() => { this.initSelect2(); });
                });
                this.$wire.on('reset-select2', () => { this.resetBulkSelect(); });
                this.$wire.on('resetSelect', () => { this.resetBulkSelect(); });
            }
        },
        initSelect2() {
            if (typeof $ === 'undefined' || !$.fn || !$.fn.select2) return;
            const el = $('#' + selectId);
            if (!el.length) return;
            if (el.hasClass('select2-hidden-accessible')) {
                el.select2('destroy');
            }
            el.select2({
                placeholder: el.data('placeholder') || 'Pilih Aksi Massal...',
                allowClear: false,
                width: '100%',
                dropdownAutoWidth: false,
                minimumResultsForSearch: Infinity,
                dropdownCssClass: 'bulk-select-dropdown'
            });
            const self = this;
            el.off('change.bulkSelect2').on('change.bulkSelect2', function(e) {
                const val = $(e.target).val() || '';
                self.bulkActionVal = val;
                if (self.$wire) {
                    self.$wire.set('bulkAction', val);
                }
            });
        },
        resetBulkSelect() {
            if (typeof $ === 'undefined' || !$.fn || !$.fn.select2) return;
            const el = $('#' + selectId);
            if (el.length && el.hasClass('select2-hidden-accessible')) {
                el.val('').trigger('change.select2');
            }
            this.bulkActionVal = '';
        }
    };
}

