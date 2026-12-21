<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
            {{ __('Phone Number Verification') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            {{ __('Verify your phone number via SMS OTP to use it as your delivery contact at checkout.') }}
        </p>
    </header>

    <div class="mt-4 flex items-center gap-3 text-sm">
        <span class="font-medium text-gray-700 dark:text-gray-300">
            {{ __('Current Phone:') }} {{ $user->phone ?: __('Not set') }}
        </span>

        @if ($user->phone_verified_at)
            <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                {{ __('Verified') }}
            </span>
        @else
            <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                {{ __('Unverified') }}
            </span>
        @endif
    </div>

    @if (session('status') === 'phone-otp-sent')
        <p class="mt-3 text-sm font-medium text-emerald-600 dark:text-emerald-400">
            {{ __('A 6-digit SMS verification code has been sent to your phone.') }}
        </p>
    @elseif (session('status') === 'phone-verified')
        <p class="mt-3 text-sm font-medium text-emerald-600 dark:text-emerald-400">
            {{ __('Your phone number has been verified.') }}
        </p>
    @endif

    <form method="POST" action="{{ route('account.phone.otp') }}" class="mt-4 space-y-4">
        @csrf
        <div>
            <x-input-label for="account_phone" :value="__('Phone Number (E.164 or 09...)')" />
            <div class="mt-1 flex items-center gap-3">
                <x-text-input id="account_phone" name="phone" type="text" class="block w-full" :value="old('phone', $user->phone)" required />
                <x-primary-button>{{ __('Send OTP') }}</x-primary-button>
            </div>
            <x-input-error class="mt-2" :messages="$errors->get('phone')" />
        </div>
    </form>

    <form method="POST" action="{{ route('account.phone.verify') }}" class="mt-4 space-y-4">
        @csrf
        <input type="hidden" name="phone" value="{{ old('phone', $user->phone) }}">
        <div>
            <x-input-label for="account_phone_code" :value="__('6-Digit SMS Code')" />
            <div class="mt-1 flex items-center gap-3">
                <x-text-input id="account_phone_code" name="code" type="text" inputmode="numeric" maxlength="6" class="block w-48" placeholder="000000" required />
                <x-primary-button>{{ __('Verify Phone') }}</x-primary-button>
            </div>
            <x-input-error class="mt-2" :messages="$errors->get('code')" />
        </div>
    </form>
</section>
