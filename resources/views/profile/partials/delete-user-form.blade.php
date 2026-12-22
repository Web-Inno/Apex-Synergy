<section class="space-y-4">
    <header>
        <span class="inline-flex rounded-full bg-[#FFE4E2] border border-[#FF665F]/40 px-2.5 py-0.5 text-[11px] font-extrabold text-[#B42318]">Danger Zone</span>
        <h2 class="mt-2 font-display font-bold text-xl text-[#171717]">
            {{ __('Delete Account') }}
        </h2>
        <p class="mt-1 text-xs text-[#666666] leading-relaxed">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </p>
    </header>

    <button
        type="button"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
        class="rounded-xl bg-[#FF665F] hover:bg-[#e5534c] text-white px-5 py-2.5 text-xs font-extrabold transition-colors"
    >
        {{ __('Delete Account') }}
    </button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 bg-[#FFFDF8] space-y-4">
            @csrf
            @method('delete')

            <h2 class="font-display font-bold text-lg text-[#171717]">
                {{ __('Are you sure you want to delete your account?') }}
            </h2>

            <p class="text-xs text-[#666666] leading-relaxed">
                {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
            </p>

            <div>
                <label for="password" class="sr-only">{{ __('Password') }}</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    class="w-full rounded-xl border border-[#DCD6C8] bg-white px-3.5 py-2.5 text-sm text-[#171717] focus:border-[#171717] focus:ring-0"
                    placeholder="{{ __('Enter your password') }}"
                />
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1.5" />
            </div>

            <div class="flex justify-end gap-2.5 pt-2">
                <button
                    type="button"
                    x-on:click="$dispatch('close')"
                    class="rounded-xl border border-[#DCD6C8] bg-white hover:bg-[#FFFBE6] px-4 py-2 text-xs font-bold text-[#171717]"
                >
                    {{ __('Cancel') }}
                </button>

                <button
                    type="submit"
                    class="rounded-xl bg-[#FF665F] hover:bg-[#e5534c] px-4 py-2 text-xs font-extrabold text-white"
                >
                    {{ __('Delete Account') }}
                </button>
            </div>
        </form>
    </x-modal>
</section>
