<x-admin-layout title="Users — HuHu Admin">
    <div
        x-data="adminCollection(@js([
            'endpoint' => route('admin.users.index'),
            'filters' => ['q' => '', 'status' => ''],
            'perPage' => 15,
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Users</h2>
                <p class="mt-1 text-sm text-[#777777]">Platform accounts across all roles.</p>
            </div>
            <span class="text-xs font-semibold text-[#777777]">Total: <span x-text="meta.total ?? 0"></span></span>
        </header>

        <form @submit.prevent="applyFilters()" class="rounded-[24px] bg-white border border-[#ECE8DE] p-4 sm:p-5 shadow-sm grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <div>
                <label for="user-q" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Search</label>
                <input id="user-q" type="search" x-model="filters.q" placeholder="Name, email, phone" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm" />
            </div>
            <div>
                <label for="user-status" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Status</label>
                <select id="user-status" x-model="filters.status" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm">
                    <option value="">All statuses</option>
                    <option value="active">Active</option>
                    <option value="suspended">Suspended</option>
                    <option value="deactivated">Deactivated</option>
                </select>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="submit" :disabled="loading" class="rounded-xl bg-[#171717] px-4 py-2.5 text-sm font-bold text-white">Apply</button>
                <button type="button" @click="resetFilters()" :disabled="loading" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2.5 text-sm font-bold text-[#171717]">Reset</button>
            </div>
        </form>

        <x-admin.feedback />

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm font-semibold text-[#777777]">Loading users…</div>

        <div x-show="!loading && items.length > 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                    <thead class="bg-[#FFFDF8]">
                        <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                            <th class="px-4 py-3 font-bold">User</th>
                            <th class="px-4 py-3 font-bold">Role</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold">Last Login</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="item in items" :key="item.id">
                            <tr class="align-top">
                                <td class="px-4 py-4">
                                    <div class="font-bold text-[#171717]" x-text="item.name || '—'"></div>
                                    <div class="text-xs text-[#777777]" x-text="(item.email || '') + (item.phone ? ' • ' + item.phone : '')"></div>
                                </td>
                                <td class="px-4 py-4 text-xs capitalize text-[#171717]" x-text="item.role?.name || item.role?.slug || '—'"></td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold capitalize" :class="adminStatusClass(item.status)" x-text="item.status"></span>
                                </td>
                                <td class="px-4 py-4 text-xs text-[#777777]" x-text="adminFormatDateTime(item.last_login_at)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <x-admin.pagination label="users" />
    </div>
</x-admin-layout>
