@php
    $cookiePolicyUrl = Route::has('cookie-policy') ? route('cookie-policy') : url('/cookie-policy');
@endphp

<div x-data x-cloak>
    {{-- Non-blocking Cookie Consent Banner --}}
    <section
        x-show="$store.cookieConsent.bannerVisible && !$store.cookieConsent.modalOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-4"
        x-transition:enter-end="opacity-100 translate-y-0"
        role="region"
        aria-label="Cookie consent"
        class="fixed bottom-4 inset-x-4 sm:left-6 sm:right-auto sm:max-w-xl z-[70] rounded-[24px] bg-white border border-[#ECE8DE] shadow-2xl p-5 space-y-3.5"
    >
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-base text-[#171717]">Cookie Preferences</h2>
                <p class="mt-1 text-xs text-[#555555] leading-relaxed">
                    We use strictly necessary cookies to keep your session and checkout secure. Optional analytics and marketing cookies remain off unless you choose to enable them.
                    <a href="{{ $cookiePolicyUrl }}" class="font-bold text-[#171717] underline decoration-[#FFD900] decoration-2 underline-offset-2 hover:text-[#DE3163]">
                        Cookie Policy
                    </a>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="$store.cookieConsent.acceptAll()"
                class="rounded-xl bg-[#171717] hover:bg-[#2A2A2A] px-4 py-2 text-xs font-extrabold text-[#FFD900] transition-colors focus:outline-none focus:ring-2 focus:ring-[#FFD900]"
            >
                Accept all
            </button>
            <button
                type="button"
                @click="$store.cookieConsent.rejectOptional()"
                class="rounded-xl border border-[#DCD6C8] bg-[#FFFDF8] hover:bg-[#FFFBE6] px-4 py-2 text-xs font-bold text-[#171717] transition-colors focus:outline-none focus:ring-2 focus:ring-[#171717]"
            >
                Reject optional
            </button>
            <button
                type="button"
                @click="$store.cookieConsent.openSettings()"
                class="rounded-xl border border-transparent hover:bg-[#F5F3EE] px-3.5 py-2 text-xs font-bold text-[#555555] hover:text-[#171717] transition-colors focus:outline-none focus:ring-2 focus:ring-[#171717]"
            >
                Customize
            </button>
        </div>
    </section>

    {{-- Customize Cookie Settings Modal --}}
    <div
        x-show="$store.cookieConsent.modalOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        @keydown.escape.window="if ($store.cookieConsent.modalOpen) $store.cookieConsent.closeSettings()"
        role="dialog"
        aria-modal="true"
        aria-labelledby="cookie-settings-title"
        class="fixed inset-0 z-[80] flex items-center justify-center p-4"
    >
        <div class="fixed inset-0 bg-[#171717]/50 backdrop-blur-[1px]" @click="$store.cookieConsent.closeSettings()" aria-hidden="true"></div>

        <div class="relative z-10 w-full max-w-lg rounded-[24px] bg-white border border-[#ECE8DE] p-6 shadow-2xl space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="cookie-settings-title" class="font-display font-bold text-xl text-[#171717]">Cookie Settings</h2>
                    <p class="mt-0.5 text-xs text-[#777777]">
                        Manage your cookie preferences (Policy v<span x-text="$store.cookieConsent.policyVersion"></span>).
                        <a href="{{ $cookiePolicyUrl }}" class="font-bold text-[#171717] underline">Read Cookie Policy</a>
                    </p>
                </div>
                <button
                    type="button"
                    @click="$store.cookieConsent.closeSettings()"
                    aria-label="Close cookie settings"
                    class="rounded-xl border border-[#ECE8DE] px-2.5 py-1 text-xs font-bold text-[#171717] hover:bg-[#FFFBE6]"
                >
                    ✕
                </button>
            </div>

            <div class="space-y-3 text-sm">
                <div class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-3.5 flex items-start justify-between gap-3">
                    <div>
                        <div class="font-bold text-[#171717]">Strictly Necessary</div>
                        <p class="text-xs text-[#666666] mt-0.5">Required for authentication, session security, and core ordering features.</p>
                    </div>
                    <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800 shrink-0">Always Active</span>
                </div>

                <label class="rounded-2xl border border-[#ECE8DE] bg-white p-3.5 flex items-start justify-between gap-3 cursor-pointer hover:border-[#DCD6C8]">
                    <div>
                        <div class="font-bold text-[#171717]">Analytics</div>
                        <p class="text-xs text-[#666666] mt-0.5">Optional performance and usage metrics. Disabled by default.</p>
                    </div>
                    <input type="checkbox" x-model="$store.cookieConsent.draft.analytics" class="mt-1 h-4 w-4 rounded border-[#CFC9BC] text-[#171717] focus:ring-[#FFD900]" />
                </label>

                <label class="rounded-2xl border border-[#ECE8DE] bg-white p-3.5 flex items-start justify-between gap-3 cursor-pointer hover:border-[#DCD6C8]">
                    <div>
                        <div class="font-bold text-[#171717]">Marketing</div>
                        <p class="text-xs text-[#666666] mt-0.5">Optional promotional measurement cookies. Disabled by default.</p>
                    </div>
                    <input type="checkbox" x-model="$store.cookieConsent.draft.marketing" class="mt-1 h-4 w-4 rounded border-[#CFC9BC] text-[#171717] focus:ring-[#FFD900]" />
                </label>
            </div>

            <div class="flex flex-wrap justify-end gap-2 pt-2 border-t border-[#ECE8DE]">
                <button
                    type="button"
                    @click="$store.cookieConsent.rejectOptional()"
                    class="rounded-xl border border-[#DCD6C8] bg-white hover:bg-[#FFFDF8] px-4 py-2 text-xs font-bold text-[#171717]"
                >
                    Reject optional
                </button>
                <button
                    type="button"
                    @click="$store.cookieConsent.saveCustom()"
                    class="rounded-xl border border-[#171717] bg-white hover:bg-[#FFFBE6] px-4 py-2 text-xs font-bold text-[#171717]"
                >
                    Save preferences
                </button>
                <button
                    type="button"
                    @click="$store.cookieConsent.acceptAll()"
                    class="rounded-xl bg-[#171717] hover:bg-[#2A2A2A] px-4 py-2 text-xs font-extrabold text-[#FFD900]"
                >
                    Accept all
                </button>
            </div>
        </div>
    </div>
</div>
