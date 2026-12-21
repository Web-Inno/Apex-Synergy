@props([
    'label' => 'Continue with Google',
])

<div x-data="{ showGoogleNotice: false }" class="w-full">
    <button
        type="button"
        @click="showGoogleNotice = !showGoogleNotice"
        {{ $attributes->merge([
            'class' => 'w-full inline-flex items-center justify-center gap-3 px-5 py-3.5 rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#171717]/30 hover:bg-[#FFFDF8] active:scale-[0.99] text-[#171717] font-semibold text-sm sm:text-[15px] shadow-sm transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2',
        ]) }}
    >
        {{-- Official Google G Logo --}}
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"/>
            <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z"/>
            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"/>
        </svg>
        <span>{{ $label }}</span>
    </button>

    <div
        x-show="showGoogleNotice"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-cloak
        role="status"
        class="mt-2.5 flex items-start gap-2 rounded-xl bg-[#FFFDF8] border border-[#FFD900] px-3.5 py-2.5 text-xs text-[#171717]/80"
    >
        <svg class="w-4 h-4 text-[#FF665F] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span>Google Sign-In is ready for backend OAuth connection. Please sign in with your email and password below.</span>
    </div>
</div>
