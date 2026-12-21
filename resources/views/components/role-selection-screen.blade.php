@props([
    'loginUrl' => '#',
    'registerUrl' => '#',
])

<div class="min-h-screen w-full flex flex-col lg:flex-row bg-[#FFD900] lg:bg-[#FFFDF8] relative overflow-x-hidden">
    {{-- =========================================================
         MOBILE / TABLET TOP HEADER (< lg)
    ========================================================== --}}
    <div class="lg:hidden relative w-full pt-5 pb-5 px-5 flex items-center justify-between overflow-hidden shrink-0">
        {{-- Decorative shapes --}}
        <div class="pointer-events-none absolute -top-12 -right-12 w-36 h-36 rounded-full bg-[#FFC400]/75"></div>
        <span class="pointer-events-none absolute top-4 right-16 w-2.5 h-2.5 rounded-full bg-[#FF665F]"></span>

        {{-- Back to Welcome Button --}}
        <button
            type="button"
            @click="showWelcome()"
            aria-label="Back to Welcome"
            class="relative z-10 inline-flex items-center justify-center w-10 h-10 rounded-full bg-white/85 hover:bg-white text-[#171717] shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-[#171717]"
        >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
        </button>

        {{-- Centered Small HuHu Logo --}}
        <button type="button" @click="showWelcome()" class="relative z-10 inline-flex focus:outline-none">
            <x-huhu-logo size="sm" surface="yellow" />
        </button>

        {{-- Spacer for visual symmetry --}}
        <div class="w-10 shrink-0" aria-hidden="true"></div>
    </div>

    {{-- =========================================================
         DESKTOP LEFT PANEL (>= lg): HuHu Branding & Delivery Rider Mascot
    ========================================================== --}}
    <aside class="hidden lg:flex lg:w-[40%] xl:w-[42%] relative bg-[#FFD900] flex-col justify-between p-10 xl:p-14 overflow-hidden shrink-0">
        {{-- Curved Decorative Shapes --}}
        <div class="pointer-events-none absolute -top-24 -left-24 w-72 h-72 rounded-full bg-[#FFC400]/75"></div>
        <div class="pointer-events-none absolute -bottom-28 right-4 w-80 h-80 rounded-full bg-[#FFC400]/80"></div>
        <span class="pointer-events-none absolute top-28 right-14 w-3.5 h-3.5 rounded-full bg-[#FF665F] huhu-float-slow"></span>
        <span class="pointer-events-none absolute bottom-32 left-10 w-3 h-3 rounded-full bg-white huhu-float-delayed"></span>

        {{-- Organic Curved Divider --}}
        <svg class="pointer-events-none absolute top-0 right-0 h-full w-14 text-[#FFFDF8]" viewBox="0 0 64 900" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
            <path d="M64 0H36C6 170 62 320 26 490C-2 622 48 765 24 900H64V0Z"/>
        </svg>

        {{-- Top Logo + Back Link --}}
        <div class="relative z-10 flex items-center justify-between gap-4">
            <button type="button" @click="showWelcome()" class="inline-flex focus:outline-none transition-transform hover:scale-[1.02]">
                <x-huhu-logo size="md" :show-tag="true" surface="yellow" />
            </button>
        </div>

        {{-- Center Delivery Rider Mascot --}}
        <div class="relative z-10 flex-1 flex items-center justify-center my-4 pr-6">
            <x-delivery-rider-mascot variant="hero" />
        </div>

        {{-- Bottom Tagline --}}
        <div class="relative z-10 pr-8">
            <div class="inline-flex items-center gap-2 mb-3">
                <span class="h-1.5 w-8 rounded-full bg-[#171717]"></span>
                <span class="h-1.5 w-3 rounded-full bg-[#FF665F]"></span>
                <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
            </div>
            <h2 class="font-display font-bold text-3xl xl:text-4xl leading-[1.12] tracking-tight text-[#171717]">
                Fast Delivery, Happy Moments!
            </h2>
            <p class="mt-2.5 text-sm xl:text-[15px] font-medium text-[#171717]/75 leading-relaxed max-w-sm">
                Whether you're ordering, cooking, or delivering — HuHu brings everyone together.
            </p>
        </div>
    </aside>

    {{-- =========================================================
         ROLE SELECTION PANEL (Right on Desktop / Rounded Sheet on Mobile)
    ========================================================== --}}
    <main class="w-full lg:w-[60%] xl:w-[58%] flex-1 relative flex items-stretch lg:items-center justify-center lg:p-10 xl:p-12">
        {{-- Desktop Decorative Accents --}}
        <div class="pointer-events-none hidden lg:block absolute top-10 right-12 w-24 h-24 rounded-full bg-[#FFD900]/20 blur-xl"></div>
        <span class="pointer-events-none hidden lg:block absolute top-12 right-14 w-3 h-3 rounded-full bg-[#FFD900]"></span>
        <span class="pointer-events-none hidden lg:block absolute top-18 right-10 w-2 h-2 rounded-full bg-[#FF665F]"></span>

        <section class="w-full lg:max-w-[780px] bg-white rounded-t-[34px] lg:rounded-[30px] shadow-[0_-16px_40px_-12px_rgba(23,23,23,0.12)] lg:shadow-huhu-card border-t lg:border border-[#171717]/[0.06] px-5 pt-7 pb-9 sm:px-8 sm:py-9 lg:p-10 xl:p-11 flex flex-col justify-between lg:justify-center relative z-10 huhu-card-enter">
            <div>
                {{-- Top Accent & Desktop Back Button --}}
                <div class="flex items-center justify-between mb-5">
                    <div class="flex items-center gap-1.5" aria-hidden="true">
                        <span class="h-1.5 w-10 rounded-full bg-[#FFD900]"></span>
                        <span class="h-1.5 w-3.5 rounded-full bg-[#FF665F]"></span>
                        <span class="h-1.5 w-1.5 rounded-full bg-[#171717]/20"></span>
                    </div>

                    <button
                        type="button"
                        @click="showWelcome()"
                        class="hidden lg:inline-flex items-center gap-1.5 text-xs font-bold text-[#777777] hover:text-[#171717] transition-colors"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5m0 0l5-5m-5 5h12"/>
                        </svg>
                        <span>Back</span>
                    </button>
                </div>

                {{-- Heading & Subtitle --}}
                <div class="text-center md:text-left">
                    <h1 class="font-display font-bold text-[26px] sm:text-3xl lg:text-[34px] leading-tight tracking-tight text-[#171717]">
                        Choose Your Role
                    </h1>
                    <p class="mt-1.5 text-sm sm:text-[15px] text-[#777777] leading-relaxed">
                        Select the role that best describes you.
                    </p>
                </div>

                {{-- Three Selectable Role Cards (Vertical on Mobile, 1 Horizontal Row on Desktop/Tablet) --}}
                <div
                    role="radiogroup"
                    aria-label="Choose Your Role"
                    class="mt-6 sm:mt-7 grid grid-cols-1 md:grid-cols-3 gap-3.5 md:gap-4 xl:gap-5"
                >
                    <x-role-card
                        value="customer"
                        title="Customer"
                        description="Order your favorite food easily."
                        :image="asset('images/huhu-role-customer.png')"
                        alt="Friendly HuHu customer holding a smartphone browsing food delivery options"
                    />

                    <x-role-card
                        value="restaurant"
                        title="Restaurant"
                        description="Manage your restaurant and orders."
                        :image="asset('images/huhu-role-restaurant.png')"
                        alt="HuHu partner restaurant storefront with a friendly restaurant owner"
                    />

                    <x-role-card
                        value="delivery_biker"
                        title="Delivery Biker"
                        description="Deliver happiness to customers."
                        :image="asset('images/huhu-rider-mascot.png')"
                        alt="HuHu delivery rider wearing a yellow helmet and uniform riding a yellow scooter with HuHu delivery box"
                    />
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="mt-7 sm:mt-8 pt-2">
                {{-- Gentle validation hint when clicking Continue without selecting a role --}}
                <p
                    x-show="showRoleHint && !selectedRole"
                    x-transition
                    x-cloak
                    role="alert"
                    class="mb-3 text-center text-xs sm:text-sm font-semibold text-[#FF665F]"
                >
                    Please select a role above to continue, or choose "Skip for Now".
                </p>

                <div class="flex flex-col sm:flex-row items-center gap-3">
                    {{-- Primary Button: Continue (Requires Selected Role) --}}
                    <button
                        type="button"
                        @click="continueWithRole(@js($loginUrl))"
                        :aria-disabled="(!selectedRole).toString()"
                        :class="selectedRole
                            ? 'bg-[#171717] hover:bg-[#2a2a2a] active:scale-[0.99] text-white shadow-huhu-btn cursor-pointer'
                            : 'bg-[#171717]/35 text-white/90 cursor-not-allowed'"
                        class="w-full sm:flex-1 inline-flex items-center justify-center gap-2.5 rounded-2xl font-bold text-sm sm:text-base py-3.5 sm:py-4 px-6 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2"
                    >
                        <span>Continue</span>
                        <svg class="w-5 h-5" :class="selectedRole ? 'text-[#FFD900]' : 'text-white/70'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </button>

                    {{-- Secondary Button: Skip for Now --}}
                    <button
                        type="button"
                        @click="skipRoleSelection(@js($loginUrl))"
                        class="w-full sm:w-auto sm:min-w-[168px] inline-flex items-center justify-center rounded-2xl bg-[#FFFDF8] hover:bg-[#FFD900]/20 border-2 border-[#E6E2D8] hover:border-[#FFD900] text-[#171717] font-bold text-sm sm:text-base py-3.5 sm:py-4 px-6 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2"
                    >
                        Skip for Now
                    </button>
                </div>

                {{-- Optional Sign Up shortcut preserving selected role --}}
                @if ($registerUrl && $registerUrl !== '#')
                    <p class="mt-4 text-center text-xs sm:text-sm text-[#777777]">
                        New to HuHu?
                        <button
                            type="button"
                            @click="goToSignUp(@js($registerUrl))"
                            class="font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-4 decoration-[#FFD900] decoration-2 transition-colors ml-0.5"
                        >
                            Sign Up
                        </button>
                    </p>
                @endif
            </div>
        </section>
    </main>
</div>
