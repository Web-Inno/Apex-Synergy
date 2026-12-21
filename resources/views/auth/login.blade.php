<x-guest-layout>
    <x-slot name="title">Log In — HuHu Food Delivery</x-slot>

    <x-auth-layout
        tagline="Fast Delivery, Happy Moments!"
        subtitle="Hot meals, friendly riders, and effortless ordering — all in one place."
    >
        {{-- Mobile Heading (Reference Image 2 - Right Screen) --}}
        <div class="md:hidden text-center mb-5">
            <h1 class="font-display font-bold text-2xl tracking-wide text-[#171717] uppercase">
                LOGIN
            </h1>
        </div>

        {{-- Desktop Heading (Reference Image 1) --}}
        <div class="hidden md:block mb-6">
            <h2 class="font-display font-bold text-[30px] leading-tight text-[#171717]">
                Welcome Back!
            </h2>
            <p class="mt-1.5 text-sm text-[#777777] leading-relaxed">
                Log in to your account to order your favorite meals.
            </p>
        </div>

        {{-- Selected Role Indicator (Frontend Navigation State Only) --}}
        <x-selected-role-badge />

        {{-- Session Status (e.g. after password reset) --}}
        @if (session('status'))
            <div class="mb-5 flex items-start gap-2.5 rounded-2xl bg-[#FFFDF8] border border-[#FFD900] px-4 py-3 text-sm font-medium text-[#171717]" role="status">
                <svg class="w-5 h-5 text-[#171717] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        {{-- Login Form (Preserves exact existing Breeze POST /login route & field names) --}}
        <form
            method="POST"
            action="{{ route('login') }}"
            x-data="{ submitting: false }"
            @submit="submitting = true"
            class="space-y-4"
        >
            @csrf

            {{-- Email Input --}}
            <div>
                <x-email-input
                    id="email"
                    name="email"
                    label="Email Address"
                    placeholder="Email or Username"
                    mobile-placeholder="Email Address"
                    :value="old('email')"
                    :required="true"
                    :autofocus="true"
                    autocomplete="username"
                    :has-error="$errors->has('email')"
                />
                @if ($errors->has('email'))
                    <p class="mt-1.5 text-xs font-semibold text-[#FF665F] flex items-center gap-1" role="alert">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        <span>{{ $errors->first('email') }}</span>
                    </p>
                @endif
            </div>

            {{-- Password Input with Show/Hide Toggle --}}
            <div>
                <x-password-input
                    id="password"
                    name="password"
                    label="Password"
                    placeholder="Password"
                    :required="true"
                    autocomplete="current-password"
                    :has-error="$errors->has('password')"
                />
                @if ($errors->has('password'))
                    <p class="mt-1.5 text-xs font-semibold text-[#FF665F] flex items-center gap-1" role="alert">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        <span>{{ $errors->first('password') }}</span>
                    </p>
                @endif
            </div>

            {{-- Remember Me & Forgot Password --}}
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer select-none">
                    <input
                        id="remember_me"
                        type="checkbox"
                        name="remember"
                        {{ old('remember') ? 'checked' : '' }}
                        class="w-4 h-4 rounded-md border-[#CFC9BC] text-[#171717] focus:ring-[#FFD900] focus:ring-offset-0 cursor-pointer"
                    />
                    <span class="text-xs sm:text-sm font-medium text-[#777777]">Remember Me</span>
                </label>

                @if (Route::has('password.request'))
                    <a
                        href="{{ route('password.request') }}"
                        class="text-xs sm:text-sm font-semibold text-[#171717] hover:text-[#FF665F] transition-colors focus:outline-none focus:underline"
                    >
                        Forgot Password?
                    </a>
                @endif
            </div>

            {{-- Primary Submit Button: "LOG IN" on Desktop / "Get Started" on Mobile --}}
            <div class="pt-1">
                <button
                    type="submit"
                    :disabled="submitting"
                    class="w-full inline-flex items-center justify-center gap-2.5 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] disabled:opacity-75 text-white font-bold text-sm sm:text-[15px] tracking-wide py-3.5 px-6 shadow-huhu-btn transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2"
                >
                    <svg x-show="submitting" x-cloak class="animate-spin w-5 h-5 text-[#FFD900]" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span class="hidden md:inline" x-text="submitting ? 'LOGGING IN...' : 'LOG IN'">LOG IN</span>
                    <span class="md:hidden" x-text="submitting ? 'Signing in...' : 'Get Started'">Get Started</span>
                </button>
            </div>
        </form>

        {{-- Divider --}}
        <div class="relative my-5 flex items-center" aria-hidden="true">
            <div class="flex-grow border-t border-[#ECE8DE]"></div>
            <span class="mx-3 text-xs font-semibold uppercase tracking-wider text-[#777777]">{{ __('Or continue with') }}</span>
            <div class="flex-grow border-t border-[#ECE8DE]"></div>
        </div>

        {{-- Social & OTP Login Options (Connected to existing backend routes) --}}
        <div class="flex flex-col gap-3">
            @if (Route::has('social.redirect'))
                <a
                    href="{{ route('social.redirect', 'google') }}"
                    class="w-full inline-flex items-center justify-center gap-3 px-5 py-3.5 rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#171717]/30 hover:bg-[#FFFDF8] active:scale-[0.99] text-[#171717] font-semibold text-sm sm:text-[15px] shadow-sm transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2"
                >
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96H1.29v3.09C3.26 21.3 7.31 24 12 24z"/>
                        <path fill="#FBBC05" d="M5.27 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.98-3.09z"/>
                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                    </svg>
                    <span>{{ __('Continue with Google') }}</span>
                </a>
            @else
                <x-google-login-button label="Continue with Google" />
            @endif

            @if (Route::has('otp.request'))
                <a
                    href="{{ route('otp.request') }}"
                    class="w-full inline-flex items-center justify-center gap-3 px-5 py-3.5 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#FFD900] hover:bg-[#FFFBE6] active:scale-[0.99] text-[#171717] font-semibold text-sm sm:text-[15px] shadow-sm transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2"
                >
                    <svg class="w-5 h-5 text-[#FF665F] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/>
                    </svg>
                    <span>{{ __('Login with Email OTP') }}</span>
                </a>
            @endif
        </div>

        {{-- Sign Up Navigation Link (Starts New User Registration Flow) --}}
        @if (Route::has('register'))
            <p class="mt-6 text-center text-xs sm:text-sm text-[#777777]">
                Don't have an account?
                <a
                    href="{{ url('/#choose-role') }}"
                    class="font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2 transition-colors ml-0.5"
                >
                    Sign Up
                </a>
            </p>
        @endif
    </x-auth-layout>
</x-guest-layout>
