@php
    $canManage = auth()->user()?->hasPermission('service_zones.manage') ?? false;
@endphp

<x-admin-layout title="Service Zones — HuHu Admin">
    <div
        x-data="adminServiceZones(@js([
            'endpoint' => route('admin.service-zones.index'),
            'storeUrl' => route('admin.service-zones.store'),
            'updateUrlTemplate' => route('admin.service-zones.update', ['serviceZone' => '__ID__']),
            'statusUrlTemplate' => route('admin.service-zones.status', ['serviceZone' => '__ID__']),
            'deleteUrlTemplate' => route('admin.service-zones.destroy', ['serviceZone' => '__ID__']),
            'feeStoreUrlTemplate' => route('admin.service-zones.fee-rules.store', ['serviceZone' => '__ID__']),
            'feeUpdateUrlTemplate' => route('admin.service-zones.fee-rules.update', ['serviceZone' => '__ZONE__', 'feeRule' => '__RULE__']),
            'feeStatusUrlTemplate' => route('admin.service-zones.fee-rules.status', ['serviceZone' => '__ZONE__', 'feeRule' => '__RULE__']),
            'feeDeleteUrlTemplate' => route('admin.service-zones.fee-rules.destroy', ['serviceZone' => '__ZONE__', 'feeRule' => '__RULE__']),
            'canManage' => $canManage,
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Service Zones &amp; Fee Rules</h2>
                <p class="mt-1 text-sm text-[#777777]">Configure delivery coverage boundaries and distance-based pricing tiers.</p>
            </div>
            @if ($canManage)
                <button type="button" @click="createOpen = !createOpen" class="self-start rounded-2xl bg-[#171717] text-[#FFD900] px-4 py-2.5 text-xs font-bold">
                    + New Service Zone
                </button>
            @endif
        </header>

        <x-admin.feedback />

        @if ($canManage)
            <form x-show="createOpen" x-cloak @submit.prevent="createZone()" class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Zone Name *</label>
                        <input type="text" required x-model="createForm.name" placeholder="Yangon Central" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Base Delivery Fee (MMK) *</label>
                        <input type="number" step="0.01" min="0" required x-model="createForm.base_delivery_fee" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-[#777777] mb-1">Boundary JSON (Optional)</label>
                    <textarea rows="2" x-model="createForm.boundary" placeholder='{"center_lat":16.805,"center_lng":96.15,"radius_km":8}' class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs font-mono"></textarea>
                </div>
                <button type="submit" :disabled="busyKey === 'create-zone'" class="rounded-xl bg-[#FFD900] text-[#171717] px-4 py-2 text-xs font-extrabold">Create Zone</button>
            </form>
        @endif

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm text-[#777777]">Loading service zones…</div>

        <div x-show="!loading && zones.length > 0" x-cloak class="space-y-4">
            <template x-for="zone in zones" :key="zone.id">
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-display font-bold text-lg text-[#171717]" x-text="zone.name"></span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold" :class="zone.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600'" x-text="zone.is_active ? 'Active' : 'Inactive'"></span>
                            </div>
                            <p class="text-xs text-[#777777]" x-text="'Base fee: ' + adminFormatMoney(zone.base_delivery_fee) + ' • ' + adminBoundarySummary(zone.boundary)"></p>
                        </div>

                        @if ($canManage)
                            <div class="flex flex-wrap gap-2">
                                <button type="button" @click="toggleZone(zone)" class="rounded-lg border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-1.5 text-xs font-bold text-[#171717]" x-text="zone.is_active ? 'Deactivate' : 'Activate'"></button>
                                <button type="button" @click="deleteZone(zone)" class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-bold text-white">Delete</button>
                            </div>
                        @endif
                    </div>

                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 space-y-2">
                        <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Distance Fee Rules</div>
                        <template x-for="rule in (zone.fee_rules || [])" :key="rule.id">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs py-1 border-b border-[#ECE8DE] last:border-b-0">
                                <span class="font-semibold text-[#171717]" x-text="`${rule.min_distance_km} – ${rule.max_distance_km} km → ${adminFormatMoney(rule.fee_amount)}`"></span>
                                @if ($canManage)
                                    <div class="flex gap-1.5">
                                        <button type="button" @click="toggleFeeRule(zone, rule)" class="underline font-bold" x-text="rule.is_active ? 'Disable' : 'Enable'"></button>
                                        <button type="button" @click="deleteFeeRule(zone, rule)" class="underline font-bold text-red-600">Remove</button>
                                    </div>
                                @endif
                            </div>
                        </template>

                        @if ($canManage)
                            <form @submit.prevent="createFeeRule(zone)" class="grid grid-cols-1 sm:grid-cols-4 gap-2 pt-2">
                                <input type="number" step="0.1" min="0" required x-model="ensureNewFeeForm(zone.id).min_distance_km" placeholder="Min km" class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs" />
                                <input type="number" step="0.1" min="0.1" required x-model="ensureNewFeeForm(zone.id).max_distance_km" placeholder="Max km" class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs" />
                                <input type="number" step="1" min="0" required x-model="ensureNewFeeForm(zone.id).fee_amount" placeholder="Fee (MMK)" class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs" />
                                <button type="submit" class="rounded-lg bg-[#171717] text-[#FFD900] px-3 py-1.5 text-xs font-bold">Add Rule</button>
                            </form>
                        @endif
                    </div>
                </div>
            </template>
        </div>
    </div>
</x-admin-layout>
