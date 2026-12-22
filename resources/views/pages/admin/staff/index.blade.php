<x-admin-layout title="Admin Staff — HuHu Admin">
    <div
        x-data="adminStaff(@js([
            'endpoint' => route('admin.staff.index'),
            'storeUrl' => route('admin.staff.store'),
            'roleUrlTemplate' => route('admin.staff.role.update', ['user' => '__ID__']),
            'statusUrlTemplate' => route('admin.staff.status.update', ['user' => '__ID__']),
            'rolesUrl' => route('admin.roles.index'),
            'currentUserId' => auth()->id(),
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Admin Staff Accounts</h2>
                <p class="mt-1 text-sm text-[#777777]">Create module-scoped admin accounts and manage staff access levels.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.roles.index') }}" class="admin-btn admin-btn-secondary">Manage Roles &amp; Permissions</a>
                <button type="button" @click="createOpen = !createOpen" class="admin-btn admin-btn-primary">
                    + New Admin Account
                </button>
            </div>
        </header>

        <x-admin.feedback />

        <form x-show="createOpen" x-cloak @submit.prevent="createStaff()" class="admin-card grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 p-5">
            <div>
                <label class="admin-label">Full Name *</label>
                <input type="text" required maxlength="120" x-model="form.name" placeholder="e.g. Aye Aye (Finance)" class="admin-input" />
            </div>
            <div>
                <label class="admin-label">Email Address *</label>
                <input type="email" required maxlength="150" x-model="form.email" placeholder="finance@apexsynergy.test" class="admin-input" />
            </div>
            <div>
                <label class="admin-label">Phone (Optional)</label>
                <input type="text" maxlength="40" x-model="form.phone" placeholder="+959..." class="admin-input" />
            </div>
            <div>
                <label class="admin-label">Temporary Password *</label>
                <div class="relative" x-data="{ showPwd: false }">
                    <input :type="showPwd ? 'text' : 'password'" required minlength="8" maxlength="128" x-model="form.password" placeholder="Min 8 characters" class="admin-input pr-16" />
                    <button
                        type="button"
                        @click="showPwd = !showPwd"
                        class="absolute inset-y-0 right-2.5 my-auto h-7 rounded-lg px-2 text-[11px] font-bold text-[#777777] hover:text-[#171717] hover:bg-[#FFFBE6]"
                        x-text="showPwd ? 'Hide' : 'Show'"
                    ></button>
                </div>
            </div>
            <div>
                <label class="admin-label">Access Level (Role) *</label>
                <select required x-model="form.role_id" class="admin-select">
                    <option value="">Select staff role…</option>
                    <template x-for="role in staffRoles" :key="role.id">
                        <option :value="role.id" x-text="role.name + ' (' + role.slug + ')'"></option>
                    </template>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" :disabled="busyKey === 'create-staff'" class="admin-btn admin-btn-primary w-full justify-center">
                    <span x-text="busyKey === 'create-staff' ? 'Creating…' : 'Create Admin Account'"></span>
                </button>
            </div>
        </form>

        <div x-show="loading" x-cloak class="admin-card p-8 text-center text-sm text-[#777777]">Loading admin staff…</div>

        <div x-show="!loading" x-cloak class="admin-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                    <thead class="bg-[#FFFDF8] text-[#777777] uppercase font-bold">
                        <tr>
                            <th class="px-4 py-3 text-left">Staff Member</th>
                            <th class="px-4 py-3 text-left">Contact</th>
                            <th class="px-4 py-3 text-left">Assigned Role</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-left">Last Login</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE8DE]">
                        <template x-for="member in staff" :key="member.id">
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-[#171717]" x-text="member.name"></div>
                                    <div class="text-[11px] text-[#777777]" x-show="Number(member.id) === Number(currentUserId)">(You)</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-[#171717]" x-text="member.email"></div>
                                    <div class="text-[11px] text-[#777777]" x-text="member.phone || '—'"></div>
                                </td>
                                <td class="px-4 py-3">
                                    <select
                                        :disabled="Number(member.id) === Number(currentUserId) || busyKey === 'role-' + member.id"
                                        @change="updateStaffRole(member, $event.target.value)"
                                        class="admin-select py-1.5 text-xs max-w-[200px]"
                                    >
                                        <template x-for="role in staffRoles" :key="role.id">
                                            <option :value="role.id" :selected="Number(role.id) === Number(member.role_id)" x-text="role.name"></option>
                                        </template>
                                    </select>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold capitalize" :class="adminStatusClass(member.status)" x-text="member.status"></span>
                                </td>
                                <td class="px-4 py-3 text-[#777777]" x-text="member.last_login_at ? new Date(member.last_login_at).toLocaleString() : 'Never'"></td>
                                <td class="px-4 py-3 text-right">
                                    <template x-if="Number(member.id) !== Number(currentUserId)">
                                        <button
                                            type="button"
                                            :disabled="busyKey === 'status-' + member.id"
                                            @click="toggleStatus(member)"
                                            class="rounded-lg border px-2.5 py-1 text-[11px] font-bold"
                                            :class="member.status === 'active' ? 'border-red-200 bg-red-50 text-red-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'"
                                            x-text="member.status === 'active' ? 'Suspend' : 'Activate'"
                                        ></button>
                                    </template>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="staff.length === 0">
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-[#777777]">No admin staff accounts found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-admin-layout>
