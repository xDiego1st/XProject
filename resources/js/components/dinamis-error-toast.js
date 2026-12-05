/**
 * Dinamis Form Error Toast Alpine Component
 * Dispatches validation errors cleanly.
 */
export function dinamisErrorToast() {
    return {
        showToast() {
            const $ = window.jQuery || window.$;
            if ($ && $.fn && $.fn.select2) {
                $('.select2-hidden-accessible').select2('close');
            }
            const el = this.$refs.toastMsg;
            const msgContent = el ? el.innerHTML.trim() : '';
            if (!msgContent) return;

            this.$dispatch('toastMagic', {
                status: 'error',
                title: 'Validasi Gagal',
                message: msgContent,
                options: {
                    html: true,
                    timeOut: 5000,
                    closeButton: true
                }
            });
        }
    };
}

