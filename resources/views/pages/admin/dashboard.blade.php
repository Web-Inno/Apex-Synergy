@php
    $user = auth()->user();
@endphp

<x-admin-layout title="Admin Dashboard — HuHu">
    <div class="space-y-8">
        <section class="rounded-[28px] bg-[#171717] text-white p-6 sm:p-8 shadow-huhu-soft">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-2">
                    <span class="inline-flex items-center gap-2 rounded-full bg-[#FFD900] px-3.5 py-1 text-xs font-extrabold text-[#171717]">
                        Platform Administration
                    </span>
                    <h1 class="font-display font-bold text-2xl sm:text-3xl text-white">
                        Welcome, {{ $user?->name ?? 'Admin' }}
                    </h1>
                    <p class="text-sm text-white/75 max-w-xl">
                        Review partner onboarding, moderate menu items, manage service zones, and configure platform policies.
                    </p>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            <a href="{{ route('admin.menu-items.pending') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Menu Moderation Queue</div>
                <p class="mt-1 text-xs text-[#777777]">Approve, reject, or suspend pending restaurant menu items.</p>
            </a>

            <a href="{{ route('admin.service-zones.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Service Zones &amp; Fee Rules</div>
                <p class="mt-1 text-xs text-[#777777]">Configure delivery boundaries and distance-based fee tiers.</p>
            </a>

            <a href="{{ route('admin.settings.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Site Settings &amp; Policies</div>
                <p class="mt-1 text-xs text-[#777777]">Update site branding, Privacy Policy, Terms, and Merchant Policy.</p>
            </a>

            <a href="{{ route('admin.roles.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Roles &amp; Permissions</div>
                <p class="mt-1 text-xs text-[#777777]">Manage RBAC permissions across platform modules.</p>
            </a>

            <a href="{{ route('admin.settlements.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Partner Settlements</div>
                <p class="mt-1 text-xs text-[#777777]">Process payouts for restaurants and delivery partners.</p>
            </a>

            <a href="{{ route('admin.audit-logs.index') }}" class="rounded-[24px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm transition-all">
                <div class="font-display font-bold text-lg text-[#171717]">Audit Logs</div>
                <p class="mt-1 text-xs text-[#777777]">Inspect moderation decisions and administrative changes.</p>
            </a>
        </section>
    </div>
</x-admin-layout>
