<x-guest-layout>
    <x-slot name="title">Sign Up — HuHu Food Delivery</x-slot>

    <x-auth-layout
        tagline="Fast Delivery, Happy Moments!"
        subtitle="Create your free HuHu account and get delicious meals delivered in minutes."
    >
        {{-- Mobile Heading --}}
        <div class="md:hidden text-center mb-5">
            <h1 class="font-display font-bold text-2xl tracking-wide text-[#171717] uppercase">
                SIGN UP
            </h1>
            <p class="mt-1 text-xs text-[#777777]">
                Join HuHu for fast doorstep food delivery.
            </p>
        </div>

        {{-- Desktop Heading --}}
        <div class="hidden md:block mb-5">
            <h2 class="font-display font-bold text-[28px] leading-tight text-[#171717]">
                Create Account
            </h2>
            <p class="mt-1 text-sm text-[#777777] leading-relaxed">
                Join HuHu today and enjoy fast food delivery to your door.
            </p>
        </div>

        {{-- Selected Role Indicator (Frontend Navigation State Only) --}}
        <x-selected-role-badge />

        {{-- Registration Form (Preserves exact existing Breeze POST /register route & field names) --}}
        <form
            method="POST"
            action="{{ route('register') }}"
            x-data="{ submitting: false }"
            @submit="submitting = true"
            class="space-y-3.5"
        >
            @csrf

            {{-- Full Name Input --}}
            <div class="w-full">
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">
                    Full Name
                </label>
                <div class="relative group">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-[#777777] group-focus-within:text-[#171717] transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </span>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        placeholder="Full Name"
                        required
                        autofocus
                        autocomplete="name"
                        class="block w-full pl-11 pr-4 py-3.5 rounded-2xl bg-[#FFFDF8] text-[#171717] placeholder-[#777777]/80 text-sm sm:text-[15px] border transition-all duration-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:border-[#171717] {{ $errors->has('name') ? 'border-[#FF665F] ring-1 ring-[#FF665F]/40' : 'border-[#E6E2D8] hover:border-[#CFC9BC]' }}"
                    />
                </div>
                @if ($errors->has('name'))
                    <p class="mt-1.5 text-xs font-semibold text-[#FF665F]" role="alert">{{ $errors->first('name') }}</p>
                @endif
            </div>

            {{-- Email Address Input --}}
            <div>
                <x-email-input
                    id="email"
                    name="email"
                    label="Email Address"
                    placeholder="Email Address"
                    :value="old('email')"
                    :required="true"
                    autocomplete="username"
                    :has-error="$errors->has('email')"
                />
                @if ($errors->has('email'))
                    <p class="mt-1.5 text-xs font-semibold text-[#FF665F]" role="alert">{{ $errors->first('email') }}</p>
                @endif
            </div>

            {{-- Password Input with Visibility Toggle --}}
            <div>
                <x-password-input
                    id="password"
                    name="password"
                    label="Password"
                    placeholder="Create a password"
                    :required="true"
                    autocomplete="new-password"
                    :has-error="$errors->has('password')"
                />
                @if ($errors->has('password'))
                    <p class="mt-1.5 text-xs font-semibold text-[#FF665F]" role="alert">{{ $errors->first('password') }}</p>
                @endif
            </div>

            {{-- Confirm Password Input with Visibility Toggle --}}
            <div>
                <x-password-input
                    id="password_confirmation"
                    name="password_confirmation"
                    label="Confirm Password"
                    placeholder="Confirm your password"
                    :required="true"
                    autocomplete="new-password"
                    :has-error="$errors->has('password_confirmation')"
                />
                @if ($errors->has('password_confirmation'))
                    <p class="mt-1.5 text-xs font-semibold text-[#FF665F]" role="alert">{{ $errors->first('password_confirmation') }}</p>
                @endif
            </div>

            {{-- Create Account Primary Button --}}
            <div class="pt-1.5">
                <button
                    type="submit"
                    :disabled="submitting"
                    class="w-full inline-flex items-center justify-center gap-2.5 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] disabled:opacity-75 text-white font-bold text-sm sm:text-[15px] tracking-wide py-3.5 px-6 shadow-huhu-btn transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2"
                >
                    <svg x-show="submitting" x-cloak class="animate-spin w-5 h-5 text-[#FFD900]" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span x-text="submitting ? 'Creating Account...' : 'Create Account'">Create Account</span>
                </button>
            </div>
        </form>

        {{-- Divider --}}
        <div class="relative my-4 flex items-center" aria-hidden="true">
            <div class="flex-grow border-t border-[#ECE8DE]"></div>
            <span class="mx-3 text-xs font-semibold uppercase tracking-wider text-[#777777]">or</span>
            <div class="flex-grow border-t border-[#ECE8DE]"></div>
        </div>

        {{-- Google Login Button (UI Only) --}}
        <x-google-login-button label="Continue with Google" />

        {{-- Link Back to Login --}}
        <p class="mt-5 text-center text-xs sm:text-sm text-[#777777]">
            Already have an account?
            <a
                href="{{ route('login') }}"
                class="font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2 transition-colors ml-0.5"
            >
                Log In
            </a>
        </p>
    </x-auth-layout>
</x-guest-layout>
