@php
    $adminUser = auth()->user();
    $canApprove = $adminUser?->hasPermission('branches.approve') ?? false;
    $canManageZones = $adminUser?->hasPermission('service_zones.manage') ?? false;
@endphp

<x-admin-layout title="Branch Details - HuHu Admin">
    <div
        x-data="adminRecordReview(@js([
            'endpoint' => route('admin.branches.show', ['branch' => $branchId]),
            'actionUrl' => route('admin.branches.approval', ['branch' => $branchId]),
            'statusField' => 'approval_status',
            'actionLabel' => 'Branch',
            'canApprove' => $canApprove,
            'canManageZones' => $canManageZones,
            'zoneIndexUrl' => $canManageZones ? route('admin.service-zones.index') : '',
            'zoneSyncUrl' => $canManageZones ? route('admin.branches.delivery-zones', ['branch' => $branchId]) : '',
            'initialData' => $branchData,
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <a href="{{ route('admin.branches.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#777777] hover:text-[#171717]">
                    &larr; Back to Branches
                </a>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="font-display font-bold text-2xl text-[#171717]" x-text="record?.name || 'Branch Details'"></h2>
                    <span class="admin-badge" :class="adminStatusClass(record?.approval_status)" x-text="adminLabel(record?.approval_status)"></span>
                    <span class="admin-badge admin-badge-sm border-[#ECE8DE] bg-white text-[#777777]">Read-only</span>
                </div>
                <p class="text-xs text-[#777777]" x-text="record?.slug ? `@${record.slug} - ID #${record.id}` : ''"></p>
            </div>

            @if ($canApprove)
                <div class="flex flex-wrap items-center gap-2" x-show="record">
                    <button type="button" x-show="record?.approval_status !== 'approved'" @click="setStatus('approved')" :disabled="busyKey === `approval-${record?.id}`" class="admin-btn admin-btn-sm admin-btn-success">Approve</button>
                    <button type="button" x-show="record?.approval_status !== 'rejected'" @click="setStatus('rejected')" :disabled="busyKey === `approval-${record?.id}`" class="admin-btn admin-btn-sm admin-btn-danger">Reject</button>
                    <button type="button" x-show="record?.approval_status !== 'suspended'" @click="setStatus('suspended')" :disabled="busyKey === `approval-${record?.id}`" class="admin-btn admin-btn-sm admin-btn-secondary">Suspend</button>
                </div>
            @endif
        </header>

        <x-admin.feedback />

        <div x-show="loading" class="admin-loading-state" aria-busy="true">Loading branch details…</div>
        <div x-show="loadError" x-cloak class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" x-text="loadError"></div>

        <div x-show="record" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="admin-card space-y-4 p-5">
                <h3 class="admin-section-title">Branch Information</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="admin-kv-label">Branch Name</dt>
                        <dd class="admin-kv-value font-semibold" x-text="record?.name || '-'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Slug</dt>
                        <dd class="admin-kv-value font-mono text-xs" x-text="record?.slug || '-'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Phone</dt>
                        <dd class="admin-kv-value" x-text="record?.phone || '-'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Email</dt>
                        <dd class="admin-kv-value break-all" x-text="record?.email || '-'"></dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="admin-kv-label">Address</dt>
                        <dd class="admin-kv-value" x-text="[record?.address, record?.township, record?.city].filter(Boolean).join(', ') || '-'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Landmark</dt>
                        <dd class="admin-kv-value" x-text="record?.landmark || '-'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Main Branch</dt>
                        <dd class="admin-kv-value" x-text="record?.is_main ? 'Yes' : 'No'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Operating Status</dt>
                        <dd class="mt-1"><span class="admin-badge" :class="adminStatusClass(record?.operating_status)" x-text="adminLabel(record?.operating_status)"></span></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Location Verification</dt>
                        <dd class="mt-1"><span class="admin-badge" :class="adminStatusClass(record?.location_verification_status)" x-text="adminLabel(record?.location_verification_status)"></span></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Delivery Radius</dt>
                        <dd class="admin-kv-value" x-text="record?.delivery_radius_km ? `${record.delivery_radius_km} km` : '-'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Minimum Order</dt>
                        <dd class="admin-kv-value" x-text="record?.minimum_order_amount ? adminFormatMoney(record.minimum_order_amount) : '-'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Average Prep Time</dt>
                        <dd class="admin-kv-value" x-text="record?.average_preparation_time ? `${record.average_preparation_time} min` : '-'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Coverage Suspended</dt>
                        <dd class="admin-kv-value" x-text="record?.coverage_suspended ? 'Yes' : 'No'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Coordinates</dt>
                        <dd class="admin-kv-value text-xs" x-text="record?.latitude && record?.longitude ? `${record.latitude}, ${record.longitude}` : '-'"></dd>
                    </div>
                </dl>
            </section>

            <section class="admin-card space-y-4 p-5">
                <h3 class="admin-section-title">Restaurant & Approval</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div class="sm:col-span-2">
                        <dt class="admin-kv-label">Restaurant</dt>
                        <dd class="admin-kv-value font-semibold" x-text="record?.restaurant?.name || '-'"></dd>
                        <dd class="mt-0.5 font-mono text-xs text-[#777777]" x-text="record?.restaurant?.slug ? `@${record.restaurant.slug}` : ''"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Restaurant Phone</dt>
                        <dd class="admin-kv-value" x-text="record?.restaurant?.phone || '-'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Restaurant Email</dt>
                        <dd class="admin-kv-value break-all" x-text="record?.restaurant?.email || '-'"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Owner</dt>
                        <dd class="admin-kv-value" x-text="record?.restaurant?.owner?.name || '-'"></dd>
                        <dd class="mt-0.5 text-xs text-[#777777]" x-text="record?.restaurant?.owner?.email || ''"></dd>
                        <dd class="mt-0.5 text-xs text-[#777777]" x-text="record?.restaurant?.owner?.phone || ''"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Restaurant Approval</dt>
                        <dd class="mt-1"><span class="admin-badge" :class="adminStatusClass(record?.restaurant?.approval_status)" x-text="adminLabel(record?.restaurant?.approval_status)"></span></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Approved By</dt>
                        <dd class="admin-kv-value" x-text="record?.approver?.name || '-'"></dd>
                        <dd class="mt-0.5 text-xs text-[#777777]" x-text="record?.approver?.email || ''"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Approved At</dt>
                        <dd class="admin-kv-value" x-text="adminFormatDateTime(record?.approved_at)"></dd>
                    </div>
                    <div>
                        <dt class="admin-kv-label">Created</dt>
                        <dd class="admin-kv-value" x-text="adminFormatDateTime(record?.created_at)"></dd>
                    </div>
                </dl>
            </section>

            <section class="admin-card space-y-4 p-5">
                <h3 class="admin-section-title">Service Areas</h3>
                <p x-show="!record?.service_areas?.length" class="text-xs text-[#777777]">No service area records.</p>
                <div class="space-y-2.5">
                    <template x-for="area in (record?.service_areas || [])" :key="area.id">
                        <div class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-3 text-xs space-y-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-bold text-[#171717]" x-text="adminLabel(area.coverage_type)"></span>
                                <span class="admin-badge admin-badge-sm" :class="adminStatusClass(area.status)" x-text="adminLabel(area.status)"></span>
                            </div>
                            <div class="text-[#777777]">
                                Approved radius: <span class="font-semibold text-[#171717]" x-text="area.approved_radius_km ? `${area.approved_radius_km} km` : '-'"></span>
                                - Requested: <span x-text="area.requested_radius_km ? `${area.requested_radius_km} km` : '-'"></span>
                                - Max: <span x-text="area.admin_max_radius_km ? `${area.admin_max_radius_km} km` : '-'"></span>
                            </div>
                            <div class="text-[#777777]" x-show="area.boundary_summary?.present">
                                Boundary: <span x-text="area.boundary_summary?.type || 'custom'"></span> (<span x-text="area.boundary_summary?.point_count ?? 0"></span> points)
                            </div>
                        </div>
                    </template>
                </div>
            </section>

            <section class="admin-card space-y-4 p-5">
                <h3 class="admin-section-title">Delivery Zones</h3>
                <p class="text-xs text-[#777777]">Assignments determine branch serviceability alongside existing radius and area checks; pricing remains configured centrally on each zone.</p>
                <p x-show="!record?.delivery_zones?.length" class="text-xs text-[#777777]">No delivery zone records.</p>
                <div class="space-y-2.5">
                    <template x-for="zone in (record?.delivery_zones || [])" :key="zone.id">
                        <div class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-3 text-xs space-y-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-bold text-[#171717]" x-text="zone.service_zone?.name || `Zone #${zone.service_zone_id}`"></span>
                                <div class="flex flex-wrap gap-1.5">
                                    <span class="admin-badge admin-badge-sm" :class="adminStatusClass(zone.approval_status)" x-text="adminLabel(zone.approval_status)"></span>
                                    <span class="admin-badge admin-badge-sm" x-text="zone.is_active ? 'Active' : 'Inactive'"></span>
                                </div>
                            </div>
                            <div class="text-[#777777]">
                                Base fee: <span class="font-semibold text-[#171717]" x-text="zone.service_zone ? adminFormatMoney(zone.service_zone.base_delivery_fee) : '-'"></span>
                            </div>
                        </div>
                    </template>
                </div>
                @if ($canManageZones)
                    <div class="border-t border-[#ECE8DE] pt-3 space-y-2">
                        <template x-for="zone in availableZones" :key="zone.id">
                            <label class="flex items-center gap-2 text-xs"><input type="checkbox" :value="zone.id" x-model.number="selectedZoneIds" class="rounded" /><span x-text="zone.name"></span></label>
                        </template>
                        <button type="button" @click="saveDeliveryZones()" :disabled="busyKey !== null" class="admin-btn admin-btn-sm admin-btn-primary">Save zone assignments</button>
                    </div>
                @endif
            </section>

            <section class="admin-card space-y-4 p-5">
                <h3 class="admin-section-title">Verification Documents</h3>
                <div class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-3 space-y-2">
                    <div class="text-xs font-bold text-[#171717]">Business Document</div>
                    <template x-if="record?.documents?.business_document?.url && !record?.documents?.business_document?.is_pdf">
                        <a :href="record.documents.business_document.url" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-lg border border-[#ECE8DE] bg-white">
                            <img :src="record.documents.business_document.url" alt="Branch business document" class="h-32 w-full object-cover hover:opacity-90 transition-opacity" />
                        </a>
                    </template>
                    <template x-if="record?.documents?.business_document?.url && record?.documents?.business_document?.is_pdf">
                        <a :href="record.documents.business_document.url" target="_blank" rel="noopener noreferrer" class="admin-btn admin-btn-sm admin-btn-secondary">Open PDF Document</a>
                    </template>
                    <template x-if="!record?.documents?.business_document?.available">
                        <p class="text-xs text-[#777777]">Not uploaded</p>
                    </template>
                    <template x-if="record?.documents?.business_document?.available && !record?.documents?.business_document?.exists">
                        <p class="text-xs font-medium text-amber-700">File reference on record (<span x-text="record.documents.business_document.filename"></span>)</p>
                    </template>
                </div>
            </section>

            <section class="admin-card space-y-4 p-5 lg:col-span-2">
                <h3 class="admin-section-title">Approval History</h3>
                <p x-show="!record?.approval_history?.length" class="text-xs text-[#777777]">No approval history recorded.</p>
                <ul class="divide-y divide-[#ECE8DE] text-xs">
                    <template x-for="entry in (record?.approval_history || [])" :key="entry.id">
                        <li class="py-2.5 flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <div class="font-bold text-[#171717]" x-text="adminLabel(entry.action)"></div>
                                <div class="text-[#777777] mt-0.5" x-text="entry.user ? `${entry.user.name} (${entry.user.email || 'no email'})` : 'System'"></div>
                                <div class="text-[#777777] mt-0.5" x-show="entry.new_values?.approval_status">New approval status: <span class="font-semibold text-[#171717]" x-text="adminLabel(entry.new_values?.approval_status)"></span></div>
                            </div>
                            <span class="text-[#777777]" x-text="adminFormatDateTime(entry.created_at)"></span>
                        </li>
                    </template>
                </ul>
            </section>
        </div>
    </div>
</x-admin-layout>
