<x-guest-layout>
    <x-slot name="title">Verify Login OTP — HuHu Food Delivery</x-slot>

    <x-auth-layout
        tagline="Two-Step Verification"
        subtitle="Enter the 6-digit verification code sent to your email to access your dashboard."
    >
        <div class="mb-6">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#171717] mb-3">
                Step 2 of 2 • Email OTP
            </span>
            <h1 class="font-display font-bold text-2xl sm:text-[28px] leading-tight text-[#171717]">
                Verify Your Code
            </h1>
            <p class="mt-1.5 text-sm text-[#777777] leading-relaxed">
                Enter the 6-digit OTP sent to your email. The code expires in 5 minutes.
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

        <form method="POST" action="{{ route('otp.verify') }}" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-4">
            @csrf

            <div>
                <x-email-input
                    id="email"
                    name="email"
                    label="Email Address"
                    placeholder="you@example.com"
                    mobile-placeholder="Email Address"
                    :value="old('email', $email)"
                    :required="true"
                    autocomplete="email"
                    :has-error="$errors->has('email')"
                />
                @if ($errors->has('email'))
                    <p class="mt-1.5 text-xs font-semibold text-[#FF665F]" role="alert">{{ $errors->first('email') }}</p>
                @endif
            </div>

            <div>
                <label for="code" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">
                    6-Digit OTP Code
                </label>
                <input
                    id="code"
                    name="code"
                    type="text"
                    inputmode="numeric"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    required
                    autofocus
                    autocomplete="one-time-code"
                    placeholder="000000"
                    class="block w-full px-4 py-3.5 rounded-2xl bg-[#FFFDF8] border text-center font-mono font-bold text-xl tracking-[0.55em] text-[#171717] placeholder-[#777777]/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:border-[#171717] transition-all {{ $errors->has('code') ? 'border-[#FF665F] ring-1 ring-[#FF665F]/40' : 'border-[#E6E2D8]' }}"
                />
                @if ($errors->has('code'))
                    <p class="mt-1.5 text-xs font-semibold text-[#FF665F]" role="alert">{{ $errors->first('code') }}</p>
                @endif
            </div>

            <button
                type="submit"
                :disabled="submitting"
                class="w-full inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] disabled:opacity-70 text-[#FFD900] font-bold text-sm sm:text-[15px] py-3.5 px-6 shadow-huhu-btn transition-all"
            >
                <span x-text="submitting ? 'Verifying...' : 'Verify & Log In'">Verify &amp; Log In</span>
            </button>
        </form>

        <div class="mt-6 flex items-center justify-between text-xs sm:text-sm">
            <a href="{{ route('login') }}" class="font-semibold text-[#777777] hover:text-[#171717] transition-colors">
                &larr; Back to Login
            </a>
            <a href="{{ route('otp.request') }}" class="font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2 transition-colors">
                Resend OTP
            </a>
        </div>
    </x-auth-layout>
</x-guest-layout>
