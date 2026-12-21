<x-guest-layout>
    <x-slot name="title">HuHu — Delicious Food, Delivered to Your Door!</x-slot>

    <div
        x-data="huhuAuthFlow({
            loginUrl: @js(Route::has('login') ? route('login') : '/login'),
            registerUrl: @js(Route::has('register') ? route('register') : '/register'),
            hasRegisterErrors: @js($errors->any()),
        })"
        @hashchange.window="syncStepFromHash()"
    >
        {{-- =========================================================
             PUBLIC FOOD DELIVERY LANDING PAGE (Root URL: /)
             Accessible to all public visitors without forcing login
        ========================================================== --}}
        <div x-show="step === 'welcome'" x-transition:enter="transition ease-out duration-250" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
            <x-landing-page />
        </div>

        @guest
            {{-- STEP 1: CHOOSE YOUR ROLE (#choose-role) --}}
            <div
                x-show="step === 'role'"
                x-cloak
                x-transition:enter="transition ease-out duration-250"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
            >
                <x-role-selection-screen
                    :login-url="Route::has('login') ? route('login') : '#'"
                />
            </div>

            {{-- STEP 2: PHONE NUMBER VERIFICATION (#phone-verification) --}}
            <div
                x-show="step === 'phone'"
                x-cloak
                x-transition:enter="transition ease-out duration-250"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
            >
                <x-phone-verification-screen />
            </div>

            {{-- STEP 3: OTP VERIFICATION (#otp-verification) --}}
            <div
                x-show="step === 'otp'"
                x-cloak
                x-transition:enter="transition ease-out duration-250"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
            >
                <x-otp-verification-screen />
            </div>

            {{-- STEP 4: CREATE ACCOUNT (#create-account) --}}
            <div
                x-show="step === 'create-account'"
                x-cloak
                x-transition:enter="transition ease-out duration-250"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
            >
                <x-create-account-screen />
            </div>
        @endguest
    </div>
</x-guest-layout>
