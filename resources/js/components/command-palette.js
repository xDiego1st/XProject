/**
 * CSP-Safe Global Command Palette (Ctrl+K / Cmd+K) Alpine Component
 */
export function commandPaletteShell() {
    return {
        init() {
            this._onKeydown = (e) => {
                if ((e.ctrlKey || e.metaKey) && String(e.key || '').toLowerCase() === 'k') {
                    e.preventDefault();
                    if (this.$wire) {
                        this.$wire.open();
                    }
                    setTimeout(() => {
                        const input = document.getElementById('global-command-palette-input');
                        if (input) {
                            input.focus();
                        }
                    }, 80);
                } else if (e.key === 'Escape' && this.$wire && this.$wire.isOpen) {
                    this.$wire.close();
                }
            };

            this._onTriggerClick = (e) => {
                const trigger = e.target && e.target.closest ? e.target.closest('[data-open-command-palette]') : null;
                if (!trigger) {
                    return;
                }
                e.preventDefault();
                if (this.$wire) {
                    this.$wire.open();
                }
                setTimeout(() => {
                    const input = document.getElementById('global-command-palette-input');
                    if (input) {
                        input.focus();
                    }
                }, 80);
            };

            window.addEventListener('keydown', this._onKeydown);
            document.addEventListener('click', this._onTriggerClick);
        },

        destroy() {
            if (this._onKeydown) {
                window.removeEventListener('keydown', this._onKeydown);
            }
            if (this._onTriggerClick) {
                document.removeEventListener('click', this._onTriggerClick);
            }
        },
    };
}
