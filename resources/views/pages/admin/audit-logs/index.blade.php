<x-admin-layout title="Audit Logs — HuHu Admin">
    <div
        x-data="adminAuditLogs(@js([
            'endpoint' => route('admin.audit-logs.index'),
            'filters' => ['action' => ''],
            'perPage' => 20,
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Audit Logs</h2>
                <p class="mt-1 text-sm text-[#777777]">Administrative actions and sensitive state changes.</p>
            </div>
            <span class="text-xs font-semibold text-[#777777]">Total: <span x-text="meta.total ?? 0"></span></span>
        </header>

        <section class="admin-filter-panel" aria-label="Audit log filters">
            <form @submit.prevent="applyFilters()" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-12">
                <div class="xl:col-span-6">
                    <label for="audit-action" class="admin-label">Action</label>
                    <input id="audit-action" type="search" x-model="filters.action" placeholder="e.g. subscription.activated" class="admin-input" />
                </div>
                <div class="xl:col-span-2">
                    <label for="audit-per-page" class="admin-label">Rows</label>
                    <select id="audit-per-page" x-model="perPage" @change="changePerPage()" class="admin-select">
                        <option value="10">10</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                    </select>
                </div>
                <div class="flex items-end justify-end gap-2 xl:col-span-4">
                    <button type="submit" :disabled="loading" class="admin-btn admin-btn-primary">Apply</button>
                    <button type="button" @click="resetFilters()" :disabled="loading || !hasActiveFilters" class="admin-btn admin-btn-secondary">Reset</button>
                </div>
            </form>
        </section>

        <x-admin.feedback />

        <div x-show="loading" x-cloak class="admin-loading-state" aria-busy="true">Loading audit logs…</div>

        <div x-show="!loading && items.length === 0" x-cloak class="admin-empty-state">
            <p class="admin-empty-title">No audit logs found</p>
            <p class="admin-empty-text">Try a different action keyword or clear the filter.</p>
            <button type="button" x-show="hasActiveFilters" @click="resetFilters()" class="admin-btn admin-btn-sm admin-btn-primary mt-4">Clear filter</button>
        </div>

        <div x-show="!loading && items.length > 0" x-cloak class="admin-table-card">
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <caption class="sr-only">Administrative audit trail</caption>
                    <thead>
                        <tr>
                            <th scope="col">When</th>
                            <th scope="col">Actor</th>
                            <th scope="col">Action</th>
                            <th scope="col">Target</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="item in items" :key="item.id">
                            <tr>
                                <td class="text-xs text-[#777777]" x-text="adminFormatDateTime(item.created_at)"></td>
                                <td class="text-xs font-bold text-[#171717]" x-text="item.actor?.name || item.user?.name || 'System'"></td>
                                <td class="font-mono text-xs text-[#171717]" x-text="item.action"></td>
                                <td class="text-xs text-[#777777]" x-text="(item.auditable_type || '') + (item.auditable_id ? ' #' + item.auditable_id : '')"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <x-admin.pagination label="audit logs" />
    </div>
</x-admin-layout>
