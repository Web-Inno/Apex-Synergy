<x-delivery-layout title="Notifications — HuHu Rider" active-nav="notifications">
    <div x-data="huhuRiderNotifications()" class="space-y-6">
        <x-delivery-toast model="toast" />

        {{-- Header --}}
        <section class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#1D1D1D] via-[#151515] to-[#0E0E0E] text-white border border-[#FFD900]/25 p-6 sm:p-8 shadow-[0_7px_0_rgba(255,217,0,0.85),0_24px_48px_-16px_rgba(23,23,23,0.4)]">
            <div class="pointer-events-none absolute -top-24 -right-16 w-72 h-72 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-[#FF665F]/10 blur-2xl"></div>

            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                <div class="space-y-2 max-w-2xl">
                    <div class="inline-flex items-center gap-2 rounded-full bg-[#FFD900] px-3.5 py-1 text-xs font-extrabold text-[#171717] shadow-xs">
                        <span>Unread:</span>
                        <span x-text="meta.unread_count ?? 0"></span>
                    </div>
                    <h1 class="font-display font-bold text-3xl sm:text-4xl tracking-tight text-white">
                        Rider <span class="text-[#FFD900]">Notifications</span>
                    </h1>
                    <p class="text-sm text-white/75 leading-relaxed">
                        Account, dispatch, verification, and order alerts delivered to your rider inbox.
                    </p>
                </div>

                <div class="rounded-2xl bg-white/5 backdrop-blur-sm border border-white/10 p-2.5 flex flex-wrap items-center gap-2 shrink-0">
                    <button
                        type="button"
                        @click="markAllRead()"
                        :disabled="markingAll || (meta.unread_count ?? 0) === 0"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#FFD900] hover:bg-[#FFE64D] text-[#171717] px-4 py-2.5 text-xs font-extrabold shadow-xs transition-all disabled:opacity-45 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span x-text="markingAll ? 'Marking...' : 'Mark All Read'"></span>
                    </button>

                    <button
                        type="button"
                        @click="load(page, true)"
                        :disabled="loading"
                        class="inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-white px-4 py-2.5 text-xs font-extrabold transition-all disabled:opacity-60 cursor-pointer"
                    >
                        <span x-text="loading ? 'Refreshing...' : 'Refresh'"></span>
                    </button>
                </div>
            </div>
        </section>

        {{-- Filter Toggle --}}
        <div class="flex items-center justify-between gap-3">
            <div class="inline-flex items-center gap-1.5 rounded-2xl bg-white border border-[#EAE0C5] p-1.5 shadow-[0_3px_0_rgba(232,224,204,0.8)]">
                <button
                    type="button"
                    @click="onlyUnread = false"
                    :class="!onlyUnread ? 'bg-[#171717] text-[#FFD900] shadow-xs' : 'text-[#555555] hover:text-[#171717] hover:bg-[#FFFBE6]'"
                    class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all cursor-pointer"
                >
                    All Alerts
                </button>
                <button
                    type="button"
                    @click="onlyUnread = true"
                    :class="onlyUnread ? 'bg-[#171717] text-[#FFD900] shadow-xs' : 'text-[#555555] hover:text-[#171717] hover:bg-[#FFFBE6]'"
                    class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all cursor-pointer"
                >
                    Unread Only
                </button>
            </div>

            <span class="inline-flex items-center gap-1.5 rounded-full bg-white border border-[#ECE8DE] px-3.5 py-1.5 text-xs font-semibold text-[#777777] shadow-xs" x-show="meta.total !== undefined" x-cloak>
                Total: <strong class="text-[#171717]" x-text="meta.total"></strong>
            </span>
        </div>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs sm:text-sm font-bold text-[#D9382F]" x-text="error"></div>

        <div x-show="loading && items.length === 0" class="space-y-3">
            <div class="h-24 rounded-[24px] bg-white border border-[#ECE8DE] animate-pulse"></div>
            <div class="h-24 rounded-[24px] bg-white border border-[#ECE8DE] animate-pulse"></div>
        </div>

        <div x-show="!loading && visibleItems.length === 0" x-cloak>
            <x-delivery-empty-state
                title="No notifications to show"
                description="You are all caught up. Dispatch offers, trip updates, and account notices will appear here."
            >
                <x-slot:icon>
                    <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                </x-slot:icon>
            </x-delivery-empty-state>
        </div>

        <div x-show="visibleItems.length > 0" x-cloak class="space-y-3">
            <template x-for="item in visibleItems" :key="item.id">
                <article
                    class="rounded-[26px] border p-5 shadow-[0_4px_0_rgba(232,224,204,0.8),0_12px_24px_-12px_rgba(23,23,23,0.08)] flex flex-col sm:flex-row sm:items-start justify-between gap-4 transition-all hover:-translate-y-0.5"
                    :class="item.read_at ? 'bg-white border-[#EAE0C5]' : 'bg-gradient-to-r from-[#FFFDF2] to-[#FFF6CC] border-[#FFD900]'"
                >
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="w-2 h-2 rounded-full shrink-0"
                                :class="item.read_at ? 'bg-[#CCCCCC]' : 'bg-[#171717]'"
                                aria-hidden="true"
                            ></span>
                            <h2 class="font-bold text-sm sm:text-base text-[#171717]" x-text="notificationTitle(item)"></h2>
                            <span class="text-[11px] font-semibold text-[#777777]" x-text="formatDateTime(item.created_at)"></span>
                        </div>
                        <p class="text-xs sm:text-sm text-[#555555] leading-relaxed" x-text="notificationBody(item)"></p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            x-show="!item.read_at"
                            @click="markRead(item)"
                            :disabled="busyId === item.id"
                            class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] px-3.5 py-2 text-xs font-extrabold transition-colors disabled:opacity-50"
                        >
                            <span x-text="busyId === item.id ? 'Saving...' : 'Mark Read'"></span>
                        </button>
                        <span x-show="item.read_at" class="rounded-full bg-[#F5F3EE] px-2.5 py-1 text-[11px] font-bold text-[#777777]">Read</span>
                    </div>
                </article>
            </template>

            {{-- Pagination --}}
            <div x-show="(meta.total || 0) > 20" class="flex items-center justify-between pt-2">
                <button
                    type="button"
                    @click="load(page - 1, false)"
                    :disabled="page <= 1 || loading"
                    class="rounded-xl bg-white border border-[#ECE8DE] px-4 py-2 text-xs font-bold text-[#171717] disabled:opacity-40"
                >
                    Previous
                </button>
                <span class="text-xs font-bold text-[#777777]" x-text="'Page ' + (meta.current_page || page)"></span>
                <button
                    type="button"
                    @click="load(page + 1, false)"
                    :disabled="page * 20 >= (meta.total || 0) || loading"
                    class="rounded-xl bg-white border border-[#ECE8DE] px-4 py-2 text-xs font-bold text-[#171717] disabled:opacity-40"
                >
                    Next
                </button>
            </div>
        </div>
    </div>

    <script>
        window.huhuRiderNotifications = function () {
            const headers = { Accept: 'application/json' };
            return {
                loading: true,
                markingAll: false,
                busyId: null,
                onlyUnread: false,
                page: 1,
                error: '',
                items: [],
                meta: { unread_count: 0, current_page: 1, total: 0 },
                toast: { show: false, type: 'success', message: '' },
                toastTimer: null,

                get visibleItems() {
                    return this.onlyUnread ? this.items.filter((n) => !n.read_at) : this.items;
                },

                init() {
                    this.load(1, false);
                },

                async load(page = 1, showToast = false) {
                    this.loading = true;
                    this.error = '';
                    this.page = Math.max(1, page);
                    try {
                        const res = await window.axios.get(@js(route('notifications.index')), {
                            params: { page: this.page },
                            headers,
                        });
                        this.items = Array.isArray(res.data?.data) ? res.data.data : [];
                        this.meta = res.data?.meta || { unread_count: 0, current_page: this.page, total: this.items.length };
                        if (showToast) this.notify('Notifications refreshed.', 'success');
                    } catch (err) {
                        this.error = err?.response?.data?.message || 'Unable to load notifications.';
                    } finally {
                        this.loading = false;
                    }
                },

                async markRead(item) {
                    if (!item || this.busyId) return;
                    this.busyId = item.id;
                    try {
                        await window.axios.patch(`/notifications/${encodeURIComponent(item.id)}/read`, {}, { headers });
                        item.read_at = new Date().toISOString();
                        this.meta.unread_count = Math.max(0, Number(this.meta.unread_count || 1) - 1);
                        this.notify('Notification marked as read.', 'success');
                    } catch (err) {
                        this.notify(err?.response?.data?.message || 'Unable to mark notification read.', 'error');
                    } finally {
                        this.busyId = null;
                    }
                },

                async markAllRead() {
                    if (this.markingAll) return;
                    this.markingAll = true;
                    try {
                        await window.axios.post(@js(route('notifications.read-all')), {}, { headers });
                        const nowIso = new Date().toISOString();
                        this.items.forEach((n) => { if (!n.read_at) n.read_at = nowIso; });
                        this.meta.unread_count = 0;
                        this.notify('All notifications marked as read.', 'success');
                    } catch (err) {
                        this.notify(err?.response?.data?.message || 'Unable to mark all as read.', 'error');
                    } finally {
                        this.markingAll = false;
                    }
                },

                notificationTitle(item) {
                    const data = item?.data || {};
                    return data.title || data.subject || data.event || (item?.type ? String(item.type).split('\\').pop() : 'Platform Notification');
                },

                notificationBody(item) {
                    const data = item?.data || {};
                    return data.message || data.body || data.description || 'Open your Rider Hub for the latest details.';
                },

                formatDateTime(iso) {
                    if (!iso) return '';
                    const d = new Date(iso);
                    return Number.isNaN(d.getTime()) ? '' : d.toLocaleString();
                },

                notify(message, type = 'success') {
                    this.toast = { show: true, type, message };
                    if (this.toastTimer) window.clearTimeout(this.toastTimer);
                    this.toastTimer = window.setTimeout(() => {
                        this.toast.show = false;
                    }, 4000);
                },
            };
        };
    </script>
</x-delivery-layout>
