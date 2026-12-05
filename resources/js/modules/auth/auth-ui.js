/**
 * ProjectStarter Auth UI Module
 * Handles password reveal, submit loading feedback, 2FA recovery mode toggle,
 * forgot-password method switching, OTP resend cooldown, and Login Notice Modal.
 */

export function authForm() {
    return {
        showPassword: false,
        showPasswordConfirmation: false,
        isSubmitting: false,

        togglePassword() {
            this.showPassword = !this.showPassword;
        },

        togglePasswordConfirmation() {
            this.showPasswordConfirmation = !this.showPasswordConfirmation;
        },

        handleSubmit() {
            this.isSubmitting = true;
        },
    };
}

export function forgotPasswordFlow() {
    return {
        mode: 'link',
        channel: 'email',
        isSubmitting: false,

        init() {
            if (this.$el?.dataset?.initialMode) {
                this.mode = this.$el.dataset.initialMode;
            }
            if (this.$el?.dataset?.initialChannel) {
                this.channel = this.$el.dataset.initialChannel;
            }
        },

        setMode(nextMode) {
            this.mode = nextMode;
        },

        setChannel(nextChannel) {
            this.channel = nextChannel;
        },

        handleSubmit() {
            this.isSubmitting = true;
        },
    };
}

export function otpChallengeFlow() {
    return {
        cooldown: 60,
        timer: null,
        isSubmitting: false,

        init() {
            const initial = Number(this.$el?.dataset?.cooldown ?? 60);
            this.cooldown = Number.isFinite(initial) && initial >= 0 ? initial : 60;
            this.startTimer();
        },

        startTimer() {
            if (this.timer) {
                clearInterval(this.timer);
            }
            if (this.cooldown <= 0) {
                return;
            }
            this.timer = setInterval(() => {
                if (this.cooldown > 0) {
                    this.cooldown -= 1;
                } else {
                    clearInterval(this.timer);
                    this.timer = null;
                }
            }, 1000);
        },

        handleSubmit() {
            this.isSubmitting = true;
        },

        destroy() {
            if (this.timer) {
                clearInterval(this.timer);
                this.timer = null;
            }
        },
    };
}

export function twoFactorChallengeFlow() {
    return {
        recovery: false,
        isSubmitting: false,

        switchMode(useRecovery) {
            this.recovery = Boolean(useRecovery);
            this.$nextTick(() => {
                const target = this.recovery ? this.$refs.recovery_code : this.$refs.code;
                if (target && typeof target.focus === 'function') {
                    target.focus();
                }
            });
        },

        handleSubmit() {
            this.isSubmitting = true;
        },
    };
}

export function loginNoticeModal() {
    return {
        open: false,
        acknowledging: false,
        shouldAutoShow: false,
        noticeVersion: 'v1',
        ackUrl: '',
        csrfToken: '',

        init() {
            if (this.$el && this.$el.dataset) {
                this.shouldAutoShow = this.$el.dataset.shouldAutoShow === 'true';
                this.noticeVersion = this.$el.dataset.noticeVersion || 'v1';
                this.ackUrl = this.$el.dataset.ackUrl || '';
                this.csrfToken = this.$el.dataset.csrfToken || '';
            }

            const hasSeenLocal = typeof localStorage !== 'undefined'
                && localStorage.getItem('login_notice_seen') === this.noticeVersion;

            if (this.shouldAutoShow && !hasSeenLocal) {
                setTimeout(() => {
                    this.show();
                }, 250);
            }
        },

        show() {
            this.open = true;
            document.body.classList.add('modal-open');
        },

        hide() {
            this.open = false;
            document.body.classList.remove('modal-open');
        },

        async ack() {
            this.acknowledging = true;
            try {
                if (this.ackUrl) {
                    await fetch(this.ackUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({ version: this.noticeVersion }),
                    });
                }
                if (typeof localStorage !== 'undefined') {
                    localStorage.setItem('login_notice_seen', this.noticeVersion);
                }
            } catch (e) {
                // Non-fatal
            } finally {
                this.acknowledging = false;
                this.hide();
            }
        },
    };
}

export function registerAuthUi() {
    if (typeof window === 'undefined') {
        return;
    }

    const bind = (alpine) => {
        if (!alpine || alpine.__platformAuthUiRegistered) {
            return;
        }
        alpine.__platformAuthUiRegistered = true;
        alpine.data('authForm', authForm);
        alpine.data('forgotPasswordFlow', forgotPasswordFlow);
        alpine.data('otpChallengeFlow', otpChallengeFlow);
        alpine.data('twoFactorChallengeFlow', twoFactorChallengeFlow);
        alpine.data('loginNoticeModal', loginNoticeModal);
    };

    if (window.Alpine) {
        bind(window.Alpine);
    }

    document.addEventListener('alpine:init', () => {
        if (window.Alpine) {
            bind(window.Alpine);
        }
    });

    document.addEventListener('livewire:navigated', () => {
        if (window.Alpine) {
            bind(window.Alpine);
        }
    });

    // Delegate click for opening login notice modal without inline JS
    if (!window.__platformAuthNoticeClickBound) {
        window.__platformAuthNoticeClickBound = true;
        document.addEventListener('click', (event) => {
            const trigger = event.target?.closest?.('[data-open-login-notice]');
            if (trigger) {
                event.preventDefault();
                window.dispatchEvent(new CustomEvent('open-login-notice'));
            }
        });
    }
}

registerAuthUi();
