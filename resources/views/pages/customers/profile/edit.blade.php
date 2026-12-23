@php
    $user = auth()->user();
    $phoneVerified = $user?->phone_verified_at !== null;
    $profileShowUrl = Route::has('customer.profile.show') ? route('customer.profile.show') : route('profile.edit');
@endphp

<x-customer-layout title="Edit Profile — HuHu Food Delivery" active-nav="profile">
    <div class="max-w-3xl mx-auto space-y-6">
        <div>
            <a href="{{ $profileShowUrl }}" class="text-xs font-bold text-[#777777] hover:text-[#171717]">&larr; Back to Profile</a>
            <h1 class="mt-1 font-display font-bold text-3xl text-[#171717] tracking-tight">Account &amp; Security Settings</h1>
        </div>

        {{-- Phone Number Verification (POST route('account.phone.otp') & route('account.phone.verify')) --}}
        <section
            x-data="{ phone: @js(old('phone', $user?->phone ?? '')) }"
            aria-label="Phone Number Verification"
            class="bg-white rounded-[28px] border border-[#ECE8DE] p-6 sm:p-8 shadow-huhu-soft space-y-5"
        >
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-xl text-[#171717]">Phone Number Verification</h2>
                    <p class="mt-1 text-xs sm:text-sm text-[#777777]">Verify your phone number via SMS OTP to use it as your delivery contact at checkout.</p>
                </div>

                @if ($phoneVerified)
                    <span class="self-start inline-flex items-center gap-1.5 rounded-full bg-emerald-100 text-emerald-800 px-3 py-1 text-xs font-bold shrink-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Verified
                    </span>
                @else
                    <span class="self-start inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] text-[#171717] px-3 py-1 text-xs font-bold shrink-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#FFC400]"></span>
                        Unverified
                    </span>
                @endif
            </div>

            <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm">
                <span class="font-bold uppercase tracking-wider text-[11px] text-[#777777]">Current Phone</span>
                <span class="font-bold text-[#171717]">{{ $user?->phone ?: 'Not set' }}</span>
            </div>

            @if (session('status') === 'phone-otp-sent')
                <div role="status" class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-bold text-emerald-800">
                    A 6-digit SMS verification code has been sent to your phone.
                </div>
            @elseif (session('status') === 'phone-verified')
                <div role="status" class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-bold text-emerald-800">
                    Your phone number has been verified.
                </div>
            @endif

            <form method="POST" action="{{ route('account.phone.otp') }}" class="space-y-3">
                @csrf
                <div>
                    <label for="account_phone" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Phone Number (E.164 or 09...)</label>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <input
                            id="account_phone"
                            name="phone"
                            type="text"
                            x-model="phone"
                            value="{{ old('phone', $user?->phone) }}"
                            placeholder="09xxxxxxxxx"
                            required
                            class="flex-1 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                        />
                        <button
                            type="submit"
                            class="shrink-0 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-6 py-3 shadow-huhu-btn transition-all"
                        >
                            Send OTP
                        </button>
                    </div>
                    @foreach ($errors->get('phone') as $message)
                        <p class="mt-1.5 text-xs font-bold text-[#FF665F]">{{ $message }}</p>
                    @endforeach
                </div>
            </form>

            <form method="POST" action="{{ route('account.phone.verify') }}" class="space-y-3 pt-2 border-t border-[#ECE8DE]">
                @csrf
                <input type="hidden" name="phone" :value="phone" value="{{ old('phone', $user?->phone) }}" />
                <div>
                    <label for="account_phone_code" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">6-Digit SMS Code</label>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <input
                            id="account_phone_code"
                            name="code"
                            type="text"
                            inputmode="numeric"
                            maxlength="6"
                            placeholder="000000"
                            required
                            class="w-full sm:w-52 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm font-mono tracking-widest focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                        />
                        <button
                            type="submit"
                            class="shrink-0 rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] font-extrabold text-sm px-6 py-3 shadow-sm transition-all"
                        >
                            Verify Phone
                        </button>
                    </div>
                    @foreach ($errors->get('code') as $message)
                        <p class="mt-1.5 text-xs font-bold text-[#FF665F]">{{ $message }}</p>
                    @endforeach
                </div>
            </form>
        </section>

        {{-- 1. Profile Information (PATCH /profile -> route('profile.update')) --}}
        <section class="bg-white rounded-[28px] border border-[#ECE8DE] p-6 sm:p-8 shadow-huhu-soft space-y-5">
            <div>
                <h2 class="font-display font-bold text-xl text-[#171717]">Profile Information</h2>
                <p class="mt-1 text-xs sm:text-sm text-[#777777]">Update your account display name and email address.</p>
            </div>

            @if (session('status') === 'profile-updated')
                <div role="status" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] px-4 py-3 text-xs font-bold text-[#171717]">
                    Profile updated successfully.
                </div>
            @endif

            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('patch')

                <div>
                    <label for="prof-name" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Full Name</label>
                    <input
                        id="prof-name"
                        name="name"
                        type="text"
                        required
                        value="{{ old('name', $user?->name) }}"
                        class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                    />
                    @error('name')
                        <p class="mt-1 text-xs font-bold text-[#FF665F]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="prof-email" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Email Address</label>
                    <input
                        id="prof-email"
                        name="email"
                        type="email"
                        required
                        value="{{ old('email', $user?->email) }}"
                        class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                    />
                    @error('email')
                        <p class="mt-1 text-xs font-bold text-[#FF665F]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-xs text-[#777777]">
                    <strong class="text-[#171717]">Note:</strong> Extended customer profile fields (phone number, date of birth, gender) are currently read-only until a dedicated customer profile update endpoint is enabled on the backend.
                </div>

                <button type="submit" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-6 py-3 shadow-huhu-btn transition-all">
                    Save Changes
                </button>
            </form>
        </section>

        {{-- 2. Update Password (PUT /password -> route('password.update')) --}}
        @if (Route::has('password.update'))
            <section class="bg-white rounded-[28px] border border-[#ECE8DE] p-6 sm:p-8 shadow-sm space-y-5">
                <div>
                    <h2 class="font-display font-bold text-xl text-[#171717]">Update Password</h2>
                    <p class="mt-1 text-xs sm:text-sm text-[#777777]">Use at least 8 characters with uppercase, lowercase, numbers, and symbols.</p>
                </div>

                @if (session('status') === 'password-updated')
                    <div role="status" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] px-4 py-3 text-xs font-bold text-[#171717]">
                        Password updated successfully.
                    </div>
                @endif

                <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                    @csrf
                    @method('put')

                    <div>
                        <label for="cur-pass" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Current Password</label>
                        <input id="cur-pass" name="current_password" type="password" autocomplete="current-password" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                        @if ($errors->updatePassword->has('current_password'))
                            <p class="mt-1 text-xs font-bold text-[#FF665F]">{{ $errors->updatePassword->first('current_password') }}</p>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="new-pass" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">New Password</label>
                            <input id="new-pass" name="password" type="password" autocomplete="new-password" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                            @if ($errors->updatePassword->has('password'))
                                <p class="mt-1 text-xs font-bold text-[#FF665F]">{{ $errors->updatePassword->first('password') }}</p>
                            @endif
                        </div>
                        <div>
                            <label for="conf-pass" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Confirm Password</label>
                            <input id="conf-pass" name="password_confirmation" type="password" autocomplete="new-password" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                            @if ($errors->updatePassword->has('password_confirmation'))
                                <p class="mt-1 text-xs font-bold text-[#FF665F]">{{ $errors->updatePassword->first('password_confirmation') }}</p>
                            @endif
                        </div>
                    </div>

                    <button type="submit" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-6 py-3 shadow-huhu-btn transition-all">
                        Update Password
                    </button>
                </form>
            </section>
        @endif

        {{-- 3. Delete Account (DELETE /profile -> route('profile.destroy')) --}}
        @if (Route::has('profile.destroy'))
            <section class="bg-white rounded-[28px] border border-[#FF665F]/40 p-6 sm:p-8 space-y-4">
                <div>
                    <h2 class="font-display font-bold text-xl text-[#FF665F]">Delete Account</h2>
                    <p class="mt-1 text-xs sm:text-sm text-[#777777]">Once your account is deleted, all associated data will be permanently removed. Confirm your password to proceed.</p>
                </div>

                <form method="POST" action="{{ route('profile.destroy') }}" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end" onsubmit="return window.confirm('Are you sure you want to permanently delete your account?')">
                    @csrf
                    @method('delete')
                    <div class="flex-1">
                        <label for="del-pass" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Confirm Password</label>
                        <input id="del-pass" name="password" type="password" required placeholder="Enter current password" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#FF665F] focus:ring-2 focus:ring-[#FF665F]/30" />
                        @if ($errors->userDeletion->has('password'))
                            <p class="mt-1 text-xs font-bold text-[#FF665F]">{{ $errors->userDeletion->first('password') }}</p>
                        @endif
                    </div>
                    <button type="submit" class="rounded-2xl bg-[#FF665F] hover:brightness-95 text-white font-bold text-sm px-6 py-3 transition-all shrink-0">
                        Delete Account
                    </button>
                </form>
            </section>
        @endif
    </div>
</x-customer-layout>
