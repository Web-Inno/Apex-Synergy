<x-guest-layout>
    <x-slot name="title">Verify Email — HuHu Food Delivery</x-slot>

    <x-auth-layout
        tagline="Fast Delivery, Happy Moments!"
        subtitle="One quick step before your first HuHu order!"
    >
        <div class="text-center md:text-left mb-5">
            <h1 class="font-display font-bold text-2xl md:text-[28px] leading-tight text-[#171717]">
                Verify Your Email
            </h1>
            <p class="mt-2 text-sm text-[#777777] leading-relaxed">
                {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
            </p>
        </div>

        @if (session('status') == 'verification-link-sent')
            <div class="mb-5 flex items-start gap-2.5 rounded-2xl bg-[#FFFDF8] border border-[#FFD900] px-4 py-3 text-sm font-medium text-[#171717]" role="status">
                <svg class="w-5 h-5 text-[#171717] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ __('A new verification link has been sent to the email address you provided during registration.') }}</span>
            </div>
        @endif

        <div class="space-y-3">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button
                    type="submit"
                    class="w-full inline-flex items-center justify-center rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] text-white font-bold text-sm sm:text-[15px] py-3.5 px-6 shadow-huhu-btn transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2"
                >
                    {{ __('Resend Verification Email') }}
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="text-center pt-1">
                @csrf
                <button
                    type="submit"
                    class="text-sm font-semibold text-[#777777] hover:text-[#171717] underline underline-offset-4 transition-colors"
                >
                    {{ __('Log Out') }}
                </button>
            </form>
        </div>
    </x-auth-layout>
</x-guest-layout>
