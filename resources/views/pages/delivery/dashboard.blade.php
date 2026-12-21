@php
    $user = auth()->user();
    $profile = $user?->deliveryPartnerProfile;
    $verificationStatus = $profile?->verification_status ?? 'pending';
    $availabilityStatus = $profile?->availability_status ?? 'offline';
@endphp

<x-delivery-layout title="Rider Dashboard — HuHu" active-nav="dashboard">
    <div class="space-y-8">
        <section class="rounded-[28px] bg-[#171717] text-white p-6 sm:p-8 shadow-huhu-soft">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full bg-[#FFD900] px-3.5 py-1 text-xs font-extrabold text-[#171717]">
                            Rider Hub
                        </span>
                        <span class="inline-flex items-center rounded-full bg-white/10 px-3 py-1 text-xs font-bold text-white capitalize">
                            Verification: {{ $verificationStatus }}
                        </span>
                        <span class="inline-flex items-center rounded-full bg-white/10 px-3 py-1 text-xs font-bold text-[#FFD900] capitalize">
                            Availability: {{ $availabilityStatus }}
                        </span>
                    </div>
                    <h1 class="font-display font-bold text-2xl sm:text-3xl text-white">
                        Ready to Ride, {{ $user?->name ?? 'Partner' }}!
                    </h1>
                    <p class="text-sm text-white/75 max-w-xl">
                        Accept nearby delivery offers, update trip milestones, and track your distance-based earnings.
                    </p>
                </div>
            </div>
        </section>

        @if ($verificationStatus !== 'approved')
            <div class="rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-5 text-sm text-[#171717]">
                <strong>Verification Pending:</strong> Your rider profile is currently <strong>{{ $verificationStatus }}</strong>. Once approved by an administrator, you can go online and accept delivery requests.
            </div>
        @endif

        <section class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <a href="{{ route('delivery.requests.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Dispatch Requests</div>
                <p class="mt-1 text-xs text-[#777777]">View and respond to incoming nearby delivery offers.</p>
            </a>

            <a href="{{ route('delivery.deliveries.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">My Deliveries</div>
                <p class="mt-1 text-xs text-[#777777]">Manage active pickups, en-route updates, and dropoffs.</p>
            </a>

            <a href="{{ route('delivery.earnings') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Earnings</div>
                <p class="mt-1 text-xs text-[#777777]">Track completed trips, distance payouts, and cash collected.</p>
            </a>
        </section>
    </div>
</x-delivery-layout>
