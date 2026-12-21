<x-guest-layout>
    <x-slot name="title">Login with Email OTP — HuHu Food Delivery</x-slot>

    <x-auth-layout
        tagline="Fast & Secure Sign In"
        subtitle="Enter your account email and we will send a 6-digit one-time passcode to complete your login."
    >
        <div class="mb-6">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#171717] mb-3">
                Email OTP Login
            </span>
            <h1 class="font-display font-bold text-2xl sm:text-[28px] leading-tight text-[#171717]">
                Request One-Time Code
            </h1>
            <p class="mt-1.5 text-sm text-[#777777] leading-relaxed">
                Enter your email address and we will send you a 6-digit verification code.
            </p>
        </div>

        @if (session('status'))
            <div class="mb-5 flex items-start gap-2.5 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] px-4 py-3 text-sm font-medium text-[#171717]" role="status">
                <svg class="w-5 h-5 text-[#171717] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('otp.send') }}" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-4">
            @csrf

            <div>
                <x-email-input
                    id="email"
                    name="email"
                    label="Email Address"
                    placeholder="you@example.com"
                    mobile-placeholder="Email Address"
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
                class="w-full inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] disabled:opacity-70 text-white font-bold text-sm sm:text-[15px] py-3.5 px-6 shadow-huhu-btn transition-all"
            >
                <span x-text="submitting ? 'Sending OTP...' : 'Send 6-Digit OTP'">Send 6-Digit OTP</span>
            </button>
        </form>

        <div class="mt-6 text-center">
            <a href="{{ route('login') }}" class="text-xs sm:text-sm font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2 transition-colors">
                &larr; Back to Password Login
            </a>
        </div>
    </x-auth-layout>
</x-guest-layout>
