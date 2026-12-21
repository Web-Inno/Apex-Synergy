<x-guest-layout>
    <x-slot name="title">Verify Registration — HuHu Food Delivery</x-slot>

    <x-auth-layout
        tagline="Verify Your Account"
        subtitle="Enter the 6-digit verification code sent to complete your registration."
    >
    <div class="space-y-6">
        <div class="text-center md:text-left">
            <h1 class="font-display font-bold text-2xl sm:text-[28px] leading-tight text-[#171717]">
                Complete Registration Verification
            </h1>
            <p class="mt-1.5 text-sm text-[#777777]">
                Your account will be created and signed in once verification is complete.
            </p>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] px-4 py-3 text-xs font-semibold text-[#171717]">
                {{ session('status') }}
            </div>
        @endif

        {{-- Email OTP Verification --}}
        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-5 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wider text-[#777777]">Email Verification</div>
                    <div class="text-sm font-bold text-[#171717]">{{ $pending->email }}</div>
                </div>
                @if ($pending->email_verified_at)
                    <span class="rounded-full bg-emerald-100 text-emerald-800 px-3 py-1 text-xs font-bold">Verified</span>
                @else
                    <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] text-[#171717] px-3 py-1 text-xs font-bold">Pending</span>
                @endif
            </div>

            @if (! $pending->email_verified_at)
                <form method="POST" action="{{ route('register.verify.email', $pending->token) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="email_code" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">
                            6-Digit Email Code
                        </label>
                        <input
                            id="email_code"
                            name="code"
                            type="text"
                            inputmode="numeric"
                            maxlength="6"
                            required
                            placeholder="000000"
                            class="block w-full px-4 py-3 rounded-2xl bg-white border border-[#E6E2D8] focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] text-sm tracking-widest font-bold text-[#171717]"
                        />
                        @error('code')
                            <p class="mt-1 text-xs font-semibold text-[#FF665F]">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        class="w-full rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm py-3 transition-all"
                    >
                        Verify Email
                    </button>
                </form>

                <form method="POST" action="{{ route('register.verify.resend', $pending->token) }}">
                    @csrf
                    <input type="hidden" name="channel" value="email">
                    <button type="submit" class="text-xs font-bold text-[#FF665F] hover:text-[#171717] underline underline-offset-2">
                        Resend Email Code
                    </button>
                </form>
            @endif
        </div>

        {{-- Phone SMS OTP Verification (Partners) --}}
        @if ($pending->requiresPhoneVerification())
            <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-[#777777]">Phone Verification (SMS)</div>
                        <div class="text-sm font-bold text-[#171717]">{{ $pending->phone }}</div>
                    </div>
                    @if ($pending->phone_verified_at)
                        <span class="rounded-full bg-emerald-100 text-emerald-800 px-3 py-1 text-xs font-bold">Verified</span>
                    @else
                        <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] text-[#171717] px-3 py-1 text-xs font-bold">Pending</span>
                    @endif
                </div>

                @if (! $pending->phone_verified_at)
                    <form method="POST" action="{{ route('register.verify.phone', $pending->token) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="phone_code" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">
                                6-Digit SMS Code
                            </label>
                            <input
                                id="phone_code"
                                name="code"
                                type="text"
                                inputmode="numeric"
                                maxlength="6"
                                required
                                placeholder="000000"
                                class="block w-full px-4 py-3 rounded-2xl bg-white border border-[#E6E2D8] focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] text-sm tracking-widest font-bold text-[#171717]"
                            />
                            @error('phone_code')
                                <p class="mt-1 text-xs font-semibold text-[#FF665F]">{{ $message }}</p>
                            @enderror
                        </div>

                        <button
                            type="submit"
                            class="w-full rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm py-3 transition-all"
                        >
                            Verify Phone
                        </button>
                    </form>

                    <form method="POST" action="{{ route('register.verify.resend', $pending->token) }}">
                        @csrf
                        <input type="hidden" name="channel" value="sms">
                        <button type="submit" class="text-xs font-bold text-[#FF665F] hover:text-[#171717] underline underline-offset-2">
                            Resend SMS Code
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</x-auth-layout>
</x-guest-layout>
