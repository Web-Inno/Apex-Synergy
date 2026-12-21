@php
    $adminUser = auth()->user();
    $canApprove = $adminUser?->hasPermission('branches.approve') ?? false;
@endphp

<x-admin-layout title="Branches — HuHu Admin">
    <div
        x-data="adminApprovalList(@js([
            'endpoint' => route('admin.branches.index'),
            'filters' => ['q' => '', 'approval_status' => ''],
            'perPage' => 15,
            'actionUrlTemplate' => route('admin.branches.approval', ['branch' => '__ID__']),
            'statusField' => 'approval_status',
            'actionLabel' => 'Branch',
            'canApprove' => $canApprove,
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Branches</h2>
                <p class="mt-1 text-sm text-[#777777]">Review restaurant branch registrations and operating status.</p>
            </div>
            <span class="text-xs font-semibold text-[#777777]">Total: <span x-text="meta.total ?? 0"></span></span>
        </header>

        <form @submit.prevent="applyFilters()" class="rounded-[24px] bg-white border border-[#ECE8DE] p-4 sm:p-5 shadow-sm grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 items-end">
            <div>
                <label for="branch-q" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Search</label>
                <input id="branch-q" type="search" x-model="filters.q" placeholder="Name, city, township" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
            </div>
            <div>
                <label for="branch-approval" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Approval status</label>
                <select id="branch-approval" x-model="filters.approval_status" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm">
                    <option value="">All statuses</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                    <option value="suspended">Suspended</option>
                </select>
            </div>
            <div>
                <label for="branch-per-page" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Rows per page</label>
                <select id="branch-per-page" x-model="perPage" @change="changePerPage()" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm">
                    <option value="10">10</option>
                    <option value="15">15</option>
                    <option value="25">25</option>
                </select>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="submit" :disabled="loading" class="rounded-xl bg-[#171717] px-4 py-2.5 text-sm font-bold text-white">Apply</button>
                <button type="button" @click="resetFilters()" :disabled="loading" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2.5 text-sm font-bold text-[#171717]">Reset</button>
            </div>
        </form>

        <x-admin.feedback />

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm font-semibold text-[#777777]">Loading branches…</div>

        <div x-show="!loading && items.length > 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                    <thead class="bg-[#FFFDF8]">
                        <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                            <th class="px-4 py-3 font-bold">Branch</th>
                            <th class="px-4 py-3 font-bold">Restaurant</th>
                            <th class="px-4 py-3 font-bold">Location</th>
                            <th class="px-4 py-3 font-bold">Approval</th>
                            @if ($canApprove)
                                <th class="px-4 py-3 font-bold">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="item in items" :key="item.id">
                            <tr class="align-top">
                                <td class="px-4 py-4">
                                    <div class="font-bold text-[#171717]" x-text="item.name || '—'"></div>
                                    <div class="text-xs text-[#777777]" x-text="item.phone || '—'"></div>
                                </td>
                                <td class="px-4 py-4 text-xs text-[#171717]" x-text="item.restaurant_profile?.name || '—'"></td>
                                <td class="px-4 py-4 text-xs text-[#777777]" x-text="(item.address || '') + (item.township ? ', ' + item.township : '')"></td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold capitalize" :class="adminStatusClass(item.approval_status)" x-text="item.approval_status"></span>
                                </td>
                                @if ($canApprove)
                                    <td class="px-4 py-4">
                                        <div class="flex flex-wrap gap-1.5">
                                            <button type="button" x-show="item.approval_status !== 'approved'" @click="updateStatus(item, 'approved')" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white">Approve</button>
                                            <button type="button" x-show="item.approval_status !== 'rejected'" @click="updateStatus(item, 'rejected')" class="rounded-lg bg-red-600 px-2.5 py-1 text-xs font-bold text-white">Reject</button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-admin-layout>
