@php
    $profileShowUrl = route('restaurant.pages.profile.show');
@endphp

<x-restaurant-layout title="Owner Account Settings — HuHu Partner" active-nav="profile">
    <div x-data="huhuRestaurantProfileEdit()" class="max-w-3xl mx-auto space-y-6">
        <x-restaurant-toast model="toast" />

        <div>
            <a href="{{ $profileShowUrl }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#777777] hover:text-[#171717]">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                <span>Back to Store Profile</span>
            </a>
            <h1 class="mt-2 font-display font-bold text-3xl text-[#171717] tracking-tight">Owner Account Settings</h1>
            <p class="mt-1 text-sm text-[#777777]">Update your owner login details, verified phone number, and password.</p>
        </div>

        <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-xs sm:text-sm text-[#171717]">
            <strong class="font-bold">Store Branding Note:</strong> To upload or change the Store Logo or Cover Banner for <strong>{{ $profile->name }}</strong>, visit the <a href="{{ $profileShowUrl }}" class="underline font-bold">Store Profile</a> page. Below you can update your personal owner login settings.
        </div>

        {{-- 1. Owner Account Information (PATCH /profile) --}}
        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 sm:p-8 shadow-sm space-y-5">
            <div>
                <h2 class="font-display font-bold text-xl text-[#171717]">Owner Information</h2>
                <p class="text-xs sm:text-sm text-[#777777] mt-0.5">Update your account display name and email address.</p>
            </div>

            @if (session('status') === 'profile-updated')
                <div role="status" class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] px-4 py-3 text-xs font-bold text-[#171717]">
                    Owner account information updated successfully.
                </div>
            @endif

            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('patch')

                <div>
                    <label for="owner-name" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Full Name</label>
                    <input id="owner-name" name="name" type="text" required value="{{ old('name', $user->name) }}" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    @error('name')
                        <p class="mt-1 text-xs font-bold text-[#D9382F]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="owner-email" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Email Address</label>
                    <input id="owner-email" name="email" type="email" required value="{{ old('email', $user->email) }}" class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    @error('email')
                        <p class="mt-1 text-xs font-bold text-[#D9382F]">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-6 py-3 shadow-huhu-btn transition-all">
                    Save Owner Info
                </button>
            </form>
        </section>

        {{-- 2. Phone Number SMS OTP Verification (/account/phone/otp & /account/phone/verify) --}}
        <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 sm:p-8 shadow-sm space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-display font-bold text-xl text-[#171717]">Phone Number Verification</h2>
                    <p class="text-xs sm:text-sm text-[#777777] mt-0.5">Verify or update your account contact phone via 6-digit SMS OTP.</p>
                </div>
                <span :class="phoneVerified ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]'" class="rounded-full border px-3 py-0.5 text-xs font-bold" x-text="phoneVerified ? 'Verified' : 'Unverified'"></span>
            </div>

            <div x-show="phoneError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 px-4 py-3 text-xs font-bold text-[#D9382F]" x-text="phoneError"></div>

            <form @submit.prevent="sendPhoneOtp()" class="space-y-2">
                <label for="owner-phone" class="block text-xs font-bold uppercase tracking-wider text-[#777777]">Phone Number (E.164 or 09...)</label>
                <div class="flex flex-col sm:flex-row gap-2.5">
                    <input id="owner-phone" type="text" required maxlength="20" x-model="phone" placeholder="09xxxxxxxxx" class="flex-1 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    <button type="submit" :disabled="sendingOtp" class="rounded-2xl bg-[#FFFBE6] hover:bg-[#FFD900] border border-[#FFD900] disabled:opacity-50 text-[#171717] font-bold text-xs sm:text-sm px-5 py-3 transition-colors" x-text="sendingOtp ? 'Sending...' : 'Send OTP'"></button>
                </div>
            </form>

            <form @submit.prevent="verifyPhoneOtp()" class="space-y-2">
                <label for="owner-otp" class="block text-xs font-bold uppercase tracking-wider text-[#777777]">6-Digit SMS Code</label>
                <div class="flex flex-col sm:flex-row gap-2.5">
                    <input id="owner-otp" type="text" inputmode="numeric" maxlength="6" required x-model="otpCode" placeholder="000000" class="sm:w-48 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm tracking-widest font-mono focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                    <button type="submit" :disabled="verifyingOtp || otpCode.trim().length !== 6" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] disabled:opacity-50 text-[#FFD900] font-bold text-xs sm:text-sm px-5 py-3 transition-colors" x-text="verifyingOtp ? 'Verifying...' : 'Verify Phone'"></button>
                </div>
            </form>
        </section>

        {{-- 3. Update Password (PUT /password) --}}
        @if (Route::has('password.update'))
            <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 sm:p-8 shadow-sm space-y-5">
                <div>
                    <h2 class="font-display font-bold text-xl text-[#171717]">Update Password</h2>
                    <p class="text-xs sm:text-sm text-[#777777] mt-0.5">Use at least 8 characters including uppercase, lowercase, numbers, and symbols.</p>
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
                        <label for="cur-pw" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Current Password</label>
                        <input id="cur-pw" name="current_password" type="password" autocomplete="current-password" required class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                        @if ($errors->updatePassword?->has('current_password'))
                            <p class="mt-1 text-xs font-bold text-[#D9382F]">{{ $errors->updatePassword->first('current_password') }}</p>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="new-pw" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">New Password</label>
                            <input id="new-pw" name="password" type="password" autocomplete="new-password" required class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                            @if ($errors->updatePassword?->has('password'))
                                <p class="mt-1 text-xs font-bold text-[#D9382F]">{{ $errors->updatePassword->first('password') }}</p>
                            @endif
                        </div>

                        <div>
                            <label for="conf-pw" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Confirm Password</label>
                            <input id="conf-pw" name="password_confirmation" type="password" autocomplete="new-password" required class="w-full rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] px-4 py-3 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                            @if ($errors->updatePassword?->has('password_confirmation'))
                                <p class="mt-1 text-xs font-bold text-[#D9382F]">{{ $errors->updatePassword->first('password_confirmation') }}</p>
                            @endif
                        </div>
                    </div>

                    <button type="submit" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-6 py-3 shadow-huhu-btn transition-all">
                        Update Password
                    </button>
                </form>
            </section>
        @endif
    </div>

    <script>
        window.huhuRestaurantProfileEdit = function () {
            const headers = { Accept: 'application/json' };

            return {
                phone: @js($user->phone ?? ''),
                phoneVerified: Boolean(@js($user->phone_verified_at !== null)),
                otpCode: '',
                sendingOtp: false,
                verifyingOtp: false,
                phoneError: '',
                toast: { show: false, type: 'success', message: '' },

                notify(type, message) {
                    this.toast = { show: true, type, message };
                    setTimeout(() => { if (this.toast.message === message) this.toast.show = false; }, 4000);
                },

                async sendPhoneOtp() {
                    this.sendingOtp = true;
                    this.phoneError = '';
                    try {
                        const res = await window.axios.post(@js(route('account.phone.otp')), { phone: this.phone.trim() }, { headers });
                        if (res.data?.phone) this.phone = res.data.phone;
                        this.notify('success', res.data?.message || 'Verification code sent.');
                    } catch (err) {
                        const errs = err?.response?.data?.errors;
                        this.phoneError = errs ? Object.values(errs).flat()[0] : (err?.response?.data?.message || 'Could not send OTP.');
                    } finally {
                        this.sendingOtp = false;
                    }
                },

                async verifyPhoneOtp() {
                    this.verifyingOtp = true;
                    this.phoneError = '';
                    try {
                        const res = await window.axios.post(@js(route('account.phone.verify')), {
                            phone: this.phone.trim(),
                            code: this.otpCode.trim(),
                        }, { headers });
                        if (res.data?.phone) this.phone = res.data.phone;
                        this.phoneVerified = true;
                        this.otpCode = '';
                        this.notify('success', res.data?.message || 'Phone number verified.');
                    } catch (err) {
                        const errs = err?.response?.data?.errors;
                        this.phoneError = errs ? Object.values(errs).flat()[0] : (err?.response?.data?.message || 'Invalid verification code.');
                    } finally {
                        this.verifyingOtp = false;
                    }
                },
            };
        };
    </script>
</x-restaurant-layout>
