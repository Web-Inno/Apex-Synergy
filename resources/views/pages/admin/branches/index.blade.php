@php
    $adminUser = auth()->user();
    $canApprove = $adminUser?->hasPermission('branches.approve') ?? false;
    $canViewZones = ($adminUser?->hasPermission('service_zones.view') ?? false) && Route::has('admin.service-zones.index');
    $canViewReports = ($adminUser?->hasPermission('reports.view') ?? false) && Route::has('admin.location.analytics');
@endphp

<x-admin-layout title="Branches — HuHu Admin">
    <div
        x-data="adminBranchesPage(@js([
            'endpoint' => route('admin.branches.index'),
            'filters' => ['q' => '', 'approval_status' => ''],
            'perPage' => 15,
            'actionUrlTemplate' => route('admin.branches.approval', ['branch' => '__ID__']),
            'statusField' => 'approval_status',
            'actionLabel' => 'Branch',
            'canApprove' => $canApprove,
            'verifyLocationUrlTemplate' => Route::has('admin.branches.verify-location') ? route('admin.branches.verify-location', ['branch' => '__ID__']) : '',
            'serviceAreaUrlTemplate' => Route::has('admin.branches.service-area') ? route('admin.branches.service-area', ['branch' => '__ID__']) : '',
            'deliveryZonesUrlTemplate' => Route::has('admin.branches.delivery-zones') ? route('admin.branches.delivery-zones', ['branch' => '__ID__']) : '',
            'serviceZonesUrl' => $canViewZones ? route('admin.service-zones.index') : '',
            'locationAnalyticsUrl' => $canViewReports ? route('admin.location.analytics') : '',
            'canViewZones' => $canViewZones,
            'canViewReports' => $canViewReports,
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-2xl text-[#171717]">Branches &amp; Coverage Operations</h2>
                <p class="mt-1 text-sm text-[#777777]">Review restaurant branch registrations, verify kitchen coordinates, edit radius/polygon service areas, sync zones, and inspect area analytics.</p>
            </div>
            <span class="text-xs font-semibold text-[#777777]" x-show="activeTab === 'branches'">Total: <span x-text="meta.total ?? 0"></span></span>
        </header>

        {{-- View Tabs --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-[#ECE8DE] pb-3">
            <button
                type="button"
                @click="switchTab('branches')"
                :class="activeTab === 'branches' ? 'bg-[#FFD900] text-[#171717]' : 'bg-white border border-[#ECE8DE] text-[#555555] hover:bg-[#FFFBE6]'"
                class="rounded-xl px-4 py-2 text-xs font-extrabold transition-colors"
            >
                Branches &amp; Coverage
            </button>
            @if ($canViewReports)
                <button
                    type="button"
                    @click="switchTab('analytics')"
                    :class="activeTab === 'analytics' ? 'bg-[#FFD900] text-[#171717]' : 'bg-white border border-[#ECE8DE] text-[#555555] hover:bg-[#FFFBE6]'"
                    class="rounded-xl px-4 py-2 text-xs font-extrabold transition-colors"
                >
                    Coverage Analytics
                </button>
            @endif
        </div>

        {{-- TAB 1: BRANCHES LIST --}}
        <div x-show="activeTab === 'branches'" class="space-y-6">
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

            <div x-show="!loading && items.length === 0 && !loadError" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm text-[#777777]">
                No branches found matching the current filters.
            </div>

            <div x-show="!loading && items.length > 0" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                        <thead class="bg-[#FFFDF8]">
                            <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                                <th class="px-4 py-3 font-bold">Branch</th>
                                <th class="px-4 py-3 font-bold">Restaurant</th>
                                <th class="px-4 py-3 font-bold">Location &amp; Coordinates</th>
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
                                    <td class="px-4 py-4 text-xs text-[#777777] space-y-1">
                                        <div x-text="(item.address || '') + (item.township ? ', ' + item.township : '')"></div>
                                        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                            <span class="font-mono text-[#171717]" x-text="item.latitude && item.longitude ? `${Number(item.latitude).toFixed(5)}, ${Number(item.longitude).toFixed(5)}` : 'No coordinates'"></span>
                                            <span x-show="item.delivery_radius_km" class="rounded-full bg-[#FFFDF8] border border-[#DCD6C8] px-2 py-0.5 font-semibold text-[#171717]" x-text="`${item.delivery_radius_km} km`"></span>
                                            <span
                                                x-show="branchCoverageMeta[item.id]?.location_verification_status"
                                                class="rounded-full border px-2 py-0.5 font-bold"
                                                :class="statusClass(branchCoverageMeta[item.id]?.location_verification_status)"
                                                x-text="'Pin: ' + label(branchCoverageMeta[item.id]?.location_verification_status)"
                                            ></span>
                                            <span
                                                x-show="branchCoverageMeta[item.id]?.coverage_suspended"
                                                class="rounded-full border border-red-200 bg-red-50 px-2 py-0.5 font-bold text-red-700"
                                            >Coverage Suspended</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="rounded-full border px-2.5 py-0.5 text-xs font-bold capitalize" :class="adminStatusClass(item.approval_status)" x-text="item.approval_status"></span>
                                    </td>
                                    @if ($canApprove)
                                        <td class="px-4 py-4 space-y-2">
                                            <x-admin.approval-actions status-field="approval_status" />
                                            <div>
                                                <button
                                                    type="button"
                                                    @click="openCoverageModal(item, 'verify')"
                                                    class="inline-flex items-center gap-1 rounded-xl border border-[#171717] bg-[#FFFBE6] px-3 py-1.5 text-xs font-bold text-[#171717] hover:bg-[#FFD900] transition-colors"
                                                >
                                                    Location &amp; Coverage
                                                </button>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <x-admin.pagination label="branches" />
        </div>

        {{-- TAB 2: COVERAGE ANALYTICS --}}
        @if ($canViewReports)
            <div x-show="activeTab === 'analytics'" x-cloak class="space-y-5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="font-display font-bold text-lg text-[#171717]">Location &amp; Coverage Analytics</h3>
                        <p class="text-xs text-[#777777]">Live completed orders by township, average delivery distance, and online riders (`GET /admin/location/analytics`).</p>
                    </div>
                    <button type="button" @click="loadAnalytics()" :disabled="loadingAnalytics" class="rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-[#FFD900]">
                        <span x-text="loadingAnalytics ? 'Refreshing…' : 'Refresh Analytics'"></span>
                    </button>
                </div>

                <div x-show="analyticsError" x-cloak role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-bold text-red-700" x-text="analyticsError"></div>
                <div x-show="loadingAnalytics" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm font-semibold text-[#777777]">Loading coverage analytics…</div>

                <div x-show="!loadingAnalytics && analytics" x-cloak class="space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                            <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Total Completed Orders</div>
                            <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="analytics?.total_completed_orders ?? 0"></div>
                        </div>
                        <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                            <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Online Available Riders</div>
                            <div class="mt-2 font-display font-bold text-3xl text-emerald-700" x-text="analytics?.online_riders_count ?? 0"></div>
                        </div>
                        <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm">
                            <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Active Townships</div>
                            <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="analytics?.orders_by_township?.length ?? 0"></div>
                        </div>
                    </div>

                    <div class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                        <div class="px-5 py-4 border-b border-[#ECE8DE]">
                            <h4 class="font-display font-bold text-base text-[#171717]">Orders by Township</h4>
                        </div>
                        <div x-show="!analytics?.orders_by_township || analytics.orders_by_township.length === 0" class="p-6 text-center text-xs text-[#777777]">
                            No township order metrics available yet.
                        </div>
                        <div x-show="analytics?.orders_by_township && analytics.orders_by_township.length > 0" class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-[#ECE8DE] text-sm">
                                <thead class="bg-[#FFFDF8]">
                                    <tr class="text-left text-xs uppercase tracking-wider text-[#777777]">
                                        <th class="px-4 py-3 font-bold">Township</th>
                                        <th class="px-4 py-3 font-bold text-right">Orders</th>
                                        <th class="px-4 py-3 font-bold text-right">Gross Sales</th>
                                        <th class="px-4 py-3 font-bold text-right">Avg Distance (km)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#ECE8DE]">
                                    <template x-for="row in (analytics?.orders_by_township || [])" :key="row.township">
                                        <tr>
                                            <td class="px-4 py-3 font-bold text-[#171717]" x-text="row.township"></td>
                                            <td class="px-4 py-3 text-right font-mono text-xs" x-text="row.orders_count"></td>
                                            <td class="px-4 py-3 text-right font-mono text-xs font-bold" x-text="formatMoney(row.gross_sales)"></td>
                                            <td class="px-4 py-3 text-right font-mono text-xs" x-text="row.avg_distance_km !== null ? Number(row.avg_distance_km).toFixed(2) : '—'"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- BRANCH LOCATION & COVERAGE MODAL --}}
        @if ($canApprove)
            <div
                x-show="coverageModalOpen"
                x-cloak
                @keydown.escape.window="if (coverageModalOpen) closeCoverageModal()"
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
                role="dialog"
                aria-modal="true"
                aria-label="Branch Location and Coverage Operations"
            >
                <div class="fixed inset-0 bg-[#171717]/55 backdrop-blur-xs" @click="closeCoverageModal()"></div>
                <div class="relative w-full max-w-4xl max-h-[92vh] overflow-y-auto rounded-[28px] bg-white border border-[#ECE8DE] p-6 shadow-huhu-card space-y-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-display font-bold text-xl text-[#171717]" x-text="selectedBranch ? `Coverage & Location — ${selectedBranch.name}` : 'Coverage & Location'"></h3>
                            <p class="text-xs text-[#777777]" x-text="selectedBranch?.restaurant_profile?.name || ''"></p>
                        </div>
                        <button type="button" @click="closeCoverageModal()" class="rounded-lg p-1.5 text-[#777777] hover:bg-[#FFFDF8]" aria-label="Close modal">✕</button>
                    </div>

                    <div x-show="modalFeedback" x-cloak class="rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-bold text-emerald-800" x-text="modalFeedback"></div>
                    <div x-show="modalError" x-cloak role="alert" class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-bold text-red-700" x-text="modalError"></div>

                    {{-- Interactive Leaflet Map --}}
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-bold text-[#171717]">
                                <span x-show="!polygonDrawMode">Click map or drag pin to refine branch coordinates.</span>
                                <span x-show="polygonDrawMode" class="text-blue-700">Polygon Draw Mode: click map to add boundary vertices (<span x-text="polygonVertices.length"></span> points).</span>
                            </span>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    @click="polygonDrawMode = !polygonDrawMode"
                                    :class="polygonDrawMode ? 'bg-blue-600 text-white' : 'border border-[#DCD6C8] bg-white text-[#171717]'"
                                    class="rounded-lg px-2.5 py-1 text-[11px] font-bold"
                                    x-text="polygonDrawMode ? 'Stop Drawing Polygon' : 'Draw Polygon on Map'"
                                ></button>
                                <button
                                    type="button"
                                    x-show="polygonVertices.length > 0"
                                    @click="clearPolygonVertices()"
                                    class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-[11px] font-bold text-red-700"
                                >Clear Polygon</button>
                            </div>
                        </div>
                        <div x-ref="branchCoverageMap" class="h-64 w-full rounded-2xl border border-[#ECE8DE] overflow-hidden z-0"></div>
                    </div>

                    {{-- Modal Operation Tabs --}}
                    <div class="flex flex-wrap gap-2 border-b border-[#ECE8DE] pb-2">
                        <button type="button" @click="modalTab = 'verify'" :class="modalTab === 'verify' ? 'bg-[#171717] text-[#FFD900]' : 'bg-[#FFFDF8] border border-[#DCD6C8] text-[#171717]'" class="rounded-xl px-3.5 py-1.5 text-xs font-bold">1. Verify Location</button>
                        <button type="button" @click="modalTab = 'service_area'" :class="modalTab === 'service_area' ? 'bg-[#171717] text-[#FFD900]' : 'bg-[#FFFDF8] border border-[#DCD6C8] text-[#171717]'" class="rounded-xl px-3.5 py-1.5 text-xs font-bold">2. Service Area (Radius / Polygon)</button>
                        <button type="button" @click="modalTab = 'zones'" :class="modalTab === 'zones' ? 'bg-[#171717] text-[#FFD900]' : 'bg-[#FFFDF8] border border-[#DCD6C8] text-[#171717]'" class="rounded-xl px-3.5 py-1.5 text-xs font-bold">3. Delivery Zones</button>
                    </div>

                    {{-- Modal Tab 1: Verify Location --}}
                    <form x-show="modalTab === 'verify'" @submit.prevent="submitVerifyLocation()" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Verification Status *</label>
                                <select x-model="verifyForm.location_verification_status" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm">
                                    <option value="verified">Verified</option>
                                    <option value="pending">Pending</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Latitude</label>
                                <input type="number" step="0.000001" min="-90" max="90" x-model="verifyForm.latitude" @input="renderCoverageOverlays()" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Longitude</label>
                                <input type="number" step="0.000001" min="-180" max="180" x-model="verifyForm.longitude" @input="renderCoverageOverlays()" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-bold text-[#171717]">
                            <input type="checkbox" x-model="verifyForm.coverage_suspended" class="rounded" />
                            Suspend branch delivery coverage
                        </label>
                        <div class="flex justify-end">
                            <button type="submit" :disabled="modalBusy === 'verify'" class="rounded-xl bg-[#171717] px-5 py-2.5 text-xs font-bold text-[#FFD900] disabled:opacity-50">
                                <span x-text="modalBusy === 'verify' ? 'Saving…' : 'Save Location Verification'"></span>
                            </button>
                        </div>
                    </form>

                    {{-- Modal Tab 2: Service Area --}}
                    <form x-show="modalTab === 'service_area'" x-cloak @submit.prevent="submitServiceArea()" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Coverage Type *</label>
                                <select x-model="serviceAreaForm.coverage_type" @change="renderCoverageOverlays()" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm">
                                    <option value="radius">Radius</option>
                                    <option value="polygon">Polygon</option>
                                    <option value="hybrid">Hybrid (Radius + Polygon)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Status *</label>
                                <select x-model="serviceAreaForm.status" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm">
                                    <option value="approved">Approved</option>
                                    <option value="pending">Pending</option>
                                    <option value="rejected">Rejected</option>
                                    <option value="suspended">Suspended</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Requested Radius (km) *</label>
                                <input type="number" step="0.1" min="0.5" max="50" required x-model="serviceAreaForm.requested_radius_km" @input="renderCoverageOverlays()" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Approved Radius (km)</label>
                                <input type="number" step="0.1" min="0.5" max="50" x-model="serviceAreaForm.approved_radius_km" @input="renderCoverageOverlays()" placeholder="Defaults to requested" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Admin Max Radius (km)</label>
                                <input type="number" step="0.1" min="0.5" max="50" x-model="serviceAreaForm.admin_max_radius_km" placeholder="Optional hard cap" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                            </div>
                        </div>

                        <div x-show="serviceAreaForm.coverage_type === 'polygon' || serviceAreaForm.coverage_type === 'hybrid'">
                            <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Boundary GeoJSON (Polygon)</label>
                            <textarea rows="4" x-model="serviceAreaForm.boundary_geojson_text" @input="renderCoverageOverlays()" placeholder='{"type":"Polygon","coordinates":[[[96.14,16.80],[96.17,16.80],[96.17,16.83],[96.14,16.80]]]}' class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 font-mono text-xs"></textarea>
                            <p class="mt-1 text-[11px] text-[#777777]">Use "Draw Polygon on Map" above to generate GeoJSON automatically, or paste valid GeoJSON directly.</p>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" :disabled="modalBusy === 'service_area'" class="rounded-xl bg-[#171717] px-5 py-2.5 text-xs font-bold text-[#FFD900] disabled:opacity-50">
                                <span x-text="modalBusy === 'service_area' ? 'Saving…' : 'Save Service Area'"></span>
                            </button>
                        </div>
                    </form>

                    {{-- Modal Tab 3: Delivery Zones --}}
                    <form x-show="modalTab === 'zones'" x-cloak @submit.prevent="submitDeliveryZones()" class="space-y-4">
                        <p class="text-xs text-[#777777]">Select the platform service zones assigned to this branch (`PUT /admin/branches/{branch}/delivery-zones`).</p>

                        <div x-show="loadingZones" class="text-xs font-semibold text-[#777777]">Loading platform service zones…</div>

                        <div x-show="!loadingZones && serviceZones.length > 0" class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-56 overflow-y-auto p-1">
                            <template x-for="zone in serviceZones" :key="zone.id">
                                <label class="flex items-start gap-2.5 rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-3 cursor-pointer hover:border-[#FFD900]">
                                    <input
                                        type="checkbox"
                                        :checked="selectedZoneIds.includes(Number(zone.id))"
                                        @change="toggleZoneId(zone.id)"
                                        class="mt-0.5 rounded"
                                    />
                                    <div class="text-xs">
                                        <div class="font-bold text-[#171717]" x-text="zone.name"></div>
                                        <div class="text-[#777777]" x-text="[zone.city, zone.is_active ? 'Active' : 'Inactive'].filter(Boolean).join(' • ')"></div>
                                    </div>
                                </label>
                            </template>
                        </div>

                        <div x-show="!loadingZones && serviceZones.length === 0">
                            <label class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Service Zone IDs (comma-separated)</label>
                            <input type="text" x-model="manualZoneIdsText" placeholder="e.g. 1, 2" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm" />
                        </div>

                        <div x-show="branchCoverageMeta[selectedBranch?.id]?.zoneNames?.length" class="text-xs text-emerald-700 font-semibold">
                            Synced zones: <span x-text="(branchCoverageMeta[selectedBranch?.id]?.zoneNames || []).join(', ')"></span>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" :disabled="modalBusy === 'zones'" class="rounded-xl bg-[#171717] px-5 py-2.5 text-xs font-bold text-[#FFD900] disabled:opacity-50">
                                <span x-text="modalBusy === 'zones' ? 'Syncing…' : 'Sync Delivery Zones'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-admin-layout>
