<x-guest-layout>
    <x-slot name="title">Reset Password — HuHu Food Delivery</x-slot>

    <x-auth-layout
        tagline="Fast Delivery, Happy Moments!"
        subtitle="Choose a strong new password to secure your HuHu account."
    >
        <div class="text-center md:text-left mb-6">
            <h1 class="font-display font-bold text-2xl md:text-[28px] leading-tight text-[#171717]">
                Reset Password
            </h1>
            <p class="mt-1.5 text-sm text-[#777777] leading-relaxed">
                Enter your new password below to regain access to your account.
            </p>
        </div>

        <form
            method="POST"
            action="{{ route('password.store') }}"
            x-data="{ submitting: false }"
            @submit="submitting = true"
            class="space-y-4"
        >
            @csrf

            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <div>
                <x-email-input
                    id="email"
                    name="email"
                    label="Email Address"
                    placeholder="Email Address"
                    :value="old('email', $request->email)"
                    :required="true"
                    :autofocus="true"
                    autocomplete="username"
                    :has-error="$errors->has('email')"
                />
                @if ($errors->has('email'))
                    <p class="mt-1.5 text-xs font-semibold text-[#FF665F]" role="alert">{{ $errors->first('email') }}</p>
                @endif
            </div>

            <div>
                <x-password-input
                    id="password"
                    name="password"
                    label="New Password"
                    placeholder="New Password"
                    :required="true"
                    autocomplete="new-password"
                    :has-error="$errors->has('password')"
                />
                @if ($errors->has('password'))
                    <p class="mt-1.5 text-xs font-semibold text-[#FF665F]" role="alert">{{ $errors->first('password') }}</p>
                @endif
            </div>

            <div>
                <x-password-input
                    id="password_confirmation"
                    name="password_confirmation"
                    label="Confirm Password"
                    placeholder="Confirm Password"
                    :required="true"
                    autocomplete="new-password"
                    :has-error="$errors->has('password_confirmation')"
                />
                @if ($errors->has('password_confirmation'))
                    <p class="mt-1.5 text-xs font-semibold text-[#FF665F]" role="alert">{{ $errors->first('password_confirmation') }}</p>
                @endif
            </div>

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
                    <span x-text="submitting ? 'Updating Password...' : 'Reset Password'">Reset Password</span>
                </button>
            </div>
        </form>
    </x-auth-layout>
</x-guest-layout>
