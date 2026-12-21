@props([
    'inFlow' => false,
    'idPrefix' => '',
])

@php
    $nameId = $idPrefix ? "{$idPrefix}_name" : 'name';
    $emailId = $idPrefix ? "{$idPrefix}_email" : 'email';
    $passwordId = $idPrefix ? "{$idPrefix}_password" : 'password';
    $confirmId = $idPrefix ? "{$idPrefix}_password_confirmation" : 'password_confirmation';
@endphp

<div>
    {{-- Heading & Description --}}
    <div class="text-center md:text-left mb-5">
        <h1 class="font-display font-bold text-2xl sm:text-[28px] leading-tight text-[#171717]">
            Create Your HuHu Account
        </h1>
        <p class="mt-1 text-sm text-[#777777] leading-relaxed">
            Complete your details to get started.
        </p>
    </div>

    {{-- Selected Role Indicator (Frontend Navigation State) --}}
    @if ($inFlow)
        <div
            x-show="selectedRoleLabel"
            x-cloak
            class="mb-4 flex items-center justify-between gap-2 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] px-3.5 py-2 text-xs font-semibold text-[#171717]"
        >
            <div class="inline-flex items-center gap-2 min-w-0">
                <span class="w-2 h-2 rounded-full bg-[#FF665F] shrink-0"></span>
                <span class="truncate">Selected Role: <strong x-text="selectedRoleLabel"></strong></span>
            </div>
            <button
                type="button"
                @click="openRoleSelection()"
                class="shrink-0 font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-2 decoration-[#FFD900] decoration-2 transition-colors"
            >
                Change
            </button>
        </div>

        {{-- Verified Phone Number (Shown read-only with checkmark ONLY after actual verification) --}}
        <div
            x-show="otpVerified && fullPhoneNumber"
            x-cloak
            class="mb-4"
        >
            <span class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">
                Verified Phone Number
            </span>
            <div class="flex items-center justify-between gap-2 rounded-2xl bg-[#FFFDF8] border border-[#FFD900] px-4 py-3 text-sm font-semibold text-[#171717]">
                <div class="inline-flex items-center gap-2.5 min-w-0">
                    <svg class="w-4 h-4 text-[#777777] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                    </svg>
                    <span class="truncate" x-text="fullPhoneNumber"></span>
                </div>
                <span class="inline-flex items-center gap-1 rounded-full bg-[#FFD900] px-2.5 py-0.5 text-[11px] font-bold text-[#171717] shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    Verified
                </span>
            </div>
        </div>
    @else
        <x-selected-role-badge />
    @endif

    {{-- Registration Form (Preserves exact existing Breeze POST /register route & field names) --}}
    <form
        method="POST"
        action="{{ route('register') }}"
        x-data="{ submitting: false }"
        @submit="if (submitting) { $event.preventDefault(); return; } submitting = true"
        class="space-y-3.5"
    >
        @csrf

        {{-- Full Name --}}
        <div class="w-full">
            <label for="{{ $nameId }}" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">
                Full Name
            </label>
            <div class="relative group">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-[#777777] group-focus-within:text-[#171717] transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </span>
                <input
                    id="{{ $nameId }}"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    placeholder="Full Name"
                    required
                    @if (! $inFlow) autofocus @endif
                    autocomplete="name"
                    class="block w-full pl-11 pr-4 py-3.5 rounded-2xl bg-[#FFFDF8] text-[#171717] placeholder-[#777777]/80 text-sm sm:text-[15px] border transition-all duration-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:border-[#171717] {{ $errors->has('name') ? 'border-[#FF665F] ring-1 ring-[#FF665F]/40' : 'border-[#E6E2D8] hover:border-[#CFC9BC]' }}"
                />
            </div>
            @if ($errors->has('name'))
                <p class="mt-1.5 text-xs font-semibold text-[#FF665F]" role="alert">{{ $errors->first('name') }}</p>
            @endif
        </div>

        {{-- Email Address --}}
        <div>
            <x-email-input
                :id="$emailId"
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

        {{-- Password --}}
        <div>
            <x-password-input
                :id="$passwordId"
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

        {{-- Confirm Password --}}
        <div>
            <x-password-input
                :id="$confirmId"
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

        {{-- Submit Button: Create Account --}}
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
                <span x-text="submitting ? 'Creating account...' : 'Create Account'">Create Account</span>
            </button>
        </div>
    </form>

    {{-- Link to Existing User Login --}}
    <p class="mt-5 text-center text-xs sm:text-sm text-[#777777]">
        Already have an account?
        <a
            href="{{ route('login') }}"
            class="font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2 transition-colors ml-0.5"
        >
            Login
        </a>
    </p>
</div>
