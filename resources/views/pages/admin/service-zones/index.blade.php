@php
    $canManage = auth()->user()?->hasPermission('service_zones.manage') ?? false;
    $resolvedMapConfig = $mapConfig ?? [
        'defaultLat' => (float) config('location.default_viewport.lat', 16.805),
        'defaultLng' => (float) config('location.default_viewport.lng', 96.15),
        'defaultZoom' => (int) config('location.default_viewport.zoom', 13),
        'tileUrl' => (string) config('location.tile_provider.url', 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'tileAttribution' => (string) config('location.tile_provider.attribution', '&copy; OpenStreetMap contributors'),
        'geocodeUrl' => route('location.geocode.search'),
    ];
@endphp

<x-admin-layout title="Service Zones — HuHu Admin">
    <div
        x-data="adminServiceZones(@js([
            'endpoint' => route('admin.service-zones.index'),
            'storeUrl' => route('admin.service-zones.store'),
            'updateUrlTemplate' => route('admin.service-zones.update', ['serviceZone' => '__ID__']),
            'statusUrlTemplate' => route('admin.service-zones.status', ['serviceZone' => '__ID__']),
            'deleteUrlTemplate' => route('admin.service-zones.destroy', ['serviceZone' => '__ID__']),
            'feeStoreUrlTemplate' => route('admin.service-zones.fee-rules.store', ['serviceZone' => '__ZONE__']),
            'feeUpdateUrlTemplate' => route('admin.service-zones.fee-rules.update', ['serviceZone' => '__ZONE__', 'feeRule' => '__RULE__']),
            'feeStatusUrlTemplate' => route('admin.service-zones.fee-rules.status', ['serviceZone' => '__ZONE__', 'feeRule' => '__RULE__']),
            'feeDeleteUrlTemplate' => route('admin.service-zones.fee-rules.destroy', ['serviceZone' => '__ZONE__', 'feeRule' => '__RULE__']),
            'canManage' => $canManage,
            'mapConfig' => $resolvedMapConfig,
        ]))"
        @keydown.escape.window="if (editorOpen) closeEditor()"
        class="space-y-6"
    >
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#0F1F1B] via-[#173029] to-[#111917] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(16,185,129,0.28),0_18px_36px_rgba(15,31,27,0.22)] border border-emerald-400/15">
            <div class="pointer-events-none absolute inset-0 opacity-15" style="background-image: radial-gradient(#FFD900 1px, transparent 1px); background-size: 22px 22px;"></div>
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-emerald-400/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-emerald-400/15 border border-emerald-300/30 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-emerald-200 mb-2">
                        Geospatial Coverage Studio
                    </div>
                    <h2 class="font-display font-bold text-2xl sm:text-4xl text-white tracking-tight">Service Zones &amp; Fee Rules</h2>
                    <p class="mt-1.5 text-sm text-white/75 max-w-2xl">Draw and edit delivery coverage boundaries visually on the map and configure distance-based pricing tiers.</p>
                </div>
                @if ($canManage)
                    <button
                        type="button"
                        @click="openCreate()"
                        class="self-start sm:self-center rounded-2xl bg-gradient-to-b from-[#FFE347] to-[#FFD900] hover:from-[#FFE96B] hover:to-[#FFE033] text-[#171717] px-5 py-3 text-xs font-extrabold shadow-[0_4px_0_#C89F00] active:translate-y-0.5 transition-all shrink-0 focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2 focus:ring-offset-[#0F1F1B]"
                    >
                        + New Service Zone
                    </button>
                @endif
            </div>
        </header>

        <x-admin.feedback />

        <form @submit.prevent="searchZones()" class="admin-filter-panel flex flex-wrap items-end gap-3" aria-label="Search service zones">
            <div class="min-w-[16rem] flex-1">
                <label class="admin-label" for="zone-search">Search zones</label>
                <input id="zone-search" type="search" x-model="zoneSearch" placeholder="Zone name" class="admin-input" />
            </div>
            <button type="submit" class="admin-btn admin-btn-primary">Search</button>
        </form>

        <div x-show="loading" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] p-8 text-center text-sm font-semibold text-[#777777]">
            Loading service zones…
        </div>

        <div x-show="!loading && !loadError && zones.length === 0" x-cloak class="admin-empty-state space-y-3">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-gradient-to-br from-emerald-100 to-emerald-200 border border-white text-emerald-900 inline-flex items-center justify-center shadow-xs">
                <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
            </div>
            <p class="font-display font-bold text-xl text-[#171717]">No service zones yet</p>
            <p class="text-sm text-[#777777]">Create your first delivery coverage area using the interactive map editor.</p>
            @if ($canManage)
                <button type="button" @click="openCreate()" class="admin-btn admin-btn-primary mt-1">+ Create Service Zone</button>
            @endif
        </div>

        <div x-show="!loading && zones.length > 0" x-cloak class="space-y-4">
            <template x-for="zone in zones" :key="zone.id">
                <div class="admin-card p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-display font-bold text-lg text-[#171717]" x-text="zone.name"></span>
                                <span
                                    class="rounded-full border px-2.5 py-0.5 text-xs font-bold"
                                    :class="zone.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-neutral-100 text-neutral-600 border-neutral-200'"
                                    x-text="zone.is_active ? 'Active' : 'Inactive'"
                                ></span>
                            </div>
                            <p class="text-xs text-[#777777]">
                                Base fee: <span class="font-semibold text-[#171717]" x-text="adminFormatMoney(zone.base_delivery_fee)"></span>
                                &middot;
                                <span x-text="zoneSummary(zone)"></span>
                            </p>
                        </div>

                        @if ($canManage)
                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    @click="openEdit(zone)"
                                    :disabled="busyKey !== null"
                                    class="rounded-lg bg-[#FFFBE6] border border-[#FFD900] px-3 py-1.5 text-xs font-bold text-[#171717] hover:bg-[#FFD900] disabled:opacity-50"
                                >Edit Map &amp; Details</button>
                                <button
                                    type="button"
                                    @click="toggleZone(zone)"
                                    :disabled="busyKey !== null"
                                    class="rounded-lg border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-1.5 text-xs font-bold text-[#171717] hover:bg-[#FFFBE6] disabled:opacity-50"
                                    x-text="zone.is_active ? 'Deactivate' : 'Activate'"
                                ></button>
                                <button
                                    type="button"
                                    @click="deleteZone(zone)"
                                    :disabled="busyKey !== null"
                                    class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-50"
                                >Delete</button>
                            </div>
                        @endif
                    </div>

                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] p-3.5 space-y-2">
                        <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Distance Fee Rules</div>
                        <div x-show="!zone.fee_rules || zone.fee_rules.length === 0" class="text-xs text-[#777777]">No distance fee rules configured for this zone.</div>
                        <template x-for="rule in (zone.fee_rules || [])" :key="rule.id">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs py-1 border-b border-[#ECE8DE] last:border-b-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-[#171717]" x-text="`${rule.minimum_distance_km} – ${rule.maximum_distance_km ?? '∞'} km → ${adminFormatMoney(rule.fee)}`"></span>
                                    <span x-show="!rule.is_active" class="rounded-full bg-neutral-100 px-2 py-0.5 text-[10px] font-bold text-neutral-600">Disabled</span>
                                </div>
                                @if ($canManage)
                                    <div class="flex gap-2">
                                        <button type="button" @click="toggleFeeRule(zone, rule)" :disabled="busyKey !== null" class="underline font-bold disabled:opacity-50" x-text="rule.is_active ? 'Disable' : 'Enable'"></button>
                                        <button type="button" @click="deleteFeeRule(zone, rule)" :disabled="busyKey !== null" class="underline font-bold text-red-600 disabled:opacity-50">Remove</button>
                                    </div>
                                @endif
                            </div>
                        </template>

                        @if ($canManage)
                            <form @submit.prevent="createFeeRule(zone)" class="grid grid-cols-1 sm:grid-cols-4 gap-2 pt-2">
                                <input type="number" step="0.1" min="0" required x-model="ensureNewFeeForm(zone.id).minimum_distance_km" placeholder="Min km" class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs" />
                                <input type="number" step="0.1" min="0.1" x-model="ensureNewFeeForm(zone.id).maximum_distance_km" placeholder="Max km (optional)" class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs" />
                                <input type="number" step="1" min="0" required x-model="ensureNewFeeForm(zone.id).fee" placeholder="Fee (MMK)" class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs" />
                                <button type="submit" :disabled="busyKey === 'fee-create-' + zone.id" class="rounded-lg bg-[#171717] text-[#FFD900] px-3 py-1.5 text-xs font-bold disabled:opacity-50">Add Rule</button>
                            </form>
                        @endif
                    </div>
                </div>
            </template>
        </div>

        <div x-show="zoneMeta.last_page > 1" class="flex items-center justify-end gap-2 text-xs">
            <button type="button" @click="load(zoneMeta.current_page - 1)" :disabled="zoneMeta.current_page <= 1 || loading" class="admin-btn admin-btn-sm admin-btn-secondary">Previous</button>
            <span x-text="`Page ${zoneMeta.current_page} of ${zoneMeta.last_page}`"></span>
            <button type="button" @click="load(zoneMeta.current_page + 1)" :disabled="zoneMeta.current_page >= zoneMeta.last_page || loading" class="admin-btn admin-btn-sm admin-btn-secondary">Next</button>
        </div>

        {{-- ============================================================== --}}
        {{-- VISUAL MAP BOUNDARY EDITOR MODAL (CREATE & EDIT)               --}}
        {{-- ============================================================== --}}
        @if ($canManage)
            <div
                x-show="editorOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="zone-editor-title"
            >
                <div class="fixed inset-0 bg-[#171717]/60 backdrop-blur-[1px]" @click="closeEditor()" aria-hidden="true"></div>

                <form
                    @submit.prevent="saveZone()"
                    class="relative z-10 w-full max-w-4xl max-h-[94vh] flex flex-col rounded-[24px] bg-[#FFFDF8] border border-[#ECE8DE] shadow-2xl overflow-hidden"
                >
                    {{-- Modal Header --}}
                    <div class="shrink-0 bg-white border-b border-[#ECE8DE] px-5 py-4 flex items-center justify-between gap-3">
                        <div>
                            <h3 id="zone-editor-title" class="font-display font-bold text-xl text-[#171717]" x-text="editingZoneId ? 'Edit Service Zone Boundary' : 'New Service Zone'"></h3>
                            <p class="text-xs text-[#777777] mt-0.5">Define delivery coverage visually using Polygon, Circle, or Rectangle tools.</p>
                        </div>
                        <button type="button" @click="closeEditor()" aria-label="Close zone editor" class="rounded-xl border border-[#DCD6C8] bg-white px-2.5 py-1 text-xs font-bold text-[#171717] hover:bg-[#FFFBE6]">✕</button>
                    </div>

                    {{-- Modal Body --}}
                    <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-4">
                        {{-- Zone Metadata --}}
                        <div class="rounded-2xl bg-white border border-[#ECE8DE] p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                            <div class="sm:col-span-5">
                                <label for="zone-name" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Zone Name *</label>
                                <input id="zone-name" type="text" required x-model="zoneForm.name" placeholder="e.g. Yangon Downtown" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                            </div>
                            <div class="sm:col-span-4">
                                <label for="zone-base-fee" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">Base Delivery Fee (MMK) *</label>
                                <input id="zone-base-fee" type="number" step="0.01" min="0" required x-model="zoneForm.base_delivery_fee" placeholder="1500" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]" />
                            </div>
                            <div class="sm:col-span-3 flex items-center sm:justify-end pb-1.5">
                                <label class="inline-flex items-center gap-2 text-xs font-bold text-[#171717] cursor-pointer">
                                    <input type="checkbox" x-model="zoneForm.is_active" class="rounded border-[#CFC9BC]" />
                                    <span>Active Zone</span>
                                </label>
                            </div>
                        </div>

                        {{-- Boundary Type & Map Controls --}}
                        <div class="rounded-2xl bg-white border border-[#ECE8DE] p-4 space-y-3">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                                {{-- Boundary Type Segmented Control --}}
                                <div class="flex flex-wrap items-center gap-1.5" role="radiogroup" aria-label="Boundary shape type">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#777777] mr-1">Boundary Type:</span>
                                    <button
                                        type="button"
                                        @click="setBoundaryType('polygon')"
                                        :class="boundaryState.type === 'polygon' ? 'bg-[#171717] text-[#FFD900] border-[#171717]' : 'bg-[#FFFDF8] text-[#171717] border-[#DCD6C8] hover:bg-[#FFFBE6]'"
                                        class="rounded-full border px-3 py-1 text-xs font-bold transition-colors"
                                    >Polygon</button>
                                    <button
                                        type="button"
                                        @click="setBoundaryType('circle')"
                                        :class="boundaryState.type === 'circle' ? 'bg-[#171717] text-[#FFD900] border-[#171717]' : 'bg-[#FFFDF8] text-[#171717] border-[#DCD6C8] hover:bg-[#FFFBE6]'"
                                        class="rounded-full border px-3 py-1 text-xs font-bold transition-colors"
                                    >Circle</button>
                                    <button
                                        type="button"
                                        @click="setBoundaryType('rectangle')"
                                        :class="boundaryState.type === 'rectangle' ? 'bg-[#171717] text-[#FFD900] border-[#171717]' : 'bg-[#FFFDF8] text-[#171717] border-[#DCD6C8] hover:bg-[#FFFBE6]'"
                                        class="rounded-full border px-3 py-1 text-xs font-bold transition-colors"
                                    >Rectangle</button>
                                </div>

                                {{-- Undo / Clear Controls --}}
                                <div class="flex flex-wrap items-center gap-2">
                                    <button
                                        type="button"
                                        x-show="boundaryState.type === 'rectangle'"
                                        @click="useCurrentMapBoundsForRect()"
                                        class="rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-1.5 text-xs font-bold text-[#171717] hover:bg-[#FFFBE6]"
                                    >Fit to View</button>
                                    <button
                                        type="button"
                                        @click="undoBoundary()"
                                        :disabled="boundaryHistory.length === 0"
                                        class="rounded-xl border border-[#DCD6C8] bg-white px-3 py-1.5 text-xs font-bold text-[#171717] hover:bg-[#FFFDF8] disabled:opacity-40"
                                    >Undo</button>
                                    <button
                                        type="button"
                                        @click="clearBoundary()"
                                        class="rounded-xl border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700 hover:bg-red-100"
                                    >Clear</button>
                                </div>
                            </div>

                            {{-- Location Search Bar --}}
                            <div class="relative">
                                <input
                                    type="search"
                                    x-model="locationQuery"
                                    @input="onLocationSearchInput()"
                                    placeholder="Search township, street, or landmark to pan map…"
                                    class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2 text-xs focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
                                />
                                <div
                                    x-show="locationResults.length > 0"
                                    x-cloak
                                    class="absolute z-[1000] mt-1 w-full max-h-48 overflow-y-auto rounded-xl border border-[#DCD6C8] bg-white shadow-lg py-1 text-xs"
                                >
                                    <template x-for="(loc, idx) in locationResults" :key="idx">
                                        <button
                                            type="button"
                                            @click="selectLocationResult(loc)"
                                            class="w-full text-left px-3 py-2 hover:bg-[#FFFBE6] text-[#171717] truncate"
                                            x-text="loc.display_name || loc.name"
                                        ></button>
                                    </template>
                                </div>
                            </div>

                            {{-- Contextual Help Hint --}}
                            <p class="text-xs text-[#777777]">
                                <span x-show="boundaryState.type === 'polygon'">Click on the map to add polygon vertices (min 3). Drag numbered pins to reshape, or right-click a pin to remove it.</span>
                                <span x-show="boundaryState.type === 'circle'">Click on the map or drag the center marker to reposition. Adjust the radius below in kilometers.</span>
                                <span x-show="boundaryState.type === 'rectangle'">Click two opposite corners on the map to draw a bounding box, drag SW/NE pins to resize, or edit corner coordinates below.</span>
                            </p>

                            {{-- Tile Error Notice --}}
                            <div x-show="tileWarning" x-cloak class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800" x-text="tileWarning"></div>

                            {{-- Interactive Leaflet Map --}}
                            <div class="relative rounded-2xl overflow-hidden border border-[#DCD6C8]">
                                <div
                                    x-ref="zoneBoundaryMap"
                                    wire:ignore
                                    class="h-[320px] sm:h-[400px] w-full z-0"
                                    aria-label="Service zone boundary map editor"
                                ></div>
                            </div>

                            {{-- Legend & Human-Readable Summary --}}
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                <div class="font-bold text-[#171717]" x-text="boundarySummary"></div>
                                <div class="flex flex-wrap items-center gap-3 text-[11px] text-[#777777]">
                                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-[#FFD900] border border-[#171717]"></span> Editing</span>
                                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-emerald-400/50 border border-emerald-600"></span> Active zones</span>
                                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-neutral-300 border border-neutral-500"></span> Inactive zones</span>
                                </div>
                            </div>

                            {{-- Overlap Warning (Non-blocking) --}}
                            <div x-show="overlappingZones.length > 0" x-cloak class="rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900">
                                <span class="font-bold">Overlap notice:</span>
                                This boundary overlaps with existing zone(s):
                                <span class="font-bold" x-text="overlappingZones.join(', ')"></span>.
                            </div>

                            {{-- Validation Error --}}
                            <div x-show="boundaryError || (!boundaryValidation.valid && (boundaryState.vertices.length > 0 || boundaryState.type !== 'polygon'))" x-cloak class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2 text-xs font-semibold text-red-800" x-text="boundaryError || boundaryValidation.error"></div>

                            {{-- Shape-Specific Controls --}}
                            <div x-show="boundaryState.type === 'polygon' && boundaryState.vertices.length > 0" class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-3 space-y-2">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Vertices (<span x-text="boundaryState.vertices.length"></span>)</div>
                                <div class="flex flex-wrap gap-1.5 max-h-24 overflow-y-auto">
                                    <template x-for="(vertex, idx) in boundaryState.vertices" :key="idx">
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white border border-[#DCD6C8] px-2.5 py-0.5 text-[11px] font-mono text-[#171717]">
                                            <span class="font-bold text-[#777777]" x-text="'#' + (idx + 1)"></span>
                                            <span x-text="`${vertex[0].toFixed(4)}, ${vertex[1].toFixed(4)}`"></span>
                                            <button type="button" @click="removePolygonVertex(idx)" class="text-red-600 font-bold hover:text-red-800" aria-label="Remove vertex">✕</button>
                                        </span>
                                    </template>
                                </div>
                            </div>

                            <div x-show="boundaryState.type === 'circle'" class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-3 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-[#777777] mb-1">Center Latitude</label>
                                    <input type="number" step="0.000001" x-model.number="boundaryState.circle.lat" @input="onBoundaryFieldInput()" class="w-full rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs font-mono" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-[#777777] mb-1">Center Longitude</label>
                                    <input type="number" step="0.000001" x-model.number="boundaryState.circle.lng" @input="onBoundaryFieldInput()" class="w-full rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs font-mono" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-[#777777] mb-1">Radius (km): <span class="text-[#171717]" x-text="boundaryState.circle.radiusKm + ' km'"></span></label>
                                    <div class="flex items-center gap-2">
                                        <input type="range" min="0.5" max="50" step="0.5" x-model.number="boundaryState.circle.radiusKm" @input="onBoundaryFieldInput()" class="flex-1 accent-[#171717]" />
                                        <input type="number" step="0.1" min="0.1" max="200" x-model.number="boundaryState.circle.radiusKm" @input="onBoundaryFieldInput()" class="w-20 rounded-lg border border-[#DCD6C8] bg-white px-2 py-1 text-xs font-mono" />
                                    </div>
                                </div>
                            </div>

                            <div x-show="boundaryState.type === 'rectangle'" class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-3 grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-[#777777] mb-1">South (Min Lat)</label>
                                    <input type="number" step="0.000001" x-model="boundaryState.rect.minLat" @input="onBoundaryFieldInput()" class="w-full rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs font-mono" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-[#777777] mb-1">North (Max Lat)</label>
                                    <input type="number" step="0.000001" x-model="boundaryState.rect.maxLat" @input="onBoundaryFieldInput()" class="w-full rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs font-mono" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-[#777777] mb-1">West (Min Lng)</label>
                                    <input type="number" step="0.000001" x-model="boundaryState.rect.minLng" @input="onBoundaryFieldInput()" class="w-full rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs font-mono" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-[#777777] mb-1">East (Max Lng)</label>
                                    <input type="number" step="0.000001" x-model="boundaryState.rect.maxLng" @input="onBoundaryFieldInput()" class="w-full rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs font-mono" />
                                </div>
                            </div>
                        </div>

                        {{-- Collapsed Advanced GeoJSON / Raw JSON Section --}}
                        <div class="rounded-2xl bg-white border border-[#ECE8DE] overflow-hidden">
                            <button
                                type="button"
                                @click="advancedOpen = !advancedOpen"
                                class="w-full px-4 py-3 flex items-center justify-between text-xs font-bold text-[#777777] hover:text-[#171717]"
                            >
                                <span>Advanced: Raw GeoJSON / JSON (Optional)</span>
                                <span x-text="advancedOpen ? 'Hide ▲' : 'Show ▼'"></span>
                            </button>

                            <div x-show="advancedOpen" x-cloak class="px-4 pb-4 space-y-3 border-t border-[#ECE8DE] pt-3">
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold uppercase text-[#777777]">Generated Payload Preview (Read-only)</span>
                                        <button type="button" @click="copyAdvancedJson()" class="text-xs font-bold text-[#171717] underline" x-text="copyFeedback || 'Copy JSON'"></button>
                                    </div>
                                    <pre class="rounded-xl bg-[#171717] text-[#FFFDF8] p-3 text-[11px] font-mono overflow-x-auto max-h-40" x-text="advancedJsonPreview"></pre>
                                </div>

                                <div class="space-y-1.5 pt-2 border-t border-[#ECE8DE]">
                                    <label for="zone-import-json" class="block text-[11px] font-bold uppercase text-[#777777]">Import GeoJSON / Boundary JSON</label>
                                    <textarea
                                        id="zone-import-json"
                                        rows="2"
                                        x-model="importJsonText"
                                        placeholder='Paste GeoJSON Polygon, Circle, Bounding Box, or vertex array…'
                                        class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs font-mono"
                                    ></textarea>
                                    <p x-show="importJsonError" x-cloak class="text-xs font-semibold text-red-700" x-text="importJsonError"></p>
                                    <button type="button" @click="importAdvancedJson()" class="rounded-xl border border-[#DCD6C8] bg-white px-3 py-1.5 text-xs font-bold text-[#171717] hover:bg-[#FFFBE6]">
                                        Import onto Map
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Modal Footer --}}
                    <div class="shrink-0 bg-white border-t border-[#ECE8DE] px-5 py-3.5 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs text-[#777777]" x-show="!boundaryValidation.valid" x-text="boundaryValidation.error"></span>
                        <span class="text-xs font-semibold text-emerald-700" x-show="boundaryValidation.valid">Boundary ready to save</span>

                        <div class="flex items-center gap-2">
                            <button type="button" @click="closeEditor()" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2 text-xs font-bold text-[#171717]">Cancel</button>
                            <button
                                type="submit"
                                :disabled="!boundaryValidation.valid || busyKey !== null"
                                class="rounded-xl bg-[#171717] text-[#FFD900] px-5 py-2 text-xs font-extrabold hover:bg-[#2a2a2a] disabled:opacity-45 disabled:cursor-not-allowed"
                                x-text="editingZoneId ? 'Save Changes' : 'Create Service Zone'"
                            ></button>
                        </div>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-admin-layout>
