@php
    $pageTitle = $data['title'] ?? 'Connecting Neighborhoods Through Great Food';
    $pageContent = $data['content'] ?? 'HuHu brings customers, verified local restaurants, and dedicated delivery riders together on one simple, reliable platform built for everyday happiness.';
    $aboutFaqs = $data['faqs'] ?? [];
@endphp

<x-public-layout :title="($pageTitle ?? 'About Us') . ' — ' . ($site['site_name'] ?? 'HuHu Food Delivery')" active-nav="about">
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
                            <span>About HuHu Food Delivery</span>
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
             LIVE PLATFORM SNAPSHOT
        ========================================================== --}}
        <section class="py-12 sm:py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <div class="rounded-[26px] bg-white border border-[#ECE8DE] p-7 text-center shadow-sm">
                        <div class="font-display font-bold text-3xl sm:text-4xl text-[#171717]">
                            <span x-show="loading" class="inline-block w-14 h-8 bg-[#FFFBE6] rounded-xl animate-pulse align-middle"></span>
                            <span x-show="!loading" x-cloak x-text="approvedCount !== null ? approvedCount : 'Growing'"></span>
                        </div>
                        <div class="mt-1.5 text-sm font-bold text-[#171717]">Approved Restaurants</div>
                        <p class="mt-1 text-xs text-[#777777]">Verified partner kitchens listed live on HuHu</p>
                    </div>

                    <div class="rounded-[26px] bg-white border border-[#ECE8DE] p-7 text-center shadow-sm">
                        <div class="font-display font-bold text-3xl sm:text-4xl text-[#171717]">3 Roles</div>
                        <div class="mt-1.5 text-sm font-bold text-[#171717]">One Connected Ecosystem</div>
                        <p class="mt-1 text-xs text-[#777777]">Customers, restaurant partners, and delivery riders</p>
                    </div>

                    <div class="rounded-[26px] bg-white border border-[#ECE8DE] p-7 text-center shadow-sm">
                        <div class="font-display font-bold text-3xl sm:text-4xl text-[#171717]">24/7</div>
                        <div class="mt-1.5 text-sm font-bold text-[#171717]">Dedicated Support</div>
                        <p class="mt-1 text-xs text-[#777777]">Responsive care for every meal and milestone</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- =========================================================
             OUR ECOSYSTEM (CUSTOMERS / RESTAURANTS / RIDERS)
        ========================================================== --}}
        <section class="py-12 sm:py-18 bg-white border-y border-[#ECE8DE]">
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
                            Fast Delivery, Happy Moments — Every Day.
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
