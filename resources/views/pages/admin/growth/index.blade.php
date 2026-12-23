@php
    $adminUser = auth()->user();
    $can = [
        'manageAds' => ($adminUser?->hasPermission('advertisements.view') ?? false)
            || ($adminUser?->hasPermission('advertisements.create') ?? false)
            || ($adminUser?->hasPermission('advertisements.approve') ?? false)
            || ($adminUser?->hasPermission('advertisements.manage_billing') ?? false),
        'manageAdPackages' => ($adminUser?->hasPermission('advertisements.view') ?? false)
            || ($adminUser?->hasPermission('advertisements.manage_packages') ?? false)
            || ($adminUser?->hasPermission('advertisements.manage_placements') ?? false),
        'managePartners' => ($adminUser?->hasPermission('collaborations.view') ?? false)
            || ($adminUser?->hasPermission('collaborations.manage_participants') ?? false),
        'manageCollaborations' => ($adminUser?->hasPermission('collaborations.view') ?? false)
            || ($adminUser?->hasPermission('collaborations.create') ?? false)
            || ($adminUser?->hasPermission('collaborations.manage_agreements') ?? false)
            || ($adminUser?->hasPermission('collaborations.approve') ?? false)
            || ($adminUser?->hasPermission('collaborations.review') ?? false),
        'manageSponsorships' => ($adminUser?->hasPermission('sponsorships.view') ?? false)
            || ($adminUser?->hasPermission('sponsorships.create') ?? false)
            || ($adminUser?->hasPermission('sponsorships.approve') ?? false)
            || ($adminUser?->hasPermission('sponsorships.manage_packages') ?? false)
            || ($adminUser?->hasPermission('sponsorships.verify_payment') ?? false),
        'manageCampaigns' => ($adminUser?->hasPermission('campaigns.view') ?? false)
            || ($adminUser?->hasPermission('campaigns.create') ?? false)
            || ($adminUser?->hasPermission('campaigns.update') ?? false)
            || ($adminUser?->hasPermission('campaigns.manage_budget') ?? false)
            || ($adminUser?->hasPermission('campaigns.approve') ?? false),
        'manageProposals' => ($adminUser?->isAdminStaff() ?? false),
    ];

    $urls = [
        'analytics' => route('admin.growth.analytics'),
        'adsIndex' => route('admin.growth.advertisements.index'),
        'adsStore' => route('admin.growth.advertisements.store'),
        'adsReview' => route('admin.growth.advertisements.review', ['advertisement' => '__ID__']),
        'adInvoicesIndex' => route('admin.growth.advertisement-invoices.index'),
        'adInvoicesPay' => route('admin.growth.advertisement-invoices.pay', ['invoice' => '__ID__']),
        'adPackagesIndex' => route('admin.growth.advertising-packages.index'),
        'adPackagesStore' => route('admin.growth.advertising-packages.store'),
        'adPackagesUpdate' => route('admin.growth.advertising-packages.update', ['package' => '__ID__']),
        'adPlacementsIndex' => route('admin.growth.advertising-placements.index'),
        'adPlacementsStore' => route('admin.growth.advertising-placements.store'),
        'adPlacementsUpdate' => route('admin.growth.advertising-placements.update', ['placement' => '__ID__']),
        'partnersIndex' => route('admin.growth.business-partners.index'),
        'partnersStore' => route('admin.growth.business-partners.store'),
        'partnersUpdate' => route('admin.growth.business-partners.update', ['partner' => '__ID__']),
        'collaborationsIndex' => route('admin.growth.collaborations.index'),
        'collaborationsStore' => route('admin.growth.collaborations.store'),
        'collaborationsPublishAgreement' => route('admin.growth.collaborations.agreements.publish', ['collaboration' => '__ID__']),
        'collaborationsActivate' => route('admin.growth.collaborations.activate', ['collaboration' => '__ID__']),
        'proposalsReview' => route('admin.growth.collaboration-proposals.review', ['proposal' => '__ID__']),
        'sponsorshipsIndex' => route('admin.growth.sponsorships.index'),
        'sponsorshipsStore' => route('admin.growth.sponsorships.store'),
        'sponsorshipsReview' => route('admin.growth.sponsorships.review', ['sponsorship' => '__ID__']),
        'sponsorshipInvoicesIndex' => route('admin.growth.sponsorship-invoices.index'),
        'sponsorshipInvoicesPay' => route('admin.growth.sponsorship-invoices.pay', ['invoice' => '__ID__']),
        'sponsorshipPackagesIndex' => route('admin.growth.sponsorship-packages.index'),
        'sponsorshipPackagesStore' => route('admin.growth.sponsorship-packages.store'),
        'sponsorshipPackagesUpdate' => route('admin.growth.sponsorship-packages.update', ['package' => '__ID__']),
        'campaignsIndex' => route('admin.growth.campaigns.index'),
        'campaignsStore' => route('admin.growth.campaigns.store'),
        'campaignsShow' => route('admin.growth.campaigns.show', ['campaign' => '__ID__']),
        'campaignsReview' => route('admin.growth.campaigns.review', ['campaign' => '__ID__']),
        'campaignsAddParticipant' => route('admin.growth.campaigns.participants.store', ['campaign' => '__ID__']),
        'campaignsAttachVoucher' => route('admin.growth.campaigns.vouchers.attach', ['campaign' => '__ID__']),
    ];
@endphp

<x-admin-layout title="Business Growth — HuHu Admin">
    <div x-data="adminGrowthHub(@js(['urls' => $urls, 'can' => $can]))" class="space-y-6">
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2">
                        Ads, Sponsorships &amp; Campaigns
                    </div>
                    <h1 class="font-display font-bold text-2xl sm:text-4xl text-white tracking-tight">Business Growth Management</h1>
                    <p class="mt-1.5 text-sm text-white/75 max-w-2xl">Manage advertisements, invoices, packages, placements, business partners, collaborations, sponsorships, and promotional campaigns.</p>
                </div>
                <button type="button" @click="loadTab(activeTab)" class="self-start sm:self-center rounded-2xl bg-gradient-to-b from-[#FFE347] to-[#FFD900] hover:from-[#FFE96B] hover:to-[#FFE033] text-[#171717] px-5 py-3 text-xs font-extrabold shadow-[0_4px_0_#C89F00] active:translate-y-0.5 transition-all shrink-0">
                    Refresh View
                </button>
            </div>
        </header>

        {{-- Primary Navigation Tabs --}}
        <nav aria-label="Business Growth Modules" class="inline-flex flex-wrap items-center gap-2 rounded-[22px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-2 shadow-[0_4px_0_rgba(232,224,204,0.85),0_10px_20px_rgba(23,23,23,0.05)]">
            <button type="button" @click="switchTab('overview')" :class="activeTab === 'overview' ? 'bg-[#171717] text-[#FFD900] shadow-[0_3px_0_#000]' : 'bg-transparent text-[#555555] hover:bg-[#FFFBE6] hover:text-[#171717]'" class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all">Overview</button>
            @if ($can['manageAds'] || $can['manageAdPackages'])
                <button type="button" @click="switchTab('advertisements')" :class="activeTab === 'advertisements' ? 'bg-[#171717] text-[#FFD900] shadow-[0_3px_0_#000]' : 'bg-transparent text-[#555555] hover:bg-[#FFFBE6] hover:text-[#171717]'" class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all">Advertisements</button>
            @endif
            @if ($can['managePartners'])
                <button type="button" @click="switchTab('partners')" :class="activeTab === 'partners' ? 'bg-[#171717] text-[#FFD900] shadow-[0_3px_0_#000]' : 'bg-transparent text-[#555555] hover:bg-[#FFFBE6] hover:text-[#171717]'" class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all">Business Partners</button>
            @endif
            @if ($can['manageCollaborations'])
                <button type="button" @click="switchTab('collaborations')" :class="activeTab === 'collaborations' ? 'bg-[#171717] text-[#FFD900] shadow-[0_3px_0_#000]' : 'bg-transparent text-[#555555] hover:bg-[#FFFBE6] hover:text-[#171717]'" class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all">Collaborations</button>
            @endif
            @if ($can['manageSponsorships'])
                <button type="button" @click="switchTab('sponsorships')" :class="activeTab === 'sponsorships' ? 'bg-[#171717] text-[#FFD900] shadow-[0_3px_0_#000]' : 'bg-transparent text-[#555555] hover:bg-[#FFFBE6] hover:text-[#171717]'" class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all">Sponsorships</button>
            @endif
            @if ($can['manageCampaigns'])
                <button type="button" @click="switchTab('campaigns')" :class="activeTab === 'campaigns' ? 'bg-[#171717] text-[#FFD900] shadow-[0_3px_0_#000]' : 'bg-transparent text-[#555555] hover:bg-[#FFFBE6] hover:text-[#171717]'" class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all">Campaigns</button>
            @endif
            @if ($can['manageProposals'])
                <button type="button" @click="switchTab('proposals')" :class="activeTab === 'proposals' ? 'bg-[#FFD900] text-[#171717]' : 'bg-white border border-[#ECE8DE] text-[#555555] hover:bg-[#FFFBE6]'" class="rounded-xl px-4 py-2 text-xs font-extrabold">Proposals &amp; Displays</button>
            @endif
        </nav>

        {{-- Shared Feedback Banners --}}
        <div x-show="feedback" x-cloak class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800" x-text="feedback"></div>
        <div x-show="actionError || overviewError" x-cloak role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-bold text-red-700" x-text="actionError || overviewError"></div>

        {{-- TAB 1: OVERVIEW --}}
        <section x-show="activeTab === 'overview'" class="space-y-6">
            <div x-show="loadingOverview" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <template x-for="i in 4" :key="i"><div class="h-28 rounded-[24px] bg-white border border-[#ECE8DE] animate-pulse"></div></template>
            </div>
            <div x-show="!loadingOverview && summary" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Active Ads</div>
                    <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="(summary?.advertisements?.active ?? 0) + ' / ' + (summary?.advertisements?.total ?? 0)"></div>
                    <div class="mt-1 text-xs text-[#777777]" x-text="'Impressions: ' + (summary?.advertisements?.impressions ?? 0) + ' • CTR: ' + (summary?.advertisements?.ctr_pct ?? 0) + '%'"></div>
                </div>
                <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Collaborations</div>
                    <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="(summary?.collaborations?.active ?? 0) + ' / ' + (summary?.collaborations?.total ?? 0)"></div>
                    <div class="mt-1 text-xs text-[#777777]">Active commercial partnerships</div>
                </div>
                <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Sponsorship Funding</div>
                    <div class="mt-2 font-display font-bold text-2xl text-[#171717]" x-text="formatMoney(summary?.sponsorships?.received_funding ?? 0)"></div>
                    <div class="mt-1 text-xs text-[#777777]" x-text="'Consumed: ' + formatMoney(summary?.sponsorships?.consumed_funding ?? 0) + ' (' + (summary?.sponsorships?.utilization_pct ?? 0) + '%)'"></div>
                </div>
                <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#777777]">Promotional Campaigns</div>
                    <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="(summary?.campaigns?.active ?? 0) + ' / ' + (summary?.campaigns?.total ?? 0)"></div>
                    <div class="mt-1 text-xs text-[#777777]">Active vs total campaigns</div>
                </div>
            </div>
        </section>

        {{-- TAB 2: ADVERTISEMENTS --}}
        @if ($can['manageAds'] || $can['manageAdPackages'])
            <section x-show="activeTab === 'advertisements'" x-cloak class="space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap gap-2">
                        @if ($can['manageAds'])
                            <button type="button" @click="adSubTab = 'ads'" :class="adSubTab === 'ads' ? 'bg-[#171717] text-[#FFD900]' : 'bg-white border border-[#DCD6C8] text-[#171717]'" class="rounded-xl px-3.5 py-2 text-xs font-bold">Advertisements (<span x-text="adsMeta.total"></span>)</button>
                            <button type="button" @click="adSubTab = 'invoices'" :class="adSubTab === 'invoices' ? 'bg-[#171717] text-[#FFD900]' : 'bg-white border border-[#DCD6C8] text-[#171717]'" class="rounded-xl px-3.5 py-2 text-xs font-bold">Ad Invoices (<span x-text="adInvoicesMeta.total"></span>)</button>
                        @endif
                        @if ($can['manageAdPackages'])
                            <button type="button" @click="adSubTab = 'packages'" :class="adSubTab === 'packages' ? 'bg-[#171717] text-[#FFD900]' : 'bg-white border border-[#DCD6C8] text-[#171717]'" class="rounded-xl px-3.5 py-2 text-xs font-bold">Packages (<span x-text="adPackages.length"></span>)</button>
                            <button type="button" @click="adSubTab = 'placements'" :class="adSubTab === 'placements' ? 'bg-[#171717] text-[#FFD900]' : 'bg-white border border-[#DCD6C8] text-[#171717]'" class="rounded-xl px-3.5 py-2 text-xs font-bold">Placements (<span x-text="adPlacements.length"></span>)</button>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if ($can['manageAds'])
                            <button type="button" x-show="adSubTab === 'ads'" @click="openCreateAdModal()" class="rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-[#FFD900]">+ Create Ad</button>
                        @endif
                        @if ($can['manageAdPackages'])
                            <button type="button" x-show="adSubTab === 'packages'" @click="openAdPackageModal()" class="rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-[#FFD900]">+ Create Package</button>
                            <button type="button" x-show="adSubTab === 'placements'" @click="openAdPlacementModal()" class="rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-[#FFD900]">+ Create Placement</button>
                        @endif
                    </div>
                </div>

                {{-- Sub-tab: Ads List --}}
                @if ($can['manageAds'])
                    <div x-show="adSubTab === 'ads'" class="space-y-4">
                        <div class="rounded-2xl bg-white border border-[#ECE8DE] p-4 flex flex-wrap items-end justify-between gap-3">
                            <div class="flex flex-wrap items-end gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-[#777777] mb-1">Approval Status</label>
                                    <select x-model="adsFilters.approval_status" @change="loadAds(1)" class="rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-1.5 text-xs">
                                        <option value="">All</option>
                                        <option value="pending">Pending</option>
                                        <option value="approved">Approved</option>
                                        <option value="revision_requested">Revision Requested</option>
                                        <option value="rejected">Rejected</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-[#777777] mb-1">Publication Status</label>
                                    <select x-model="adsFilters.publication_status" @change="loadAds(1)" class="rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-1.5 text-xs">
                                        <option value="">All</option>
                                        <option value="draft">Draft</option>
                                        <option value="scheduled">Scheduled</option>
                                        <option value="active">Active</option>
                                        <option value="paused">Paused</option>
                                        <option value="expired">Expired</option>
                                        <option value="cancelled">Cancelled</option>
                                    </select>
                                </div>
                            </div>
                            <x-admin.view-toggle model="adsViewMode" setter="setAdsViewMode" />
                        </div>

                        <div class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                            <div x-show="loadingAds" class="p-6 text-center text-xs text-[#777777]">Loading advertisements…</div>
                            <div x-show="!loadingAds && ads.length === 0" class="p-6 text-center text-xs text-[#777777]">No advertisements found.</div>
                            <div x-show="!loadingAds && ads.length > 0 && adsViewMode === 'table'" class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                                    <thead class="bg-[#FFFDF8] text-left uppercase text-[#777777]">
                                        <tr>
                                            <th class="px-4 py-3 font-bold">Ad</th>
                                            <th class="px-4 py-3 font-bold">Package / Placement</th>
                                            <th class="px-4 py-3 font-bold">Status</th>
                                            <th class="px-4 py-3 font-bold">Price</th>
                                            <th class="px-4 py-3 font-bold">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#ECE8DE]">
                                        <template x-for="ad in ads" :key="ad.id">
                                            <tr class="align-top">
                                                <td class="px-4 py-3">
                                                    <div class="font-bold text-[#171717]" x-text="ad.title || ad.name"></div>
                                                    <div class="text-[#777777]" x-text="(ad.restaurant_profile?.name || label(ad.advertiser_type)) + ' • ' + label(ad.ad_type)"></div>
                                                </td>
                                                <td class="px-4 py-3 text-[#777777]">
                                                    <div class="font-semibold text-[#171717]" x-text="ad.package?.name || 'Custom'"></div>
                                                    <div x-text="ad.placement?.name || '—'"></div>
                                                </td>
                                                <td class="px-4 py-3 space-y-1">
                                                    <div><span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="statusClass(ad.approval_status)" x-text="label(ad.approval_status)"></span></div>
                                                    <div><span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="statusClass(ad.publication_status)" x-text="label(ad.publication_status)"></span></div>
                                                </td>
                                                <td class="px-4 py-3 font-mono font-bold text-[#171717]" x-text="formatMoney(ad.price_snapshot)"></td>
                                                <td class="px-4 py-3">
                                                    <div class="flex flex-wrap gap-1.5">
                                                        <button type="button" @click="triggerReview('ad', ad, 'approve')" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white">Approve</button>
                                                        <button type="button" @click="triggerReview('ad', ad, 'revision')" class="rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-800">Revision</button>
                                                        <button type="button" @click="triggerReview('ad', ad, 'pause')" class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1 text-[11px] font-bold text-[#171717]">Pause</button>
                                                        <button type="button" @click="triggerReview('ad', ad, 'reject')" class="rounded-lg bg-red-600 px-2.5 py-1 text-[11px] font-bold text-white">Reject</button>
                                                        <button type="button" @click="triggerReview('ad', ad, 'cancel')" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-[11px] font-bold text-red-700">Cancel</button>
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div x-show="!loadingAds && ads.length > 0 && adsViewMode === 'grid'" x-cloak class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                            <template x-for="ad in ads" :key="'grid-ad-' + ad.id">
                                <article class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm flex flex-col justify-between gap-4">
                                    <div class="space-y-3">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <h3 class="font-bold text-sm text-[#171717] truncate" x-text="ad.title || ad.name"></h3>
                                                <div class="text-xs text-[#777777] truncate" x-text="(ad.restaurant_profile?.name || label(ad.advertiser_type)) + ' • ' + label(ad.ad_type)"></div>
                                            </div>
                                            <span class="font-mono text-xs font-bold text-[#171717] shrink-0" x-text="formatMoney(ad.price_snapshot)"></span>
                                        </div>
                                        <div class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] p-3 text-xs space-y-1.5">
                                            <div class="text-[#555555]" x-text="`Package: ${ad.package?.name || 'Custom'} • Placement: ${ad.placement?.name || '—'}`"></div>
                                            <div class="flex flex-wrap gap-1.5">
                                                <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="statusClass(ad.approval_status)" x-text="label(ad.approval_status)"></span>
                                                <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="statusClass(ad.publication_status)" x-text="label(ad.publication_status)"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap gap-1.5 pt-2 border-t border-[#ECE8DE]">
                                        <button type="button" @click="triggerReview('ad', ad, 'approve')" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white">Approve</button>
                                        <button type="button" @click="triggerReview('ad', ad, 'revision')" class="rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-800">Revision</button>
                                        <button type="button" @click="triggerReview('ad', ad, 'pause')" class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1 text-[11px] font-bold text-[#171717]">Pause</button>
                                        <button type="button" @click="triggerReview('ad', ad, 'reject')" class="rounded-lg bg-red-600 px-2.5 py-1 text-[11px] font-bold text-white">Reject</button>
                                        <button type="button" @click="triggerReview('ad', ad, 'cancel')" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-[11px] font-bold text-red-700">Cancel</button>
                                    </div>
                                </article>
                            </template>
                        </div>
                    </div>

                    {{-- Sub-tab: Ad Invoices --}}
                    <div x-show="adSubTab === 'invoices'" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                        <div x-show="adInvoices.length === 0" class="p-6 text-center text-xs text-[#777777]">No advertisement invoices yet.</div>
                        <div x-show="adInvoices.length > 0" class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                                <thead class="bg-[#FFFDF8] text-left uppercase text-[#777777]">
                                    <tr>
                                        <th class="px-4 py-3 font-bold">Invoice</th>
                                        <th class="px-4 py-3 font-bold">Advertisement</th>
                                        <th class="px-4 py-3 font-bold">Amount</th>
                                        <th class="px-4 py-3 font-bold">Status</th>
                                        <th class="px-4 py-3 font-bold">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#ECE8DE]">
                                    <template x-for="inv in adInvoices" :key="inv.id">
                                        <tr>
                                            <td class="px-4 py-3 font-mono font-bold text-[#171717]" x-text="inv.invoice_number || `#${inv.id}`"></td>
                                            <td class="px-4 py-3" x-text="inv.advertisement?.title || inv.advertisement?.name || `Ad #${inv.advertisement_id}`"></td>
                                            <td class="px-4 py-3 font-mono font-bold" x-text="formatMoney(inv.amount, inv.currency || 'MMK')"></td>
                                            <td class="px-4 py-3"><span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="statusClass(inv.status)" x-text="label(inv.status)"></span></td>
                                            <td class="px-4 py-3">
                                                <button type="button" x-show="inv.status !== 'paid'" @click="openPayInvoiceModal('ad', inv)" class="rounded-lg bg-[#171717] px-3 py-1 text-[11px] font-bold text-[#FFD900]">Mark Paid</button>
                                                <span x-show="inv.status === 'paid'" class="text-[#777777]" x-text="inv.payment_reference || 'Paid'"></span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                {{-- Sub-tab: Ad Packages --}}
                @if ($can['manageAdPackages'])
                    <div x-show="adSubTab === 'packages'" x-cloak class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <template x-for="pkg in adPackages" :key="pkg.id">
                            <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm flex flex-col justify-between gap-3">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <h4 class="font-display font-bold text-base text-[#171717]" x-text="pkg.name"></h4>
                                        <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold" :class="pkg.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-neutral-100 text-neutral-600 border-neutral-200'" x-text="pkg.is_active ? 'Active' : 'Inactive'"></span>
                                    </div>
                                    <div class="mt-2 font-display font-bold text-2xl text-[#171717]" x-text="formatMoney(pkg.price, pkg.currency || 'MMK')"></div>
                                    <div class="mt-1 text-xs text-[#777777]" x-text="`${pkg.duration_days} days • Max ${pkg.max_creatives ?? 1} creatives`"></div>
                                    <p class="mt-2 text-xs text-[#555555]" x-text="pkg.description || ''"></p>
                                </div>
                                <button type="button" @click="openAdPackageModal(pkg)" class="self-start rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-1.5 text-xs font-bold text-[#171717] hover:bg-[#FFFBE6]">Edit Package</button>
                            </div>
                        </template>
                    </div>

                    {{-- Sub-tab: Ad Placements --}}
                    <div x-show="adSubTab === 'placements'" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                                <thead class="bg-[#FFFDF8] text-left uppercase text-[#777777]">
                                    <tr>
                                        <th class="px-4 py-3 font-bold">Placement</th>
                                        <th class="px-4 py-3 font-bold">Code</th>
                                        <th class="px-4 py-3 font-bold">Max Concurrent</th>
                                        <th class="px-4 py-3 font-bold">Status</th>
                                        <th class="px-4 py-3 font-bold">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#ECE8DE]">
                                    <template x-for="pl in adPlacements" :key="pl.id">
                                        <tr>
                                            <td class="px-4 py-3 font-bold text-[#171717]" x-text="pl.name"></td>
                                            <td class="px-4 py-3 font-mono" x-text="pl.code"></td>
                                            <td class="px-4 py-3" x-text="pl.max_concurrent_ads"></td>
                                            <td class="px-4 py-3"><span class="rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="pl.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-neutral-100 text-neutral-600 border-neutral-200'" x-text="pl.is_active ? 'Active' : 'Inactive'"></span></td>
                                            <td class="px-4 py-3"><button type="button" @click="openAdPlacementModal(pl)" class="rounded-lg border border-[#DCD6C8] px-2.5 py-1 font-bold text-[#171717]">Edit</button></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </section>
        @endif

        {{-- TAB 3: BUSINESS PARTNERS --}}
        @if ($can['managePartners'])
            <section x-show="activeTab === 'partners'" x-cloak class="space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-display font-bold text-lg text-[#171717]">Business Partners (<span x-text="partnersMeta.total"></span>)</h2>
                    <button type="button" @click="openPartnerModal()" class="rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-[#FFD900]">+ Add Business Partner</button>
                </div>

                <div class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                    <div x-show="loadingPartners" class="p-6 text-center text-xs text-[#777777]">Loading business partners…</div>
                    <div x-show="!loadingPartners && partners.length === 0" class="p-6 text-center text-xs text-[#777777]">No business partners registered yet.</div>
                    <div x-show="!loadingPartners && partners.length > 0" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                            <thead class="bg-[#FFFDF8] text-left uppercase text-[#777777]">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Partner</th>
                                    <th class="px-4 py-3 font-bold">Type</th>
                                    <th class="px-4 py-3 font-bold">Contact</th>
                                    <th class="px-4 py-3 font-bold">Verification</th>
                                    <th class="px-4 py-3 font-bold">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#ECE8DE]">
                                <template x-for="p in partners" :key="p.id">
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-bold text-[#171717]" x-text="p.name"></div>
                                            <div class="text-[#777777]" x-text="`ID #${p.id}`"></div>
                                        </td>
                                        <td class="px-4 py-3" x-text="label(p.partner_type)"></td>
                                        <td class="px-4 py-3 text-[#777777]" x-text="[p.contact_person, p.email, p.phone].filter(Boolean).join(' • ') || '—'"></td>
                                        <td class="px-4 py-3"><span class="rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="statusClass(p.verification_status)" x-text="label(p.verification_status)"></span></td>
                                        <td class="px-4 py-3"><button type="button" @click="openPartnerModal(p)" class="rounded-lg border border-[#DCD6C8] px-2.5 py-1 font-bold text-[#171717]">Edit</button></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        @endif

        {{-- TAB 4: COLLABORATIONS --}}
        @if ($can['manageCollaborations'])
            <section x-show="activeTab === 'collaborations'" x-cloak class="space-y-5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-display font-bold text-lg text-[#171717]">Collaborations (<span x-text="collaborationsMeta.total"></span>)</h2>
                    <button type="button" @click="openCollabModal()" class="rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-[#FFD900]">+ New Collaboration</button>
                </div>

                <div class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                    <div x-show="loadingCollaborations" class="p-6 text-center text-xs text-[#777777]">Loading collaborations…</div>
                    <div x-show="!loadingCollaborations && collaborations.length === 0" class="p-6 text-center text-xs text-[#777777]">No collaborations yet.</div>
                    <div x-show="!loadingCollaborations && collaborations.length > 0" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                            <thead class="bg-[#FFFDF8] text-left uppercase text-[#777777]">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Collaboration</th>
                                    <th class="px-4 py-3 font-bold">Participants</th>
                                    <th class="px-4 py-3 font-bold">Agreement</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                    <th class="px-4 py-3 font-bold">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#ECE8DE]">
                                <template x-for="c in collaborations" :key="c.id">
                                    <tr class="align-top">
                                        <td class="px-4 py-3">
                                            <div class="font-bold text-[#171717]" x-text="c.title"></div>
                                            <div class="text-[#777777]" x-text="(c.reference || `#${c.id}`) + ' • ' + label(c.collaboration_type)"></div>
                                        </td>
                                        <td class="px-4 py-3 space-y-1">
                                            <template x-for="pt in (c.participants || [])" :key="pt.id">
                                                <div class="text-[#171717]">
                                                    <span x-text="pt.restaurant_profile?.name || pt.business_partner?.name || label(pt.participant_type)"></span>
                                                    <span class="text-[#777777]" x-text="` (${label(pt.invitation_status)})`"></span>
                                                </div>
                                            </template>
                                        </td>
                                        <td class="px-4 py-3 text-[#777777]" x-text="c.agreement?.current_version ? `v${c.agreement.current_version.version_number}` : 'No version'"></td>
                                        <td class="px-4 py-3"><span class="rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="statusClass(c.status)" x-text="label(c.status)"></span></td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-wrap gap-1.5">
                                                <button type="button" @click="openAgreementModal(c)" class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1 text-[11px] font-bold text-[#171717]">Publish Agreement</button>
                                                <button type="button" x-show="c.status !== 'active'" @click="activateCollaboration(c)" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white">Activate</button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Review Restaurant Proposal by ID --}}
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                    <div>
                        <h3 class="font-display font-bold text-base text-[#171717]">Review Restaurant Collaboration Proposal</h3>
                        <p class="text-xs text-[#777777]">Calls `PATCH /admin/growth/collaboration-proposals/{proposal}/review`. (Note: backend does not currently expose a `GET` list endpoint for incoming proposals; enter the proposal ID directly.)</p>
                    </div>
                    <form @submit.prevent="submitProposalReview()" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-[#777777] mb-1">Proposal ID *</label>
                            <input type="number" min="1" required x-model="proposalReviewForm.proposal_id" placeholder="e.g. 1" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-[#777777] mb-1">Decision *</label>
                            <select x-model="proposalReviewForm.status" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs">
                                <option value="under_review">Under Review</option>
                                <option value="revision_requested">Revision Requested</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-[#777777] mb-1">Review Notes</label>
                            <input type="text" x-model="proposalReviewForm.review_notes" placeholder="Optional notes" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-2 text-xs" />
                        </div>
                        <div>
                            <button type="submit" class="w-full rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-[#FFD900]">Submit Review</button>
                        </div>
                    </form>
                </div>
            </section>
        @endif

        {{-- TAB 5: SPONSORSHIPS --}}
        @if ($can['manageSponsorships'])
            <section x-show="activeTab === 'sponsorships'" x-cloak class="space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="sponsorSubTab = 'sponsorships'" :class="sponsorSubTab === 'sponsorships' ? 'bg-[#171717] text-[#FFD900]' : 'bg-white border border-[#DCD6C8] text-[#171717]'" class="rounded-xl px-3.5 py-2 text-xs font-bold">Sponsorships (<span x-text="sponsorshipsMeta.total"></span>)</button>
                        <button type="button" @click="sponsorSubTab = 'invoices'" :class="sponsorSubTab === 'invoices' ? 'bg-[#171717] text-[#FFD900]' : 'bg-white border border-[#DCD6C8] text-[#171717]'" class="rounded-xl px-3.5 py-2 text-xs font-bold">Sponsorship Invoices (<span x-text="sponsorshipInvoicesMeta.total"></span>)</button>
                        <button type="button" @click="sponsorSubTab = 'packages'" :class="sponsorSubTab === 'packages' ? 'bg-[#171717] text-[#FFD900]' : 'bg-white border border-[#DCD6C8] text-[#171717]'" class="rounded-xl px-3.5 py-2 text-xs font-bold">Packages (<span x-text="sponsorshipPackages.length"></span>)</button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-admin.view-toggle x-show="sponsorSubTab === 'sponsorships'" model="sponsorshipsViewMode" setter="setSponsorshipsViewMode" />
                        <button type="button" x-show="sponsorSubTab === 'sponsorships'" @click="openCreateSponsorModal()" class="rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-[#FFD900]">+ Create Sponsorship</button>
                        <button type="button" x-show="sponsorSubTab === 'packages'" @click="openSponsorPackageModal()" class="rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-[#FFD900]">+ Create Package</button>
                    </div>
                </div>

                <div x-show="sponsorSubTab === 'sponsorships'" class="space-y-4">
                    <div class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                        <div x-show="loadingSponsorships" class="p-6 text-center text-xs text-[#777777]">Loading sponsorships…</div>
                        <div x-show="!loadingSponsorships && sponsorships.length === 0" class="p-6 text-center text-xs text-[#777777]">No sponsorships found.</div>
                        <div x-show="!loadingSponsorships && sponsorships.length > 0 && sponsorshipsViewMode === 'table'" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                            <thead class="bg-[#FFFDF8] text-left uppercase text-[#777777]">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Sponsorship</th>
                                    <th class="px-4 py-3 font-bold">Sponsor</th>
                                    <th class="px-4 py-3 font-bold">Contribution</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                    <th class="px-4 py-3 font-bold">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#ECE8DE]">
                                <template x-for="sp in sponsorships" :key="sp.id">
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-bold text-[#171717]" x-text="sp.title"></div>
                                            <div class="text-[#777777]" x-text="(sp.reference || `#${sp.id}`) + ' • ' + label(sp.funding_purpose || sp.sponsorship_type)"></div>
                                        </td>
                                        <td class="px-4 py-3" x-text="sp.business_partner?.name || sp.restaurant_profile?.name || label(sp.sponsor_type)"></td>
                                        <td class="px-4 py-3 font-mono font-bold" x-text="formatMoney(sp.agreed_contribution)"></td>
                                        <td class="px-4 py-3"><span class="rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="statusClass(sp.status)" x-text="label(sp.status)"></span></td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-wrap gap-1.5">
                                                <button type="button" @click="triggerReview('sponsorship', sp, 'approve')" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white">Approve</button>
                                                <button type="button" @click="triggerReview('sponsorship', sp, 'suspend')" class="rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-800">Suspend</button>
                                                <button type="button" @click="triggerReview('sponsorship', sp, 'reject')" class="rounded-lg bg-red-600 px-2.5 py-1 text-[11px] font-bold text-white">Reject</button>
                                                <button type="button" @click="triggerReview('sponsorship', sp, 'cancel')" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-[11px] font-bold text-red-700">Cancel</button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                    <div x-show="!loadingSponsorships && sponsorships.length > 0 && sponsorshipsViewMode === 'grid'" x-cloak class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        <template x-for="sp in sponsorships" :key="'grid-sp-' + sp.id">
                            <article class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm flex flex-col justify-between gap-4">
                                <div class="space-y-3">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <h3 class="font-bold text-sm text-[#171717] truncate" x-text="sp.title"></h3>
                                            <div class="text-xs text-[#777777] truncate" x-text="(sp.reference || `#${sp.id}`) + ' • ' + label(sp.funding_purpose || sp.sponsorship_type)"></div>
                                        </div>
                                        <span class="rounded-full border px-2 py-0.5 text-[11px] font-bold shrink-0" :class="statusClass(sp.status)" x-text="label(sp.status)"></span>
                                    </div>
                                    <div class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] p-3 text-xs space-y-1">
                                        <div class="text-[#555555]" x-text="'Sponsor: ' + (sp.business_partner?.name || sp.restaurant_profile?.name || label(sp.sponsor_type))"></div>
                                        <div class="font-mono font-bold text-[#171717]" x-text="'Contribution: ' + formatMoney(sp.agreed_contribution)"></div>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-1.5 pt-2 border-t border-[#ECE8DE]">
                                    <button type="button" @click="triggerReview('sponsorship', sp, 'approve')" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white">Approve</button>
                                    <button type="button" @click="triggerReview('sponsorship', sp, 'suspend')" class="rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-800">Suspend</button>
                                    <button type="button" @click="triggerReview('sponsorship', sp, 'reject')" class="rounded-lg bg-red-600 px-2.5 py-1 text-[11px] font-bold text-white">Reject</button>
                                    <button type="button" @click="triggerReview('sponsorship', sp, 'cancel')" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-[11px] font-bold text-red-700">Cancel</button>
                                </div>
                            </article>
                        </template>
                    </div>
                </div>

                <div x-show="sponsorSubTab === 'invoices'" x-cloak class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                    <div x-show="sponsorshipInvoices.length === 0" class="p-6 text-center text-xs text-[#777777]">No sponsorship invoices yet.</div>
                    <div x-show="sponsorshipInvoices.length > 0" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                            <thead class="bg-[#FFFDF8] text-left uppercase text-[#777777]">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Invoice</th>
                                    <th class="px-4 py-3 font-bold">Sponsorship</th>
                                    <th class="px-4 py-3 font-bold">Amount</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                    <th class="px-4 py-3 font-bold">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#ECE8DE]">
                                <template x-for="inv in sponsorshipInvoices" :key="inv.id">
                                    <tr>
                                        <td class="px-4 py-3 font-mono font-bold" x-text="inv.invoice_number || `#${inv.id}`"></td>
                                        <td class="px-4 py-3" x-text="inv.sponsorship?.title || `Sponsorship #${inv.sponsorship_id}`"></td>
                                        <td class="px-4 py-3 font-mono font-bold" x-text="formatMoney(inv.amount, inv.currency || 'MMK')"></td>
                                        <td class="px-4 py-3"><span class="rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="statusClass(inv.status)" x-text="label(inv.status)"></span></td>
                                        <td class="px-4 py-3">
                                            <button type="button" x-show="inv.status !== 'paid'" @click="openPayInvoiceModal('sponsorship', inv)" class="rounded-lg bg-[#171717] px-3 py-1 text-[11px] font-bold text-[#FFD900]">Mark Paid</button>
                                            <span x-show="inv.status === 'paid'" class="text-[#777777]" x-text="inv.payment_reference || 'Paid'"></span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div x-show="sponsorSubTab === 'packages'" x-cloak class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <template x-for="pkg in sponsorshipPackages" :key="pkg.id">
                        <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm flex flex-col justify-between gap-3">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <h4 class="font-display font-bold text-base text-[#171717]" x-text="pkg.name"></h4>
                                    <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold" :class="pkg.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-neutral-100 text-neutral-600 border-neutral-200'" x-text="pkg.is_active ? 'Active' : 'Inactive'"></span>
                                </div>
                                <div class="mt-2 font-display font-bold text-2xl text-[#171717]" x-text="formatMoney(pkg.default_contribution, pkg.currency || 'MMK')"></div>
                                <p class="mt-2 text-xs text-[#555555]" x-text="pkg.description || ''"></p>
                            </div>
                            <button type="button" @click="openSponsorPackageModal(pkg)" class="self-start rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3 py-1.5 text-xs font-bold text-[#171717]">Edit Package</button>
                        </div>
                    </template>
                </div>
            </section>
        @endif

        {{-- TAB 6: CAMPAIGNS --}}
        @if ($can['manageCampaigns'])
            <section x-show="activeTab === 'campaigns'" x-cloak class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <h2 class="font-display font-bold text-lg text-[#171717]">Promotional Campaigns (<span x-text="campaignsMeta.total"></span>)</h2>
                        <select x-model="campaignStatusFilter" @change="loadCampaigns(1)" class="rounded-xl border border-[#DCD6C8] bg-white px-3 py-1.5 text-xs">
                            <option value="">All Statuses</option>
                            <option value="draft">Draft</option>
                            <option value="approved">Approved</option>
                            <option value="active">Active</option>
                            <option value="paused">Paused</option>
                            <option value="cancelled">Cancelled</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <button type="button" @click="openCreateCampaignModal()" class="rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-[#FFD900]">+ Create Campaign</button>
                </div>

                <div class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                    <div x-show="loadingCampaigns" class="p-6 text-center text-xs text-[#777777]">Loading campaigns…</div>
                    <div x-show="!loadingCampaigns && campaigns.length === 0" class="p-6 text-center text-xs text-[#777777]">No promotional campaigns yet.</div>
                    <div x-show="!loadingCampaigns && campaigns.length > 0" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                            <thead class="bg-[#FFFDF8] text-left uppercase text-[#777777]">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Campaign</th>
                                    <th class="px-4 py-3 font-bold">Budget &amp; Funding</th>
                                    <th class="px-4 py-3 font-bold">Counts</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                    <th class="px-4 py-3 font-bold">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#ECE8DE]">
                                <template x-for="camp in campaigns" :key="camp.id">
                                    <tr class="align-top">
                                        <td class="px-4 py-3">
                                            <div class="font-bold text-[#171717]" x-text="camp.name"></div>
                                            <div class="text-[#777777]" x-text="`${camp.code} • ${label(camp.campaign_type)}`"></div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-mono font-bold text-[#171717]" x-text="formatMoney(camp.budget ?? 0)"></div>
                                            <div class="text-[#777777]" x-text="label(camp.funding_source || 'platform')"></div>
                                        </td>
                                        <td class="px-4 py-3 text-[#777777]" x-text="`${camp.participants_count ?? 0} participants • ${camp.vouchers_count ?? 0} vouchers`"></td>
                                        <td class="px-4 py-3"><span class="rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="statusClass(camp.status)" x-text="label(camp.status)"></span></td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-wrap gap-1.5">
                                                <button type="button" @click="openCampaignDetail(camp)" class="rounded-lg border border-[#171717] bg-[#FFFBE6] px-2.5 py-1 text-[11px] font-bold text-[#171717]">Manage</button>
                                                <button type="button" @click="triggerReview('campaign', camp, 'approve')" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white">Approve</button>
                                                <button type="button" @click="triggerReview('campaign', camp, 'activate')" class="rounded-lg bg-[#171717] px-2.5 py-1 text-[11px] font-bold text-[#FFD900]">Activate</button>
                                                <button type="button" @click="triggerReview('campaign', camp, 'pause')" class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1 text-[11px] font-bold text-[#171717]">Pause</button>
                                                <button type="button" @click="triggerReview('campaign', camp, 'cancel')" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-[11px] font-bold text-red-700">Cancel</button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        @endif

        {{-- TAB 7: PROPOSALS & PUBLIC DISPLAYS --}}
        @if ($can['manageProposals'])
            <section x-show="activeTab === 'proposals'" x-cloak class="space-y-4">
                <x-admin-proposals-panel />
            </section>
        @endif

        {{-- MODALS --}}
        {{-- Create Ad Modal --}}
        <div x-show="showAdModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/50" @click="showAdModal = false"></div>
            <div class="relative w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-[28px] bg-white p-6 space-y-4">
                <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg">Create Advertisement</h3><button type="button" @click="showAdModal = false">✕</button></div>
                <form @submit.prevent="submitCreateAd()" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div><label class="block font-bold mb-1">Internal Name *</label><input type="text" required x-model="adForm.name" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Display Title *</label><input type="text" required x-model="adForm.title" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div>
                        <label class="block font-bold mb-1">Advertiser Type *</label>
                        <select x-model="adForm.advertiser_type" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2">
                            <option value="platform">Platform</option>
                            <option value="restaurant">Restaurant</option>
                            <option value="business_partner">Business Partner</option>
                        </select>
                    </div>
                    <div><label class="block font-bold mb-1">Ad Type *</label><input type="text" required x-model="adForm.ad_type" placeholder="banner, featured_card" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div>
                        <label class="block font-bold mb-1">Placement *</label>
                        <select required x-model="adForm.advertising_placement_id" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2">
                            <option value="">Select placement</option>
                            <template x-for="pl in adPlacements" :key="pl.id"><option :value="pl.id" x-text="`${pl.name} (${pl.code})`"></option></template>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Package</label>
                        <select x-model="adForm.advertising_package_id" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2">
                            <option value="">Optional package</option>
                            <template x-for="pkg in adPackages" :key="pkg.id"><option :value="pkg.id" x-text="`${pkg.name} (${formatMoney(pkg.price)})`"></option></template>
                        </select>
                    </div>
                    <div><label class="block font-bold mb-1">Restaurant Profile ID</label><input type="number" x-model="adForm.restaurant_profile_id" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Business Partner ID</label><input type="number" x-model="adForm.business_partner_id" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Destination URL</label><input type="url" x-model="adForm.destination_url" placeholder="https://..." class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Price Snapshot</label><input type="number" min="0" step="0.01" x-model="adForm.price_snapshot" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Starts At</label><input type="datetime-local" x-model="adForm.starts_at" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Ends At</label><input type="datetime-local" x-model="adForm.ends_at" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div class="sm:col-span-2"><label class="block font-bold mb-1">Description</label><textarea rows="2" x-model="adForm.description" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2"></textarea></div>
                    <div class="sm:col-span-2 flex items-center justify-between pt-2">
                        <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" x-model="adForm.is_house_ad" class="rounded" /> House Ad (no billing)</label>
                        <div class="flex gap-2">
                            <button type="button" @click="showAdModal = false" class="rounded-xl border border-[#DCD6C8] px-4 py-2 font-bold">Cancel</button>
                            <button type="submit" :disabled="busyKey === 'create-ad'" class="rounded-xl bg-[#171717] px-5 py-2 font-bold text-[#FFD900]">Create Ad</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Ad Package Modal --}}
        <div x-show="showAdPackageModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/50" @click="showAdPackageModal = false"></div>
            <div class="relative w-full max-w-lg rounded-[28px] bg-white p-6 space-y-4">
                <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg" x-text="editingAdPackageId ? 'Edit Ad Package' : 'Create Ad Package'"></h3><button type="button" @click="showAdPackageModal = false">✕</button></div>
                <form @submit.prevent="submitAdPackage()" class="grid grid-cols-2 gap-3 text-xs">
                    <div class="col-span-2"><label class="block font-bold mb-1">Name *</label><input type="text" required x-model="adPackageForm.name" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Price *</label><input type="number" min="0" step="0.01" required x-model="adPackageForm.price" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Duration (Days) *</label><input type="number" min="1" required x-model="adPackageForm.duration_days" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Max Creatives</label><input type="number" min="1" x-model="adPackageForm.max_creatives" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Currency</label><input type="text" x-model="adPackageForm.currency" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div class="col-span-2"><label class="block font-bold mb-1">Description</label><textarea rows="2" x-model="adPackageForm.description" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2"></textarea></div>
                    <div class="col-span-2 flex items-center justify-between pt-2">
                        <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" x-model="adPackageForm.is_active" class="rounded" /> Active</label>
                        <button type="submit" class="rounded-xl bg-[#171717] px-5 py-2 font-bold text-[#FFD900]">Save Package</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Ad Placement Modal --}}
        <div x-show="showAdPlacementModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/50" @click="showAdPlacementModal = false"></div>
            <div class="relative w-full max-w-lg rounded-[28px] bg-white p-6 space-y-4">
                <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg" x-text="editingAdPlacementId ? 'Edit Placement' : 'Create Placement'"></h3><button type="button" @click="showAdPlacementModal = false">✕</button></div>
                <form @submit.prevent="submitAdPlacement()" class="grid grid-cols-2 gap-3 text-xs">
                    <div><label class="block font-bold mb-1">Name *</label><input type="text" required x-model="adPlacementForm.name" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Code *</label><input type="text" required x-model="adPlacementForm.code" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Max Concurrent *</label><input type="number" min="1" required x-model="adPlacementForm.max_concurrent_ads" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Display Order</label><input type="number" min="0" x-model="adPlacementForm.display_order" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div class="col-span-2 flex items-center justify-between pt-2">
                        <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" x-model="adPlacementForm.is_active" class="rounded" /> Active</label>
                        <button type="submit" class="rounded-xl bg-[#171717] px-5 py-2 font-bold text-[#FFD900]">Save Placement</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Partner Modal --}}
        <div x-show="showPartnerModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/50" @click="showPartnerModal = false"></div>
            <div class="relative w-full max-w-lg rounded-[28px] bg-white p-6 space-y-4">
                <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg" x-text="editingPartnerId ? 'Edit Business Partner' : 'Add Business Partner'"></h3><button type="button" @click="showPartnerModal = false">✕</button></div>
                <form @submit.prevent="submitPartner()" class="grid grid-cols-2 gap-3 text-xs">
                    <div class="col-span-2"><label class="block font-bold mb-1">Partner Name *</label><input type="text" required x-model="partnerForm.name" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div>
                        <label class="block font-bold mb-1">Partner Type *</label>
                        <select x-model="partnerForm.partner_type" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2">
                            <option value="bank">Bank</option>
                            <option value="digital_wallet">Digital Wallet</option>
                            <option value="beverage_brand">Beverage Brand</option>
                            <option value="food_brand">Food Brand</option>
                            <option value="retail">Retail</option>
                            <option value="corporate">Corporate</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Verification</label>
                        <select x-model="partnerForm.verification_status" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2">
                            <option value="pending">Pending</option>
                            <option value="verified">Verified</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div><label class="block font-bold mb-1">Contact Person</label><input type="text" x-model="partnerForm.contact_person" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Email</label><input type="email" x-model="partnerForm.email" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Phone</label><input type="text" x-model="partnerForm.phone" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Website URL</label><input type="url" x-model="partnerForm.website_url" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div class="col-span-2 flex items-center justify-between pt-2">
                        <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" x-model="partnerForm.is_active" class="rounded" /> Active</label>
                        <button type="submit" class="rounded-xl bg-[#171717] px-5 py-2 font-bold text-[#FFD900]">Save Partner</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Collaboration Create Modal --}}
        <div x-show="showCollabModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/50" @click="showCollabModal = false"></div>
            <div class="relative w-full max-w-xl rounded-[28px] bg-white p-6 space-y-4">
                <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg">Create Collaboration</h3><button type="button" @click="showCollabModal = false">✕</button></div>
                <form @submit.prevent="submitCreateCollab()" class="grid grid-cols-2 gap-3 text-xs">
                    <div class="col-span-2"><label class="block font-bold mb-1">Title *</label><input type="text" required x-model="collabForm.title" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Collaboration Type *</label><input type="text" required x-model="collabForm.collaboration_type" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Commission Override (%)</label><input type="number" min="0" max="100" step="0.01" x-model="collabForm.commission_rate_override" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Invite Restaurant ID</label><input type="number" min="1" x-model="collabForm.restaurant_profile_id" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Invite Partner ID</label><input type="number" min="1" x-model="collabForm.business_partner_id" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Shared Budget</label><input type="number" min="0" x-model="collabForm.shared_budget" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Revenue Share (%)</label><input type="number" min="0" max="100" step="0.01" x-model="collabForm.revenue_share_pct" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div class="col-span-2"><label class="block font-bold mb-1">Description</label><textarea rows="2" x-model="collabForm.description" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2"></textarea></div>
                    <div class="col-span-2 flex justify-end gap-2"><button type="button" @click="showCollabModal = false" class="rounded-xl border border-[#DCD6C8] px-4 py-2 font-bold">Cancel</button><button type="submit" class="rounded-xl bg-[#171717] px-5 py-2 font-bold text-[#FFD900]">Create Collaboration</button></div>
                </form>
            </div>
        </div>

        {{-- Publish Agreement Modal --}}
        <div x-show="showAgreementModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/50" @click="showAgreementModal = false"></div>
            <div class="relative w-full max-w-lg rounded-[28px] bg-white p-6 space-y-4">
                <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg">Publish Agreement Version</h3><button type="button" @click="showAgreementModal = false">✕</button></div>
                <form @submit.prevent="submitPublishAgreement()" class="space-y-3 text-xs">
                    <div><label class="block font-bold mb-1">Agreement Terms *</label><textarea rows="5" required x-model="agreementForm.terms_text" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2"></textarea></div>
                    <div class="grid grid-cols-3 gap-2">
                        <div><label class="block font-bold mb-1">Commission Override</label><input type="number" min="0" max="100" step="0.01" x-model="agreementForm.commission_rate_override" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                        <div><label class="block font-bold mb-1">Effective From</label><input type="date" x-model="agreementForm.effective_from" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                        <div><label class="block font-bold mb-1">Effective To</label><input type="date" x-model="agreementForm.effective_to" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    </div>
                    <div class="flex justify-end gap-2"><button type="button" @click="showAgreementModal = false" class="rounded-xl border border-[#DCD6C8] px-4 py-2 font-bold">Cancel</button><button type="submit" class="rounded-xl bg-[#171717] px-5 py-2 font-bold text-[#FFD900]">Publish Version</button></div>
                </form>
            </div>
        </div>

        {{-- Create Sponsorship Modal --}}
        <div x-show="showSponsorModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/50" @click="showSponsorModal = false"></div>
            <div class="relative w-full max-w-xl rounded-[28px] bg-white p-6 space-y-4">
                <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg">Create Sponsorship</h3><button type="button" @click="showSponsorModal = false">✕</button></div>
                <form @submit.prevent="submitCreateSponsor()" class="grid grid-cols-2 gap-3 text-xs">
                    <div class="col-span-2"><label class="block font-bold mb-1">Title *</label><input type="text" required x-model="sponsorForm.title" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div>
                        <label class="block font-bold mb-1">Sponsor Type *</label>
                        <select x-model="sponsorForm.sponsor_type" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2">
                            <option value="business_partner">Business Partner</option>
                            <option value="restaurant">Restaurant</option>
                        </select>
                    </div>
                    <div><label class="block font-bold mb-1">Sponsorship Type *</label><input type="text" required x-model="sponsorForm.sponsorship_type" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Business Partner ID</label><input type="number" min="1" x-model="sponsorForm.business_partner_id" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Restaurant Profile ID</label><input type="number" min="1" x-model="sponsorForm.restaurant_profile_id" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Agreed Contribution *</label><input type="number" min="0" step="0.01" required x-model="sponsorForm.agreed_contribution" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div>
                        <label class="block font-bold mb-1">Funding Purpose</label>
                        <select x-model="sponsorForm.funding_purpose" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2">
                            <option value="customer_discounts">Customer Discounts</option>
                            <option value="free_delivery">Free Delivery</option>
                            <option value="campaign_advertising">Campaign Advertising</option>
                            <option value="operating_costs">Operating Costs</option>
                            <option value="promotional_rewards">Promotional Rewards</option>
                        </select>
                    </div>
                    <div class="col-span-2 flex justify-end gap-2"><button type="button" @click="showSponsorModal = false" class="rounded-xl border border-[#DCD6C8] px-4 py-2 font-bold">Cancel</button><button type="submit" class="rounded-xl bg-[#171717] px-5 py-2 font-bold text-[#FFD900]">Create Sponsorship</button></div>
                </form>
            </div>
        </div>

        {{-- Sponsorship Package Modal --}}
        <div x-show="showSponsorPackageModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/50" @click="showSponsorPackageModal = false"></div>
            <div class="relative w-full max-w-lg rounded-[28px] bg-white p-6 space-y-4">
                <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg" x-text="editingSponsorPackageId ? 'Edit Sponsorship Package' : 'Create Sponsorship Package'"></h3><button type="button" @click="showSponsorPackageModal = false">✕</button></div>
                <form @submit.prevent="submitSponsorPackage()" class="grid grid-cols-2 gap-3 text-xs">
                    <div class="col-span-2"><label class="block font-bold mb-1">Name *</label><input type="text" required x-model="sponsorPackageForm.name" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Default Contribution *</label><input type="number" min="0" step="0.01" required x-model="sponsorPackageForm.default_contribution" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Currency</label><input type="text" x-model="sponsorPackageForm.currency" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div class="col-span-2"><label class="block font-bold mb-1">Description</label><textarea rows="2" x-model="sponsorPackageForm.description" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2"></textarea></div>
                    <div class="col-span-2 flex items-center justify-between pt-2">
                        <label class="inline-flex items-center gap-2 font-bold"><input type="checkbox" x-model="sponsorPackageForm.is_active" class="rounded" /> Active</label>
                        <button type="submit" class="rounded-xl bg-[#171717] px-5 py-2 font-bold text-[#FFD900]">Save Package</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Create Campaign Modal --}}
        <div x-show="showCampaignModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/50" @click="showCampaignModal = false"></div>
            <div class="relative w-full max-w-xl rounded-[28px] bg-white p-6 space-y-4">
                <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg">Create Promotional Campaign</h3><button type="button" @click="showCampaignModal = false">✕</button></div>
                <form @submit.prevent="submitCreateCampaign()" class="grid grid-cols-2 gap-3 text-xs">
                    <div><label class="block font-bold mb-1">Campaign Name *</label><input type="text" required x-model="campaignForm.name" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Unique Code *</label><input type="text" required x-model="campaignForm.code" placeholder="THINGYAN2026" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Campaign Type *</label><input type="text" required x-model="campaignForm.campaign_type" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div>
                        <label class="block font-bold mb-1">Funding Source</label>
                        <select x-model="campaignForm.funding_source" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2">
                            <option value="platform">Platform</option>
                            <option value="restaurant">Restaurant</option>
                            <option value="sponsor">Sponsor</option>
                            <option value="shared">Shared</option>
                        </select>
                    </div>
                    <div><label class="block font-bold mb-1">Budget</label><input type="number" min="0" step="0.01" x-model="campaignForm.budget" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Banner Image URL/Path</label><input type="text" x-model="campaignForm.banner_image" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Starts At</label><input type="datetime-local" x-model="campaignForm.starts_at" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Ends At</label><input type="datetime-local" x-model="campaignForm.ends_at" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div class="col-span-2"><label class="block font-bold mb-1">Description</label><textarea rows="2" x-model="campaignForm.description" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2"></textarea></div>
                    <div class="col-span-2 flex justify-end gap-2"><button type="button" @click="showCampaignModal = false" class="rounded-xl border border-[#DCD6C8] px-4 py-2 font-bold">Cancel</button><button type="submit" class="rounded-xl bg-[#171717] px-5 py-2 font-bold text-[#FFD900]">Create Campaign</button></div>
                </form>
            </div>
        </div>

        {{-- Campaign Detail / Manage Modal --}}
        <div x-show="showCampaignDetailModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/50" @click="showCampaignDetailModal = false"></div>
            <div class="relative w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-[28px] bg-white p-6 space-y-5 text-xs">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="font-display font-bold text-lg text-[#171717]" x-text="campaignDetail?.name || 'Campaign Details'"></h3>
                        <p class="text-[#777777]" x-text="campaignDetail ? `${campaignDetail.code} • Status: ${label(campaignDetail.status)}` : ''"></p>
                    </div>
                    <button type="button" @click="showCampaignDetailModal = false">✕</button>
                </div>

                <div x-show="loadingCampaignDetail" class="py-4 text-center text-[#777777]">Loading campaign relations…</div>

                <div x-show="!loadingCampaignDetail && campaignDetail" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 space-y-3">
                        <h4 class="font-bold text-[#171717]">Add Participant</h4>
                        <form @submit.prevent="submitAddCampaignParticipant()" class="space-y-2">
                            <input type="number" min="1" x-model="campaignParticipantForm.restaurant_profile_id" placeholder="Restaurant Profile ID" class="w-full rounded-xl border border-[#DCD6C8] bg-white px-3 py-2" />
                            <input type="number" min="1" x-model="campaignParticipantForm.business_partner_id" placeholder="Business Partner ID (optional)" class="w-full rounded-xl border border-[#DCD6C8] bg-white px-3 py-2" />
                            <select x-model="campaignParticipantForm.status" class="w-full rounded-xl border border-[#DCD6C8] bg-white px-3 py-2">
                                <option value="invited">Invited</option>
                                <option value="accepted">Accepted</option>
                            </select>
                            <button type="submit" class="w-full rounded-xl bg-[#171717] px-3 py-2 font-bold text-[#FFD900]">Add Participant</button>
                        </form>
                        <div class="pt-2 border-t border-[#ECE8DE] space-y-1">
                            <div class="font-bold text-[#777777]">Participants (<span x-text="campaignDetail?.participants?.length ?? 0"></span>)</div>
                            <template x-for="pt in (campaignDetail?.participants || [])" :key="pt.id">
                                <div class="flex justify-between"><span x-text="pt.restaurant_profile?.name || pt.business_partner?.name || `#${pt.id}`"></span><span class="font-bold" x-text="label(pt.status)"></span></div>
                            </template>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 space-y-3">
                        <h4 class="font-bold text-[#171717]">Attach Voucher</h4>
                        <form @submit.prevent="submitAttachCampaignVoucher()" class="space-y-2">
                            <input type="number" min="1" required x-model="campaignVoucherForm.voucher_id" placeholder="Voucher ID *" class="w-full rounded-xl border border-[#DCD6C8] bg-white px-3 py-2" />
                            <select x-model="campaignVoucherForm.funding_mode" class="w-full rounded-xl border border-[#DCD6C8] bg-white px-3 py-2">
                                <option value="platform">Platform Funded</option>
                                <option value="restaurant">Restaurant Funded</option>
                                <option value="sponsor">Sponsor Funded</option>
                                <option value="shared">Shared Funding</option>
                            </select>
                            <input type="number" min="0" step="0.01" x-model="campaignVoucherForm.allocated_budget" placeholder="Allocated Budget (optional)" class="w-full rounded-xl border border-[#DCD6C8] bg-white px-3 py-2" />
                            <button type="submit" class="w-full rounded-xl bg-[#171717] px-3 py-2 font-bold text-[#FFD900]">Attach Voucher</button>
                        </form>
                        <div class="pt-2 border-t border-[#ECE8DE] space-y-1">
                            <div class="font-bold text-[#777777]">Attached Vouchers (<span x-text="campaignDetail?.vouchers?.length ?? 0"></span>)</div>
                            <template x-for="v in (campaignDetail?.vouchers || [])" :key="v.id">
                                <div class="flex justify-between"><span class="font-mono font-bold" x-text="v.code"></span><span x-text="v.title || ''"></span></div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Mark Invoice Paid Modal --}}
        <div x-show="showPayInvoiceModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/50" @click="showPayInvoiceModal = false"></div>
            <div class="relative w-full max-w-md rounded-[28px] bg-white p-6 space-y-4 text-xs">
                <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg">Record Invoice Payment</h3><button type="button" @click="showPayInvoiceModal = false">✕</button></div>
                <form @submit.prevent="submitPayInvoice()" class="space-y-3">
                    <div><label class="block font-bold mb-1">Payment Method</label><input type="text" x-model="payInvoiceForm.payment_method" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Payment Reference</label><input type="text" x-model="payInvoiceForm.payment_reference" placeholder="Bank receipt or transaction ID" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div class="flex justify-end gap-2"><button type="button" @click="showPayInvoiceModal = false" class="rounded-xl border border-[#DCD6C8] px-4 py-2 font-bold">Cancel</button><button type="submit" class="rounded-xl bg-[#171717] px-5 py-2 font-bold text-[#FFD900]">Confirm Paid</button></div>
                </form>
            </div>
        </div>

        {{-- Review Reason Modal --}}
        <div x-show="showReviewModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/50" @click="showReviewModal = false"></div>
            <div class="relative w-full max-w-md rounded-[28px] bg-white p-6 space-y-4 text-xs">
                <div class="flex items-center justify-between">
                    <h3 class="font-display font-bold text-lg" x-text="reviewContext ? `${label(reviewContext.action)} ${label(reviewContext.entity)}` : 'Review Action'"></h3>
                    <button type="button" @click="showReviewModal = false">✕</button>
                </div>
                <form @submit.prevent="confirmReviewModal()" class="space-y-3">
                    <div><label class="block font-bold mb-1">Reason / Notes (optional)</label><textarea rows="3" x-model="reviewReason" placeholder="Add context for audit log and partner feedback" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2"></textarea></div>
                    <div class="flex justify-end gap-2"><button type="button" @click="showReviewModal = false" class="rounded-xl border border-[#DCD6C8] px-4 py-2 font-bold">Cancel</button><button type="submit" class="rounded-xl bg-red-600 px-5 py-2 font-bold text-white">Confirm</button></div>
                </form>
            </div>
        </div>
    </div>
</x-admin-layout>
