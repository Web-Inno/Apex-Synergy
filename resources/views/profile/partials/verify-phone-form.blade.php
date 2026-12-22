<section>
    <header>
        <span class="inline-flex rounded-full bg-[#FFFBE6] border border-[#FFD900]/70 px-2.5 py-0.5 text-[11px] font-extrabold text-[#171717]">Contact</span>
        <h2 class="mt-2 font-display font-bold text-xl text-[#171717]">
            {{ __('Phone Number Verification') }}
        </h2>
        <p class="mt-1 text-xs text-[#777777]">
            {{ __('Verify your phone number via SMS OTP to use it as your delivery contact at checkout.') }}
        </p>
    </header>

    <div class="mt-4 flex flex-wrap items-center gap-2.5 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] px-3.5 py-2.5 text-xs">
        <span class="font-bold text-[#171717]">
            {{ __('Current Phone:') }} {{ $user->phone ?: __('Not set') }}
        </span>

        @if ($user->phone_verified_at)
            <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">
                {{ __('Verified') }}
            </span>
        @else
            <span class="inline-flex items-center rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-0.5 text-[11px] font-bold text-[#171717]">
                {{ __('Unverified') }}
            </span>
        @endif
    </div>

    @if (session('status') === 'phone-otp-sent')
        <p class="mt-3 rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-2 text-xs font-bold text-emerald-700">
            {{ __('A 6-digit SMS verification code has been sent to your phone.') }}
        </p>
    @elseif (session('status') === 'phone-verified')
        <p class="mt-3 rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-2 text-xs font-bold text-emerald-700">
            {{ __('Your phone number has been verified.') }}
        </p>
    @endif

    <form method="POST" action="{{ route('account.phone.otp') }}" class="mt-4 space-y-2">
        @csrf
        <label for="account_phone" class="block text-xs font-bold uppercase tracking-wider text-[#777777]">{{ __('Phone Number (E.164 or 09...)') }}</label>
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <input
                id="account_phone"
                name="phone"
                type="text"
                class="flex-1 rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm text-[#171717] focus:border-[#171717] focus:ring-0"
                value="{{ old('phone', $user->phone) }}"
                required
            />
            <button type="submit" class="shrink-0 rounded-xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] px-4 py-2.5 text-xs font-extrabold transition-colors">
                {{ __('Send OTP') }}
            </button>
        </div>
        <x-input-error class="mt-1.5" :messages="$errors->get('phone')" />
    </form>

    <form method="POST" action="{{ route('account.phone.verify') }}" class="mt-4 space-y-2">
        @csrf
        <input type="hidden" name="phone" value="{{ old('phone', $user->phone) }}">
        <label for="account_phone_code" class="block text-xs font-bold uppercase tracking-wider text-[#777777]">{{ __('6-Digit SMS Code') }}</label>
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <input
                id="account_phone_code"
                name="code"
                type="text"
                inputmode="numeric"
                maxlength="6"
                class="w-full sm:w-44 rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm tracking-widest text-[#171717] focus:border-[#171717] focus:ring-0"
                placeholder="000000"
                required
            />
            <button type="submit" class="shrink-0 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-4 py-2.5 text-xs font-extrabold transition-colors">
                {{ __('Verify Phone') }}
            </button>
        </div>
        <x-input-error class="mt-1.5" :messages="$errors->get('code')" />
    </form>
</section>
