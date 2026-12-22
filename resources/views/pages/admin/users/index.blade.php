<x-admin-layout title="Users — HuHu Admin">
    <div
        x-data="adminCollection(@js([
            'endpoint' => route('admin.users.index'),
            'filters' => ['q' => '', 'status' => ''],
            'perPage' => 15,
        ]))"
        class="space-y-6"
    >
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#1C1612] via-[#2B2219] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.25),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-amber-500/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2">
                        Identity Directory
                    </div>
                    <h2 class="font-display font-bold text-2xl sm:text-4xl text-white tracking-tight">Users</h2>
                    <p class="mt-1.5 text-sm text-white/75">Platform accounts across all roles — customers, kitchen owners, riders, and admins.</p>
                </div>
                <div class="self-start sm:self-center rounded-2xl bg-white/10 border border-white/15 px-5 py-3 text-center backdrop-blur-sm">
                    <div class="text-[10px] font-extrabold uppercase tracking-widest text-white/65">Total Accounts</div>
                    <div class="font-display font-bold text-2xl text-[#FFD900]" x-text="meta.total ?? 0"></div>
                </div>
            </div>
        </header>

        <section class="admin-filter-panel" aria-label="User filters">
            <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter by account status">
                @foreach ([
                    ['value' => '', 'label' => 'All'],
                    ['value' => 'active', 'label' => 'Active'],
                    ['value' => 'suspended', 'label' => 'Suspended'],
                    ['value' => 'deactivated', 'label' => 'Deactivated'],
                ] as $tab)
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="(filters.status === @js($tab['value'])).toString()"
                        @click="filters.status = @js($tab['value']); applyFilters()"
                        :class="filters.status === @js($tab['value'])
                            ? 'border-[#171717] bg-[#171717] text-white'
                            : 'border-[#DCD6C8] bg-[#FFFDF8] text-[#171717] hover:bg-[#FFFBE6]'"
                        class="admin-tab"
                    >
                        <span>{{ $tab['label'] }}</span>
                    </button>
                @endforeach
            </div>

            <form @submit.prevent="applyFilters()" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-12">
                <div class="xl:col-span-5">
                    <label for="user-q" class="admin-label">Search</label>
                    <input id="user-q" type="search" x-model="filters.q" placeholder="Name, email, phone" class="admin-input" />
                </div>
                <div class="xl:col-span-3">
                    <label for="user-status" class="admin-label">Status</label>
                    <select id="user-status" x-model="filters.status" class="admin-select">
                        <option value="">All statuses</option>
                        <option value="active">Active</option>
                        <option value="suspended">Suspended</option>
                        <option value="deactivated">Deactivated</option>
                    </select>
                </div>
                <div class="xl:col-span-1">
                    <label for="user-per-page" class="admin-label">Rows</label>
                    <select id="user-per-page" x-model="perPage" @change="changePerPage()" class="admin-select">
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                </div>
                <div class="flex items-end justify-end gap-2 xl:col-span-3">
                    <button type="submit" :disabled="loading" class="admin-btn admin-btn-primary">Apply</button>
                    <button type="button" @click="resetFilters()" :disabled="loading || !hasActiveFilters" class="admin-btn admin-btn-secondary">Reset</button>
                </div>
            </form>
        </section>

        <x-admin.feedback />

        <div x-show="loading" x-cloak class="admin-loading-state" aria-busy="true">Loading users…</div>

        <div x-show="!loading && items.length === 0" x-cloak class="admin-empty-state">
            <p class="admin-empty-title">No users found</p>
            <p class="admin-empty-text">Try adjusting the search or account status filter.</p>
            <button type="button" x-show="hasActiveFilters" @click="resetFilters()" class="admin-btn admin-btn-sm admin-btn-primary mt-4">Clear all filters</button>
        </div>

        <div x-show="!loading && items.length > 0" x-cloak class="admin-table-card">
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <caption class="sr-only">Platform user accounts and status</caption>
                    <thead>
                        <tr>
                            <th scope="col">User</th>
                            <th scope="col">Role</th>
                            <th scope="col">Status</th>
                            <th scope="col">Last Login</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="item in items" :key="item.id">
                            <tr>
                                <td>
                                    <div class="font-bold text-[#171717]" x-text="item.name || '—'"></div>
                                    <div class="mt-0.5 text-xs text-[#777777]" x-text="(item.email || '') + (item.phone ? ' • ' + item.phone : '')"></div>
                                </td>
                                <td class="text-xs capitalize text-[#171717]" x-text="item.role?.name || item.role?.slug || '—'"></td>
                                <td>
                                    <span class="admin-badge capitalize" :class="adminStatusClass(item.status)" x-text="item.status"></span>
                                </td>
                                <td class="text-xs text-[#777777]" x-text="adminFormatDateTime(item.last_login_at)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <x-admin.pagination label="users" />
    </div>
</x-admin-layout>
