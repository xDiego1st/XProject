/**
 * Table Selection Component (CSP-Safe)
 */
export function tableSelectionComponent() {
    return {
        checkAll: function(e) {
            const checked = e.target.checked;
            this.$el.querySelectorAll('tbody input.form-check-input').forEach(function(cb) {
                cb.checked = checked;
            });
        }
    };
}

