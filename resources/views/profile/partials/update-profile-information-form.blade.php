<section>
    <header>
        <span class="inline-flex rounded-full bg-[#FFFBE6] border border-[#FFD900]/70 px-2.5 py-0.5 text-[11px] font-extrabold text-[#171717]">Profile</span>
        <h2 class="mt-2 font-display font-bold text-xl text-[#171717]">
            {{ __('Profile Information') }}
        </h2>
        <p class="mt-1 text-xs text-[#777777]">
            {{ __("Update your account's display name and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-5 space-y-4">
        @csrf
        @method('patch')

        <div>
            <label for="name" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">{{ __('Name') }}</label>
            <input
                id="name"
                name="name"
                type="text"
                class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm text-[#171717] focus:border-[#171717] focus:ring-0"
                value="{{ old('name', $user->name) }}"
                required
                autofocus
                autocomplete="name"
            />
            <x-input-error class="mt-1.5" :messages="$errors->get('name')" />
        </div>

        <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">{{ __('Email') }}</label>
            <input
                id="email"
                name="email"
                type="email"
                class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm text-[#171717] focus:border-[#171717] focus:ring-0"
                value="{{ old('email', $user->email) }}"
                required
                autocomplete="username"
            />
            <x-input-error class="mt-1.5" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-2 rounded-xl bg-[#FFFBE6] border border-[#FFD900] p-3 text-xs text-[#171717]">
                    <p>
                        {{ __('Your email address is unverified.') }}
                        <button form="send-verification" class="font-bold underline hover:text-[#555555] ml-1">
                            {{ __('Re-send verification email') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-1.5 font-bold text-emerald-700">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-3 pt-1">
            <button type="submit" class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-5 py-2.5 text-xs font-extrabold transition-colors">
                {{ __('Save Profile') }}
            </button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2500)"
                    class="text-xs font-bold text-emerald-700"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
