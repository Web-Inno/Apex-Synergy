<x-delivery-layout title="Rider Profile — HuHu Rider" active-nav="profile">
    @php
        $user = auth()->user();
        $partner = $user?->deliveryPartnerProfile;
    @endphp

    <div class="space-y-7">
        <style>
            .huhu-profile-card {
                box-shadow:
                    0 5px 0 rgba(232, 224, 204, 0.9),
                    0 16px 32px -16px rgba(23, 23, 23, 0.12);
                transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.25s ease, border-color 0.25s ease;
            }

            .huhu-profile-card:hover {
                transform: translateY(-3px);
                border-color: #FFD900;
                box-shadow:
                    0 8px 0 rgba(255, 217, 0, 0.55),
                    0 22px 40px -16px rgba(23, 23, 23, 0.16);
            }

            @media (prefers-reduced-motion: reduce) {
                .huhu-profile-card {
                    transition: none !important;
                    transform: none !important;
                }
            }
        </style>

        {{-- Hero Header --}}
        <section class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#1D1D1D] via-[#151515] to-[#0E0E0E] text-white border border-[#FFD900]/25 p-6 sm:p-8 shadow-[0_7px_0_rgba(255,217,0,0.85),0_24px_48px_-16px_rgba(23,23,23,0.4)]">
            <div class="pointer-events-none absolute -top-24 -right-16 w-72 h-72 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-[#FF665F]/10 blur-2xl"></div>

            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                <div class="flex items-center gap-4">
                    <span class="w-16 h-16 rounded-2xl bg-gradient-to-br from-[#FFE954] via-[#FFD900] to-[#FFC400] text-[#171717] font-display font-bold text-2xl inline-flex items-center justify-center shrink-0 shadow-[0_6px_18px_-4px_rgba(255,217,0,0.5)]">
                        {{ strtoupper(substr((string) ($user?->name ?? 'R'), 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="font-display font-bold text-2xl sm:text-3xl text-white tracking-tight">{{ $user?->name ?? 'Delivery Partner' }}</h1>
                            @if ($partner?->verification_status)
                                <x-delivery-status-badge :status="$partner->verification_status" :label="'KYC: '.ucfirst($partner->verification_status)" />
                            @endif
                            @if ($partner?->availability_status)
                                <x-delivery-status-badge :status="$partner->availability_status" />
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-white/70 truncate">{{ $user?->email }}</p>
                    </div>
                </div>

                <a
                    href="{{ route('rider.profile.edit') }}"
                    class="self-start sm:self-center shrink-0 inline-flex items-center gap-2 rounded-2xl bg-[#FFD900] hover:bg-[#FFE64D] text-[#171717] px-5 py-3 text-xs font-extrabold shadow-huhu-btn transition-all"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <span>Edit Account Settings</span>
                </a>
            </div>

            @if ($partner && (! $partner->payout_method || ! $partner->payout_details))
                <div class="relative z-10 mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#FFD900]/60 bg-[#FFD900]/10 backdrop-blur-xs px-4 py-3.5">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#FFD900] animate-pulse shrink-0"></span>
                        <p class="text-xs sm:text-sm font-bold text-white">Set your payment information to receive your weekly rider salary.</p>
                    </div>
                    <a href="#payment-information" class="rounded-xl bg-[#FFD900] hover:bg-[#FFE64D] px-4 py-2 text-xs font-extrabold text-[#171717] transition-colors">Add Payment Info ↓</a>
                </div>
            @endif
        </section>

        @if (session('status') === 'payout-details-updated')
            <div role="status" class="flex items-center gap-2.5 rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-xs sm:text-sm font-bold text-emerald-800 shadow-xs">
                <svg class="w-4 h-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <span>Your weekly payout information has been saved.</span>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Account Information --}}
            <section class="huhu-profile-card rounded-[28px] bg-gradient-to-br from-white via-[#FFFDF8] to-[#FFF9E6] border border-[#ECE4CF] p-6 space-y-5">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#F2EFE7]">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-2xl bg-[#171717] text-[#FFD900] inline-flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </span>
                        <div>
                            <h2 class="font-display font-bold text-lg text-[#171717]">Account Information</h2>
                            <p class="text-[11px] font-medium text-[#777777]">Your login identity and verified contact details</p>
                        </div>
                    </div>
                    <a href="{{ route('rider.profile.edit') }}" class="rounded-xl bg-[#FFFBE6] border border-[#FFD900] hover:bg-[#FFD900] px-3 py-1.5 text-xs font-extrabold text-[#171717] transition-colors">Edit</a>
                </div>

                <dl class="space-y-3 text-sm">
                    <div class="rounded-2xl bg-white/95 border border-[#ECE8DE] p-4 shadow-xs">
                        <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#888888]">Full Name</dt>
                        <dd class="mt-1 font-display font-bold text-base text-[#171717]">{{ $user?->name ?? '—' }}</dd>
                    </div>
                    <div class="rounded-2xl bg-white/95 border border-[#ECE8DE] p-4 shadow-xs flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#888888]">Email Address</dt>
                            <dd class="mt-1 font-bold text-[#171717] truncate">{{ $user?->email ?? '—' }}</dd>
                        </div>
                        <x-delivery-status-badge :status="$user?->email_verified_at ? 'verified' : 'pending'" :label="$user?->email_verified_at ? 'Verified' : 'Unverified'" />
                    </div>
                    <div class="rounded-2xl bg-white/95 border border-[#ECE8DE] p-4 shadow-xs flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#888888]">Phone Number</dt>
                            <dd class="mt-1 font-mono font-bold text-[#171717]">{{ $user?->phone ?: 'Not set' }}</dd>
                        </div>
                        <x-delivery-status-badge :status="$user?->phone_verified_at ? 'verified' : 'pending'" :label="$user?->phone_verified_at ? 'SMS Verified' : 'Unverified'" />
                    </div>
                </dl>
            </section>

            {{-- Rider Profile & Verification (Read-Only) --}}
            <section class="huhu-profile-card rounded-[28px] bg-white border border-[#ECE4CF] p-6 space-y-5">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#F2EFE7]">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                        </span>
                        <div>
                            <h2 class="font-display font-bold text-lg text-[#171717]">Vehicle &amp; Verification</h2>
                            <p class="text-[11px] font-medium text-[#777777]">KYC identity and registered delivery vehicle</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900]/80 px-3 py-1 text-[11px] font-extrabold text-[#7A5B00] shrink-0">Admin-Verified</span>
                </div>

                @if ($partner)
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                            <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#888888]">Vehicle Type</dt>
                            <dd class="mt-1 font-display font-bold text-base text-[#171717] capitalize">{{ $partner->vehicle_type ? str_replace('_', ' ', $partner->vehicle_type) : '—' }}</dd>
                        </div>
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                            <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#888888]">Vehicle Number</dt>
                            <dd class="mt-1 font-mono font-bold text-sm text-[#171717]">{{ $partner->vehicle_number ?: '—' }}</dd>
                        </div>
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                            <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#888888]">NRC Number</dt>
                            <dd class="mt-1 font-mono font-bold text-xs sm:text-sm text-[#171717] break-all">{{ $partner->nrc_number ?: 'Not provided' }}</dd>
                        </div>
                        <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4">
                            <dt class="text-[10px] font-extrabold uppercase tracking-wider text-[#888888]">Verified At</dt>
                            <dd class="mt-1 font-bold text-sm text-[#171717]">{{ $partner->verified_at ? $partner->verified_at->format('M j, Y H:i') : 'Pending review' }}</dd>
                        </div>
                    </dl>

                    {{-- Document Submission Status --}}
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 space-y-3">
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#777777]">Submitted Verification Documents</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                            <div class="flex items-center justify-between rounded-xl bg-white border border-[#ECE8DE] px-3.5 py-2.5 shadow-xs">
                                <span class="font-bold text-[#171717]">NRC Front</span>
                                <x-delivery-status-badge :status="$partner->nrc_front_image ? 'verified' : 'offline'" :label="$partner->nrc_front_image ? 'On File' : 'Missing'" />
                            </div>
                            <div class="flex items-center justify-between rounded-xl bg-white border border-[#ECE8DE] px-3.5 py-2.5 shadow-xs">
                                <span class="font-bold text-[#171717]">NRC Back</span>
                                <x-delivery-status-badge :status="$partner->nrc_back_image ? 'verified' : 'offline'" :label="$partner->nrc_back_image ? 'On File' : 'Missing'" />
                            </div>
                            <div class="flex items-center justify-between rounded-xl bg-white border border-[#ECE8DE] px-3.5 py-2.5 shadow-xs">
                                <span class="font-bold text-[#171717]">Identity Document</span>
                                <x-delivery-status-badge :status="$partner->identity_document ? 'verified' : 'offline'" :label="$partner->identity_document ? 'On File' : 'Missing'" />
                            </div>
                            <div class="flex items-center justify-between rounded-xl bg-white border border-[#ECE8DE] px-3.5 py-2.5 shadow-xs">
                                <span class="font-bold text-[#171717]">Driver License</span>
                                <x-delivery-status-badge :status="$partner->license_document ? 'verified' : 'offline'" :label="$partner->license_document ? 'On File' : 'Missing'" />
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-4 text-xs text-[#171717] leading-relaxed">
                        <strong>Read-only partner records:</strong> Vehicle details and verification documents cannot be edited directly by riders. To request updates, open a ticket in <a href="{{ route('rider.support.index') }}" class="underline font-extrabold hover:text-[#FF665F]">Rider Support</a>.
                    </div>
                @else
                    <div class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#D9382F]">
                        No delivery partner profile record was found for this account. Please contact Support.
                    </div>
                @endif
            </section>
        </div>

        @php($payoutIncomplete = ! $partner?->payout_method || ! $partner?->payout_details)
        <section id="payment-information" class="huhu-profile-card scroll-mt-6 rounded-[28px] border p-6 space-y-5 {{ $payoutIncomplete ? 'bg-gradient-to-br from-[#FFFDF2] via-[#FFFBE0] to-[#FFF2B2] border-[#FFD900]' : 'bg-white border-[#ECE4CF]' }}">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b {{ $payoutIncomplete ? 'border-[#FFD900]/45' : 'border-[#F2EFE7]' }}">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-2xl bg-[#171717] text-[#FFD900] inline-flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="font-display font-bold text-lg text-[#171717]">Weekly Salary Payment Information</h2>
                        <p class="text-xs text-[#666666]">Your saved payout method and details for weekly rider earnings.</p>
                    </div>
                </div>
                <a href="{{ route('rider.profile.edit') }}#payment-information" class="inline-flex items-center gap-1.5 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-4 py-2 text-xs font-extrabold shadow-xs transition-colors">
                    <span>Update</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>

            @if ($partner && $payoutIncomplete)
                <p class="rounded-2xl border border-[#FFD900] bg-white/85 px-4 py-3 text-xs font-bold text-[#171717]">
                    Add your payout method and account or wallet details so your weekly salary can be sent.
                </p>
            @endif

            @if ($partner)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 text-sm">
                    <div class="rounded-2xl bg-white/95 border border-[#ECE8DE] p-4 shadow-xs">
                        <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#888888]">Payout Method</p>
                        <p class="mt-1 font-display font-bold text-base text-[#171717]">{{ $partner->payout_method ? ucwords(str_replace('_', ' ', $partner->payout_method)) : 'Not set' }}</p>
                    </div>
                    <div class="rounded-2xl bg-white/95 border border-[#ECE8DE] p-4 shadow-xs">
                        <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#888888]">Account / Wallet Details</p>
                        <p class="mt-1 font-bold text-[#171717] whitespace-pre-wrap">{{ $partner->payout_details ?: 'Not set' }}</p>
                    </div>
                </div>

                @if ($partner->payout_qr_path)
                    <div class="rounded-2xl bg-white/95 border border-[#ECE8DE] p-4 inline-block shadow-xs">
                        <p class="mb-2 text-[10px] font-extrabold uppercase tracking-wider text-[#888888]">Payment QR</p>
                        <img src="{{ route('delivery.payout-details.qr') }}" alt="Your saved payout QR code" class="max-h-64 rounded-xl border border-[#ECE8DE] bg-white p-1.5" />
                    </div>
                @else
                    <p class="text-xs font-medium text-[#777777]">No payment QR uploaded.</p>
                @endif
            @else
                <p class="text-sm text-[#777777]">Payment information is unavailable because this account has no rider profile.</p>
            @endif
        </section>
    </div>
</x-delivery-layout>
