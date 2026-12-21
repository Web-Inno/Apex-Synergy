/**
 * HuHu Frontend Authentication & Registration Navigation Flow
 * Strictly frontend state & hash navigation.
 *
 * Supported optional backend adapter hooks (if connected by the application):
 *   window.HuHuAuth = {
 *     requestSmsOtp: async ({ countryCode, phoneNumber, fullPhone, role }) => ({ ok: true }),
 *     verifySmsOtp:  async ({ fullPhone, code, role }) => ({ ok: true }),
 *     resendSmsOtp:  async ({ fullPhone, role }) => ({ ok: true }),
 *   }
 */

const VALID_ROLES = ['customer', 'restaurant', 'delivery_biker'];

const ROLE_LABELS = {
    customer: 'Customer',
    restaurant: 'Restaurant',
    delivery_biker: 'Delivery Biker',
};

const COUNTRY_CODES = [
    { code: '+65', country: 'Singapore', iso: 'SG', flag: '🇸🇬', placeholder: '8123 4567' },
    { code: '+60', country: 'Malaysia', iso: 'MY', flag: '🇲🇾', placeholder: '12 345 6789' },
    { code: '+66', country: 'Thailand', iso: 'TH', flag: '🇹🇭', placeholder: '81 234 5678' },
    { code: '+62', country: 'Indonesia', iso: 'ID', flag: '🇮🇩', placeholder: '812 3456 7890' },
    { code: '+63', country: 'Philippines', iso: 'PH', flag: '🇵🇭', placeholder: '917 123 4567' },
    { code: '+95', country: 'Myanmar', iso: 'MM', flag: '🇲🇲', placeholder: '9 123 456 789' },
    { code: '+84', country: 'Vietnam', iso: 'VN', flag: '🇻🇳', placeholder: '91 234 5678' },
    { code: '+1', country: 'United States', iso: 'US', flag: '🇺🇸', placeholder: '415 555 0199' },
    { code: '+44', country: 'United Kingdom', iso: 'GB', flag: '🇬🇧', placeholder: '7700 900123' },
    { code: '+61', country: 'Australia', iso: 'AU', flag: '🇦🇺', placeholder: '412 345 678' },
];

const HASH_TO_STEP = {
    '': 'welcome',
    '#': 'welcome',
    '#welcome': 'welcome',
    '#choose-role': 'role',
    '#phone-verification': 'phone',
    '#otp-verification': 'otp',
    '#create-account': 'create-account',
};

const STEP_TO_HASH = {
    welcome: '',
    role: '#choose-role',
    phone: '#phone-verification',
    otp: '#otp-verification',
    'create-account': '#create-account',
};

export function huhuAuthFlow(config = {}) {
    return {
        // Navigation state
        step: 'welcome',
        loginUrl: config.loginUrl || '/login',
        registerUrl: config.registerUrl || '/register',
        hasRegisterErrors: Boolean(config.hasRegisterErrors),

        // Non-sensitive role state (in-memory + sessionStorage for /login & /register badge)
        selectedRole: null,
        showRoleHint: false,
        roleLabels: ROLE_LABELS,

        // Phone verification state (strictly in-memory; never stored in URL or storage)
        countries: COUNTRY_CODES,
        countryCode: '+65',
        phoneNumber: '',
        phoneLoading: false,
        phoneError: '',
        phoneNotice: '',
        phoneSuccess: '',
        smsIntegrationMissing: false,

        // OTP verification state (strictly in-memory; never stored in URL or storage)
        otpLength: 4,
        otpDigits: ['', '', '', ''],
        otpLoading: false,
        otpError: '',
        otpNotice: '',
        otpSuccess: '',
        otpVerified: false,
        otpIntegrationMissing: false,

        // Resend countdown state
        resendSeconds: 0,
        resendLoading: false,
        resendTimerId: null,

        init() {
            try {
                const savedRole = sessionStorage.getItem('huhu_selected_role');
                if (savedRole && VALID_ROLES.includes(savedRole)) {
                    this.selectedRole = savedRole;
                }
            } catch (e) {}

            if (this.hasRegisterErrors && (!window.location.hash || window.location.hash === '#welcome')) {
                this.step = 'create-account';
                window.location.hash = '#create-account';
                return;
            }

            this.syncStepFromHash();
        },

        get selectedCountry() {
            return this.countries.find((c) => c.code === this.countryCode) || this.countries[0];
        },

        get selectedRoleLabel() {
            return this.selectedRole ? (this.roleLabels[this.selectedRole] || '') : '';
        },

        get cleanPhoneDigits() {
            return String(this.phoneNumber || '').replace(/\D/g, '');
        },

        get fullPhoneNumber() {
            const digits = this.cleanPhoneDigits;
            return digits ? `${this.countryCode} ${digits}` : '';
        },

        get maskedPhoneNumber() {
            const digits = this.cleanPhoneDigits;
            if (!digits) {
                return `${this.countryCode} ******----`;
            }
            const visibleCount = Math.min(4, digits.length);
            const lastVisible = digits.slice(-visibleCount);
            const maskedLen = Math.max(6, digits.length - visibleCount);
            return `${this.countryCode} ${'*'.repeat(maskedLen)}${lastVisible}`;
        },

        get otpCode() {
            return this.otpDigits.join('');
        },

        get isOtpComplete() {
            return this.otpDigits.length === this.otpLength && this.otpDigits.every((d) => /^\d$/.test(d));
        },

        get formattedCountdown() {
            const mins = String(Math.floor(this.resendSeconds / 60)).padStart(2, '0');
            const secs = String(this.resendSeconds % 60).padStart(2, '0');
            return `${mins}:${secs}`;
        },

        get activeStepIndex() {
            const map = { role: 1, phone: 2, otp: 3, 'create-account': 4 };
            return map[this.step] || 0;
        },

        syncStepFromHash() {
            const rawHash = (window.location.hash || '').toLowerCase();
            const target = HASH_TO_STEP[rawHash] || 'welcome';
            this.step = target;

            if (target === 'otp' && this.resendSeconds === 0 && !this.resendTimerId) {
                this.startResendCountdown(60);
            }
        },

        navigateToStep(stepName) {
            this.step = stepName;
            const targetHash = STEP_TO_HASH[stepName] ?? '';

            if (targetHash) {
                if (window.location.hash !== targetHash) {
                    window.location.hash = targetHash;
                }
            } else if (window.location.hash) {
                history.pushState(null, '', window.location.pathname + window.location.search);
            }

            if (stepName === 'otp') {
                this.$nextTick(() => this.focusOtpBox(this.otpDigits.findIndex((d) => !d) >= 0 ? this.otpDigits.findIndex((d) => !d) : 0));
            }

            window.scrollTo({ top: 0, behavior: 'instant' });
        },

        // --- Welcome & Role Navigation ---
        openRoleSelection() {
            this.showRoleHint = false;
            this.navigateToStep('role');
        },

        openRoleWithPreselect(role) {
            if (VALID_ROLES.includes(role)) {
                this.selectRole(role);
            }
            this.openRoleSelection();
        },

        showWelcome() {
            this.showRoleHint = false;
            this.navigateToStep('welcome');
        },

        selectRole(role) {
            if (!VALID_ROLES.includes(role)) return;
            this.selectedRole = role;
            this.showRoleHint = false;
            try {
                sessionStorage.setItem('huhu_selected_role', role);
            } catch (e) {}
        },

        continueFromRole() {
            if (!this.selectedRole) {
                this.showRoleHint = true;
                return;
            }
            this.phoneError = '';
            this.phoneNotice = '';
            this.phoneSuccess = '';
            this.smsIntegrationMissing = false;
            this.navigateToStep('phone');
        },

        skipRoleSelection() {
            this.selectedRole = null;
            this.otpVerified = false;
            try {
                sessionStorage.removeItem('huhu_selected_role');
            } catch (e) {}
            window.location.href = this.loginUrl;
        },

        // --- Phone Verification Step ---
        validatePhoneNumber() {
            const digits = this.cleanPhoneDigits;
            if (!digits) {
                return 'Please enter your phone number.';
            }
            if (digits.length < 7 || digits.length > 15) {
                return 'Please enter a valid phone number (7 to 15 digits).';
            }
            return '';
        },

        async requestVerificationCode() {
            if (this.phoneLoading) return;

            this.phoneError = '';
            this.phoneNotice = '';
            this.phoneSuccess = '';
            this.smsIntegrationMissing = false;

            const validationError = this.validatePhoneNumber();
            if (validationError) {
                this.phoneError = validationError;
                return;
            }

            const adapter = window.HuHuAuth;
            if (!adapter || typeof adapter.requestSmsOtp !== 'function') {
                this.smsIntegrationMissing = true;
                this.phoneNotice =
                    'SMS OTP backend service is not configured yet. Connect window.HuHuAuth.requestSmsOtp to send real verification codes.';
                return;
            }

            this.phoneLoading = true;
            try {
                const response = await adapter.requestSmsOtp({
                    countryCode: this.countryCode,
                    phoneNumber: this.cleanPhoneDigits,
                    fullPhone: this.fullPhoneNumber,
                    role: this.selectedRole,
                });

                if (response && response.ok) {
                    this.phoneSuccess = response.message || 'Verification code sent successfully.';
                    this.resetOtpInputs();
                    this.otpVerified = false;
                    this.startResendCountdown(response.cooldownSeconds || 60);
                    this.navigateToStep('otp');
                } else {
                    this.phoneError =
                        (response && response.message) ||
                        'Could not send verification code. Please check your phone number and try again.';
                }
            } catch (error) {
                this.phoneError =
                    (error && error.message) ||
                    'Request failed while sending verification code. Please try again.';
            } finally {
                this.phoneLoading = false;
            }
        },

        previewOtpScreen() {
            // Allows inspecting the OTP screen UI without faking an SMS send or verified status
            this.resetOtpInputs();
            this.otpVerified = false;
            this.otpNotice =
                'UI preview mode — no SMS code was sent because the backend SMS OTP service is not connected yet.';
            this.startResendCountdown(60);
            this.navigateToStep('otp');
        },

        // --- OTP Verification Step ---
        resetOtpInputs() {
            this.otpDigits = Array(this.otpLength).fill('');
            this.otpError = '';
            this.otpSuccess = '';
            this.otpNotice = '';
            this.otpIntegrationMissing = false;
        },

        handleOtpInput(index, event) {
            const raw = event.target.value || '';
            const digitsOnly = raw.replace(/\D/g, '');
            this.otpError = '';

            if (!digitsOnly) {
                this.otpDigits[index] = '';
                event.target.value = '';
                return;
            }

            // Support multi-digit paste or mobile autofill directly into an input
            if (digitsOnly.length > 1) {
                this.fillOtpFromString(digitsOnly, index);
                return;
            }

            this.otpDigits[index] = digitsOnly[0];
            event.target.value = digitsOnly[0];

            if (index < this.otpLength - 1) {
                this.focusOtpBox(index + 1);
            }

            if (this.isOtpComplete) {
                this.verifyOtpCode();
            }
        },

        handleOtpKeydown(index, event) {
            if (event.key === 'Backspace') {
                if (this.otpDigits[index]) {
                    this.otpDigits[index] = '';
                    event.target.value = '';
                } else if (index > 0) {
                    event.preventDefault();
                    this.otpDigits[index - 1] = '';
                    this.focusOtpBox(index - 1);
                }
                this.otpError = '';
            } else if (event.key === 'ArrowLeft' && index > 0) {
                event.preventDefault();
                this.focusOtpBox(index - 1);
            } else if (event.key === 'ArrowRight' && index < this.otpLength - 1) {
                event.preventDefault();
                this.focusOtpBox(index + 1);
            }
        },

        handleOtpPaste(event) {
            event.preventDefault();
            const pasted = (event.clipboardData || window.clipboardData)?.getData('text') || '';
            const digits = pasted.replace(/\D/g, '');
            if (!digits) return;
            this.fillOtpFromString(digits, 0);
        },

        fillOtpFromString(digits, startIndex = 0) {
            this.otpError = '';
            let cursor = startIndex;
            for (const ch of digits) {
                if (cursor >= this.otpLength) break;
                this.otpDigits[cursor] = ch;
                cursor++;
            }
            const nextIndex = Math.min(cursor, this.otpLength - 1);
            this.$nextTick(() => {
                this.focusOtpBox(nextIndex);
                if (this.isOtpComplete) {
                    this.verifyOtpCode();
                }
            });
        },

        focusOtpBox(index) {
            const el = this.$root.querySelector(`[data-otp-index="${index}"]`);
            if (el) {
                el.focus();
                el.select();
            }
        },

        async verifyOtpCode() {
            if (this.otpLoading) return;

            this.otpError = '';
            this.otpSuccess = '';
            this.otpIntegrationMissing = false;

            if (!this.isOtpComplete) {
                this.otpError = `Please enter all ${this.otpLength} digits of the verification code.`;
                const firstEmpty = this.otpDigits.findIndex((d) => !d);
                if (firstEmpty >= 0) this.focusOtpBox(firstEmpty);
                return;
            }

            const adapter = window.HuHuAuth;
            if (!adapter || typeof adapter.verifySmsOtp !== 'function') {
                this.otpIntegrationMissing = true;
                this.otpError =
                    'OTP verification backend is not connected yet. Connect window.HuHuAuth.verifySmsOtp to verify codes.';
                return;
            }

            this.otpLoading = true;
            try {
                const response = await adapter.verifySmsOtp({
                    countryCode: this.countryCode,
                    phoneNumber: this.cleanPhoneDigits,
                    fullPhone: this.fullPhoneNumber,
                    code: this.otpCode,
                    role: this.selectedRole,
                });

                if (response && response.ok) {
                    this.otpVerified = true;
                    this.otpSuccess = response.message || 'Phone number verified!';
                    this.clearResendCountdown();
                    this.navigateToStep('create-account');
                } else if (response && response.expired) {
                    this.otpVerified = false;
                    this.otpError = response.message || 'This verification code has expired. Please request a new code.';
                } else {
                    this.otpVerified = false;
                    this.otpError =
                        (response && response.message) || 'Incorrect verification code. Please check and try again.';
                }
            } catch (error) {
                this.otpVerified = false;
                this.otpError = (error && error.message) || 'Verification failed. Please try again.';
            } finally {
                this.otpLoading = false;
            }
        },

        startResendCountdown(seconds = 60) {
            this.clearResendCountdown();
            this.resendSeconds = seconds;
            this.resendTimerId = setInterval(() => {
                if (this.resendSeconds > 0) {
                    this.resendSeconds -= 1;
                }
                if (this.resendSeconds <= 0) {
                    this.clearResendCountdown();
                }
            }, 1000);
        },

        clearResendCountdown() {
            if (this.resendTimerId) {
                clearInterval(this.resendTimerId);
                this.resendTimerId = null;
            }
        },

        async resendOtpCode() {
            if (this.resendSeconds > 0 || this.resendLoading) return;

            this.otpError = '';
            this.otpSuccess = '';
            this.otpNotice = '';

            const adapter = window.HuHuAuth;
            const fn = adapter?.resendSmsOtp || adapter?.requestSmsOtp;

            if (typeof fn !== 'function') {
                this.otpNotice =
                    'Resend OTP backend handler is not connected yet. Connect window.HuHuAuth.resendSmsOtp to resend SMS codes.';
                return;
            }

            this.resendLoading = true;
            try {
                const response = await fn({
                    countryCode: this.countryCode,
                    phoneNumber: this.cleanPhoneDigits,
                    fullPhone: this.fullPhoneNumber,
                    role: this.selectedRole,
                });

                if (response && response.ok) {
                    this.resetOtpInputs();
                    this.otpSuccess = response.message || 'A new verification code has been sent.';
                    this.startResendCountdown(response.cooldownSeconds || 60);
                } else {
                    this.otpError = (response && response.message) || 'Unable to resend verification code right now.';
                }
            } catch (error) {
                this.otpError = (error && error.message) || 'Unable to resend verification code right now.';
            } finally {
                this.resendLoading = false;
            }
        },

        changePhoneNumber() {
            this.otpError = '';
            this.otpNotice = '';
            this.otpSuccess = '';
            this.navigateToStep('phone');
        },
    };
}
