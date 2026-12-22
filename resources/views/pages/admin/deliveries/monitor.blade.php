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
        <section class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900]">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#FFD900] animate-pulse"></span>
                    Live Dispatch Map
                </span>
                <h1 class="mt-2.5 font-display font-bold text-2xl sm:text-4xl tracking-tight">Active Delivery Monitoring</h1>
                <p class="mt-1.5 text-xs sm:text-sm text-white/75">
                    Real-time view of active deliveries, rider GPS freshness, and recorded breadcrumb routes.
                </p>
            </div>
            <div class="relative z-10 flex items-center gap-3 rounded-2xl bg-white/5 border border-white/10 p-2.5 backdrop-blur-sm shrink-0">
                <span class="text-xs text-white/75 pl-1" x-show="lastRefreshedAt" x-cloak x-text="'Updated: ' + adminFormatDateTime(lastRefreshedAt)"></span>
                <button
                    type="button"
                    @click="loadDeliveries(true)"
                    :disabled="loading"
                    class="rounded-xl bg-gradient-to-b from-[#FFE347] to-[#FFD900] hover:from-[#FFE96B] hover:to-[#FFE033] px-4 py-2.5 text-xs font-extrabold text-[#171717] shadow-[0_3px_0_#C89F00] active:translate-y-0.5 transition-all disabled:opacity-60"
                >
                    <span x-text="loading ? 'Refreshing...' : 'Refresh'"></span>
                </button>
            </div>
        </section>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" x-text="error"></div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 bg-gradient-to-b from-white to-[#FFFDF8] rounded-[28px] border border-[#ECE8DE] p-4 shadow-[0_6px_0_rgba(232,224,204,0.85),0_14px_30px_rgba(23,23,23,0.06)]">
                <div
                    x-ref="adminMap"
                    wire:ignore
                    class="h-[460px] w-full rounded-2xl border border-[#E6E2D8] overflow-hidden z-0"
                    aria-label="Admin live delivery monitoring map"
                ></div>
            </div>

            <div class="lg:col-span-4 bg-gradient-to-b from-white to-[#FFFDF8] rounded-[28px] border border-[#ECE8DE] p-5 shadow-[0_6px_0_rgba(232,224,204,0.85),0_14px_30px_rgba(23,23,23,0.06)] space-y-4">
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
