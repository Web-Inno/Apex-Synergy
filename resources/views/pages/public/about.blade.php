@php
    $pageTitle = $data['title'] ?? 'Connecting Neighborhoods Through Great Food';
    $pageContent = $data['content'] ?? 'HuHu brings customers, verified local restaurants, and dedicated delivery riders together on one simple, reliable platform built for everyday happiness.';
    $aboutFaqs = $data['faqs'] ?? [];
@endphp

<x-public-layout :title="($pageTitle ?? 'About Us') . ' — ' . ($site['site_name'] ?? 'HuHu Food Ordering')" active-nav="about">
    <div
        id="about"
        class="scroll-mt-24"
        x-data="huhuPublicStats({
            endpoint: @js(route('restaurants.index')),
        })"
    >
        {{-- =========================================================
             ABOUT HERO SECTION
        ========================================================== --}}
        <section class="relative overflow-hidden bg-[#FFD900]">
            <div class="pointer-events-none absolute -top-24 -left-24 w-72 h-72 rounded-full bg-[#FFC400]/75"></div>
            <div class="pointer-events-none absolute -bottom-28 right-8 w-80 h-80 rounded-full bg-[#FFC400]/80"></div>
            <span class="pointer-events-none absolute top-14 right-14 w-4 h-4 rounded-full bg-[#FF665F] huhu-float-slow"></span>

            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 pt-12 pb-16 sm:py-20">
                <div class="grid grid-cols-1 lg:grid-cols-12 items-center gap-10">
                    <div class="lg:col-span-7 text-center lg:text-left">
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/90 px-4 py-1.5 text-xs font-bold text-[#171717] shadow-sm mb-5">
                            <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                            <span>About HuHu Food Ordering</span>
                        </span>

                        <h1 class="font-display font-bold text-4xl sm:text-5xl leading-[1.1] tracking-tight text-[#171717]">
                            {{ $pageTitle }}
                        </h1>

                        <p class="mt-4 text-base sm:text-lg text-[#171717]/80 max-w-xl mx-auto lg:mx-0 leading-relaxed font-medium">
                            {{ $pageContent }}
                        </p>

                        <div class="mt-7 flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3.5">
                            <a
                                href="{{ route('restaurants.index') }}"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm sm:text-base px-7 py-3.5 shadow-huhu-btn transition-all"
                            >
                                <span>Explore Restaurants</span>
                                <span class="text-[#FFD900]" aria-hidden="true">&rarr;</span>
                            </a>
                            <a
                                href="{{ route('contact') }}#contact"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-white hover:bg-[#FFFDF8] text-[#171717] font-bold text-sm sm:text-base px-7 py-3.5 shadow-sm transition-all"
                            >
                                <span>Contact Our Team</span>
                            </a>
                        </div>
                    </div>

                    <div class="lg:col-span-5 flex items-center justify-center">
                        <x-delivery-rider-mascot variant="circle-lg" />
                    </div>
                </div>
            </div>

            <div class="w-full overflow-hidden leading-none" aria-hidden="true">
                <svg class="relative block w-full h-8 sm:h-12 text-[#FFFDF8]" viewBox="0 0 1440 60" preserveAspectRatio="none" fill="currentColor">
                    <path d="M0,45 C360,0 1080,0 1440,45 L1440,60 L0,60 Z"/>
                </svg>
            </div>
        </section>

        
        {{-- =========================================================
             3. HOW HUHU WORKS (#how-it-works) — 3-STOP EXPRESS JOURNEY TRACK
        ========================================================== --}}
        <section id="how-it-works" class="py-10 sm:py-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                {{-- Section Header --}}
                <div class="text-center max-w-2xl mx-auto">
                    <span class="inline-flex items-center gap-1.5 -rotate-2 rounded-xl bg-[#FFD900] border border-[#171717]/15 px-3 py-1 text-[11px] font-extrabold text-[#171717] shadow-[0_3px_0_#171717] mb-3.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#FF665F]"></span>
                        <span>Simple & Fast</span>
                    </span>
                    <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight leading-tight">
                        How
                        <span class="inline-block -rotate-1 rounded-2xl bg-[#171717] text-[#FFD900] px-3 py-0.5 mx-1 shadow-[0_4px_0_#FF665F]">
                            HuHu
                        </span>
                        Works
                    </h2>
                    <p class="mt-3 text-sm sm:text-base text-[#777777]">
                        From craving to doorstep in three effortless steps.
                    </p>
                </div>

                {{-- 3-Step Connected Express Track --}}
                <div class="relative mt-12 sm:mt-14">
                    {{-- Animated Dashed Route Track Connecting Step 01 -> 02 -> 03 (Desktop) --}}
                    <svg
                        class="pointer-events-none hidden md:block absolute top-1/2 -translate-y-1/2 inset-x-10 w-[calc(100%-5rem)] h-20 z-0"
                        viewBox="0 0 1000 80"
                        fill="none"
                        preserveAspectRatio="none"
                        aria-hidden="true"
                    >
                        <path
                            d="M 40 48 C 220 12, 340 12, 500 36 C 660 60, 780 60, 960 32"
                            stroke="#FFD900"
                            stroke-width="5"
                            stroke-linecap="round"
                            class="huhu-route-dash"
                        />
                    </svg>

                    <div class="relative z-10 grid grid-cols-1 md:grid-cols-3 gap-7 md:gap-6 items-stretch">
                        {{-- STEP 01: Browse & Choose (3D Ceramic White Card) --}}
                        <div class="group relative rounded-[28px] bg-white border-2 border-[#ECE8DE] p-6 pt-8 shadow-[0_7px_0_#E6DFCE,0_18px_28px_-12px_rgba(23,23,23,0.10)] hover:border-[#FFD900] hover:-translate-y-1.5 transition-all duration-300 flex flex-col justify-between">
                            {{-- Floating 3D Step Number Pill --}}
                            <span class="absolute -top-4 left-6 inline-flex items-center gap-1.5 rounded-full bg-[#FFD900] border-2 border-white px-3.5 py-1 font-display font-bold text-xs text-[#171717] shadow-[0_3px_0_#D99F00]">
                                <span>STEP 01</span>
                            </span>

                            <div>
                                <div class="flex items-center justify-between gap-3 mb-5">
                                    {{-- Character Medallion --}}
                                    <div class="w-16 h-16 rounded-2xl bg-[#FFFBE6] border-2 border-[#FFD900] p-1.5 shadow-xs group-hover:-rotate-6 transition-transform duration-300 flex items-center justify-center shrink-0">
                                        <img
                                            src="{{ asset('images/huhu-role-customer.png') }}"
                                            alt="Customer browsing meals on phone"
                                            class="w-full h-full object-contain"
                                            loading="lazy"
                                        />
                                    </div>

                                    {{-- Icon Badge --}}
                                    <span class="w-11 h-11 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] text-[#171717] inline-flex items-center justify-center group-hover:bg-[#FFD900] group-hover:border-[#FFD900] transition-colors">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                        </svg>
                                    </span>
                                </div>

                                <h3 class="font-display font-bold text-xl text-[#171717]">Browse & Choose</h3>
                                <p class="mt-2 text-sm text-[#777777] leading-relaxed">
                                    Explore approved local restaurants across our public directory and find your next favorite meal.
                                </p>
                            </div>

                            <div class="mt-5 pt-3.5 border-t border-[#F4EFE0] flex items-center justify-between text-[11px] font-bold text-[#9A8B63]">
                                <span>Pick Your Craving</span>
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[#FFFBE6] text-[#171717]">→</span>
                            </div>
                        </div>

                        {{-- STEP 02: Freshly Prepared (Elevated 3D Glossy Yellow Centerpiece Card) --}}
                        <div class="group relative md:-translate-y-2 rounded-[28px] bg-gradient-to-b from-[#FFEA5C] via-[#FFD900] to-[#F5BC00] border-2 border-white p-6 pt-8 shadow-[0_7px_0_#D99F00,0_22px_34px_-12px_rgba(23,23,23,0.18)] hover:md:-translate-y-3.5 hover:-translate-y-1.5 transition-all duration-300 flex flex-col justify-between">
                            {{-- Top Glossy 3D Highlight Sheen --}}
                            <div class="pointer-events-none absolute top-1.5 left-6 right-6 h-1.5 rounded-full bg-white/55 blur-[1px]"></div>

                            {{-- Floating 3D Step Number Pill --}}
                            <span class="absolute -top-4 left-6 inline-flex items-center gap-1.5 rounded-full bg-[#171717] border-2 border-white px-3.5 py-1 font-display font-bold text-xs text-[#FFD900] shadow-md">
                                <span>STEP 02</span>
                            </span>

                            <div>
                                <div class="flex items-center justify-between gap-3 mb-5">
                                    {{-- Restaurant Medallion --}}
                                    <div class="w-16 h-16 rounded-2xl bg-white/95 border-2 border-white p-1.5 shadow-sm group-hover:rotate-6 transition-transform duration-300 flex items-center justify-center shrink-0">
                                        <img
                                            src="{{ asset('images/huhu-role-restaurant.png') }}"
                                            alt="Partner kitchen freshly preparing dishes"
                                            class="w-full h-full object-contain"
                                            loading="lazy"
                                        />
                                    </div>

                                    {{-- Icon Badge --}}
                                    <span class="w-11 h-11 rounded-2xl bg-[#171717] text-[#FFD900] inline-flex items-center justify-center shadow-sm">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                        </svg>
                                    </span>
                                </div>

                                <h3 class="font-display font-bold text-xl text-[#171717]">Freshly Prepared</h3>
                                <p class="mt-2 text-sm text-[#171717]/80 leading-relaxed font-medium">
                                    Partner kitchens prepare and pack every dish carefully so your meal arrives hot and crisp.
                                </p>
                            </div>

                            <div class="mt-5 pt-3.5 border-t border-[#171717]/15 flex items-center justify-between text-[11px] font-extrabold text-[#171717]/80">
                                <span>Hot Out of the Kitchen</span>
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-white text-[#171717] shadow-xs">→</span>
                            </div>
                        </div>

                        {{-- STEP 03: Fast HuHu Food Ordering (3D Deep Charcoal Card with Coral Extrusion Lip) --}}
                        <div class="group relative rounded-[28px] bg-[#171717] text-white border-2 border-[#2A2A2A] p-6 pt-8 shadow-[0_7px_0_#FF665F,0_20px_32px_-12px_rgba(23,23,23,0.28)] hover:-translate-y-1.5 transition-all duration-300 flex flex-col justify-between overflow-visible">
                            {{-- Floating 3D Step Number Pill --}}
                            <span class="absolute -top-4 left-6 inline-flex items-center gap-1.5 rounded-full bg-[#FF665F] border-2 border-white px-3.5 py-1 font-display font-bold text-xs text-white shadow-md">
                                <span>STEP 03</span>
                            </span>

                            <div>
                                <div class="flex items-center justify-between gap-3 mb-5">
                                    {{-- Rider Medallion --}}
                                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-[#FFE84D] via-[#FFD900] to-[#FFC400] border-2 border-white p-1.5 shadow-md group-hover:-rotate-6 transition-transform duration-300 flex items-center justify-center shrink-0">
                                        <img
                                            src="{{ asset('images/huhu-rider-mascot.png') }}"
                                            alt="HuHu rider delivering on yellow scooter"
                                            class="w-full h-full object-contain"
                                            loading="lazy"
                                        />
                                    </div>

                                    {{-- Icon Badge --}}
                                    <span class="w-11 h-11 rounded-2xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center shadow-sm">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                        </svg>
                                    </span>
                                </div>

                                <h3 class="font-display font-bold text-xl text-white">Fast HuHu Food Ordering</h3>
                                <p class="mt-2 text-sm text-white/75 leading-relaxed">
                                    Our friendly yellow-scooter HuHu riders deliver straight to your door right on time.
                                </p>
                            </div>

                            <div class="mt-5 pt-3.5 border-t border-white/10 flex items-center justify-between text-[11px] font-bold text-[#FFD900]">
                                <span>Arrives Right on Time</span>
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[#FFD900] text-[#171717] font-extrabold">✓</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- =========================================================
             OUR ECOSYSTEM (CUSTOMERS / RESTAURANTS / RIDERS)
        ========================================================== --}}
        <section class="py-12 sm:py-18 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                <div class="text-center max-w-2xl mx-auto mb-12">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3.5 py-1 text-xs font-bold text-[#171717] mb-3">
                        <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                        Who We Serve
                    </span>
                    <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight">
                        Built for Every Part of the Delivery Journey
                    </h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    {{-- Customers --}}
                    <div class="rounded-[26px] bg-[#FFFDF8] border border-[#ECE8DE] p-7 flex flex-col justify-between">
                        <div>
                            <div class="w-20 h-20 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-2.5 mb-5 flex items-center justify-center">
                                <img
                                    src="{{ asset('images/huhu-role-customer.png') }}"
                                    alt="HuHu customer"
                                    class="w-full h-full object-contain"
                                    loading="lazy"
                                />
                            </div>
                            <h3 class="font-display font-bold text-xl text-[#171717]">For Hungry Customers</h3>
                            <p class="mt-2 text-sm text-[#777777] leading-relaxed">
                                Discover verified local favorites, explore clear menus, and enjoy fast doorstep delivery with zero guesswork.
                            </p>
                        </div>
                        <div class="mt-6">
                            <a href="{{ route('restaurants.index') }}" class="text-sm font-bold text-[#171717] hover:text-[#FF665F] inline-flex items-center gap-1 transition-colors">
                                <span>Browse Restaurants</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </div>

                    {{-- Restaurants --}}
                    <div class="rounded-[26px] bg-[#FFFDF8] border border-[#ECE8DE] p-7 flex flex-col justify-between">
                        <div>
                            <div class="w-20 h-20 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-2.5 mb-5 flex items-center justify-center">
                                <img
                                    src="{{ asset('images/huhu-role-restaurant.png') }}"
                                    alt="HuHu restaurant partner"
                                    class="w-full h-full object-contain"
                                    loading="lazy"
                                />
                            </div>
                            <h3 class="font-display font-bold text-xl text-[#171717]">For Local Restaurants</h3>
                            <p class="mt-2 text-sm text-[#777777] leading-relaxed">
                                Expand your reach across the city with streamlined branch management, order workflows, and transparent partner onboarding.
                            </p>
                        </div>
                        <div class="mt-6">
                            <a
                                href="{{ route('home') }}#choose-role"
                                onclick="try { sessionStorage.setItem('huhu_selected_role', 'restaurant'); } catch (e) {}"
                                class="text-sm font-bold text-[#171717] hover:text-[#FF665F] inline-flex items-center gap-1 transition-colors"
                            >
                                <span>Partner With HuHu</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </div>

                    {{-- Delivery Riders --}}
                    <div class="rounded-[26px] bg-[#FFFDF8] border border-[#ECE8DE] p-7 flex flex-col justify-between">
                        <div>
                            <div class="w-20 h-20 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-2.5 mb-5 flex items-center justify-center">
                                <img
                                    src="{{ asset('images/huhu-rider-mascot.png') }}"
                                    alt="HuHu delivery partner"
                                    class="w-full h-full object-contain"
                                    loading="lazy"
                                />
                            </div>
                            <h3 class="font-display font-bold text-xl text-[#171717]">For Delivery Riders</h3>
                            <p class="mt-2 text-sm text-[#777777] leading-relaxed">
                                Ride flexibly on your schedule, accept nearby delivery requests, and earn reliably while bringing smiles to every door.
                            </p>
                        </div>
                        <div class="mt-6">
                            <a
                                href="{{ route('home') }}#choose-role"
                                onclick="try { sessionStorage.setItem('huhu_selected_role', 'delivery_biker'); } catch (e) {}"
                                class="text-sm font-bold text-[#171717] hover:text-[#FF665F] inline-flex items-center gap-1 transition-colors"
                            >
                                <span>Ride With HuHu</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- =========================================================
             OUR VALUES & CTA
        ========================================================== --}}
        <section class="py-14 sm:py-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                <div class="rounded-[30px] bg-[#171717] text-white p-8 sm:p-12 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-8 relative overflow-hidden">
                    <div class="pointer-events-none absolute -top-16 -right-16 w-60 h-60 rounded-full bg-[#FFD900]/15"></div>

                    <div class="relative z-10 max-w-xl">
                        <span class="inline-block rounded-full bg-[#FFD900] text-[#171717] font-bold text-xs px-3.5 py-1 mb-4">
                            Join the HuHu Community
                        </span>
                        <h2 class="font-display font-bold text-3xl sm:text-4xl leading-tight">
                            Fast Ordering, Happy Moments — Every Day.
                        </h2>
                        <p class="mt-3 text-sm sm:text-base text-white/75 leading-relaxed">
                            Ready to discover your next meal or grow your business with us? Start exploring our approved partner directory or get in touch with our team.
                        </p>
                    </div>

                    <div class="relative z-10 flex flex-col sm:flex-row gap-3 w-full lg:w-auto">
                        <a
                            href="{{ route('restaurants.index') }}"
                            class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] font-bold text-sm px-6 py-3.5 transition-all"
                        >
                            <span>Browse Restaurants</span>
                        </a>
                        <a
                            href="{{ route('contact') }}#contact"
                            class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white/10 hover:bg-white/20 border border-white/20 text-white font-bold text-sm px-6 py-3.5 transition-all"
                        >
                            <span>Get in Touch</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-public-layout>
