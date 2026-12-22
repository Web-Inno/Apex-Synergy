<x-admin-layout title="Roles & Permissions — HuHu Admin">
    <div
        x-data="adminRoles(@js([
            'endpoint' => route('admin.roles.index'),
            'storeUrl' => route('admin.roles.store'),
            'syncUrlTemplate' => route('admin.roles.permissions.sync', ['role' => '__ID__']),
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Roles &amp; Permissions</h2>
                <p class="mt-1 text-sm text-[#777777]">Create staff roles and assign module permissions.</p>
            </div>
            <button type="button" @click="createOpen = !createOpen" class="admin-btn admin-btn-primary self-start">
                + New Staff Role
            </button>
        </header>

        <x-admin.feedback />

        <form x-show="createOpen" x-cloak @submit.prevent="createRole()" class="admin-card grid grid-cols-1 sm:grid-cols-3 items-end gap-3 p-5">
            <div>
                <label class="admin-label">Role Name *</label>
                <input type="text" required maxlength="80" x-model="newRole.name" placeholder="e.g. Finance Admin" class="admin-input" />
            </div>
            <div>
                <label class="admin-label">Description</label>
                <input type="text" maxlength="255" x-model="newRole.description" placeholder="Manages settlements & refunds" class="admin-input" />
            </div>
            <div class="flex items-center justify-between gap-3">
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#171717] cursor-pointer">
                    <input type="checkbox" x-model="newRole.grant_admin_access" class="rounded border-[#CFC9BC]" />
                    <span>Admin Panel Access</span>
                </label>
                <button type="submit" :disabled="busyKey === 'create-role'" class="admin-btn admin-btn-primary shrink-0">
                    <span x-text="busyKey === 'create-role' ? 'Creating…' : 'Create Role'"></span>
                </button>
            </div>
        </form>

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm text-[#777777]">Loading roles…</div>

        <div x-show="!loading" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-4 rounded-[24px] bg-white border border-[#ECE8DE] p-4 shadow-sm space-y-2">
                <template x-for="role in roles" :key="role.id">
                    <button
                        type="button"
                        @click="selectRole(role.id)"
                        class="w-full text-left rounded-xl px-4 py-3 border transition-colors"
                        :class="selectedRoleId === role.id ? 'border-[#171717] bg-[#FFFBE6]' : 'border-[#ECE8DE] bg-[#FFFDF8] hover:border-[#FFD900]'"
                    >
                        <div class="font-bold text-sm text-[#171717]" x-text="role.name"></div>
                        <div class="text-xs text-[#777777]" x-text="role.slug"></div>
                    </button>
                </template>
            </div>

            <div class="lg:col-span-8 rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-sm space-y-5">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-display font-bold text-lg text-[#171717]" x-text="(selectedRole()?.name || 'Role') + ' Permissions'"></h3>
                    <button type="button" @click="savePermissions()" :disabled="busyKey !== null" class="rounded-xl bg-[#171717] text-[#FFD900] px-4 py-2 text-xs font-bold">Save Permissions</button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <template x-for="mod in modules" :key="mod.id">
                        <div class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 space-y-2">
                            <div class="font-bold text-sm text-[#171717]" x-text="mod.name"></div>
                            <div class="space-y-1.5">
                                <template x-for="perm in (mod.permissions || [])" :key="perm.id">
                                    <label class="flex items-center gap-2 text-xs text-[#171717] cursor-pointer">
                                        <input type="checkbox" :checked="isPermissionSelected(perm.id)" @change="togglePermission(perm.id, $event.target.checked)" class="rounded border-[#CFC9BC]" />
                                        <span x-text="perm.slug"></span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
