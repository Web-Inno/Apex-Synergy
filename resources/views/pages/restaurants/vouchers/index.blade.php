@php
    $brandName = $profile->name ?? 'Your restaurant';
    $brandInitial = strtoupper(substr($brandName, 0, 1));
@endphp

<x-restaurant-layout title="Branded Vouchers — HuHu Partner" active-nav="vouchers">
    <div
        x-data="huhuRestaurantVouchers(@js([
            'listUrl' => route('restaurant.vouchers.index'),
            'storeUrl' => route('restaurant.vouchers.store'),
            'updateUrlTemplate' => route('restaurant.vouchers.update', ['voucher' => '__ID__']),
            'destroyUrlTemplate' => route('restaurant.vouchers.destroy', ['voucher' => '__ID__']),
            'printUrlTemplate' => route('restaurant.pages.vouchers.print', ['voucher' => '__ID__']),
            'profileName' => $brandName,
        ]))"
        class="space-y-6"
    >
        <x-restaurant-toast model="toast" />

        <header class="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.22),0_18px_36px_rgba(23,23,23,0.18)]">
            <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-56 h-56 rounded-full bg-[#FF665F]/15 blur-2xl"></div>
            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#FFD900]">
                        <span>Restaurant Marketing</span>
                    </div>
                    <h1 class="mt-2.5 font-display font-bold text-2xl sm:text-4xl tracking-tight">Branded Vouchers</h1>
                    <p class="mt-1.5 max-w-2xl text-sm text-white/75">
                        Create restaurant-funded vouchers and print coupons carrying your restaurant name and logo. Customers redeem the code at checkout.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 rounded-2xl bg-white/5 border border-white/10 p-2.5 backdrop-blur-sm shrink-0">
                    <label for="print-copies" class="text-xs font-bold text-white/75 pl-1">Copies per print</label>
                    <select id="print-copies" x-model.number="printCopies" class="rounded-xl border border-white/15 bg-white/10 px-3 py-2 text-xs font-bold text-white focus:border-[#FFD900] focus:outline-none focus:ring-2 focus:ring-[#FFD900]">
                        <option value="1" class="text-[#171717]">1 copy</option>
                        <option value="2" class="text-[#171717]">2 copies</option>
                        <option value="4" class="text-[#171717]">4 copies</option>
                        <option value="6" class="text-[#171717]">6 copies</option>
                        <option value="8" class="text-[#171717]">8 copies</option>
                        <option value="12" class="text-[#171717]">12 copies</option>
                    </select>
                    <button
                        type="button"
                        @click="load()"
                        :disabled="loading"
                        class="rounded-xl bg-gradient-to-b from-[#FFE347] to-[#FFD900] hover:from-[#FFE96B] hover:to-[#FFE033] px-4 py-2 text-xs font-extrabold text-[#171717] shadow-[0_3px_0_#C89F00] active:translate-y-0.5 transition-all disabled:opacity-50"
                    >
                        <span x-text="loading ? 'Refreshing…' : 'Refresh'"></span>
                    </button>
                </div>
            </div>
        </header>

        <div x-show="notice" x-cloak role="status" aria-live="polite" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm font-semibold text-emerald-900 flex items-start justify-between gap-3">
            <span x-text="notice"></span>
            <button type="button" @click="notice = ''" class="text-xs font-bold underline shrink-0">Dismiss</button>
        </div>

        <div x-show="error" x-cloak role="alert" class="rounded-2xl border border-[#FF665F]/40 bg-[#FFF2F1] px-4 py-3.5 text-sm font-semibold text-[#D9382F] flex items-start justify-between gap-3">
            <span x-text="error"></span>
            <button type="button" @click="error = ''" class="text-xs font-bold underline shrink-0">Dismiss</button>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-[minmax(0,420px)_minmax(0,1fr)] gap-6 items-start">
            {{-- Create voucher --}}
            <section class="rounded-[28px] bg-gradient-to-b from-white to-[#FFFDF8] border border-[#ECE8DE] shadow-[0_6px_0_rgba(232,224,204,0.85),0_16px_32px_rgba(23,23,23,0.06)] overflow-hidden" aria-labelledby="create-voucher-heading">
                <div class="bg-gradient-to-br from-[#171717] via-[#22201C] to-[#171717] p-5 sm:p-6 text-white">
                    <div class="flex items-center gap-4">
                        <div class="w-16 h-16 rounded-2xl bg-[#FFD900] text-[#171717] border-2 border-white/20 overflow-hidden flex items-center justify-center font-display font-bold text-2xl shrink-0">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="{{ $brandName }} logo" class="w-full h-full object-cover" />
                            @else
                                {{ $brandInitial }}
                            @endif
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-extrabold uppercase tracking-widest text-[#FFD900]">Printed branding</p>
                            <h2 class="font-display font-bold text-lg text-white truncate">{{ $brandName }}</h2>
                            <p class="text-xs text-white/65">Name and logo appear on every printed coupon.</p>
                        </div>
                    </div>
                    @if (! $logoUrl)
                        <p class="mt-4 rounded-xl border border-white/15 bg-white/5 px-3 py-2 text-[11px] leading-relaxed text-white/70">
                            No logo is set on your store profile yet. Printed vouchers will show your restaurant initial until a logo is added.
                        </p>
                    @endif
                </div>

                <form @submit.prevent="createVoucher()" class="p-5 sm:p-6 space-y-4" aria-labelledby="create-voucher-heading" novalidate>
                    <div>
                        <h2 id="create-voucher-heading" class="font-display font-bold text-xl text-[#171717]">Generate a voucher</h2>
                        <p class="mt-1 text-xs text-[#777777]">New vouchers are restaurant-funded, so this restaurant covers 100% of the discount.</p>
                    </div>

                    <div>
                        <label for="voucher-name" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Voucher name</label>
                        <input id="voucher-name" type="text" x-model="form.name" required maxlength="150" placeholder="Weekend Mohinga Deal" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:outline-none focus:ring-2 focus:ring-[#FFD900]" />
                        <p x-show="fieldErrors.name" x-cloak class="mt-1 text-xs font-semibold text-[#D9382F]" x-text="fieldErrors.name"></p>
                    </div>

                    <div>
                        <label for="voucher-code" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Voucher code <span class="font-medium normal-case tracking-normal text-[#999999]">(optional)</span></label>
                        <div class="flex gap-2">
                            <input id="voucher-code" type="text" x-model="form.code" maxlength="50" placeholder="Auto-generated if blank" class="min-w-0 flex-1 rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm font-mono uppercase focus:border-[#171717] focus:outline-none focus:ring-2 focus:ring-[#FFD900]" />
                            <button type="button" @click="generateCode()" class="shrink-0 rounded-xl border border-[#DCD6C8] bg-white px-3 py-2.5 text-xs font-bold text-[#171717] hover:bg-[#FFFBE6] focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2">Generate</button>
                        </div>
                        <p x-show="fieldErrors.code" x-cloak class="mt-1 text-xs font-semibold text-[#D9382F]" x-text="fieldErrors.code"></p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="voucher-discount-type" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Discount type</label>
                            <select id="voucher-discount-type" x-model="form.discount_type" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:outline-none focus:ring-2 focus:ring-[#FFD900]">
                                <option value="percentage">Percentage (%)</option>
                                <option value="fixed">Fixed amount (MMK)</option>
                            </select>
                            <p x-show="fieldErrors.discount_type" x-cloak class="mt-1 text-xs font-semibold text-[#D9382F]" x-text="fieldErrors.discount_type"></p>
                        </div>
                        <div>
                            <label for="voucher-discount-value" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">
                                Discount value <span x-text="form.discount_type === 'percentage' ? '(%)' : '(MMK)'"></span>
                            </label>
                            <input id="voucher-discount-value" type="number" min="0.01" step="0.01" :max="form.discount_type === 'percentage' ? 100 : null" x-model.number="form.discount_value" required placeholder="10" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:outline-none focus:ring-2 focus:ring-[#FFD900]" />
                            <p x-show="fieldErrors.discount_value" x-cloak class="mt-1 text-xs font-semibold text-[#D9382F]" x-text="fieldErrors.discount_value"></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="voucher-min-order" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Minimum order (MMK)</label>
                            <input id="voucher-min-order" type="number" min="0" step="0.01" x-model.number="form.minimum_order_amount" placeholder="0" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:outline-none focus:ring-2 focus:ring-[#FFD900]" />
                            <p x-show="fieldErrors.minimum_order_amount" x-cloak class="mt-1 text-xs font-semibold text-[#D9382F]" x-text="fieldErrors.minimum_order_amount"></p>
                        </div>
                        <div>
                            <label for="voucher-max-discount" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Max discount (MMK)</label>
                            <input id="voucher-max-discount" type="number" min="0" step="0.01" x-model.number="form.maximum_discount" placeholder="No cap" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:outline-none focus:ring-2 focus:ring-[#FFD900]" />
                            <p x-show="fieldErrors.maximum_discount" x-cloak class="mt-1 text-xs font-semibold text-[#D9382F]" x-text="fieldErrors.maximum_discount"></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="voucher-usage-limit" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Total usage limit</label>
                            <input id="voucher-usage-limit" type="number" min="1" step="1" x-model.number="form.usage_limit" placeholder="Unlimited" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:outline-none focus:ring-2 focus:ring-[#FFD900]" />
                            <p x-show="fieldErrors.usage_limit" x-cloak class="mt-1 text-xs font-semibold text-[#D9382F]" x-text="fieldErrors.usage_limit"></p>
                        </div>
                        <div>
                            <label for="voucher-per-user-limit" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Per customer limit</label>
                            <input id="voucher-per-user-limit" type="number" min="1" step="1" x-model.number="form.per_user_limit" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:outline-none focus:ring-2 focus:ring-[#FFD900]" />
                            <p x-show="fieldErrors.per_user_limit" x-cloak class="mt-1 text-xs font-semibold text-[#D9382F]" x-text="fieldErrors.per_user_limit"></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="voucher-starts-at" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Starts at</label>
                            <input id="voucher-starts-at" type="datetime-local" x-model="form.starts_at" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:outline-none focus:ring-2 focus:ring-[#FFD900]" />
                            <p class="mt-1 text-[11px] text-[#777777]">Leave blank to start immediately.</p>
                            <p x-show="fieldErrors.starts_at" x-cloak class="mt-1 text-xs font-semibold text-[#D9382F]" x-text="fieldErrors.starts_at"></p>
                        </div>
                        <div>
                            <label for="voucher-expires-at" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Expires at</label>
                            <input id="voucher-expires-at" type="datetime-local" x-model="form.expires_at" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:outline-none focus:ring-2 focus:ring-[#FFD900]" />
                            <p class="mt-1 text-[11px] text-[#777777]">Leave blank for no expiry.</p>
                            <p x-show="fieldErrors.expires_at" x-cloak class="mt-1 text-xs font-semibold text-[#D9382F]" x-text="fieldErrors.expires_at"></p>
                        </div>
                    </div>

                    <label class="flex items-center gap-2.5 rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] px-3.5 py-3 text-sm font-semibold text-[#171717]">
                        <input type="checkbox" x-model="form.is_active" class="h-4 w-4 rounded border-[#DCD6C8] text-[#171717] focus:ring-[#FFD900]" />
                        Activate immediately
                    </label>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <button
                            type="submit"
                            :disabled="saving"
                            class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] px-5 py-3 text-sm font-bold text-[#FFD900] hover:bg-[#2a2a2a] focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2 disabled:opacity-50 transition-colors"
                        >
                            <span x-text="saving ? 'Creating voucher…' : 'Create voucher'"></span>
                        </button>
                        <button
                            type="button"
                            @click="resetForm()"
                            :disabled="saving"
                            class="rounded-2xl border border-[#DCD6C8] bg-white px-4 py-3 text-sm font-bold text-[#171717] hover:bg-[#FFFDF8] focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2 disabled:opacity-50"
                        >
                            Reset
                        </button>
                    </div>
                </form>
            </section>

            {{-- Voucher list --}}
            <section class="space-y-4" aria-labelledby="voucher-list-heading">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 id="voucher-list-heading" class="font-display font-bold text-xl text-[#171717]">Your vouchers</h2>
                        <p class="text-xs text-[#777777]">Print branded coupons, edit limits, or deactivate codes.</p>
                    </div>
                    <span class="text-xs font-semibold text-[#777777]"><span x-text="vouchers.length"></span> total</span>
                </div>

                <div x-show="loading" x-cloak class="space-y-3" aria-busy="true" aria-label="Loading vouchers">
                    <div class="h-36 rounded-[24px] bg-white border border-[#ECE8DE] animate-pulse"></div>
                    <div class="h-36 rounded-[24px] bg-white border border-[#ECE8DE] animate-pulse"></div>
                </div>

                <div x-show="!loading && vouchers.length === 0" x-cloak class="rounded-[24px] border border-dashed border-[#DCD6C8] bg-white p-8 text-center">
                    <div class="mx-auto w-12 h-12 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 7.5A2.25 2.25 0 016.75 5.25h10.5a2.25 2.25 0 012.25 2.25v1.125a2.25 2.25 0 000 4.5V16.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 16.5v-1.125a2.25 2.25 0 000-4.5V7.5z"/>
                        </svg>
                    </div>
                    <h3 class="mt-3 font-display font-bold text-lg text-[#171717]">No vouchers yet</h3>
                    <p class="mt-1 text-sm text-[#777777]">Create your first voucher on the left, then print a branded coupon with your restaurant name and logo.</p>
                </div>

                <div x-show="!loading && vouchers.length > 0" x-cloak class="space-y-4">
                    <template x-for="voucher in vouchers" :key="voucher.id">
                        <article class="rounded-[24px] bg-white border border-[#ECE8DE] shadow-sm p-5 space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold" :class="statusClass(voucher)" x-text="statusLabel(voucher)"></span>
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#777777]" x-text="voucher.can_manage ? 'Restaurant-funded' : 'HuHu campaign'"></span>
                                    </div>
                                    <h3 class="mt-2 font-display font-bold text-lg text-[#171717] break-words" x-text="voucher.name"></h3>
                                    <p class="mt-1 text-sm font-extrabold text-[#171717]" x-text="discountLabel(voucher)"></p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button
                                        type="button"
                                        @click="copyCode(voucher.code)"
                                        class="rounded-xl border border-[#DCD6C8] bg-white px-3 py-2 text-xs font-extrabold font-mono text-[#171717] hover:bg-[#FFFBE6] focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2"
                                        :aria-label="`Copy voucher code ${voucher.code}`"
                                        x-text="voucher.code"
                                    ></button>
                                </div>
                            </div>

                            <dl class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                                <div class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] p-3">
                                    <dt class="font-bold uppercase tracking-wider text-[#777777]">Minimum order</dt>
                                    <dd class="mt-1 font-bold text-[#171717]" x-text="Number(voucher.minimum_order_amount || 0) > 0 ? Number(voucher.minimum_order_amount).toLocaleString() + ' MMK' : 'None'"></dd>
                                </div>
                                <div class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] p-3">
                                    <dt class="font-bold uppercase tracking-wider text-[#777777]">Usage</dt>
                                    <dd class="mt-1 font-bold text-[#171717]" x-text="usageLabel(voucher)"></dd>
                                </div>
                                <div class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] p-3">
                                    <dt class="font-bold uppercase tracking-wider text-[#777777]">Expires</dt>
                                    <dd class="mt-1 font-bold text-[#171717]" x-text="formatDate(voucher.expires_at)"></dd>
                                </div>
                                <div class="rounded-xl bg-[#FFFDF8] border border-[#ECE8DE] p-3">
                                    <dt class="font-bold uppercase tracking-wider text-[#777777]">Per customer</dt>
                                    <dd class="mt-1 font-bold text-[#171717]" x-text="(voucher.per_user_limit || 1) + ' time' + ((voucher.per_user_limit || 1) === 1 ? '' : 's')"></dd>
                                </div>
                            </dl>

                            <div class="flex flex-wrap items-center gap-2">
                                <a
                                    :href="printUrl(voucher)"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-2 rounded-xl bg-[#FFD900] px-3.5 py-2 text-xs font-extrabold text-[#171717] hover:bg-[#FFC400] focus:outline-none focus:ring-2 focus:ring-[#171717] focus:ring-offset-2"
                                >
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z"/>
                                    </svg>
                                    <span>Print voucher</span>
                                </a>

                                <template x-if="voucher.can_manage">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="button" @click="openEdit(voucher)" class="rounded-xl border border-[#DCD6C8] bg-white px-3.5 py-2 text-xs font-bold text-[#171717] hover:bg-[#FFFDF8] focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2">Edit</button>
                                        <button type="button" @click="toggleActive(voucher)" :disabled="busyId === `toggle-${voucher.id}`" class="rounded-xl border border-[#DCD6C8] bg-white px-3.5 py-2 text-xs font-bold text-[#171717] hover:bg-[#FFFDF8] focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2 disabled:opacity-50" x-text="voucher.is_active ? 'Pause' : 'Activate'"></button>
                                        <button type="button" x-show="voucher.is_active" @click="deactivate(voucher)" :disabled="busyId === `delete-${voucher.id}`" class="rounded-xl border border-[#FF665F]/40 bg-[#FFF2F1] px-3.5 py-2 text-xs font-bold text-[#D9382F] hover:bg-[#FFE6E4] focus:outline-none focus:ring-2 focus:ring-[#FF665F] focus:ring-offset-2 disabled:opacity-50">Deactivate</button>
                                    </div>
                                </template>
                            </div>

                            <p x-show="!voucher.can_manage" class="text-[11px] text-[#777777]">
                                This voucher is part of a platform campaign or sponsorship. You can print and share it, but only HuHu admins can change its rules.
                            </p>
                        </article>
                    </template>
                </div>
            </section>
        </div>

        {{-- Edit voucher dialog --}}
        <div
            x-show="editing"
            x-cloak
            x-transition.opacity
            @keydown.escape.window="closeEdit()"
            @click.self="closeEdit()"
            class="fixed inset-0 z-50 bg-[#171717]/60 backdrop-blur-sm p-4 flex items-center justify-center"
            role="dialog"
            aria-modal="true"
            aria-labelledby="edit-voucher-heading"
        >
            <div class="w-full max-w-lg rounded-[28px] bg-white border border-[#ECE8DE] shadow-huhu-card overflow-hidden">
                <div class="px-5 sm:px-6 py-4 border-b border-[#ECE8DE] flex items-center justify-between gap-3">
                    <div>
                        <h2 id="edit-voucher-heading" class="font-display font-bold text-xl text-[#171717]">Edit voucher</h2>
                        <p class="text-xs font-mono font-bold text-[#777777]" x-text="editing?.code"></p>
                    </div>
                    <button type="button" @click="closeEdit()" aria-label="Close edit voucher dialog" class="rounded-xl p-2 text-[#777777] hover:bg-[#FFFDF8] hover:text-[#171717] focus:outline-none focus:ring-2 focus:ring-[#FFD900]">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="updateVoucher()" class="p-5 sm:p-6 space-y-4" novalidate>
                    <div x-show="editError" x-cloak role="alert" class="rounded-xl border border-[#FF665F]/40 bg-[#FFF2F1] px-3.5 py-3 text-xs font-semibold text-[#D9382F]" x-text="editError"></div>

                    <div>
                        <label for="edit-voucher-name" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Voucher name</label>
                        <input id="edit-voucher-name" type="text" x-model="editForm.name" required maxlength="150" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:outline-none focus:ring-2 focus:ring-[#FFD900]" />
                        <p x-show="editErrors.name" x-cloak class="mt-1 text-xs font-semibold text-[#D9382F]" x-text="editErrors.name"></p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="edit-voucher-usage-limit" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Total usage limit</label>
                            <input id="edit-voucher-usage-limit" type="number" min="1" step="1" x-model.number="editForm.usage_limit" placeholder="Unlimited" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:outline-none focus:ring-2 focus:ring-[#FFD900]" />
                            <p x-show="editErrors.usage_limit" x-cloak class="mt-1 text-xs font-semibold text-[#D9382F]" x-text="editErrors.usage_limit"></p>
                        </div>
                        <div>
                            <label for="edit-voucher-per-user" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Per customer limit</label>
                            <input id="edit-voucher-per-user" type="number" min="1" step="1" x-model.number="editForm.per_user_limit" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:outline-none focus:ring-2 focus:ring-[#FFD900]" />
                            <p x-show="editErrors.per_user_limit" x-cloak class="mt-1 text-xs font-semibold text-[#D9382F]" x-text="editErrors.per_user_limit"></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="edit-voucher-starts" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Starts at</label>
                            <input id="edit-voucher-starts" type="datetime-local" x-model="editForm.starts_at" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:outline-none focus:ring-2 focus:ring-[#FFD900]" />
                            <p x-show="editErrors.starts_at" x-cloak class="mt-1 text-xs font-semibold text-[#D9382F]" x-text="editErrors.starts_at"></p>
                        </div>
                        <div>
                            <label for="edit-voucher-expires" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1.5">Expires at</label>
                            <input id="edit-voucher-expires" type="datetime-local" x-model="editForm.expires_at" class="w-full rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:outline-none focus:ring-2 focus:ring-[#FFD900]" />
                            <p x-show="editErrors.expires_at" x-cloak class="mt-1 text-xs font-semibold text-[#D9382F]" x-text="editErrors.expires_at"></p>
                        </div>
                    </div>

                    <label class="flex items-center gap-2.5 rounded-xl border border-[#ECE8DE] bg-[#FFFDF8] px-3.5 py-3 text-sm font-semibold text-[#171717]">
                        <input type="checkbox" x-model="editForm.is_active" class="h-4 w-4 rounded border-[#DCD6C8] text-[#171717] focus:ring-[#FFD900]" />
                        Voucher is active
                    </label>

                    <div class="flex flex-wrap justify-end gap-2 pt-1">
                        <button type="button" @click="closeEdit()" :disabled="updating" class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2.5 text-sm font-bold text-[#171717] hover:bg-[#FFFDF8] focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2 disabled:opacity-50">Cancel</button>
                        <button type="submit" :disabled="updating" class="rounded-xl bg-[#171717] px-5 py-2.5 text-sm font-bold text-[#FFD900] hover:bg-[#2a2a2a] focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2 disabled:opacity-50" x-text="updating ? 'Saving…' : 'Save changes'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-restaurant-layout>
