<x-auth-layout
    tagline="Fast Delivery, Happy Moments!"
    subtitle="Enter your one-time verification code to complete your HuHu registration."
>
    {{-- Registration Step Progress --}}
    <x-registration-stepper :current="3" />

    {{-- Top Navigation Row --}}
    <div class="flex items-center justify-between gap-2 mb-5">
        <button
            type="button"
            @click="changePhoneNumber()"
            class="inline-flex items-center gap-1.5 text-xs font-bold text-[#777777] hover:text-[#171717] transition-colors focus:outline-none focus:underline"
        >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
            <span>Back</span>
        </button>

        <span
            x-show="selectedRoleLabel"
            x-cloak
            class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-[11px] font-bold text-[#171717]"
        >
            <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
            <span x-text="selectedRoleLabel"></span>
        </span>
    </div>

    {{-- Heading, Description & Masked Phone Number --}}
    <div class="text-center mb-6">
        <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] mb-3.5 shadow-sm">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
            </svg>
        </div>

        <h1 class="font-display font-bold text-2xl sm:text-[28px] leading-tight text-[#171717]">
            Enter Verification Code
        </h1>

        <p class="mt-1.5 text-sm text-[#777777] leading-relaxed">
            We sent a 4-digit verification code to your phone number.
            <span class="block mt-0.5 text-xs text-[#777777]/80">Enter it below — the code expires in 5 minutes.</span>
        </p>

        {{-- Masked Phone Number Pill + Change Phone Number --}}
        <div class="mt-3.5 inline-flex flex-wrap items-center justify-center gap-2 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] px-4 py-2">
            <span class="font-bold text-sm tracking-wide text-[#171717]" x-text="maskedPhoneNumber"></span>
            <span class="text-[#DDD7C8]" aria-hidden="true">•</span>
            <button
                type="button"
                @click="changePhoneNumber()"
                class="text-xs font-bold text-[#FF665F] hover:text-[#171717] underline underline-offset-2 transition-colors focus:outline-none"
            >
                Change Phone Number
            </button>
        </div>
    </div>

    {{-- Preview / Integration Status Notice (Only shown if backend SMS/OTP isn't connected) --}}
    <div
        x-show="otpNotice"
        x-transition
        x-cloak
        role="status"
        class="mb-4 flex items-start gap-2 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] px-3.5 py-2.5 text-xs text-[#171717]"
    >
        <svg class="w-4 h-4 text-[#FF665F] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span class="leading-relaxed" x-text="otpNotice"></span>
    </div>

    {{-- Real Success Message (Only shown after an actual backend success response) --}}
    <div
        x-show="otpSuccess"
        x-transition
        x-cloak
        role="status"
        class="mb-4 flex items-start gap-2 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] px-3.5 py-2.5 text-xs font-semibold text-[#171717]"
    >
        <svg class="w-4 h-4 text-[#171717] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
        </svg>
        <span x-text="otpSuccess"></span>
    </div>

    {{-- OTP Form --}}
    <form @submit.prevent="verifyOtpCode()" novalidate class="space-y-5">
        {{-- 6 Individual Numeric OTP Input Boxes --}}
        <div>
            <x-otp-input :length="6" />

            {{-- Expiry Helper --}}
            <p
                x-show="!otpError"
                class="mt-3 text-center text-[11px] font-medium text-[#777777] flex items-center justify-center gap-1.5"
            >
                <svg class="w-3.5 h-3.5 text-[#777777]/70 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Code expires 5 minutes after it was sent</span>
            </p>

            {{-- Incorrect / Expired / Missing Digits Error --}}
            <p
                x-show="otpError"
                x-transition
                x-cloak
                role="alert"
                aria-live="assertive"
                class="mt-3 text-center text-xs font-semibold text-[#FF665F] flex items-center justify-center gap-1.5"
            >
                <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                <span x-text="otpError"></span>
            </p>
        </div>

        {{-- Primary CTA: Verify OTP --}}
        <button
            type="submit"
            :disabled="otpLoading"
            class="w-full inline-flex items-center justify-center gap-2.5 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] disabled:opacity-75 text-white font-bold text-sm sm:text-[15px] tracking-wide py-3.5 px-6 shadow-huhu-btn transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2"
        >
            <svg x-show="otpLoading" x-cloak class="animate-spin w-5 h-5 text-[#FFD900]" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <span x-text="otpLoading ? 'Verifying code...' : 'Verify OTP'">Verify OTP</span>
        </button>
    </form>

    {{-- Resend Code with Countdown Timer --}}
    <div class="mt-6 pt-5 border-t border-[#ECE8DE] text-center space-y-2">
        <p class="text-xs sm:text-sm text-[#777777]">
            Didn't receive the code?
        </p>

        <div class="flex items-center justify-center gap-2">
            <button
                type="button"
                @click="resendOtpCode()"
                :disabled="resendSeconds > 0 || resendLoading"
                :class="(resendSeconds > 0 || resendLoading)
                    ? 'text-[#777777]/60 cursor-not-allowed'
                    : 'text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2 cursor-pointer'"
                class="text-xs sm:text-sm font-bold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900] focus-visible:ring-offset-2 rounded"
            >
                <span x-show="!resendLoading">Resend Code</span>
                <span x-show="resendLoading" x-cloak>Resending...</span>
            </button>

            <span
                x-show="resendSeconds > 0"
                x-cloak
                class="inline-flex items-center gap-1 rounded-full bg-[#FFFDF8] border border-[#ECE8DE] px-2.5 py-0.5 text-xs font-bold tabular-nums text-[#171717]"
            >
                <svg class="w-3 h-3 text-[#777777]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span x-text="formattedCountdown"></span>
            </span>
        </div>

        <p class="text-[11px] text-[#777777]/80">
            Need to change your number?
            <button
                type="button"
                @click="changePhoneNumber()"
                class="font-semibold text-[#171717] hover:text-[#FF665F] underline underline-offset-2 transition-colors focus:outline-none"
            >
                Edit phone number
            </button>
        </p>
    </div>
</x-auth-layout>
