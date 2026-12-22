@php
    $user = auth()->user();
    $isCustomer = $user !== null && $user->hasRole('customer');
@endphp

<div
    x-data="huhuAiAssistant(@js([
        'urls' => [
            'history' => Route::has('ai.history') ? route('ai.history') : url('/ai/history'),
            'chat' => Route::has('ai.chat') ? route('ai.chat') : url('/ai/chat'),
            'clear' => Route::has('ai.history.clear') ? route('ai.history.clear') : url('/ai/history'),
            'prepareCart' => Route::has('ai.actions.cart.prepare') ? route('ai.actions.cart.prepare') : url('/ai/actions/cart/prepare'),
            'confirmAction' => Route::has('ai.actions.confirm') ? route('ai.actions.confirm') : url('/ai/actions/confirm'),
        ],
        'isCustomer' => $isCustomer,
        'loginUrl' => Route::has('login') ? route('login') : url('/login'),
        'maxLength' => (int) config('ai.max_message_length', 1000),
    ]))"
    @keydown.escape.window="if (open) { close(); $nextTick(() => $refs.launcherBtn?.focus()); }"
    class="fixed bottom-24 md:bottom-6 right-4 md:right-6 z-40"
>
    {{-- Floating Launcher Button --}}
    <button
        x-ref="launcherBtn"
        type="button"
        @click="toggle()"
        :aria-expanded="open.toString()"
        aria-label="Open HuHu AI Food Assistant"
        class="group inline-flex items-center gap-2.5 rounded-full bg-[#171717] hover:bg-[#262626] text-white pl-3.5 pr-4 py-2.5 shadow-[0_12px_28px_-6px_rgba(23,23,23,0.45)] border-2 border-[#FFD900] focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2 transition-transform motion-reduce:transition-none hover:scale-[1.03]"
    >
        <span class="relative flex h-8 w-8 items-center justify-center rounded-full bg-[#FFD900] text-[#171717] font-display font-bold text-sm">
            <svg x-show="!open" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
            </svg>
            <svg x-show="open" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </span>
        <span class="text-xs sm:text-sm font-extrabold tracking-tight">HuHu AI</span>
    </button>

    {{-- Chat Drawer Panel --}}
    <section
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none"
        x-transition:enter-start="opacity-0 translate-y-3 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150 motion-reduce:transition-none"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 scale-95"
        role="dialog"
        aria-modal="false"
        aria-label="HuHu AI Food Assistant"
        class="fixed bottom-40 md:bottom-20 right-4 md:right-6 w-[calc(100vw-2rem)] sm:w-[410px] h-[72vh] max-h-[620px] flex flex-col rounded-[28px] bg-[#FFFDF8] border-2 border-[#171717]/10 shadow-[0_24px_60px_-14px_rgba(23,23,23,0.35)] overflow-hidden"
    >
        {{-- Drawer Header --}}
        <header class="shrink-0 bg-[#171717] text-white px-5 py-3.5 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center font-display font-bold text-base shrink-0">H</span>
                <div class="min-w-0 leading-tight">
                    <div class="font-display font-bold text-sm sm:text-base text-white truncate">HuHu Food Assistant</div>
                    <div class="text-[11px] text-[#FFD900]/90 font-semibold flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full" :class="enabled ? 'bg-emerald-400' : 'bg-amber-400'"></span>
                        <span x-text="enabled ? 'Verified HuHu Menu & Order Helper' : 'Temporarily Offline'"></span>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                <button
                    type="button"
                    x-show="messages.length > 0"
                    @click="clearConversation()"
                    title="Clear conversation"
                    class="rounded-lg px-2 py-1 text-[11px] font-bold text-white/75 hover:text-white hover:bg-white/10"
                >
                    Clear
                </button>
                <button
                    type="button"
                    @click="close()"
                    aria-label="Close HuHu AI Assistant"
                    class="rounded-lg p-1.5 text-white/75 hover:text-white hover:bg-white/10"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </header>

        {{-- Messages Area --}}
        <div x-ref="messagesContainer" class="flex-1 overflow-y-auto px-4 py-4 space-y-3.5 text-xs">
            {{-- Loading History --}}
            <div x-show="loadingHistory" class="py-8 text-center text-[#777777] font-semibold">
                Loading your HuHu conversation…
            </div>

            {{-- Welcome Screen --}}
            <div x-show="!loadingHistory && messages.length === 0" class="space-y-4">
                <div class="rounded-2xl bg-gradient-to-br from-[#FFFBE6] to-white border border-[#FFD900]/60 p-4 space-y-1.5">
                    <div class="font-display font-bold text-base text-[#171717]">Hi! Welcome to HuHu 🍜</div>
                    <p class="text-xs text-[#555555] leading-relaxed">
                        I'm your HuHu Food Assistant. Ask me in English or Myanmar to discover restaurants, check live prices, add dishes to your cart, track orders, or contact support.
                    </p>
                    <p x-show="!isCustomer" class="pt-1 text-[11px] font-semibold text-[#777777]">
                        Browsing as guest? <a :href="loginUrl" class="font-bold text-[#171717] underline underline-offset-2 hover:text-[#FF665F]">Sign in</a> for cart, order tracking, and support tickets.
                    </p>
                </div>

                <div class="space-y-2">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Quick Actions</div>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="qp in quickPrompts" :key="qp.label">
                            <button
                                type="button"
                                @click="sendQuickPrompt(qp.text)"
                                :disabled="sending"
                                class="rounded-full bg-white border border-[#DCD6C8] hover:border-[#FFD900] hover:bg-[#FFFBE6] px-3 py-1.5 text-xs font-bold text-[#171717] transition-colors"
                                x-text="qp.label"
                            ></button>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Conversation Messages (formatContent escapes input before adding limited bold/line-break markup) --}}
            <template x-for="msg in messages" :key="msg.id">
                <div class="space-y-2" :class="msg.role === 'user' ? 'flex flex-col items-end' : 'flex flex-col items-start'">
                    <div
                        class="max-w-[88%] rounded-2xl px-3.5 py-2.5 leading-relaxed whitespace-pre-line break-words shadow-xs"
                        :class="msg.role === 'user' ? 'bg-[#171717] text-white rounded-br-sm' : 'bg-white border border-[#ECE8DE] text-[#171717] rounded-bl-sm'"
                        x-html="formatContent(msg.content)"
                    ></div>

                    {{-- Verified Structured Restaurant Cards --}}
                    <template x-if="msg.cards?.restaurant_cards?.length">
                        <div class="w-full space-y-2">
                            <template x-for="restaurant in msg.cards.restaurant_cards" :key="restaurant.id">
                                <article class="rounded-2xl bg-white border border-[#ECE8DE] p-3 flex items-center gap-3 shadow-xs">
                                    <div class="w-14 h-14 rounded-xl bg-[#FFFBE6] border border-[#ECE8DE] shrink-0 flex items-center justify-center text-2xl" aria-hidden="true">🍽️</div>
                                    <div class="flex-1 min-w-0">
                                        <div class="font-bold text-[#171717] truncate" x-text="restaurant.name"></div>
                                        <div class="text-[11px] text-[#777777] truncate" x-text="(restaurant.cuisines || []).join(', ') || 'HuHu restaurant'"></div>
                                        <template x-if="restaurant.branches?.length">
                                            <div class="mt-1 text-[11px] text-[#555555]">
                                                <span x-text="restaurant.branches[0].name"></span>
                                                <span x-show="restaurant.branches[0].township" x-text="` • ${restaurant.branches[0].township}`"></span>
                                            </div>
                                        </template>
                                        <div class="mt-1 text-[11px] font-semibold text-[#777777]" x-show="restaurant.branches?.length">
                                            Min. <span x-text="formatMoney(restaurant.branches[0].minimum_order_amount)"></span>
                                        </div>
                                        <div class="mt-2">
                                            <a :href="restaurant.url" class="inline-flex rounded-lg border border-[#DCD6C8] bg-[#FFFDF8] px-2.5 py-1 text-[11px] font-bold text-[#171717] hover:bg-[#FFFBE6]">Explore Restaurant</a>
                                        </div>
                                    </div>
                                </article>
                            </template>
                        </div>
                    </template>

                    {{-- Verified Structured Food Cards --}}
                    <template x-if="msg.cards?.food_cards?.length">
                        <div class="w-full space-y-2">
                            <template x-for="item in msg.cards.food_cards" :key="`${item.branch_id}-${item.menu_item_id}`">
                                <div class="rounded-2xl bg-white border border-[#ECE8DE] p-3 flex items-center gap-3 shadow-xs">
                                    <div class="w-14 h-14 rounded-xl bg-[#FFFBE6] border border-[#ECE8DE] overflow-hidden shrink-0 flex items-center justify-center">
                                        <img x-show="item.image_url" :src="item.image_url" :alt="item.name" class="w-full h-full object-cover" loading="lazy" />
                                        <span x-show="!item.image_url" class="text-lg" aria-hidden="true">🍜</span>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="font-bold text-[#171717] truncate" x-text="item.name"></div>
                                        <div class="text-[11px] text-[#777777] truncate" x-text="`${item.restaurant_name} • ${item.branch_name}`"></div>
                                        <div class="mt-1 flex items-center gap-2">
                                            <span class="font-mono font-extrabold text-[#171717]" x-text="formatMoney(item.effective_price)"></span>
                                            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700">Available</span>
                                        </div>
                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                            <a :href="item.restaurant_url" class="rounded-lg border border-[#DCD6C8] bg-[#FFFDF8] px-2.5 py-1 text-[11px] font-bold text-[#171717] hover:bg-[#FFFBE6]">View Menu</a>
                                            <button
                                                type="button"
                                                @click="requestAddToCart(item)"
                                                class="rounded-lg bg-[#FFD900] hover:bg-[#FFC400] px-2.5 py-1 text-[11px] font-extrabold text-[#171717]"
                                                x-text="isCustomer ? '+ Add to Cart' : 'Login to Order'"
                                            ></button>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- Verified Structured Order Tracking Cards --}}
                    <template x-if="msg.cards?.order_cards?.length">
                        <div class="w-full space-y-2">
                            <template x-for="ord in msg.cards.order_cards" :key="ord.order_id">
                                <div class="rounded-2xl bg-white border border-[#FFD900] p-3.5 space-y-1.5 shadow-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono font-bold text-[#171717]" x-text="ord.order_number"></span>
                                        <span class="rounded-full bg-[#FFFBE6] border border-[#FFD900] px-2 py-0.5 text-[10px] font-extrabold text-[#171717] uppercase" x-text="String(ord.order_status || '').replace(/_/g, ' ')"></span>
                                    </div>
                                    <div class="text-[11px] text-[#555555]" x-text="`${ord.branch_name || 'HuHu Kitchen'} • ${formatMoney(ord.total_amount)}`"></div>
                                    <div class="text-[11px] text-[#777777]" x-show="ord.delivery_status" x-text="`Delivery: ${String(ord.delivery_status).replace(/_/g, ' ')}` + (ord.estimated_arrival_minutes ? ` • Est. ${ord.estimated_arrival_minutes} min` : '')"></div>
                                    <a :href="ord.tracking_url" class="inline-flex mt-1 rounded-lg bg-[#171717] px-3 py-1.5 text-[11px] font-bold text-[#FFD900]">Open Live Tracking &rarr;</a>
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- Explicit Customer Confirmation Cards (Add to Cart / Support Ticket) --}}
                    <template x-if="msg.cards?.confirmation_cards?.length">
                        <div class="w-full space-y-2">
                            <template x-for="card in msg.cards.confirmation_cards" :key="card.token">
                                <div class="rounded-2xl bg-[#FFFBE6] border-2 border-[#FFD900] p-3.5 space-y-2.5 shadow-xs">
                                    <template x-if="card.type === 'add_to_cart'">
                                        <div class="space-y-2">
                                            <div class="font-display font-bold text-sm text-[#171717]">Confirm Add to Cart</div>
                                            <div class="text-xs font-semibold text-[#171717]" x-text="card.summary"></div>
                                            <div x-show="card.requires_cart_replace" class="rounded-xl bg-amber-100 border border-amber-300 p-2 text-[11px] font-bold text-amber-900">
                                                Your cart currently has items from <span x-text="card.existing_cart_branch_name || 'another branch'"></span>. Confirming will replace your existing cart.
                                            </div>
                                            <div x-show="!card._confirmed" class="flex flex-wrap gap-2">
                                                <button
                                                    type="button"
                                                    @click="confirmPendingAction(card, card.requires_cart_replace)"
                                                    :disabled="confirmBusyToken === card.token"
                                                    class="rounded-xl bg-[#171717] px-3.5 py-2 text-xs font-bold text-[#FFD900] disabled:opacity-50"
                                                    x-text="confirmBusyToken === card.token ? 'Adding…' : (card.requires_cart_replace ? 'Replace Cart & Add' : 'Confirm Add to Cart')"
                                                ></button>
                                            </div>
                                            <div x-show="card._confirmed" class="space-y-1.5">
                                                <div class="text-xs font-bold text-emerald-700" x-text="card._resultMessage"></div>
                                                <div class="flex gap-2">
                                                    <a x-show="card._cartUrl" :href="card._cartUrl" class="rounded-lg border border-[#171717] bg-white px-2.5 py-1 text-[11px] font-bold text-[#171717]">View Cart</a>
                                                    <a x-show="card._checkoutUrl" :href="card._checkoutUrl" class="rounded-lg bg-[#171717] px-2.5 py-1 text-[11px] font-bold text-[#FFD900]">Proceed to Checkout &rarr;</a>
                                                </div>
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="card.type === 'create_support_ticket'">
                                        <div class="space-y-2">
                                            <div class="font-display font-bold text-sm text-[#171717]">Confirm Support Ticket</div>
                                            <div class="text-[11px] font-bold text-[#555555]" x-text="card.subject + (card.order_number ? ` (Order ${card.order_number})` : '')"></div>
                                            <div x-show="!card._confirmed" class="space-y-2">
                                                <label class="block text-[11px] font-bold text-[#777777]">Review or edit summary before sending:</label>
                                                <textarea rows="3" x-model="editedTicketText[card.token]" class="w-full rounded-xl border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs"></textarea>
                                                <button
                                                    type="button"
                                                    @click="confirmPendingAction(card)"
                                                    :disabled="confirmBusyToken === card.token"
                                                    class="rounded-xl bg-[#171717] px-3.5 py-2 text-xs font-bold text-[#FFD900] disabled:opacity-50"
                                                    x-text="confirmBusyToken === card.token ? 'Submitting…' : 'Confirm & Submit Ticket'"
                                                ></button>
                                            </div>
                                            <div x-show="card._confirmed" class="text-xs font-bold text-emerald-700" x-text="card._resultMessage"></div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </template>

            {{-- Typing Indicator --}}
            <div x-show="sending" x-cloak class="inline-flex items-center gap-1.5 rounded-2xl bg-white border border-[#ECE8DE] px-3.5 py-2.5 text-[#777777]">
                <span class="w-1.5 h-1.5 rounded-full bg-[#FFD900] animate-bounce"></span>
                <span class="w-1.5 h-1.5 rounded-full bg-[#FF665F] animate-bounce" style="animation-delay: 120ms"></span>
                <span class="w-1.5 h-1.5 rounded-full bg-[#171717] animate-bounce" style="animation-delay: 240ms"></span>
                <span class="ml-1 text-[11px] font-semibold">Checking HuHu…</span>
            </div>

            {{-- Error Banner --}}
            <div x-show="error" x-cloak role="alert" class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs font-bold text-red-700" x-text="error"></div>
        </div>

        {{-- Input Form & Privacy Notice --}}
        <footer class="shrink-0 border-t border-[#ECE8DE] bg-white p-3 space-y-1.5">
            <form @submit.prevent="send()" class="flex items-center gap-2">
                <label for="huhu-ai-input" class="sr-only">Message HuHu AI Assistant</label>
                <input
                    id="huhu-ai-input"
                    x-ref="chatInput"
                    type="text"
                    x-model="input"
                    :maxlength="maxLength"
                    :disabled="sending"
                    placeholder="Ask about restaurants, food, or orders…"
                    class="flex-1 rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] px-3.5 py-2 text-xs text-[#171717] focus:border-[#FFD900] focus:ring-2 focus:ring-[#FFD900]/40 focus:outline-none"
                />
                <button
                    type="submit"
                    :disabled="sending || !input.trim()"
                    class="rounded-xl bg-[#171717] hover:bg-[#2a2a2a] px-4 py-2 text-xs font-extrabold text-[#FFD900] disabled:opacity-40 transition-colors"
                >
                    Send
                </button>
            </form>
            <p class="text-[10px] text-[#777777] text-center">
                HuHu AI uses live menu &amp; order data. Never share passwords, OTPs, or payment PINs.
            </p>
        </footer>
    </section>
</div>
