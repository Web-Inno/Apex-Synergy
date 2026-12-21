<x-guest-layout>
    <x-slot name="title">Create Account — HuHu Food Delivery</x-slot>

    <x-auth-layout
        tagline="Fast Delivery, Happy Moments!"
        subtitle="Create your free HuHu account and get delicious meals delivered in minutes."
    >
        <x-create-account-form :in-flow="false" />

        @if (Route::has('social.redirect'))
            {{-- Divider --}}
            <div class="relative my-5 flex items-center" aria-hidden="true">
                <div class="flex-grow border-t border-[#ECE8DE]"></div>
                <span class="mx-3 text-xs font-semibold uppercase tracking-wider text-[#777777]">{{ __('Or continue with') }}</span>
                <div class="flex-grow border-t border-[#ECE8DE]"></div>
            </div>

            {{-- Google Registration Option --}}
            <div class="flex flex-col gap-3">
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
            </div>
        @endif
    </x-auth-layout>
</x-guest-layout>
