<x-admin-layout title="Live Delivery Monitor — HuHu Admin">
    <div
        x-data="huhuAdminDeliveryMap({
            endpoint: @js(route('admin.deliveries.active')),
            pollIntervalSeconds: @js((int) config('location.tracking_poll_interval_seconds', 5)),
        })"
        x-init="initMap($refs.adminMap)"
        @beforeunload.window="cleanup()"
        @pagehide.window="cleanup()"
        class="space-y-6"
    >
        <section class="rounded-[28px] bg-[#171717] text-white p-6 sm:p-8 shadow-huhu-soft flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center rounded-full bg-[#FFD900] px-3 py-0.5 text-xs font-extrabold text-[#171717]">
                    Live Dispatch Map
                </span>
                <h1 class="mt-2 font-display font-bold text-2xl sm:text-3xl">Active Delivery Monitoring</h1>
                <p class="mt-1 text-xs sm:text-sm text-white/75">
                    Real-time view of active deliveries, rider GPS freshness, and recorded breadcrumb routes.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs text-white/70" x-show="lastRefreshedAt" x-cloak x-text="'Updated: ' + adminFormatDateTime(lastRefreshedAt)"></span>
                <button
                    type="button"
                    @click="loadDeliveries(true)"
                    :disabled="loading"
                    class="rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] px-4 py-2.5 text-xs font-extrabold text-[#171717] disabled:opacity-60"
                >
                    <span x-text="loading ? 'Refreshing...' : 'Refresh'"></span>
                </button>
            </div>
        </section>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" x-text="error"></div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 bg-white rounded-[26px] border border-[#ECE8DE] p-4 shadow-sm">
                <div
                    x-ref="adminMap"
                    wire:ignore
                    class="h-[460px] w-full rounded-2xl border border-[#E6E2D8] overflow-hidden z-0"
                    aria-label="Admin live delivery monitoring map"
                ></div>
            </div>

            <div class="lg:col-span-4 bg-white rounded-[26px] border border-[#ECE8DE] p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-display font-bold text-lg text-[#171717]">Active Deliveries</h2>
                    <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2.5 py-0.5 text-xs font-bold text-[#171717]" x-text="deliveries.length"></span>
                </div>

                <div x-show="!loading && deliveries.length === 0" x-cloak class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-4 text-xs text-[#777777]">
                    No active deliveries in progress right now.
                </div>

                <div class="space-y-3 max-h-[400px] overflow-y-auto">
                    <template x-for="item in deliveries" :key="item.tracking_code">
                        <button
                            type="button"
                            @click="selectDelivery(item)"
                            class="w-full text-left rounded-2xl border p-3.5 transition-all"
                            :class="selectedTrackingCode === item.tracking_code ? 'border-[#171717] bg-[#FFFBE6]' : 'border-[#ECE8DE] bg-[#FFFDF8] hover:border-[#FFD900]'"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-sm text-[#171717]" x-text="item.order?.order_number || item.tracking_code"></span>
                                <span
                                    class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase"
                                    :class="item.partner?.current_latitude === null ? 'bg-gray-100 text-gray-600' : (item.partner?.is_stale ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200')"
                                    x-text="item.partner?.current_latitude === null ? 'No GPS' : (item.partner?.is_stale ? 'Stale' : 'Live')"
                                ></span>
                            </div>
                            <div class="mt-1 text-xs text-[#777777]" x-text="item.branch?.name || 'Branch'"></div>
                            <div class="mt-1 flex items-center justify-between text-[11px] text-[#777777]">
                                <span class="capitalize font-semibold text-[#171717]" x-text="String(item.status || '').replace(/_/g, ' ') + ' • ' + (item.partner?.vehicle_type || 'rider')"></span>
                                <span x-text="item.partner?.location_updated_at ? adminFormatDateTime(item.partner.location_updated_at) : 'No signal'"></span>
                            </div>
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
