@php
    $adminUser = auth()->user();
    $canApprove = $adminUser?->hasPermission('restaurants.approve') ?? false;
@endphp

<x-admin-layout title="Review Restaurant — HuHu Admin">
    <div
        x-data="adminRestaurantShow(@js([
            'endpoint' => route('admin.restaurants.show', ['restaurant' => $restaurantId]),
            'approvalUrl' => route('admin.restaurants.approval', ['restaurant' => $restaurantId]),
            'canApprove' => $canApprove,
            'initialData' => $restaurantData,
        ]))"
        class="space-y-6"
    >
        <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <a href="{{ route('admin.restaurants.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#777777] hover:text-[#171717]">
                    &larr; Back to Restaurants
                </a>
                <div class="flex flex-wrap items-center gap-3">
                    <div class="h-11 w-11 shrink-0 rounded-xl border border-[#ECE8DE] bg-[#FFFBE6] overflow-hidden flex items-center justify-center">
                        <img
                            x-show="restaurant?.logo_url"
                            :src="restaurant?.logo_url"
                            :alt="restaurant?.name || 'Restaurant logo'"
                            class="h-full w-full object-cover"
                        />
                        <span
                            x-show="!restaurant?.logo_url"
                            class="font-display text-sm font-bold text-[#171717]"
                            x-text="restaurantInitials(restaurant?.name)"
                        ></span>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-display font-bold text-2xl text-[#171717]" x-text="restaurant?.name || 'Restaurant Review'"></h2>
                            <span
                                x-show="restaurant?.approval_status"
                                class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold"
                                :class="adminStatusClass(restaurant?.approval_status)"
                                x-text="adminLabel(restaurant?.approval_status)"
                            ></span>
                            <span class="inline-flex items-center gap-1 rounded-full border border-[#ECE8DE] bg-white px-2.5 py-0.5 text-[11px] font-bold text-[#777777]">
                                Read-only
                            </span>
                        </div>
                        <p class="text-xs text-[#777777]" x-text="restaurant?.slug ? `@${restaurant.slug} • ID #${restaurant.id}` : ''"></p>
                    </div>
                </div>
            </div>

            @if ($canApprove)
                <div class="flex flex-wrap items-center gap-2" x-show="restaurant">
                    <button
                        type="button"
                        x-show="restaurant?.approval_status !== 'approved'"
                        @click="setStatus('approved')"
                        :disabled="busyKey === `approval-${restaurant?.id}`"
                        class="rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50"
                    >Approve</button>
                    <button
                        type="button"
                        x-show="restaurant?.approval_status !== 'rejected'"
                        @click="setStatus('rejected')"
                        :disabled="busyKey === `approval-${restaurant?.id}`"
                        class="rounded-xl bg-red-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-50"
                    >Reject</button>
                    <button
                        type="button"
                        x-show="restaurant?.approval_status !== 'suspended'"
                        @click="setStatus('suspended')"
                        :disabled="busyKey === `approval-${restaurant?.id}`"
                        class="rounded-xl border border-[#DCD6C8] bg-white px-3.5 py-2 text-xs font-bold text-[#171717] hover:bg-[#FFFDF8] disabled:opacity-50"
                    >Suspend</button>
                </div>
            @endif
        </header>

        <div class="rounded-2xl border border-[#FFD900] bg-[#FFFBE6] px-4 py-3 flex items-start gap-2.5 text-xs text-[#171717]">
            <svg class="h-4 w-4 shrink-0 mt-0.5 text-[#171717]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
            <div>
                <span class="font-bold">Read-only Restaurant Information:</span>
                Restaurant profile details, owner information, verification documents, branches, and subscriptions are strictly read-only for administrative review and cannot be edited here.
            </div>
        </div>

        <x-admin.feedback />

        <div x-show="restaurant?.cover_image_url" x-cloak class="rounded-[24px] overflow-hidden border border-[#ECE8DE] bg-white shadow-sm">
            <img :src="restaurant?.cover_image_url" :alt="`${restaurant?.name} cover`" class="h-52 w-full object-cover" />
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6" x-show="restaurant" x-cloak>
            {{-- Restaurant Information --}}
            <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-4">
                <h3 class="font-display font-bold text-base text-[#171717]">Restaurant Information</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Business Name</dt>
                        <dd class="mt-1 font-semibold text-[#171717]" x-text="restaurant?.name || '—'"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Slug</dt>
                        <dd class="mt-1 font-mono text-xs text-[#171717]" x-text="restaurant?.slug || '—'"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Contact Phone</dt>
                        <dd class="mt-1 text-[#171717]" x-text="restaurant?.phone || '—'"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Contact Email</dt>
                        <dd class="mt-1 text-[#171717] break-all" x-text="restaurant?.email || '—'"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Registered On</dt>
                        <dd class="mt-1 text-[#171717]" x-text="adminFormatDateTime(restaurant?.created_at)"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Last Updated</dt>
                        <dd class="mt-1 text-[#171717]" x-text="adminFormatDateTime(restaurant?.updated_at)"></dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Description</dt>
                        <dd class="mt-1 text-[#171717] whitespace-pre-line" x-text="restaurant?.description || 'No description provided.'"></dd>
                    </div>
                    <div class="sm:col-span-2" x-show="restaurant?.cuisines && restaurant.cuisines.length > 0">
                        <dt class="text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Cuisine Categories</dt>
                        <dd class="flex flex-wrap gap-1.5">
                            <template x-for="cuisine in (restaurant?.cuisines || [])" :key="cuisine.id">
                                <span class="rounded-full bg-[#FFFDF8] border border-[#DCD6C8] px-2.5 py-0.5 text-xs font-semibold text-[#171717]" x-text="cuisine.name"></span>
                            </template>
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- Owner Account & Approval --}}
            <div class="space-y-6">
                <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-4">
                    <h3 class="font-display font-bold text-base text-[#171717]">Owner Account</h3>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Owner Name</dt>
                            <dd class="mt-1 font-semibold text-[#171717]" x-text="restaurant?.user?.name || '—'"></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Account Status</dt>
                            <dd class="mt-1">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold" :class="adminStatusClass(restaurant?.user?.status)" x-text="adminLabel(restaurant?.user?.status)"></span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Email</dt>
                            <dd class="mt-1 text-[#171717] break-all">
                                <span x-text="restaurant?.user?.email || '—'"></span>
                                <span x-show="restaurant?.user?.email_verified_at" class="ml-1 text-[11px] font-bold text-emerald-700">(Verified)</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Phone</dt>
                            <dd class="mt-1 text-[#171717]">
                                <span x-text="restaurant?.user?.phone || '—'"></span>
                                <span x-show="restaurant?.user?.phone_verified_at" class="ml-1 text-[11px] font-bold text-emerald-700">(Verified)</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Last Login</dt>
                            <dd class="mt-1 text-xs text-[#171717]" x-text="adminFormatDateTime(restaurant?.user?.last_login_at)"></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Joined</dt>
                            <dd class="mt-1 text-xs text-[#171717]" x-text="adminFormatDateTime(restaurant?.user?.created_at)"></dd>
                        </div>
                    </dl>
                </section>

                <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-4">
                    <h3 class="font-display font-bold text-base text-[#171717]">Approval, Commission &amp; Eligibility</h3>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Standard Commission</dt>
                            <dd class="mt-1 font-semibold text-[#171717]" x-text="restaurant?.commission_rate !== null && restaurant?.commission_rate !== undefined ? `${restaurant.commission_rate}%` : '—'"></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Commission Override</dt>
                            <dd class="mt-1 font-semibold text-[#171717]" x-text="restaurant?.commission_rate_override !== null && restaurant?.commission_rate_override !== undefined ? `${restaurant.commission_rate_override}%` : 'None'"></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Reviewed By</dt>
                            <dd class="mt-1 text-xs text-[#171717]" x-text="restaurant?.approver ? `${restaurant.approver.name} (${restaurant.approver.email})` : '—'"></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Approved At</dt>
                            <dd class="mt-1 text-xs text-[#171717]" x-text="adminFormatDateTime(restaurant?.approved_at)"></dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-bold uppercase tracking-wider text-[#777777]">Marketplace Eligibility</dt>
                            <dd class="mt-1 flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold"
                                    :class="restaurant?.marketplace_eligible ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'"
                                    x-text="restaurant?.marketplace_eligible ? 'Eligible' : 'Not Eligible'"
                                ></span>
                                <span x-show="restaurant?.eligibility_failure_reason" class="text-xs text-[#777777]" x-text="restaurant?.eligibility_failure_reason"></span>
                            </dd>
                        </div>
                    </dl>

                    @if ($canApprove && Route::has('admin.restaurants.commission-override'))
                        <div
                            x-data="adminRestaurantCommissionOverride(@js([
                                'url' => route('admin.restaurants.commission-override', ['restaurant' => $restaurantId]),
                                'restaurantName' => $restaurantData['name'] ?? 'this restaurant',
                                'initialOverride' => $restaurantData['commission_rate_override'] ?? null,
                            ]))"
                            @commission-override-updated="if (restaurant) restaurant.commission_rate_override = $event.detail.override"
                            class="border-t border-[#ECE8DE] pt-4 space-y-2.5"
                        >
                            <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Commission Rate Override</div>
                            <div class="flex flex-wrap items-center gap-2">
                                <input
                                    type="number"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    x-model="value"
                                    placeholder="0 - 100 (%)"
                                    aria-label="Commission rate override percentage"
                                    class="w-32 rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-1.5 text-xs"
                                />
                                <button
                                    type="button"
                                    @click="submit(false)"
                                    :disabled="busy"
                                    class="rounded-xl bg-[#171717] px-3.5 py-1.5 text-xs font-bold text-[#FFD900] disabled:opacity-50"
                                >Save Override</button>
                                <button
                                    type="button"
                                    x-show="currentOverride !== null && currentOverride !== ''"
                                    @click="submit(true)"
                                    :disabled="busy"
                                    class="rounded-xl border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700 disabled:opacity-50"
                                >Clear</button>
                            </div>
                            <p x-show="feedback" x-cloak class="text-xs font-bold text-emerald-700" x-text="feedback"></p>
                            <p x-show="error" x-cloak class="text-xs font-bold text-red-700" x-text="error"></p>
                        </div>
                    @endif
                </section>
            </div>

            {{-- Verification Documents --}}
            <section class="lg:col-span-2 rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-display font-bold text-base text-[#171717]">Verification &amp; Documents</h3>
                    <span class="text-xs text-[#777777]">NRC: <span class="font-mono font-semibold text-[#171717]" x-text="restaurant?.nrc_number || 'Not provided'"></span></span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <template x-for="doc in [
                        { key: 'nrc_front', label: 'NRC Front' },
                        { key: 'nrc_back', label: 'NRC Back' },
                        { key: 'business_document', label: 'Business Document' },
                    ]" :key="doc.key">
                        <div class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 flex flex-col justify-between gap-3">
                            <div class="text-xs font-bold uppercase tracking-wider text-[#777777]" x-text="doc.label"></div>

                            <template x-if="restaurant?.documents?.[doc.key]?.url && !restaurant?.documents?.[doc.key]?.is_pdf">
                                <a :href="restaurant.documents[doc.key].url" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-xl border border-[#ECE8DE] bg-white">
                                    <img :src="restaurant.documents[doc.key].url" :alt="doc.label" class="h-36 w-full object-cover hover:opacity-90 transition-opacity" />
                                </a>
                            </template>

                            <template x-if="restaurant?.documents?.[doc.key]?.url && restaurant?.documents?.[doc.key]?.is_pdf">
                                <a :href="restaurant.documents[doc.key].url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center rounded-xl bg-white border border-[#DCD6C8] px-3 py-3 text-xs font-bold text-[#171717] hover:bg-[#FFFBE6]">
                                    Open PDF Document ↗
                                </a>
                            </template>

                            <template x-if="!restaurant?.documents?.[doc.key]?.available">
                                <p class="text-xs text-[#777777]">Not uploaded</p>
                            </template>

                            <template x-if="restaurant?.documents?.[doc.key]?.available && !restaurant?.documents?.[doc.key]?.exists">
                                <p class="text-xs text-amber-700 font-medium">File reference on record (<span x-text="restaurant.documents[doc.key].filename"></span>)</p>
                            </template>

                            <a
                                x-show="restaurant?.documents?.[doc.key]?.url"
                                :href="restaurant?.documents?.[doc.key]?.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-xs font-bold text-[#171717] underline underline-offset-2"
                            >
                                View full file ↗
                            </a>
                        </div>
                    </template>
                </div>
            </section>

            {{-- Branches --}}
            <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-display font-bold text-base text-[#171717]">Branches (<span x-text="restaurant?.branches_count ?? 0"></span>)</h3>
                    <span class="text-xs text-[#777777]">
                        <span x-text="restaurant?.menu_categories_count ?? 0"></span> categories •
                        <span x-text="restaurant?.menu_items_count ?? 0"></span> menu items
                    </span>
                </div>

                <div x-show="!restaurant?.branches || restaurant.branches.length === 0" class="text-xs text-[#777777]">
                    No branches registered yet.
                </div>

                <div x-show="restaurant?.branches && restaurant.branches.length > 0" class="space-y-3">
                    <template x-for="branch in (restaurant?.branches || [])" :key="branch.id">
                        <div class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-3.5 text-xs space-y-1.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2 font-bold text-[#171717]">
                                    <span x-text="branch.name"></span>
                                    <span x-show="branch.is_main" class="rounded-full bg-[#FFD900] px-2 py-0.5 text-[10px] font-bold text-[#171717]">Main</span>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold" :class="adminStatusClass(branch.approval_status)" x-text="adminLabel(branch.approval_status)"></span>
                                    <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold" :class="adminStatusClass(branch.operating_status)" x-text="adminLabel(branch.operating_status)"></span>
                                </div>
                            </div>
                            <div class="text-[#777777]" x-text="[branch.address, branch.township, branch.city].filter(Boolean).join(', ') || 'No address'"></div>
                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-[#777777]">
                                <span x-show="branch.phone">Phone: <span class="text-[#171717]" x-text="branch.phone"></span></span>
                                <span x-show="branch.delivery_radius_km">Radius: <span class="text-[#171717]" x-text="`${branch.delivery_radius_km} km`"></span></span>
                                <span x-show="branch.minimum_order_amount">Min order: <span class="text-[#171717]" x-text="adminFormatMoney(branch.minimum_order_amount)"></span></span>
                                <span x-show="branch.average_preparation_time">Prep: <span class="text-[#171717]" x-text="`${branch.average_preparation_time} min`"></span></span>
                            </div>
                        </div>
                    </template>
                </div>
            </section>

            {{-- Subscriptions & Policies --}}
            <div class="space-y-6">
                <section class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-4">
                    <h3 class="font-display font-bold text-base text-[#171717]">Subscriptions</h3>

                    <div x-show="!restaurant?.subscriptions || restaurant.subscriptions.length === 0" class="text-xs text-[#777777]">
                        No subscription records yet.
                    </div>

                    <div x-show="restaurant?.subscriptions && restaurant.subscriptions.length > 0" class="space-y-2.5">
                        <template x-for="sub in (restaurant?.subscriptions || [])" :key="sub.id">
                            <div class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-3.5 text-xs flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="font-bold text-[#171717]" x-text="sub.plan?.name || `Subscription #${sub.id}`"></div>
                                    <div class="text-[#777777] mt-0.5">
                                        <span x-text="sub.starts_at ? adminFormatDate(sub.starts_at) : 'Not started'"></span>
                                        &ndash;
                                        <span x-text="sub.ends_at ? adminFormatDate(sub.ends_at) : (sub.plan?.is_lifetime ? 'Lifetime' : '—')"></span>
                                        • Max branches: <span x-text="sub.max_branches_snapshot ?? '—'"></span>
                                    </div>
                                </div>
                                <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold" :class="adminStatusClass(sub.status)" x-text="adminLabel(sub.status)"></span>
                            </div>
                        </template>
                    </div>
                </section>

                <section x-show="restaurant?.policy_acceptances && restaurant.policy_acceptances.length > 0" class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                    <h3 class="font-display font-bold text-base text-[#171717]">Accepted Policies</h3>
                    <ul class="divide-y divide-[#ECE8DE] text-xs">
                        <template x-for="policy in (restaurant?.policy_acceptances || [])" :key="policy.id">
                            <li class="py-2 flex items-center justify-between gap-2">
                                <div>
                                    <span class="font-semibold text-[#171717]" x-text="policy.page_title || policy.page_slug || 'Merchant Policy'"></span>
                                    <span class="text-[#777777] ml-1" x-show="policy.policy_version" x-text="`v${policy.policy_version}`"></span>
                                </div>
                                <span class="text-[#777777]" x-text="adminFormatDateTime(policy.accepted_at)"></span>
                            </li>
                        </template>
                    </ul>
                </section>
            </div>
        </div>
    </div>
</x-admin-layout>
