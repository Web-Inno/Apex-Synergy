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

        <x-admin.feedback />

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm text-[#777777]">Loading audit logs…</div>

        <div x-show="!loading && items.length > 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                    <thead class="bg-[#FFFDF8]">
                        <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                            <th class="px-4 py-3 font-bold">When</th>
                            <th class="px-4 py-3 font-bold">Actor</th>
                            <th class="px-4 py-3 font-bold">Action</th>
                            <th class="px-4 py-3 font-bold">Target</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="item in items" :key="item.id">
                            <tr class="align-top">
                                <td class="px-4 py-4 text-xs text-[#777777]" x-text="adminFormatDateTime(item.created_at)"></td>
                                <td class="px-4 py-4 text-xs font-bold text-[#171717]" x-text="item.actor?.name || item.user?.name || 'System'"></td>
                                <td class="px-4 py-4 font-mono text-xs text-[#171717]" x-text="item.action"></td>
                                <td class="px-4 py-4 text-xs text-[#777777]" x-text="(item.auditable_type || '') + (item.auditable_id ? ' #' + item.auditable_id : '')"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <x-admin.pagination label="audit logs" />
    </div>
</x-admin-layout>
