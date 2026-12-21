/**
 * window.HuHuAuth backend adapter for SMS OTP verification.
 *
 * Wired to:
 *   POST /auth/sms-otp/request  (sms-otp.send)   — send / resend code
 *   POST /auth/sms-otp/verify   (sms-otp.verify) — verify code
 *
 * Each method resolves to the JSON shape expected by auth-flow.js:
 *   { ok: true, message, cooldownSeconds? }
 *   { ok: false, message, expired? }
 */

const SMS_OTP_REQUEST_URL = '/auth/sms-otp/request';
const SMS_OTP_VERIFY_URL = '/auth/sms-otp/verify';

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function toPayload(params = {}) {
    return {
        countryCode: params.countryCode ?? '',
        phoneNumber: params.phoneNumber ?? '',
        fullPhone: params.fullPhone ?? '',
        role: params.role ?? null,
    };
}

async function postJson(url, payload) {
    try {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify(payload),
        });

        let data = null;
        try {
            data = await response.json();
        } catch (e) {
            data = null;
        }

        if (data && typeof data === 'object') {
            if (data.ok === true) {
                return data;
            }

            const firstError = data.errors
                ? Object.values(data.errors).flat().find(Boolean)
                : null;

            return {
                ok: false,
                expired: Boolean(data.expired),
                message: firstError || data.message || 'Request failed. Please try again.',
            };
        }

        if (response.status === 419) {
            return {
                ok: false,
                message: 'Your session has expired. Please refresh the page and try again.',
            };
        }

        return {
            ok: false,
            message: 'Unexpected server response. Please try again.',
        };
    } catch (error) {
        return {
            ok: false,
            message: (error && error.message) || 'Network error. Please check your connection and try again.',
        };
    }
}

export const huHuAuth = {
    requestSmsOtp(params) {
        return postJson(SMS_OTP_REQUEST_URL, toPayload(params));
    },

    resendSmsOtp(params) {
        return postJson(SMS_OTP_REQUEST_URL, toPayload(params));
    },

    verifySmsOtp(params) {
        return postJson(SMS_OTP_VERIFY_URL, {
            ...toPayload(params),
            code: params?.code ?? '',
        });
    },
};
