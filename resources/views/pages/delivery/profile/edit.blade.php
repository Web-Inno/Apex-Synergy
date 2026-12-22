<x-delivery-layout title="Edit Account Settings — HuHu Rider" active-nav="profile">
    @php
        $user = auth()->user();
        $partner = $user?->deliveryPartnerProfile;
    @endphp

    <div class="space-y-6">
        {{-- Top Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ route('rider.profile.show') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-white border border-[#ECE8DE] hover:border-[#171717] px-3.5 py-2 text-xs font-bold text-[#171717] transition-colors"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
                <span>Back to Rider Profile</span>
            </a>
        </div>

        <section class="rounded-[28px] bg-[#171717] text-white p-6 sm:p-7 shadow-huhu-card">
            <p class="text-[11px] font-extrabold uppercase tracking-widest text-[#FFD900]">Account Security & Contact</p>
            <h1 class="mt-1.5 font-display font-bold text-2xl sm:text-3xl tracking-tight text-white">
                Edit Account Settings
            </h1>
            <p class="mt-1 text-sm text-white/70 max-w-2xl">
                Update your account name, email, verified phone number, and password using existing account endpoints.
            </p>
        </section>

        @if (session('status') === 'profile-updated')
            <div role="status" class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-xs sm:text-sm font-bold text-emerald-800">
                Your account profile details have been updated.
            </div>
        @endif

        @if (session('status') === 'password-updated')
            <div role="status" class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-xs sm:text-sm font-bold text-emerald-800">
                Your account password has been updated.
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Weekly rider payout destination --}}
            <section id="payment-information" class="lg:col-span-2 rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <div>
                    <h2 class="font-display font-bold text-lg text-[#171717]">Weekly Salary Payment Information</h2>
                    <p class="text-xs text-[#777777]">Add the account or wallet where your weekly rider payout should be sent. You can also upload your payment QR code.</p>
                </div>
                @if ($partner)
                    <form method="POST" action="{{ route('delivery.payout-details.update') }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label for="rider-payout-method" class="block text-xs font-bold text-[#171717] mb-1.5">Payout Method</label>
                            <select id="rider-payout-method" name="payout_method" required class="w-full rounded-2xl border border-[#ECE8DE] text-sm text-[#171717]">
                                <option value="bank_transfer" @selected(old('payout_method', $partner->payout_method) === 'bank_transfer')>Bank transfer</option>
                                <option value="mobile_wallet" @selected(old('payout_method', $partner->payout_method) === 'mobile_wallet')>Mobile wallet</option>
                                <option value="cash" @selected(old('payout_method', $partner->payout_method) === 'cash')>Cash</option>
                            </select>
                            @error('payout_method')<p class="mt-1 text-xs font-bold text-[#D9382F]">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="rider-payout-details" class="block text-xs font-bold text-[#171717] mb-1.5">Account / Wallet Details</label>
                            <textarea id="rider-payout-details" name="payout_details" rows="3" required maxlength="2000" placeholder="Account holder, bank or wallet name, and account number" class="w-full rounded-2xl border border-[#ECE8DE] text-sm text-[#171717]">{{ old('payout_details', $partner->payout_details) }}</textarea>
                            @error('payout_details')<p class="mt-1 text-xs font-bold text-[#D9382F]">{{ $message }}</p>@enderror
                        </div>
                        <div class="md:col-span-2">
                            <label for="rider-payout-qr" class="block text-xs font-bold text-[#171717] mb-1.5">Payment QR Image</label>
                            <input id="rider-payout-qr" name="payout_qr" type="file" accept="image/png,image/jpeg,image/webp" class="block w-full text-sm text-[#555]" />
                            <p class="mt-1 text-[11px] text-[#777777]">PNG, JPG, or WebP, up to 5 MB. Uploading a new image replaces your current QR.</p>
                            @error('payout_qr')<p class="mt-1 text-xs font-bold text-[#D9382F]">{{ $message }}</p>@enderror
                        </div>
                        <div class="md:col-span-2 flex items-center gap-3">
                            <button type="submit" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-5 py-2.5 text-xs font-extrabold">Save Payment Information</button>
                            @if ($partner->payout_qr_path)<a href="{{ route('delivery.payout-details.qr') }}" target="_blank" rel="noopener" class="text-xs font-bold text-[#171717] underline">View current QR</a>@endif
                        </div>
                    </form>
                @else
                    <p class="text-sm text-[#777777]">A rider profile is required to add payout information.</p>
                @endif
            </section>

            {{-- 1. Account Profile (PATCH /profile) --}}
            <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <div>
                    <h2 class="font-display font-bold text-lg text-[#171717]">Account Name & Email</h2>
                    <p class="text-xs text-[#777777]">Changing your email will require re-verification.</p>
                </div>

                <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="rider-name" class="block text-xs font-bold text-[#171717] mb-1.5">Full Name</label>
                        <input
                            id="rider-name"
                            name="name"
                            type="text"
                            required
                            autocomplete="name"
                            value="{{ old('name', $user?->name) }}"
                            class="w-full rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-sm font-medium text-[#171717]"
                        />
                        @error('name')
                            <p class="mt-1 text-xs font-bold text-[#D9382F]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="rider-email" class="block text-xs font-bold text-[#171717] mb-1.5">Email Address</label>
                        <input
                            id="rider-email"
                            name="email"
                            type="email"
                            required
                            autocomplete="username"
                            value="{{ old('email', $user?->email) }}"
                            class="w-full rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-sm font-medium text-[#171717]"
                        />
                        @error('email')
                            <p class="mt-1 text-xs font-bold text-[#D9382F]">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-5 py-2.5 text-xs font-extrabold transition-colors">
                        Save Account Details
                    </button>
                </form>
            </section>

            {{-- 2. Phone SMS OTP Verification (POST /account/phone/otp & verify) --}}
            <section
                x-data="huhuRiderPhoneVerify({ initialPhone: @js($user?->phone ?? ''), verified: @js((bool) $user?->phone_verified_at) })"
                class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4"
            >
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display font-bold text-lg text-[#171717]">Phone Verification (SMS OTP)</h2>
                        <p class="text-xs text-[#777777]">Verify your rider contact number with a 6-digit SMS code.</p>
                    </div>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold"
                        :class="verified ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]'"
                        x-text="verified ? 'Verified' : 'Unverified'"
                    ></span>
                </div>

                <div x-show="notice" x-cloak role="status" class="rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-xs font-bold text-emerald-800" x-text="notice"></div>
                <div x-show="error" x-cloak role="alert" class="rounded-xl bg-[#FFF2F1] border border-[#FF665F]/40 p-3 text-xs font-bold text-[#D9382F]" x-text="error"></div>

                <div class="space-y-3">
                    <div>
                        <label for="rider-phone" class="block text-xs font-bold text-[#171717] mb-1.5">Phone Number</label>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input
                                id="rider-phone"
                                type="tel"
                                x-model.trim="phone"
                                placeholder="e.g., 09781234567"
                                class="flex-1 rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-sm font-medium text-[#171717]"
                            />
                            <button
                                type="button"
                                @click="sendOtp()"
                                :disabled="sending || !phone"
                                class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-4 py-2.5 text-xs font-extrabold transition-colors disabled:opacity-50"
                            >
                                <span x-text="sending ? 'Sending...' : 'Send OTP'"></span>
                            </button>
                        </div>
                    </div>

                    <div x-show="otpSent" x-cloak class="space-y-2 pt-2 border-t border-[#F2EFE8]">
                        <label for="rider-otp-code" class="block text-xs font-bold text-[#171717]">6-Digit Verification Code</label>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input
                                id="rider-otp-code"
                                type="text"
                                inputmode="numeric"
                                maxlength="6"
                                x-model.trim="code"
                                placeholder="123456"
                                class="flex-1 rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-sm font-mono tracking-widest text-[#171717]"
                            />
                            <button
                                type="button"
                                @click="verifyOtp()"
                                :disabled="verifying || code.length !== 6"
                                class="rounded-2xl bg-[#FFD900] hover:bg-[#f2ce00] text-[#171717] px-4 py-2.5 text-xs font-extrabold transition-colors disabled:opacity-50"
                            >
                                <span x-text="verifying ? 'Verifying...' : 'Verify Code'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 3. Update Password (PUT /password) --}}
            <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <div>
                    <h2 class="font-display font-bold text-lg text-[#171717]">Change Password</h2>
                    <p class="text-xs text-[#777777]">Use a strong, unique password to secure your rider account.</p>
                </div>

                <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="block text-xs font-bold text-[#171717] mb-1.5">Current Password</label>
                        <input
                            id="current_password"
                            name="current_password"
                            type="password"
                            required
                            autocomplete="current-password"
                            class="w-full rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-sm text-[#171717]"
                        />
                        @foreach ($errors->updatePassword->get('current_password') as $message)
                            <p class="mt-1 text-xs font-bold text-[#D9382F]">{{ $message }}</p>
                        @endforeach
                    </div>

                    <div>
                        <label for="new_password" class="block text-xs font-bold text-[#171717] mb-1.5">New Password</label>
                        <input
                            id="new_password"
                            name="password"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="w-full rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-sm text-[#171717]"
                        />
                        @foreach ($errors->updatePassword->get('password') as $message)
                            <p class="mt-1 text-xs font-bold text-[#D9382F]">{{ $message }}</p>
                        @endforeach
                    </div>

                    <div>
                        <label for="new_password_confirmation" class="block text-xs font-bold text-[#171717] mb-1.5">Confirm New Password</label>
                        <input
                            id="new_password_confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="w-full rounded-2xl border border-[#ECE8DE] focus:border-[#171717] focus:ring-0 text-sm text-[#171717]"
                        />
                    </div>

                    <button type="submit" class="rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-5 py-2.5 text-xs font-extrabold transition-colors">
                        Update Password
                    </button>
                </form>
            </section>

            {{-- 4. Vehicle & KYC Read-Only Info --}}
            <section class="rounded-[26px] bg-[#FFFBE6] border border-[#FFD900] p-6 space-y-3 self-start">
                <h2 class="font-display font-bold text-lg text-[#171717]">Vehicle & Verification Documents</h2>
                <p class="text-xs sm:text-sm text-[#555555] leading-relaxed">
                    Vehicle type, license plate number, NRC records, and verification documents are managed under administrator KYC review. There is currently no self-service API to modify delivery partner vehicle or identity documents.
                </p>
                <div class="pt-1">
                    <a href="{{ route('rider.support.index') }}" class="inline-flex items-center gap-2 rounded-2xl bg-[#171717] text-[#FFD900] px-4 py-2.5 text-xs font-extrabold">
                        <span>Request Document Update via Support</span>
                    </a>
                </div>
            </section>
        </div>
    </div>

    <script>
        window.huhuRiderPhoneVerify = function (config) {
            const headers = { Accept: 'application/json' };
            return {
                phone: config.initialPhone || '',
                verified: Boolean(config.verified),
                code: '',
                otpSent: false,
                sending: false,
                verifying: false,
                notice: '',
                error: '',

                async sendOtp() {
                    if (!this.phone || this.sending) return;
                    this.sending = true;
                    this.notice = '';
                    this.error = '';
                    try {
                        const res = await window.axios.post(@js(route('account.phone.otp')), { phone: this.phone }, { headers });
                        this.otpSent = true;
                        this.phone = res.data?.phone || this.phone;
                        this.notice = res.data?.message || 'A 6-digit verification code has been sent.';
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to send verification code.';
                    } finally {
                        this.sending = false;
                    }
                },

                async verifyOtp() {
                    if (this.code.length !== 6 || this.verifying) return;
                    this.verifying = true;
                    this.notice = '';
                    this.error = '';
                    try {
                        const res = await window.axios.post(@js(route('account.phone.verify')), {
                            phone: this.phone,
                            code: this.code,
                        }, { headers });
                        this.verified = true;
                        this.otpSent = false;
                        this.code = '';
                        this.phone = res.data?.phone || this.phone;
                        this.notice = res.data?.message || 'Phone number verified.';
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Invalid or expired verification code.';
                    } finally {
                        this.verifying = false;
                    }
                },
            };
        };
    </script>
</x-delivery-layout>
