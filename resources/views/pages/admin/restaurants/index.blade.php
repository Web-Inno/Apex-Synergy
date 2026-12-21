@php
    $adminUser = auth()->user();
    $canApprove = $adminUser?->hasPermission('restaurants.approve') ?? false;
@endphp

<x-admin-layout title="Restaurants — HuHu Admin">
    <div
        x-data="adminApprovalList(@js([
            'endpoint' => route('admin.restaurants.index'),
            'filters' => ['q' => '', 'approval_status' => ''],
            'perPage' => 15,
            'actionUrlTemplate' => route('admin.restaurants.approval', ['restaurant' => '__ID__']),
            'statusField' => 'approval_status',
            'actionLabel' => 'Restaurant',
            'canApprove' => $canApprove,
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Restaurants</h2>
                <p class="mt-1 text-sm text-[#777777]">Review restaurant partner profiles and approval status.</p>
            </div>
            <span class="text-xs font-semibold text-[#777777]">Total: <span x-text="meta.total ?? 0"></span></span>
        </header>

        <form @submit.prevent="applyFilters()" class="rounded-[24px] bg-white border border-[#ECE8DE] p-4 sm:p-5 shadow-sm grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 items-end" aria-label="Restaurant filters">
            <div>
                <label for="restaurant-q" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Search</label>
                <input id="restaurant-q" type="search" x-model="filters.q" placeholder="Name, slug, phone, email" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
            </div>
            <div>
                <label for="restaurant-approval" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Approval status</label>
                <select id="restaurant-approval" x-model="filters.approval_status" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]">
                    <option value="">All statuses</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                    <option value="suspended">Suspended</option>
                </select>
            </div>
            <div>
                <label for="restaurant-per-page" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Rows per page</label>
                <select id="restaurant-per-page" x-model="perPage" @change="changePerPage()" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]">
                    <option value="10">10</option>
                    <option value="15">15</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                </select>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="submit" :disabled="loading" class="rounded-xl bg-[#171717] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#2a2a2a] focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2 disabled:opacity-50">Apply</button>
                <button type="button" @click="resetFilters()" :disabled="loading" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2.5 text-sm font-bold text-[#171717] hover:bg-[#FFFDF8] focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2 disabled:opacity-50">Reset</button>
            </div>
        </form>

        <x-admin.feedback />

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm font-semibold text-[#777777]" aria-busy="true">
            Loading restaurants…
        </div>

        <div x-show="!loading && !loadError && items.length === 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center">
            <p class="font-display font-bold text-lg text-[#171717]">No restaurants found</p>
            <p class="mt-1 text-sm text-[#777777]">Try adjusting the search or approval status filter.</p>
        </div>

        <div x-show="!loading && items.length > 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                    <caption class="sr-only">Restaurant partners and approval status</caption>
                    <thead class="bg-[#FFFDF8]">
                        <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                            <th scope="col" class="px-4 py-3 font-bold">Restaurant</th>
                            <th scope="col" class="px-4 py-3 font-bold">Owner</th>
                            <th scope="col" class="px-4 py-3 font-bold">Contact</th>
                            <th scope="col" class="px-4 py-3 font-bold">Commission</th>
                            <th scope="col" class="px-4 py-3 font-bold">Approval</th>
                            <th scope="col" class="px-4 py-3 font-bold">Created</th>
                            @if ($canApprove)
                                <th scope="col" class="px-4 py-3 font-bold">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="item in items" :key="item.id">
                            <tr class="align-top">
                                <td class="px-4 py-4">
                                    <div class="font-bold text-[#171717]" x-text="item.name || '—'"></div>
                                    <div class="text-xs text-[#777777] mt-0.5" x-text="item.slug || '—'"></div>
                                    <div class="text-xs text-[#777777] mt-1 max-w-xs" x-show="item.description" x-text="item.description"></div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-[#171717]" x-text="item.user?.name || '—'"></div>
                                    <div class="text-xs text-[#777777]" x-text="item.user?.email || '—'"></div>
                                    <div class="text-xs text-[#777777]" x-text="item.user?.phone || ''"></div>
                                    <span class="mt-1 inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="adminStatusClass(item.user?.status)" x-text="adminLabel(item.user?.status)"></span>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="text-[#171717]" x-text="item.phone || '—'"></div>
                                    <div class="text-xs text-[#777777]" x-text="item.email || '—'"></div>
                                </td>
                                <td class="px-4 py-4 font-semibold text-[#171717]" x-text="item.commission_rate !== null && item.commission_rate !== undefined ? `${item.commission_rate}%` : '—'"></td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-bold" :class="adminStatusClass(item.approval_status)" x-text="adminLabel(item.approval_status)"></span>
                                    <div class="text-xs text-[#777777] mt-1" x-show="item.approved_at">Approved <span x-text="adminFormatDate(item.approved_at)"></span></div>
                                </td>
                                <td class="px-4 py-4 text-xs text-[#777777]" x-text="adminFormatDate(item.created_at)"></td>
                                @if ($canApprove)
                                    <td class="px-4 py-4">
                                        <div class="flex flex-wrap gap-2">
                                            <button type="button" x-show="item.approval_status !== 'approved'" @click="setStatus(item, 'approved')" :disabled="busyKey === `approval-${item.id}`" class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2 disabled:opacity-50">Approve</button>
                                            <button type="button" x-show="item.approval_status !== 'rejected'" @click="setStatus(item, 'rejected')" :disabled="busyKey === `approval-${item.id}`" class="rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400 focus:ring-offset-2 disabled:opacity-50">Reject</button>
                                            <button type="button" x-show="item.approval_status !== 'suspended'" @click="setStatus(item, 'suspended')" :disabled="busyKey === `approval-${item.id}`" class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs font-bold text-[#171717] hover:bg-[#FFFDF8] focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2 disabled:opacity-50">Suspend</button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <x-admin.pagination label="restaurants" />
    </div>
</x-admin-layout>
