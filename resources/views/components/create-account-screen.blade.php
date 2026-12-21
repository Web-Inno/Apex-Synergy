<x-auth-layout
    tagline="Fast Delivery, Happy Moments!"
    subtitle="You're almost done — finish creating your HuHu account and start ordering."
>
    {{-- Registration Step Progress --}}
    <x-registration-stepper :current="4" />

    {{-- Back Button --}}
    <div class="mb-4">
        <button
            type="button"
            @click="navigateToStep('phone')"
            class="inline-flex items-center gap-1.5 text-xs font-bold text-[#777777] hover:text-[#171717] transition-colors focus:outline-none focus:underline"
        >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
            <span>Back to Phone Verification</span>
        </button>
    </div>

    <x-create-account-form :in-flow="true" id-prefix="flow" />
</x-auth-layout>
