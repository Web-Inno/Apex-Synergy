<x-guest-layout>
    <x-slot name="title">Delivery Partner Registration — HuHu Food Delivery</x-slot>

    <x-auth-layout
        tagline="Ride With HuHu"
        subtitle="Register as a delivery partner. After verifying your email and phone, an administrator will review your profile."
    >
        @php
            $hasStepOneErrors = $errors->hasAny(['email', 'password', 'password_confirmation']);
            $initialStep = ($errors->any() && ! $hasStepOneErrors) ? 2 : 1;
        @endphp

        <div
            x-data="{
                step: {{ $initialStep }},
                stepOneError: '',
                email: @js(old('email', '')),
                continueToStepTwo() {
                    this.stepOneError = '';
                    const emailEl = this.$refs.emailInput;
                    const passEl = document.getElementById('password');
                    const confirmEl = document.getElementById('password_confirmation');

                    const emailVal = (emailEl?.value || '').trim();
                    const passVal = passEl?.value || '';
                    const confirmVal = confirmEl?.value || '';

                    if (!emailVal || !emailEl.checkValidity()) {
                        this.stepOneError = 'Please enter a valid email address.';
                        emailEl?.focus();
                        return;
                    }
                    if (passVal.length < 8) {
                        this.stepOneError = 'Password must be at least 8 characters.';
                        passEl?.focus();
                        return;
                    }
                    if (passVal !== confirmVal) {
                        this.stepOneError = 'Password confirmation does not match.';
                        confirmEl?.focus();
                        return;
                    }

                    this.step = 2;
                },
                handleSubmit(event) {
                    const passEl = document.getElementById('password');
                    const confirmEl = document.getElementById('password_confirmation');
                    if (!(passEl?.value) || !(confirmEl?.value)) {
                        event.preventDefault();
                        this.step = 1;
                        this.stepOneError = 'Please enter and confirm your password before submitting.';
                    }
                }
            }"
        >
            <div class="mb-5">
                <h1 class="font-display font-bold text-2xl sm:text-[28px] leading-tight text-[#171717]">
                    Delivery Partner Registration
                </h1>
                <p class="mt-1 text-sm text-[#777777]" x-show="step === 1">
                    Step 1 of 2 — Create your rider login credentials.
                </p>
                <p class="mt-1 text-sm text-[#777777]" x-show="step === 2" x-cloak>
                    Step 2 of 2 — Enter your personal, vehicle, and NRC details.
                </p>

                {{-- Step Progress Indicator --}}
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        @click="step = 1; stepOneError = ''"
                        class="flex items-center gap-2 rounded-xl border px-3 py-2 text-left text-xs font-bold transition-all"
                        :class="step === 1 ? 'border-[#171717] bg-[#FFD900]/30 text-[#171717]' : 'border-[#E6E2D8] bg-[#FFFDF8] text-[#777777] hover:text-[#171717]'"
                    >
                        <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[11px] font-extrabold"
                              :class="step === 1 ? 'bg-[#171717] text-white' : 'bg-[#E6E2D8] text-[#171717]'">1</span>
                        <span>Account</span>
                    </button>
                    <button
                        type="button"
                        @click="continueToStepTwo()"
                        class="flex items-center gap-2 rounded-xl border px-3 py-2 text-left text-xs font-bold transition-all"
                        :class="step === 2 ? 'border-[#171717] bg-[#FFD900]/30 text-[#171717]' : 'border-[#E6E2D8] bg-[#FFFDF8] text-[#777777] hover:text-[#171717]'"
                    >
                        <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[11px] font-extrabold"
                              :class="step === 2 ? 'bg-[#171717] text-white' : 'bg-[#E6E2D8] text-[#171717]'">2</span>
                        <span>Rider Info</span>
                    </button>
                </div>
            </div>

            <form method="POST" action="{{ route('register.delivery-partner.store') }}" enctype="multipart/form-data" class="space-y-4" @submit="handleSubmit($event)">
                @csrf

                {{-- STEP 1: Email, Password, Confirm Password --}}
                <div x-show="step === 1" class="space-y-4">
                    <div x-show="stepOneError" x-cloak class="rounded-2xl border border-[#FF665F]/40 bg-[#FF665F]/10 px-4 py-3 text-xs font-semibold text-[#FF665F]" x-text="stepOneError"></div>

                    <div>
                        <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">Email Address *</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            x-ref="emailInput"
                            x-model="email"
                            :required="step === 1"
                            autocomplete="email"
                            placeholder="rider@example.com"
                            class="block w-full px-4 py-3 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-sm text-[#171717] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:border-[#171717]"
                        />
                        @error('email') <p class="mt-1 text-xs font-semibold text-[#FF665F]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <x-password-input id="password" label="Password *" placeholder="Create a password (min. 8 characters)" autocomplete="new-password" :required="false" x-bind:required="step === 1" :has-error="$errors->has('password')" />
                        @error('password') <p class="mt-1 text-xs font-semibold text-[#FF665F]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <x-password-input id="password_confirmation" name="password_confirmation" label="Confirm Password *" placeholder="Repeat your password" autocomplete="new-password" :required="false" x-bind:required="step === 1" :has-error="$errors->has('password_confirmation')" />
                        @error('password_confirmation') <p class="mt-1 text-xs font-semibold text-[#FF665F]">{{ $message }}</p> @enderror
                    </div>

                    <button
                        type="button"
                        @click="continueToStepTwo()"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm py-3.5 shadow-huhu-btn transition-all"
                    >
                        <span>Continue to Register</span>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </button>
                </div>

                {{-- STEP 2: Required Rider, Vehicle & NRC Information --}}
                <div x-show="step === 2" x-cloak class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">Full Name *</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" :required="step === 2" class="block w-full px-4 py-3 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-sm text-[#171717]" />
                            @error('name') <p class="mt-1 text-xs font-semibold text-[#FF665F]">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">Phone *</label>
                            <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="09..." :required="step === 2" class="block w-full px-4 py-3 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-sm text-[#171717]" />
                            @error('phone') <p class="mt-1 text-xs font-semibold text-[#FF665F]">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <x-nrc-input />

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="vehicle_type" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">Vehicle Type *</label>
                            <select id="vehicle_type" name="vehicle_type" :required="step === 2" class="block w-full px-4 py-3 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-sm text-[#171717]">
                                <option value="bicycle" @selected(old('vehicle_type') === 'bicycle')>Bicycle</option>
                                <option value="motorcycle" @selected(old('vehicle_type', 'motorcycle') === 'motorcycle')>Motorcycle</option>
                                <option value="car" @selected(old('vehicle_type') === 'car')>Car</option>
                                <option value="van" @selected(old('vehicle_type') === 'van')>Van</option>
                            </select>
                            @error('vehicle_type') <p class="mt-1 text-xs font-semibold text-[#FF665F]">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="vehicle_number" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">Vehicle Number (Optional)</label>
                            <input id="vehicle_number" name="vehicle_number" type="text" value="{{ old('vehicle_number') }}" class="block w-full px-4 py-3 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-sm text-[#171717]" />
                            @error('vehicle_number') <p class="mt-1 text-xs font-semibold text-[#FF665F]">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <section class="rounded-2xl border border-[#E6E2D8] bg-white p-4 shadow-sm">
                        <div class="mb-3">
                            <h2 class="text-sm font-bold text-[#171717]">NRC card verification</h2>
                            <p class="mt-0.5 text-xs text-[#777777]">Both sides of your NRC are required for administrator review.</p>
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <x-nrc-image-upload name="nrc_front_image" label="NRC Front" />
                            <x-nrc-image-upload name="nrc_back_image" label="NRC Back" />
                        </div>
                    </section>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="identity_document" class="block text-xs font-semibold text-[#171717]/75 mb-1">Identity Document (Optional)</label>
                            <input id="identity_document" name="identity_document" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" class="block w-full text-xs text-[#777777]" />
                            @error('identity_document') <p class="mt-1 text-xs font-semibold text-[#FF665F]">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="license_document" class="block text-xs font-semibold text-[#171717]/75 mb-1">License Document (Optional)</label>
                            <input id="license_document" name="license_document" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" class="block w-full text-xs text-[#777777]" />
                            @error('license_document') <p class="mt-1 text-xs font-semibold text-[#FF665F]">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex items-center gap-3 pt-1">
                        <button
                            type="button"
                            @click="step = 1"
                            class="rounded-2xl border border-[#E6E2D8] bg-[#FFFDF8] hover:bg-white px-5 py-3.5 text-sm font-bold text-[#171717] transition-all"
                        >
                            Back
                        </button>
                        <button type="submit" class="flex-1 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm py-3.5 shadow-huhu-btn transition-all">
                            Continue to Email Verification
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <p class="mt-5 text-center text-xs text-[#777777]">
            Already registered?
            <a href="{{ route('login') }}" class="font-bold text-[#171717] underline decoration-[#FFD900] decoration-2">Log In</a>
        </p>
    </x-auth-layout>
</x-guest-layout>
