/**
 * Security OTP Modal Component (CSP-Safe)
 */
export function securityOtpModalComponent(config = {}) {
    return {
        digits: ['', '', '', '', '', ''],
        cooldown: false,
        cooldownSeconds: 0,
        timer: null,

        init: function() {
            this.startCooldown(300);
            setTimeout(() => {
                const firstInput = document.getElementById('sec-otp-input-0');
                if (firstInput) firstInput.focus();
            }, 100);

            window.addEventListener('reset-otp-timer', () => {
                this.startCooldown(300);
            });

            window.addEventListener('otp-success-close-modal', () => {
                this.digits = ['', '', '', '', '', ''];
                if (typeof window.$ !== 'undefined' && $('#modalSecurityOtp').length) {
                    $('#modalSecurityOtp').modal('hide');
                }
            });
        },

        isComplete: function() {
            return this.digits.every((d) => d !== '');
        },

        cooldownText: function() {
            const m = Math.floor(this.cooldownSeconds / 60).toString().padStart(2, '0');
            const s = (this.cooldownSeconds % 60).toString().padStart(2, '0');
            return `${m}:${s}`;
        },

        handleInput: function(e, index) {
            const val = e.target.value;
            if (val.match(/[^0-9]/)) {
                this.digits[index] = '';
                return;
            }
            if (val !== '' && index < 5) {
                setTimeout(() => {
                    const next = document.getElementById('sec-otp-input-' + (index + 1));
                    if (next) next.focus();
                }, 10);
            }
        },

        handleKeydown: function(e, index) {
            if (e.key === 'Backspace' && this.digits[index] === '' && index > 0) {
                const prev = document.getElementById('sec-otp-input-' + (index - 1));
                if (prev) prev.focus();
            }
        },

        handlePaste: function(e) {
            e.preventDefault();
            const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/[^0-9]/g, '').slice(0, 6);
            this.applyPastedCode(pasted);
        },

        pasteFromClipboard: async function() {
            try {
                const text = await navigator.clipboard.readText();
                const pasted = text.replace(/[^0-9]/g, '').slice(0, 6);
                if (pasted) {
                    this.applyPastedCode(pasted);
                }
            } catch (err) {
                console.error('Gagal membaca clipboard: ', err);
                const msg = 'Browser Anda memblokir akses clipboard. Silakan paste (Ctrl+V / Cmd+V) secara manual di kotak input.';
                if (window.toastMagic && typeof window.toastMagic.warning === 'function') {
                    window.toastMagic.warning('Akses Clipboard Diblokir', msg);
                } else if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Akses Clipboard Diblokir',
                        text: msg,
                        buttonsStyling: false,
                        customClass: { confirmButton: 'btn btn-primary rounded-pill px-4' }
                    });
                }
            }
        },

        applyPastedCode: function(pasted) {
            if (!pasted) return;
            for (let i = 0; i < pasted.length; i++) {
                this.digits[i] = pasted[i];
            }
            if (pasted.length > 0) {
                const focusIndex = pasted.length < 6 ? pasted.length : 5;
                setTimeout(() => {
                    const elem = document.getElementById('sec-otp-input-' + focusIndex);
                    if (elem) elem.focus();
                }, 10);
            }
        },

        submitOtp: function() {
            const code = this.digits.join('');
            if (code.length === 6) {
                if (this.$wire) {
                    this.$wire.set('otp', code);
                    this.$wire.submitOtp();
                }
            }
        },

        startCooldown: function(seconds) {
            this.cooldownSeconds = seconds;
            this.cooldown = true;
            if (this.timer) clearInterval(this.timer);
            this.timer = setInterval(() => {
                this.cooldownSeconds--;
                if (this.cooldownSeconds <= 0) {
                    this.cooldown = false;
                    clearInterval(this.timer);
                }
            }, 1000);
        }
    };
}

