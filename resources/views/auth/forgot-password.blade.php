<x-guest-layout>
    <x-slot name="title">Forgot Password — HuHu Food Delivery</x-slot>

    <x-auth-layout
        tagline="Fast Delivery, Happy Moments!"
        subtitle="We'll get you back into your HuHu account in just a moment."
    >
        {{-- Heading & Description --}}
        <div class="text-center md:text-left mb-6">
            <h1 class="font-display font-bold text-2xl md:text-[28px] leading-tight text-[#171717]">
                Forgot Password?
            </h1>
            <p class="mt-2 text-sm text-[#777777] leading-relaxed">
                Enter your email address and follow the instructions to reset your password.
            </p>
        </div>

        {{-- Session Status (Success Notification from Existing Backend) --}}
        @if (session('status'))
            <div class="mb-5 flex items-start gap-2.5 rounded-2xl bg-[#FFFDF8] border border-[#FFD900] px-4 py-3 text-sm font-medium text-[#171717]" role="status">
                <svg class="w-5 h-5 text-[#171717] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        {{-- Forgot Password Form (Preserves exact existing Breeze POST /forgot-password route) --}}
        <form
            method="POST"
            action="{{ route('password.email') }}"
            x-data="{ submitting: false }"
            @submit="submitting = true"
            class="space-y-5"
        >
            @csrf

            <div>
                <x-email-input
                    id="email"
                    name="email"
                    label="Email Address"
                    placeholder="Email Address"
                    :value="old('email')"
                    :required="true"
                    :autofocus="true"
                    autocomplete="email"
                    :has-error="$errors->has('email')"
                />
                @if ($errors->has('email'))
                    <p class="mt-1.5 text-xs font-semibold text-[#FF665F]" role="alert">{{ $errors->first('email') }}</p>
                @endif
            </div>

            <button
                type="submit"
                :disabled="submitting"
                class="w-full inline-flex items-center justify-center gap-2.5 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] disabled:opacity-75 text-white font-bold text-sm sm:text-[15px] tracking-wide py-3.5 px-6 shadow-huhu-btn transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2"
            >
                <svg x-show="submitting" x-cloak class="animate-spin w-5 h-5 text-[#FFD900]" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span x-text="submitting ? 'Sending Reset Link...' : 'Send Reset Link'">Send Reset Link</span>
            </button>
        </form>

        {{-- Back to Login Link --}}
        <div class="mt-6 text-center">
            <a
                href="{{ route('login') }}"
                class="inline-flex items-center justify-center gap-1.5 text-sm font-bold text-[#171717] hover:text-[#FF665F] transition-colors"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5m0 0l5-5m-5 5h12"/>
                </svg>
                <span>Back to Login</span>
            </a>
        </div>
    </x-auth-layout>
</x-guest-layout>
