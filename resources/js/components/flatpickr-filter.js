/**
 * Flatpickr Filter Component for Table Filter Panels (CSP-Safe)
 */
export function flatpickrFilterComponent(config = {}) {
    return {
        fp: null,
        init: function() {
            const self = this;
            const el = this.$el;
            let attempts = 0;
            const checkFp = setInterval(function() {
                attempts++;
                if (typeof flatpickr !== 'undefined') {
                    clearInterval(checkFp);
                    if (el._flatpickr) return;
                    const val = config.wire ? config.wire.get(config.key) : null;
                    let defDate = null;
                    if (config.dateMode === 'range') {
                        defDate = val ? val.split(' to ') : null;
                    } else {
                        defDate = val || null;
                    }
                    self.fp = flatpickr(el, {
                        mode: config.dateMode || 'single',
                        dateFormat: 'Y-m-d',
                        defaultDate: defDate,
                        onClose: function(selectedDates, dateStr) {
                            if (config.wire && config.wire.get(config.key) !== dateStr) {
                                config.wire.set(config.key, dateStr);
                            }
                        }
                    });
                } else if (attempts > 80) {
                    clearInterval(checkFp);
                }
            }, 50);

            if (config.wire && typeof config.wire.on === 'function') {
                config.wire.on('reset-select2', function() {
                    if (self.fp) self.fp.clear();
                });
            }
        }
    };
}

