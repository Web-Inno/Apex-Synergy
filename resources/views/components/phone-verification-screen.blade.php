<x-auth-layout
    tagline="Fast Delivery, Happy Moments!"
    subtitle="Quick one-time phone verification keeps your HuHu account safe and orders on track."
>
    {{-- Registration Step Progress --}}
    <x-registration-stepper :current="2" />

    {{-- Back to Role Selection + Selected Role Pill --}}
    <div class="flex items-center justify-between gap-2 mb-5">
        <button
            type="button"
            @click="openRoleSelection()"
            class="inline-flex items-center gap-1.5 text-xs font-bold text-[#777777] hover:text-[#171717] transition-colors focus:outline-none focus:underline"
        >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
            <span>Change Role</span>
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

    {{-- Heading & Description --}}
    <div class="text-center md:text-left mb-6">
        <div class="inline-flex md:hidden items-center justify-center w-11 h-11 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] mb-3">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
            </svg>
        </div>
        <h1 class="font-display font-bold text-2xl sm:text-[28px] leading-tight text-[#171717]">
            Verify Your Phone Number
        </h1>
        <p class="mt-1.5 text-sm text-[#777777] leading-relaxed">
            Enter your phone number to receive a verification code.
        </p>
    </div>

    {{-- Phone Number Verification Form --}}
    <form @submit.prevent="requestVerificationCode()" novalidate class="space-y-4">
        <div>
            <label for="huhu_phone_number" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">
                Phone Number
            </label>

            <div class="flex items-stretch gap-2.5">
                {{-- Country Code Selector with Flag --}}
                <div class="relative shrink-0">
                    <label for="huhu_country_code" class="sr-only">Country Code</label>
                    <select
                        id="huhu_country_code"
                        x-model="countryCode"
                        class="h-full pl-3 pr-8 py-3.5 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#CFC9BC] text-[#171717] font-semibold text-sm transition-all focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:border-[#171717] cursor-pointer"
                    >
                        <template x-for="item in countries" :key="item.iso">
                            <option :value="item.code" x-text="item.flag + ' ' + item.code"></option>
                        </template>
                    </select>
                </div>

                {{-- Phone Input with Phone Icon --}}
                <div class="relative flex-1 min-w-0 group">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#777777] group-focus-within:text-[#171717] transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                        </svg>
                    </span>
                    <input
                        id="huhu_phone_number"
                        type="tel"
                        inputmode="tel"
                        autocomplete="tel-national"
                        x-model="phoneNumber"
                        @input="phoneError = ''; phoneNotice = ''"
                        :placeholder="selectedCountry.placeholder"
                        :class="phoneError
                            ? 'border-[#FF665F] ring-1 ring-[#FF665F]/40'
                            : 'border-[#E6E2D8] hover:border-[#CFC9BC]'"
                        class="block w-full pl-11 pr-4 py-3.5 rounded-2xl bg-[#FFFDF8] text-[#171717] placeholder-[#777777]/75 text-sm sm:text-[15px] border transition-all duration-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:border-[#171717]"
                    />
                </div>
            </div>

            {{-- Validation / Request Error --}}
            <p
                x-show="phoneError"
                x-transition
                x-cloak
                role="alert"
                class="mt-2 text-xs font-semibold text-[#FF665F] flex items-center gap-1.5"
            >
                <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                <span x-text="phoneError"></span>
            </p>
        </div>

        {{-- Missing Backend SMS Integration Notice (Honest - Never Fakes Sending) --}}
        <div
            x-show="phoneNotice"
            x-transition
            x-cloak
            role="status"
            class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-3.5 text-xs text-[#171717] space-y-2.5"
        >
            <div class="flex items-start gap-2">
                <svg class="w-4 h-4 text-[#FF665F] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <p class="leading-relaxed" x-text="phoneNotice"></p>
            </div>
            <div x-show="smsIntegrationMissing" class="pt-0.5 flex flex-wrap items-center gap-3">
                <button
                    type="button"
                    @click="previewOtpScreen()"
                    class="inline-flex items-center gap-1 font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2 transition-colors"
                >
                    <span>Preview OTP Screen UI</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                    </svg>
                </button>
                <a
                    href="{{ route('register') }}"
                    class="font-semibold text-[#777777] hover:text-[#171717] underline underline-offset-4 transition-colors"
                >
                    Open Standard Sign Up
                </a>
            </div>
        </div>

        {{-- Primary CTA: Send Verification Code --}}
        <div class="pt-1">
            <button
                type="submit"
                :disabled="phoneLoading"
                class="w-full inline-flex items-center justify-center gap-2.5 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] disabled:opacity-75 text-white font-bold text-sm sm:text-[15px] tracking-wide py-3.5 px-6 shadow-huhu-btn transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2"
            >
                <svg x-show="phoneLoading" x-cloak class="animate-spin w-5 h-5 text-[#FFD900]" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span x-text="phoneLoading ? 'Sending verification code...' : 'Send Verification Code'">Send Verification Code</span>
            </button>
        </div>

        {{-- Supporting SMS Notice --}}
        <p class="text-center text-xs text-[#777777] flex items-center justify-center gap-1.5 pt-0.5">
            <svg class="w-4 h-4 text-[#171717]/60 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
            <span>We will send you an SMS verification code.</span>
        </p>
    </form>

    {{-- Returning User Login Shortcut (No Phone Verification Needed) --}}
    <p class="mt-6 pt-5 border-t border-[#ECE8DE] text-center text-xs sm:text-sm text-[#777777]">
        Already have an account?
        <a
            href="{{ route('login') }}"
            class="font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2 transition-colors ml-0.5"
        >
            Login
        </a>
    </p>
</x-auth-layout>
