@php
    $urls = [
        'overview' => route('restaurant.growth.overview'),
        'storeAd' => route('restaurant.growth.advertisements.store'),
        'storeProposal' => route('restaurant.growth.collaboration-proposals.store'),
        'respondInvitation' => route('restaurant.growth.collaboration-participants.respond', ['participant' => '__ID__']),
        'acceptAgreement' => route('restaurant.growth.collaboration-agreements.accept', ['agreement' => '__ID__']),
        'storeSponsorship' => route('restaurant.growth.sponsorships.store'),
        'respondCampaign' => route('restaurant.growth.campaigns.respond', ['campaign' => '__ID__']),
    ];
@endphp

<x-restaurant-layout title="Business Growth — HuHu Partner" active-nav="growth">
    <div x-data="huhuRestaurantGrowth(@js(['urls' => $urls]))" class="space-y-6">
        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="max-w-2xl">
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900] mb-2.5">
                        Partner Promotions &amp; Ads
                    </div>
                    <h1 class="font-display font-bold text-2xl sm:text-4xl tracking-tight">Business Growth</h1>
                    <p class="mt-1.5 text-sm text-white/75">Promote your restaurant with ads, submit &amp; respond to commercial collaborations, request sponsorships, and join platform campaigns.</p>
                </div>
                <button type="button" @click="load()" :disabled="loading" class="self-start sm:self-center inline-flex items-center gap-2 rounded-2xl bg-gradient-to-b from-[#FFE347] to-[#FFD900] hover:from-[#FFE96B] hover:to-[#FFE033] text-[#171717] px-5 py-3 text-xs font-extrabold shadow-[0_4px_0_#C89F00] active:translate-y-0.5 transition-all disabled:opacity-50">
                    <span x-text="loading ? 'Refreshing…' : 'Refresh'"></span>
                </button>
            </div>
        </header>

        {{-- Navigation Tabs --}}
        
        <nav aria-label="Restaurant Growth Sections" class="inline-flex flex-wrap items-center gap-2 rounded-[22px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] p-2 shadow-[0_4px_0_rgba(232,224,204,0.8),0_10px_20px_rgba(23,23,23,0.05)]">
            <button type="button" @click="switchTab('overview')" :class="activeTab === 'overview' ? 'bg-[#171717] text-[#FFD900] shadow-[0_3px_0_#000]' : 'bg-transparent text-[#555555] hover:bg-[#FFFBE6] hover:text-[#171717]'" class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all">Overview</button>
            <button type="button" @click="switchTab('advertisements')" :class="activeTab === 'advertisements' ? 'bg-[#171717] text-[#FFD900] shadow-[0_3px_0_#000]' : 'bg-transparent text-[#555555] hover:bg-[#FFFBE6] hover:text-[#171717]'" class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all">Advertisements</button>
            <button type="button" @click="switchTab('collaborations')" :class="activeTab === 'collaborations' ? 'bg-[#171717] text-[#FFD900] shadow-[0_3px_0_#000]' : 'bg-transparent text-[#555555] hover:bg-[#FFFBE6] hover:text-[#171717]'" class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all">Collaborations</button>
            <button type="button" @click="switchTab('sponsorships')" :class="activeTab === 'sponsorships' ? 'bg-[#171717] text-[#FFD900] shadow-[0_3px_0_#000]' : 'bg-transparent text-[#555555] hover:bg-[#FFFBE6] hover:text-[#171717]'" class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all">Sponsorships</button>
            <button type="button" @click="switchTab('campaigns')" :class="activeTab === 'campaigns' ? 'bg-[#171717] text-[#FFD900] shadow-[0_3px_0_#000]' : 'bg-transparent text-[#555555] hover:bg-[#FFFBE6] hover:text-[#171717]'" class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all">Campaign Invites</button>
            <button type="button" @click="switchTab('proposals')" :class="activeTab === 'proposals' ? 'bg-[#171717] text-[#FFD900] shadow-[0_3px_0_#000]' : 'bg-transparent text-[#555555] hover:bg-[#FFFBE6] hover:text-[#171717]'" class="rounded-xl px-4 py-2 text-xs font-extrabold transition-all">Proposals</button>
        </nav>


        <div x-show="feedback" x-cloak class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800" x-text="feedback"></div>
        <div x-show="error || actionError" x-cloak role="alert" class="rounded-2xl bg-[#FFF2F1] border border-[#FF665F]/40 p-4 text-xs font-bold text-[#FF665F]" x-text="error || actionError"></div>

        <div x-show="loading" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <template x-for="i in 3" :key="i"><div class="h-28 rounded-[24px] bg-white border border-[#ECE8DE] animate-pulse"></div></template>
        </div>

        <div x-show="!loading && data" x-cloak class="space-y-6">
            {{-- TAB 1: OVERVIEW --}}
            <section x-show="activeTab === 'overview'" class="space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                        <div class="text-xs font-extrabold uppercase tracking-wider text-[#7A746B]">My Advertisements</div>
                        <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="data?.advertisements?.length ?? 0"></div>
                        <p class="mt-1 text-xs text-[#777777]" x-text="(data?.advertising_packages?.length ?? 0) + ' packages available'"></p>
                        <button type="button" @click="switchTab('advertisements')" class="mt-4 inline-flex items-center rounded-xl bg-[#FFFBE6] border border-[#FFD900] px-3 py-1.5 text-xs font-extrabold text-[#171717] hover:bg-[#FFD900] transition-colors">Manage Ads &rarr;</button>
                    </div>
                    <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                        <div class="text-xs font-extrabold uppercase tracking-wider text-[#7A746B]">Collaborations</div>
                        <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="(data?.collaboration_invitations?.length ?? 0) + ' / ' + (data?.collaboration_proposals?.length ?? 0)"></div>
                        <p class="mt-1 text-xs text-[#777777]">Invitations / Submitted proposals</p>
                        <button type="button" @click="switchTab('collaborations')" class="mt-4 inline-flex items-center rounded-xl bg-[#FFFBE6] border border-[#FFD900] px-3 py-1.5 text-xs font-extrabold text-[#171717] hover:bg-[#FFD900] transition-colors">Open Collaborations &rarr;</button>
                    </div>
                    <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                        <div class="text-xs font-extrabold uppercase tracking-wider text-[#7A746B]">Sponsorships</div>
                        <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="data?.sponsorships?.length ?? 0"></div>
                        <p class="mt-1 text-xs text-[#777777]" x-text="(data?.sponsorship_packages?.length ?? 0) + ' sponsorship tiers'"></p>
                        <button type="button" @click="switchTab('sponsorships')" class="mt-4 inline-flex items-center rounded-xl bg-[#FFFBE6] border border-[#FFD900] px-3 py-1.5 text-xs font-extrabold text-[#171717] hover:bg-[#FFD900] transition-colors">Manage Sponsorships &rarr;</button>
                    </div>
                    <div class="rounded-[26px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900]/80 p-5 sm:p-6 shadow-[0_5px_0_rgba(232,224,204,0.85),0_12px_24px_rgba(23,23,23,0.06)] hover:-translate-y-1 transition-all duration-200">
                        <div class="text-xs font-extrabold uppercase tracking-wider text-[#7A746B]">Campaign Invitations</div>
                        <div class="mt-2 font-display font-bold text-3xl text-[#171717]" x-text="data?.campaign_invitations?.length ?? 0"></div>
                        <p class="mt-1 text-xs text-[#777777]">Platform promotional campaigns</p>
                        <button type="button" @click="switchTab('campaigns')" class="mt-4 inline-flex items-center rounded-xl bg-[#FFFBE6] border border-[#FFD900] px-3 py-1.5 text-xs font-extrabold text-[#171717] hover:bg-[#FFD900] transition-colors">Respond to Invites &rarr;</button>
                    </div>
                </div>
            </section>

            {{-- TAB 2: ADVERTISEMENTS --}}
            <section x-show="activeTab === 'advertisements'" x-cloak class="space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display font-bold text-lg text-[#171717]">Advertising Packages &amp; Campaigns</h2>
                        <p class="text-xs text-[#777777]">Choose an advertising package and placement to promote your kitchen on HuHu.</p>
                    </div>
                    <button type="button" @click="openAdModal()" class="rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-[#FFD900]">+ Create Advertisement</button>
                </div>

                {{-- Available Ad Packages --}}
                <div x-show="data?.advertising_packages?.length" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <template x-for="pkg in (data?.advertising_packages || [])" :key="pkg.id">
                        <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm flex flex-col justify-between gap-3">
                            <div>
                                <div class="font-display font-bold text-base text-[#171717]" x-text="pkg.name"></div>
                                <div class="mt-1 font-display font-bold text-2xl text-[#171717]" x-text="formatMoney(pkg.price, pkg.currency || 'MMK')"></div>
                                <div class="mt-1 text-xs text-[#777777]" x-text="`${pkg.duration_days} days • Up to ${pkg.max_creatives ?? 1} creatives`"></div>
                                <p class="mt-2 text-xs text-[#555555]" x-text="pkg.description || ''"></p>
                            </div>
                            <button type="button" @click="openAdModal(pkg.id)" class="self-start rounded-xl bg-[#FFD900] px-3.5 py-2 text-xs font-extrabold text-[#171717] hover:bg-[#FFC400]">Select Package</button>
                        </div>
                    </template>
                </div>

                {{-- My Advertisements --}}
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-[#ECE8DE] font-display font-bold text-base text-[#171717]">My Advertisements (<span x-text="data?.advertisements?.length ?? 0"></span>)</div>
                    <div x-show="!data?.advertisements?.length" class="p-6 text-center text-xs text-[#777777]">You haven't submitted any advertisements yet.</div>
                    <div x-show="data?.advertisements?.length" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                            <thead class="bg-[#FFFDF8] text-left uppercase text-[#777777]">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Ad</th>
                                    <th class="px-4 py-3 font-bold">Placement</th>
                                    <th class="px-4 py-3 font-bold">Approval / Status</th>
                                    <th class="px-4 py-3 font-bold">Price</th>
                                    <th class="px-4 py-3 font-bold">Performance</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#ECE8DE]">
                                <template x-for="ad in (data?.advertisements || [])" :key="ad.id">
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-bold text-[#171717]" x-text="ad.title || ad.name"></div>
                                            <div class="text-[#777777]" x-text="label(ad.ad_type)"></div>
                                        </td>
                                        <td class="px-4 py-3" x-text="ad.placement?.name || '—'"></td>
                                        <td class="px-4 py-3 space-x-1">
                                            <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="statusClass(ad.approval_status)" x-text="label(ad.approval_status)"></span>
                                            <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="statusClass(ad.publication_status)" x-text="label(ad.publication_status)"></span>
                                        </td>
                                        <td class="px-4 py-3 font-mono font-bold" x-text="formatMoney(ad.price_snapshot)"></td>
                                        <td class="px-4 py-3 text-[#777777]" x-text="`${ad.impressions_count ?? 0} views • ${ad.clicks_count ?? 0} clicks`"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- My Ad Invoices --}}
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-[#ECE8DE] font-display font-bold text-base text-[#171717]">Advertisement Invoices (<span x-text="data?.ad_invoices?.length ?? 0"></span>)</div>
                    <div x-show="!data?.ad_invoices?.length" class="p-6 text-center text-xs text-[#777777]">No advertisement invoices generated yet.</div>
                    <div x-show="data?.ad_invoices?.length" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                            <thead class="bg-[#FFFDF8] text-left uppercase text-[#777777]">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Invoice #</th>
                                    <th class="px-4 py-3 font-bold">Amount</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                    <th class="px-4 py-3 font-bold">Due / Paid</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#ECE8DE]">
                                <template x-for="inv in (data?.ad_invoices || [])" :key="inv.id">
                                    <tr>
                                        <td class="px-4 py-3 font-mono font-bold" x-text="inv.invoice_number || `#${inv.id}`"></td>
                                        <td class="px-4 py-3 font-mono font-bold" x-text="formatMoney(inv.amount, inv.currency || 'MMK')"></td>
                                        <td class="px-4 py-3"><span class="rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="statusClass(inv.status)" x-text="label(inv.status)"></span></td>
                                        <td class="px-4 py-3 text-[#777777]" x-text="inv.paid_at ? `Paid ${formatDate(inv.paid_at)}` : formatDate(inv.due_at || inv.created_at)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            {{-- TAB 3: COLLABORATIONS --}}
            <section x-show="activeTab === 'collaborations'" x-cloak class="space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display font-bold text-lg text-[#171717]">Commercial Collaborations &amp; Proposals</h2>
                        <p class="text-xs text-[#777777]">Propose joint campaigns, respond to platform invitations, and accept commercial agreements.</p>
                    </div>
                    <button type="button" @click="openProposalModal()" class="rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-[#FFD900]">+ Submit Collaboration Proposal</button>
                </div>

                {{-- Invitations & Agreements --}}
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-4">
                    <h3 class="font-display font-bold text-base text-[#171717]">Collaboration Invitations (<span x-text="data?.collaboration_invitations?.length ?? 0"></span>)</h3>
                    <div x-show="!data?.collaboration_invitations?.length" class="text-xs text-[#777777]">No active collaboration invitations right now.</div>
                    <div class="space-y-3">
                        <template x-for="inv in (data?.collaboration_invitations || [])" :key="inv.id">
                            <div class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-bold text-sm text-[#171717]" x-text="inv.collaboration?.title || `Collaboration #${inv.collaboration_id}`"></span>
                                        <span class="rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="statusClass(inv.invitation_status)" x-text="label(inv.invitation_status)"></span>
                                    </div>
                                    <p class="text-xs text-[#777777]" x-text="inv.collaboration?.description || 'Commercial collaboration invitation'"></p>
                                    <div x-show="inv.collaboration?.agreement?.current_version" class="text-[11px] font-semibold text-emerald-700">
                                        Agreement v<span x-text="inv.collaboration?.agreement?.current_version?.version_number"></span> published — ready for acceptance
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-2 shrink-0">
                                    <button type="button" x-show="inv.invitation_status === 'invited' || inv.invitation_status === 'revision_requested'" @click="openRespondCollabModal(inv, 'accepted')" class="rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white">Accept</button>
                                    <button type="button" x-show="inv.invitation_status === 'invited'" @click="openRespondCollabModal(inv, 'revision_requested')" class="rounded-xl border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-800">Request Revision</button>
                                    <button type="button" x-show="inv.invitation_status === 'invited'" @click="openRespondCollabModal(inv, 'rejected')" class="rounded-xl border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700">Reject</button>
                                    <button type="button" x-show="inv.collaboration?.agreement?.current_version" @click="openAcceptAgreementModal(inv)" class="rounded-xl bg-[#171717] px-3 py-1.5 text-xs font-bold text-[#FFD900]">Accept Agreement</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Submitted Proposals --}}
                <div class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-[#ECE8DE] font-display font-bold text-base text-[#171717]">My Submitted Proposals (<span x-text="data?.collaboration_proposals?.length ?? 0"></span>)</div>
                    <div x-show="!data?.collaboration_proposals?.length" class="p-6 text-center text-xs text-[#777777]">No proposals submitted yet.</div>
                    <div x-show="data?.collaboration_proposals?.length" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                            <thead class="bg-[#FFFDF8] text-left uppercase text-[#777777]">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Proposal</th>
                                    <th class="px-4 py-3 font-bold">Type</th>
                                    <th class="px-4 py-3 font-bold">Proposed Budget</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                    <th class="px-4 py-3 font-bold">Admin Notes</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#ECE8DE]">
                                <template x-for="prop in (data?.collaboration_proposals || [])" :key="prop.id">
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-bold text-[#171717]" x-text="prop.title"></div>
                                            <div class="text-[#777777]" x-text="`Proposal #${prop.id}`"></div>
                                        </td>
                                        <td class="px-4 py-3" x-text="label(prop.collaboration_type)"></td>
                                        <td class="px-4 py-3 font-mono" x-text="prop.proposed_budget ? formatMoney(prop.proposed_budget) : '—'"></td>
                                        <td class="px-4 py-3"><span class="rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="statusClass(prop.status)" x-text="label(prop.status)"></span></td>
                                        <td class="px-4 py-3 text-[#777777]" x-text="prop.review_notes || '—'"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            {{-- TAB 4: SPONSORSHIPS --}}
            <section x-show="activeTab === 'sponsorships'" x-cloak class="space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display font-bold text-lg text-[#171717]">Sponsorship Opportunities</h2>
                        <p class="text-xs text-[#777777]">Sponsor platform campaigns, free delivery promotions, or customer rewards.</p>
                    </div>
                    <button type="button" @click="openSponsorshipModal()" class="rounded-xl bg-[#171717] px-4 py-2 text-xs font-bold text-[#FFD900]">+ Request Sponsorship</button>
                </div>

                <div x-show="data?.sponsorship_packages?.length" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <template x-for="pkg in (data?.sponsorship_packages || [])" :key="pkg.id">
                        <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm flex flex-col justify-between gap-3">
                            <div>
                                <div class="font-display font-bold text-base text-[#171717]" x-text="pkg.name"></div>
                                <div class="mt-1 font-display font-bold text-2xl text-[#171717]" x-text="formatMoney(pkg.default_contribution, pkg.currency || 'MMK')"></div>
                                <p class="mt-2 text-xs text-[#555555]" x-text="pkg.description || ''"></p>
                            </div>
                            <button type="button" @click="openSponsorshipModal(pkg)" class="self-start rounded-xl bg-[#FFD900] px-3.5 py-2 text-xs font-extrabold text-[#171717]">Sponsor with Package</button>
                        </div>
                    </template>
                </div>

                <div class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-[#ECE8DE] font-display font-bold text-base text-[#171717]">My Sponsorships (<span x-text="data?.sponsorships?.length ?? 0"></span>)</div>
                    <div x-show="!data?.sponsorships?.length" class="p-6 text-center text-xs text-[#777777]">No sponsorship requests submitted yet.</div>
                    <div x-show="data?.sponsorships?.length" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#ECE8DE] text-xs">
                            <thead class="bg-[#FFFDF8] text-left uppercase text-[#777777]">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Title</th>
                                    <th class="px-4 py-3 font-bold">Purpose</th>
                                    <th class="px-4 py-3 font-bold">Contribution</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#ECE8DE]">
                                <template x-for="sp in (data?.sponsorships || [])" :key="sp.id">
                                    <tr>
                                        <td class="px-4 py-3 font-bold text-[#171717]" x-text="sp.title"></td>
                                        <td class="px-4 py-3" x-text="label(sp.funding_purpose || sp.sponsorship_type)"></td>
                                        <td class="px-4 py-3 font-mono font-bold" x-text="formatMoney(sp.agreed_contribution)"></td>
                                        <td class="px-4 py-3"><span class="rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="statusClass(sp.status)" x-text="label(sp.status)"></span></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            {{-- TAB 5: CAMPAIGN INVITATIONS --}}
            <section x-show="activeTab === 'campaigns'" x-cloak class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display font-bold text-lg text-[#171717]">Promotional Campaign Invitations</h2>
                        <p class="text-xs text-[#777777]">Accept or decline invitations to join platform-wide promotional campaigns.</p>
                    </div>
                    @if (Route::has('campaigns.index'))
                        <a href="{{ route('campaigns.index') }}" target="_blank" rel="noopener" class="rounded-xl border border-[#DCD6C8] bg-white px-3.5 py-2 text-xs font-bold text-[#171717] hover:bg-[#FFFBE6]">View Public Campaigns ↗</a>
                    @endif
                </div>

                <div class="rounded-[24px] bg-white border border-[#ECE8DE] p-5 shadow-sm space-y-3">
                    <div x-show="!data?.campaign_invitations?.length" class="text-center py-6 text-xs text-[#777777]">No promotional campaign invitations right now.</div>
                    <template x-for="inv in (data?.campaign_invitations || [])" :key="inv.id">
                        <div class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-sm text-[#171717]" x-text="inv.campaign?.name || `Campaign #${inv.promotional_campaign_id}`"></span>
                                    <span class="rounded-full border px-2 py-0.5 text-[11px] font-bold" :class="statusClass(inv.status)" x-text="label(inv.status)"></span>
                                </div>
                                <div class="text-xs text-[#777777] mt-1" x-text="inv.campaign?.description || 'Promotional campaign participation'"></div>
                            </div>
                            <div class="flex gap-2 shrink-0" x-show="inv.status === 'invited'">
                                <button type="button" @click="respondCampaign(inv, 'accepted')" :disabled="busyKey === `campaign-${inv.id}`" class="rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white">Accept Invite</button>
                                <button type="button" @click="respondCampaign(inv, 'rejected')" :disabled="busyKey === `campaign-${inv.id}`" class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2 text-xs font-bold text-red-700">Decline</button>
                            </div>
                        </div>
                    </template>
                </div>
            </section>
        </div>

        {{-- MODALS --}}
        {{-- Create Ad Modal --}}
        <div x-show="showAdModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/50" @click="showAdModal = false"></div>
            <div class="relative w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-[28px] bg-white p-6 space-y-4 text-xs">
                <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg">Create Advertisement Request</h3><button type="button" @click="showAdModal = false">✕</button></div>
                <form @submit.prevent="submitAdvertisement()" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div><label class="block font-bold mb-1">Campaign Name *</label><input type="text" required x-model="adForm.name" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Ad Headline / Title *</label><input type="text" required x-model="adForm.title" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div>
                        <label class="block font-bold mb-1">Package *</label>
                        <select required x-model="adForm.advertising_package_id" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2">
                            <option value="">Select package</option>
                            <template x-for="pkg in (data?.advertising_packages || [])" :key="pkg.id"><option :value="pkg.id" x-text="`${pkg.name} — ${formatMoney(pkg.price)}`"></option></template>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Placement *</label>
                        <select required x-model="adForm.advertising_placement_id" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2">
                            <option value="">Select placement</option>
                            <template x-for="pl in (data?.advertising_placements || [])" :key="pl.id"><option :value="pl.id" x-text="pl.name"></option></template>
                        </select>
                    </div>
                    <div><label class="block font-bold mb-1">Ad Type *</label><input type="text" required x-model="adForm.ad_type" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Destination URL</label><input type="url" x-model="adForm.destination_url" placeholder="https://..." class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Starts At</label><input type="datetime-local" x-model="adForm.starts_at" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Ends At</label><input type="datetime-local" x-model="adForm.ends_at" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div class="sm:col-span-2"><label class="block font-bold mb-1">Description</label><textarea rows="2" x-model="adForm.description" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2"></textarea></div>
                    <div class="sm:col-span-2 flex justify-end gap-2 pt-2">
                        <button type="button" @click="showAdModal = false" class="rounded-xl border border-[#DCD6C8] px-4 py-2 font-bold">Cancel</button>
                        <button type="submit" :disabled="busyKey === 'create-ad'" class="rounded-xl bg-[#171717] px-5 py-2 font-bold text-[#FFD900]">Submit Request</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Submit Collaboration Proposal Modal --}}
        <div x-show="showProposalModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/50" @click="showProposalModal = false"></div>
            <div class="relative w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-[28px] bg-white p-6 space-y-4 text-xs">
                <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg">Submit Collaboration Proposal</h3><button type="button" @click="showProposalModal = false">✕</button></div>
                <form @submit.prevent="submitProposal()" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2"><label class="block font-bold mb-1">Proposal Title *</label><input type="text" required x-model="proposalForm.title" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Collaboration Type *</label><input type="text" required x-model="proposalForm.collaboration_type" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Proposed Budget</label><input type="number" min="0" x-model="proposalForm.proposed_budget" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Proposed Discount (%)</label><input type="number" min="0" max="100" step="0.01" x-model="proposalForm.proposed_discount_pct" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Proposed Contribution</label><input type="number" min="0" x-model="proposalForm.proposed_contribution" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Proposed Start</label><input type="date" x-model="proposalForm.proposed_starts_at" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Proposed End</label><input type="date" x-model="proposalForm.proposed_ends_at" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div class="sm:col-span-2"><label class="block font-bold mb-1">Description *</label><textarea rows="3" required x-model="proposalForm.description" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2"></textarea></div>
                    <div class="sm:col-span-2"><label class="block font-bold mb-1">Business Objective</label><textarea rows="2" x-model="proposalForm.business_objective" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2"></textarea></div>
                    <div class="sm:col-span-2 flex justify-end gap-2 pt-2">
                        <button type="button" @click="showProposalModal = false" class="rounded-xl border border-[#DCD6C8] px-4 py-2 font-bold">Cancel</button>
                        <button type="submit" :disabled="busyKey === 'create-proposal'" class="rounded-xl bg-[#171717] px-5 py-2 font-bold text-[#FFD900]">Submit Proposal</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Respond to Collaboration Modal --}}
        <div x-show="showRespondCollabModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/50" @click="showRespondCollabModal = false"></div>
            <div class="relative w-full max-w-md rounded-[28px] bg-white p-6 space-y-4 text-xs">
                <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg" x-text="`Respond: ${label(respondCollabForm.invitation_status)}`"></h3><button type="button" @click="showRespondCollabModal = false">✕</button></div>
                <form @submit.prevent="submitRespondCollab()" class="space-y-3">
                    <div><label class="block font-bold mb-1">Feedback / Notes (optional)</label><textarea rows="3" x-model="respondCollabForm.feedback" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2"></textarea></div>
                    <div class="flex justify-end gap-2"><button type="button" @click="showRespondCollabModal = false" class="rounded-xl border border-[#DCD6C8] px-4 py-2 font-bold">Cancel</button><button type="submit" class="rounded-xl bg-[#171717] px-5 py-2 font-bold text-[#FFD900]">Submit Response</button></div>
                </form>
            </div>
        </div>

        {{-- Accept Agreement Modal --}}
        <div x-show="showAgreementModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/50" @click="showAgreementModal = false"></div>
            <div class="relative w-full max-w-lg rounded-[28px] bg-white p-6 space-y-4 text-xs">
                <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg">Accept Collaboration Agreement</h3><button type="button" @click="showAgreementModal = false">✕</button></div>
                <div class="rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] p-3.5 max-h-56 overflow-y-auto whitespace-pre-line text-[#171717]" x-text="agreementVersionTarget?.version?.terms_text || 'Agreement terms'"></div>
                <form @submit.prevent="submitAcceptAgreement()" class="space-y-3">
                    <div><label class="block font-bold mb-1">Acceptance Notes (optional)</label><input type="text" x-model="agreementNotes" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div class="flex justify-end gap-2"><button type="button" @click="showAgreementModal = false" class="rounded-xl border border-[#DCD6C8] px-4 py-2 font-bold">Cancel</button><button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2 font-bold text-white">Accept Terms</button></div>
                </form>
            </div>
        </div>

        {{-- Request Sponsorship Modal --}}
        <div x-show="showSponsorshipModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#171717]/50" @click="showSponsorshipModal = false"></div>
            <div class="relative w-full max-w-lg rounded-[28px] bg-white p-6 space-y-4 text-xs">
                <div class="flex items-center justify-between"><h3 class="font-display font-bold text-lg">Request Sponsorship</h3><button type="button" @click="showSponsorshipModal = false">✕</button></div>
                <form @submit.prevent="submitSponsorship()" class="grid grid-cols-2 gap-3">
                    <div class="col-span-2"><label class="block font-bold mb-1">Title *</label><input type="text" required x-model="sponsorshipForm.title" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div>
                        <label class="block font-bold mb-1">Package</label>
                        <select x-model="sponsorshipForm.sponsorship_package_id" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2">
                            <option value="">Custom</option>
                            <template x-for="pkg in (data?.sponsorship_packages || [])" :key="pkg.id"><option :value="pkg.id" x-text="pkg.name"></option></template>
                        </select>
                    </div>
                    <div><label class="block font-bold mb-1">Sponsorship Type *</label><input type="text" required x-model="sponsorshipForm.sponsorship_type" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Agreed Contribution *</label><input type="number" min="0" step="0.01" required x-model="sponsorshipForm.agreed_contribution" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div>
                        <label class="block font-bold mb-1">Funding Purpose</label>
                        <select x-model="sponsorshipForm.funding_purpose" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2">
                            <option value="customer_discounts">Customer Discounts</option>
                            <option value="free_delivery">Free Delivery</option>
                            <option value="campaign_advertising">Campaign Advertising</option>
                            <option value="operating_costs">Operating Costs</option>
                            <option value="promotional_rewards">Promotional Rewards</option>
                        </select>
                    </div>
                    <div><label class="block font-bold mb-1">Starts At</label><input type="date" x-model="sponsorshipForm.starts_at" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div><label class="block font-bold mb-1">Ends At</label><input type="date" x-model="sponsorshipForm.ends_at" class="w-full rounded-xl border border-[#DCD6C8] px-3 py-2" /></div>
                    <div class="col-span-2 flex justify-end gap-2 pt-2"><button type="button" @click="showSponsorshipModal = false" class="rounded-xl border border-[#DCD6C8] px-4 py-2 font-bold">Cancel</button><button type="submit" :disabled="busyKey === 'create-sponsorship'" class="rounded-xl bg-[#171717] px-5 py-2 font-bold text-[#FFD900]">Submit Request</button></div>
                </form>
            </div>
        </div>

        <section x-show="activeTab === 'proposals'" x-cloak>
            <x-restaurant-proposals-panel />
        </section>
    </div>
</x-restaurant-layout>
