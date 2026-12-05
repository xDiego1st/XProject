/**
 * Dinamis Date Field Alpine Component
 * Safely parses and synchronizes dates with Livewire without inline functions.
 */
export function dinamisDateField(model) {
    return {
        formatDate(val) {
            if (!val) return '';
            val = String(val).trim();
            if (/^\d{4}-\d{2}-\d{2}$/.test(val)) return val;

            let match = val.match(/^(\d{2})[\/\-](\d{2})[\/\-](\d{4})/);
            if (match) {
                return `${match[3]}-${match[2]}-${match[1]}`;
            }

            let d = new Date(val);
            if (!isNaN(d.getTime())) {
                let m = (d.getMonth() + 1).toString().padStart(2, '0');
                let day = d.getDate().toString().padStart(2, '0');
                return `${d.getFullYear()}-${m}-${day}`;
            }
            return val;
        },
        init() {
            let original = this.$wire.get(model);
            if (original) {
                let formatted = this.formatDate(original);
                if (formatted && formatted !== original) {
                    this.$wire.set(model, formatted, false);
                }
            }

            this.$watch(() => this.$wire.get(model), (value) => {
                if (value) {
                    let formatted = this.formatDate(value);
                    if (formatted !== value) {
                        this.$wire.set(model, formatted, false);
                    }
                }
            });
        }
    };
}

