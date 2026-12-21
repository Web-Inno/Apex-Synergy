<x-guest-layout>
    <x-slot name="title">Confirm Password — HuHu Food Delivery</x-slot>

    <x-auth-layout
        tagline="Fast Delivery, Happy Moments!"
        subtitle="Please confirm your password to continue safely."
    >
        <div class="text-center md:text-left mb-6">
            <h1 class="font-display font-bold text-2xl md:text-[28px] leading-tight text-[#171717]">
                Confirm Password
            </h1>
            <p class="mt-2 text-sm text-[#777777] leading-relaxed">
                {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
            </p>
        </div>

        <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
            @csrf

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
                    <p class="mt-1.5 text-xs font-semibold text-[#FF665F]" role="alert">{{ $errors->first('password') }}</p>
                @endif
            </div>

            <button
                type="submit"
                class="w-full inline-flex items-center justify-center rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] text-white font-bold text-sm sm:text-[15px] py-3.5 px-6 shadow-huhu-btn transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2"
            >
                {{ __('Confirm') }}
            </button>
        </form>
    </x-auth-layout>
</x-guest-layout>
