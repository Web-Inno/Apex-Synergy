@php
    $adminUser = auth()->user();
    $canVerify = $adminUser?->hasPermission('delivery_partners.verify') ?? false;
    $canManageZones = $adminUser?->hasPermission('service_zones.manage') ?? false;
@endphp

<x-admin-layout title="Delivery Partner Details - HuHu Admin">
    <div
        x-data="adminRecordReview(@js([
            'endpoint' => route('admin.delivery-partners.show', ['deliveryPartner' => $deliveryPartnerId]),
            'actionUrl' => route('admin.delivery-partners.verification', ['deliveryPartner' => $deliveryPartnerId]),
            'statusField' => 'verification_status',
            'actionLabel' => 'Delivery Partner',
            'canApprove' => $canVerify,
            'canManageZones' => $canManageZones,
            'zoneIndexUrl' => $canManageZones ? route('admin.service-zones.index') : '',
            'zoneSyncUrl' => $canManageZones ? route('admin.delivery-partners.delivery-zones', ['deliveryPartner' => $deliveryPartnerId]) : '',
            'initialData' => $deliveryPartnerData,
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <a href="{{ route('admin.delivery-partners.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#777777] hover:text-[#171717]">
                    &larr; Back to Delivery Partners
                </a>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="font-display font-bold text-2xl text-[#171717]" x-text="record?.user?.name || 'Delivery Partner Details'"></h2>
                    <span class="admin-badge" :class="adminStatusClass(record?.verification_status)" x-text="adminLabel(record?.verification_status)"></span>
                    <span class="admin-badge admin-badge-sm border-[#ECE8DE] bg-white text-[#777777]">Read-only</span>
                </div>
                <p class="text-xs text-[#777777]" x-text="record?.id ? `Partner ID #${record.id}` : ''"></p>
            </div>

            @if ($canVerify)
                <div class="flex flex-wrap items-center gap-2" x-show="record">
                    <button type="button" x-show="record?.verification_status !== 'approved'" @click="setStatus('approved')" :disabled="busyKey === `approval-${record?.id}`" class="admin-btn admin-btn-sm admin-btn-success">Approve</button>
                    <button type="button" x-show="record?.verification_status !== 'rejected'" @click="setStatus('rejected')" :disabled="busyKey === `approval-${record?.id}`" class="admin-btn admin-btn-sm admin-btn-danger">Reject</button>
                    <button type="button" x-show="record?.verification_status !== 'suspended'" @click="setStatus('suspended')" :disabled="busyKey === `approval-${record?.id}`" class="admin-btn admin-btn-sm admin-btn-secondary">Suspend</button>
                </div>
            @endif
        </header>

        <x-admin.feedback />

        <div x-show="loading" class="admin-loading-state" aria-busy="true">Loading delivery partner details…</div>
        <div x-show="loadError" x-cloak class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" x-text="loadError"></div>

        <div x-show="record" class="space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
                <div class="admin-stat-card">
                    <div class="admin-stat-label">Total Deliveries</div>
                    <div class="admin-stat-value" x-text="record?.delivery_summary?.total_deliveries ?? 0"></div>
                </div>
                <div class="admin-stat-card">
                    <div class="admin-stat-label">Completed</div>
                    <div class="admin-stat-value" x-text="record?.delivery_summary?.completed_deliveries ?? 0"></div>
                </div>
                <div class="admin-stat-card">
                    <div class="admin-stat-label">Active</div>
                    <div class="admin-stat-value" x-text="record?.delivery_summary?.active_deliveries ?? 0"></div>
                </div>
                <div class="admin-stat-card">
                    <div class="admin-stat-label">Total Earnings</div>
                    <div class="admin-stat-value text-xl" x-text="adminFormatMoney(record?.delivery_summary?.total_earnings ?? 0)"></div>
                </div>
                <div class="admin-stat-card">
                    <div class="admin-stat-label">COD Collected</div>
                    <div class="admin-stat-value text-xl" x-text="adminFormatMoney(record?.delivery_summary?.total_cash_collected ?? 0)"></div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <section class="admin-card space-y-3 p-5">
                    <h3 class="admin-section-title">Assigned Service Zones</h3>
                    <p class="text-xs text-[#777777]">Assignments are operational coverage metadata. Delivery fees always come from the centrally managed zone and fee rules.</p>
                    <template x-if="!canManageZones">
                        <div class="space-y-2"><template x-for="zone in (record?.delivery_zones || [])" :key="zone.id"><div class="text-sm font-semibold" x-text="zone.service_zone?.name || `Zone #${zone.service_zone_id}`"></div></template></div>
                    </template>
                    <template x-if="canManageZones">
                        <div class="space-y-2">
                            <template x-for="zone in availableZones" :key="zone.id">
                                <label class="flex items-center gap-2 text-sm"><input type="checkbox" :value="zone.id" x-model.number="selectedZoneIds" class="rounded" /><span x-text="zone.name"></span></label>
                            </template>
                            <button type="button" @click="saveDeliveryZones()" :disabled="busyKey !== null" class="admin-btn admin-btn-sm admin-btn-primary">Save assignments</button>
                        </div>
                    </template>
                </section>
                <section class="admin-card space-y-4 p-5">
                    <h3 class="admin-section-title">Rider Profile</h3>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="admin-stat-label">Full Name</dt>
                            <dd class="admin-kv-value font-semibold" x-text="record?.user?.name || '-'"></dd>
                        </div>
                        <div>
                            <dt class="admin-stat-label">Account Status</dt>
                            <dd class="mt-1"><span class="admin-badge" :class="adminStatusClass(record?.user?.status)" x-text="adminLabel(record?.user?.status)"></span></dd>
                        </div>
                        <div>
                            <dt class="admin-stat-label">Email</dt>
                            <dd class="admin-kv-value break-all" x-text="record?.user?.email || '-'"></dd>
                        </div>
                        <div>
                            <dt class="admin-stat-label">Phone</dt>
                            <dd class="admin-kv-value" x-text="record?.user?.phone || '-'"></dd>
                        </div>
                        <div>
                            <dt class="admin-stat-label">NRC Number</dt>
                            <dd class="admin-kv-value font-mono text-xs font-semibold" x-text="record?.nrc_number || '-'"></dd>
                        </div>
                        <div>
                            <dt class="admin-stat-label">Vehicle</dt>
                            <dd class="admin-kv-value capitalize" x-text="record?.vehicle_type ? `${record.vehicle_type}${record.vehicle_number ? ` (${record.vehicle_number})` : ''}` : '-'"></dd>
                        </div>
                        <div>
                            <dt class="admin-stat-label">Availability</dt>
                            <dd class="admin-kv-value capitalize" x-text="record?.availability_status || 'offline'"></dd>
                        </div>
                        <div>
                            <dt class="admin-stat-label">Location Updated</dt>
                            <dd class="admin-kv-value" x-text="adminFormatDateTime(record?.location_updated_at)"></dd>
                        </div>
                        <div>
                            <dt class="admin-stat-label">Verified By</dt>
                            <dd class="admin-kv-value" x-text="record?.verifier?.name || '-'"></dd>
                            <dd class="mt-0.5 text-xs text-[#777777]" x-text="record?.verifier?.email || ''"></dd>
                        </div>
                        <div>
                            <dt class="admin-stat-label">Verified At</dt>
                            <dd class="admin-kv-value" x-text="adminFormatDateTime(record?.verified_at)"></dd>
                        </div>
                        <div>
                            <dt class="admin-stat-label">Registered</dt>
                            <dd class="admin-kv-value" x-text="adminFormatDateTime(record?.user?.created_at)"></dd>
                        </div>
                        <div>
                            <dt class="admin-stat-label">Last Login</dt>
                            <dd class="admin-kv-value" x-text="adminFormatDateTime(record?.user?.last_login_at)"></dd>
                        </div>
                    </dl>
                </section>

                <section class="admin-card space-y-4 p-5">
                    <h3 class="admin-section-title">Verification Documents</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <template x-for="doc in [
                            { key: 'nrc_front', label: 'NRC Front' },
                            { key: 'nrc_back', label: 'NRC Back' },
                            { key: 'identity_document', label: 'Identity Document' },
                            { key: 'license_document', label: 'License Document' },
                        ]" :key="doc.key">
                            <div class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-3 flex flex-col gap-2">
                                <div class="text-xs font-bold text-[#171717]" x-text="doc.label"></div>

                                <template x-if="record?.documents?.[doc.key]?.url && !record?.documents?.[doc.key]?.is_pdf">
                                    <a :href="record.documents[doc.key].url" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-lg border border-[#ECE8DE] bg-white">
                                        <img :src="record.documents[doc.key].url" :alt="doc.label" class="h-24 w-full object-cover hover:opacity-90 transition-opacity" />
                                    </a>
                                </template>

                                <template x-if="record?.documents?.[doc.key]?.url && record?.documents?.[doc.key]?.is_pdf">
                                    <a :href="record.documents[doc.key].url" target="_blank" rel="noopener noreferrer" class="admin-btn admin-btn-sm admin-btn-secondary">Open PDF Document</a>
                                </template>

                                <template x-if="!record?.documents?.[doc.key]?.available">
                                    <p class="text-xs text-[#777777]">Not uploaded</p>
                                </template>

                                <template x-if="record?.documents?.[doc.key]?.available && !record?.documents?.[doc.key]?.exists">
                                    <p class="text-xs font-medium text-amber-700">File reference on record (<span x-text="record.documents[doc.key].filename"></span>)</p>
                                </template>
                            </div>
                        </template>
                    </div>
                </section>
            </div>

            <section class="admin-card space-y-4 p-5">
                <h3 class="admin-section-title">Recent Deliveries</h3>
                <p x-show="!record?.recent_deliveries?.length" class="text-xs text-[#777777]">No deliveries recorded.</p>
                <div x-show="record?.recent_deliveries?.length" class="overflow-x-auto">
                    <table class="admin-table admin-table-sm">
                        <caption class="sr-only">Recent deliveries for this rider</caption>
                        <thead>
                            <tr>
                                <th scope="col">Order</th>
                                <th scope="col">Status</th>
                                <th scope="col">Earning</th>
                                <th scope="col">Cash Collected</th>
                                <th scope="col">Assigned</th>
                                <th scope="col">Delivered</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="delivery in (record?.recent_deliveries || [])" :key="delivery.id">
                                <tr>
                                    <td class="text-xs">
                                        <div class="font-mono font-bold text-[#171717]" x-text="delivery.order?.order_number || `Delivery #${delivery.id}`"></div>
                                        <div class="text-[#777777]" x-text="delivery.order ? adminFormatMoney(delivery.order.total_amount) : ''"></div>
                                    </td>
                                    <td>
                                        <span class="admin-badge" :class="adminStatusClass(delivery.status)" x-text="adminLabel(delivery.status)"></span>
                                    </td>
                                    <td class="text-xs font-semibold text-[#171717]" x-text="adminFormatMoney(delivery.delivery_earning)"></td>
                                    <td class="text-xs text-[#171717]" x-text="adminFormatMoney(delivery.cash_collected)"></td>
                                    <td class="text-xs text-[#777777]" x-text="adminFormatDateTime(delivery.assigned_at)"></td>
                                    <td class="text-xs text-[#777777]" x-text="adminFormatDateTime(delivery.delivered_at)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="admin-card space-y-4 p-5">
                <h3 class="admin-section-title">Verification History</h3>
                <p x-show="!record?.approval_history?.length" class="text-xs text-[#777777]">No verification history recorded.</p>
                <ul class="divide-y divide-[#ECE8DE] text-xs">
                    <template x-for="entry in (record?.approval_history || [])" :key="entry.id">
                        <li class="py-2.5 flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <div class="font-bold text-[#171717]" x-text="adminLabel(entry.action)"></div>
                                <div class="text-[#777777] mt-0.5" x-text="entry.user ? `${entry.user.name} (${entry.user.email || 'no email'})` : 'System'"></div>
                                <div class="text-[#777777] mt-0.5" x-show="entry.new_values?.verification_status">New verification status: <span class="font-semibold text-[#171717]" x-text="adminLabel(entry.new_values?.verification_status)"></span></div>
                            </div>
                            <span class="text-[#777777]" x-text="adminFormatDateTime(entry.created_at)"></span>
                        </li>
                    </template>
                </ul>
            </section>
        </div>
    </div>
</x-admin-layout>
