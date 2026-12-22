<x-delivery-layout title="Rider Profile — HuHu Rider" active-nav="profile">
    @php
        $user = auth()->user();
        $partner = $user?->deliveryPartnerProfile;
    @endphp

    <div class="space-y-6">
        {{-- Hero Header --}}
        <section class="rounded-[28px] bg-[#171717] text-white p-6 sm:p-7 shadow-huhu-card">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <span class="w-14 h-14 rounded-2xl bg-[#FFD900] text-[#171717] font-display font-bold text-2xl inline-flex items-center justify-center shrink-0">
                        {{ strtoupper(substr((string) ($user?->name ?? 'R'), 0, 1)) }}
                    </span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="font-display font-bold text-2xl sm:text-3xl text-white">{{ $user?->name ?? 'Delivery Partner' }}</h1>
                            @if ($partner?->verification_status)
                                <x-delivery-status-badge :status="$partner->verification_status" :label="'KYC: '.ucfirst($partner->verification_status)" />
                            @endif
                            @if ($partner?->availability_status)
                                <x-delivery-status-badge :status="$partner->availability_status" />
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-white/70">{{ $user?->email }}</p>
                    </div>
                </div>

                <a
                    href="{{ route('rider.profile.edit') }}"
                    class="self-start inline-flex items-center gap-2 rounded-2xl bg-[#FFD900] hover:bg-[#f2ce00] text-[#171717] px-4 py-2.5 text-xs font-extrabold transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <span>Edit Account Settings</span>
                </a>
            </div>
            @if ($partner && (! $partner->payout_method || ! $partner->payout_details))
                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#FFD900] bg-[#FFD900]/10 px-4 py-3">
                    <p class="text-xs sm:text-sm font-bold text-white">Set your payment information to receive your weekly rider salary.</p>
                    <a href="#payment-information" class="rounded-xl bg-[#FFD900] px-3.5 py-2 text-xs font-extrabold text-[#171717] hover:bg-[#f2ce00]">Add Payment Info ↓</a>
                </div>
            @endif
        </section>

        @if (session('status') === 'payout-details-updated')
            <div role="status" class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-xs sm:text-sm font-bold text-emerald-800">Your weekly payout information has been saved.</div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Account Information --}}
            <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-display font-bold text-lg text-[#171717]">Account Information</h2>
                    <a href="{{ route('rider.profile.edit') }}" class="text-xs font-bold text-[#171717] underline hover:text-[#777777]">Edit</a>
                </div>

                <dl class="space-y-3 text-sm">
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                        <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Full Name</dt>
                        <dd class="mt-1 font-bold text-[#171717]">{{ $user?->name ?? '—' }}</dd>
                    </div>
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 flex items-center justify-between gap-3">
                        <div>
                            <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Email Address</dt>
                            <dd class="mt-1 font-bold text-[#171717]">{{ $user?->email ?? '—' }}</dd>
                        </div>
                        <x-delivery-status-badge :status="$user?->email_verified_at ? 'verified' : 'pending'" :label="$user?->email_verified_at ? 'Verified' : 'Unverified'" />
                    </div>
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 flex items-center justify-between gap-3">
                        <div>
                            <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Phone Number</dt>
                            <dd class="mt-1 font-bold text-[#171717]">{{ $user?->phone ?: 'Not set' }}</dd>
                        </div>
                        <x-delivery-status-badge :status="$user?->phone_verified_at ? 'verified' : 'pending'" :label="$user?->phone_verified_at ? 'SMS Verified' : 'Unverified'" />
                    </div>
                </dl>
            </section>

            {{-- Rider Profile & Verification (Read-Only) --}}
            <section class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-display font-bold text-lg text-[#171717]">Vehicle & Verification</h2>
                    <span class="rounded-full bg-[#F5F3EE] border border-[#DFDCD2] px-2.5 py-0.5 text-[11px] font-bold text-[#555555]">Admin-Verified</span>
                </div>

                @if ($partner)
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                            <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Vehicle Type</dt>
                            <dd class="mt-1 font-bold text-[#171717] capitalize">{{ $partner->vehicle_type ? str_replace('_', ' ', $partner->vehicle_type) : '—' }}</dd>
                        </div>
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                            <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Vehicle Number</dt>
                            <dd class="mt-1 font-bold text-[#171717]">{{ $partner->vehicle_number ?: '—' }}</dd>
                        </div>
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                            <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">NRC Number</dt>
                            <dd class="mt-1 font-bold text-[#171717]">{{ $partner->nrc_number ?: 'Not provided' }}</dd>
                        </div>
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                            <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Verified At</dt>
                            <dd class="mt-1 font-bold text-[#171717]">{{ $partner->verified_at ? $partner->verified_at->format('M j, Y H:i') : 'Pending review' }}</dd>
                        </div>
                    </dl>

                    {{-- Document Submission Status --}}
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 space-y-2.5">
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">Submitted Verification Documents</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                            <div class="flex items-center justify-between rounded-xl bg-white border border-[#ECE8DE] px-3 py-2">
                                <span class="font-semibold text-[#171717]">NRC Front</span>
                                <x-delivery-status-badge :status="$partner->nrc_front_image ? 'verified' : 'offline'" :label="$partner->nrc_front_image ? 'On File' : 'Missing'" />
                            </div>
                            <div class="flex items-center justify-between rounded-xl bg-white border border-[#ECE8DE] px-3 py-2">
                                <span class="font-semibold text-[#171717]">NRC Back</span>
                                <x-delivery-status-badge :status="$partner->nrc_back_image ? 'verified' : 'offline'" :label="$partner->nrc_back_image ? 'On File' : 'Missing'" />
                            </div>
                            <div class="flex items-center justify-between rounded-xl bg-white border border-[#ECE8DE] px-3 py-2">
                                <span class="font-semibold text-[#171717]">Identity Document</span>
                                <x-delivery-status-badge :status="$partner->identity_document ? 'verified' : 'offline'" :label="$partner->identity_document ? 'On File' : 'Missing'" />
                            </div>
                            <div class="flex items-center justify-between rounded-xl bg-white border border-[#ECE8DE] px-3 py-2">
                                <span class="font-semibold text-[#171717]">Driver License</span>
                                <x-delivery-status-badge :status="$partner->license_document ? 'verified' : 'offline'" :label="$partner->license_document ? 'On File' : 'Missing'" />
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-3.5 text-xs text-[#171717] leading-relaxed">
                        <strong>Read-only partner records:</strong> Vehicle details and verification documents cannot be edited directly by riders. To request updates, open a ticket in <a href="{{ route('rider.support.index') }}" class="underline font-extrabold">Rider Support</a>.
                    </div>
                @else
                    <div class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#D9382F]">
                        No delivery partner profile record was found for this account. Please contact Support.
                    </div>
                @endif
            </section>
        </div>

        @php($payoutIncomplete = ! $partner?->payout_method || ! $partner?->payout_details)
        <section id="payment-information" class="scroll-mt-6 rounded-[26px] border p-6 shadow-sm space-y-4 {{ $payoutIncomplete ? 'bg-[#FFFBE6] border-[#FFD900]' : 'bg-white border-[#ECE8DE]' }}">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-lg text-[#171717]">Weekly Salary Payment Information</h2>
                    <p class="text-xs text-[#777777]">Your saved payout method and details for weekly rider earnings.</p>
                </div>
                <a href="{{ route('rider.profile.edit') }}#payment-information" class="text-xs font-bold text-[#171717] underline">Update</a>
            </div>
            @if ($partner && $payoutIncomplete)
                <p class="rounded-xl border border-[#FFD900] bg-white/70 p-3 text-xs font-bold text-[#171717]">Add your payout method and account or wallet details so your weekly salary can be sent.</p>
            @endif
            @if ($partner)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                        <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Payout Method</p>
                        <p class="mt-1 font-bold text-[#171717]">{{ $partner->payout_method ? ucwords(str_replace('_', ' ', $partner->payout_method)) : 'Not set' }}</p>
                    </div>
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5">
                        <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Account / Wallet Details</p>
                        <p class="mt-1 font-bold text-[#171717] whitespace-pre-wrap">{{ $partner->payout_details ?: 'Not set' }}</p>
                    </div>
                </div>
                @if ($partner->payout_qr_path)
                    <div>
                        <p class="mb-2 text-[10px] font-extrabold uppercase tracking-wider text-[#777777]">Payment QR</p>
                        <img src="{{ route('delivery.payout-details.qr') }}" alt="Your saved payout QR code" class="max-h-64 rounded-2xl border border-[#ECE8DE] bg-white p-2" />
                    </div>
                @else
                    <p class="text-xs text-[#777777]">No payment QR uploaded.</p>
                @endif
            @else
                <p class="text-sm text-[#777777]">Payment information is unavailable because this account has no rider profile.</p>
            @endif
        </section>
    </div>
</x-delivery-layout>
