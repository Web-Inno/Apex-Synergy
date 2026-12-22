@php
    $pageTitle = $data['title'] ?? 'Connecting Neighborhoods Through Great Food';
    $pageContent = $data['content'] ?? 'HuHu brings customers, verified local restaurants, and dedicated delivery riders together on one simple, reliable platform built for everyday happiness.';
    $aboutFaqs = $data['faqs'] ?? [];
@endphp

<x-public-layout :title="($pageTitle ?? 'About Us') . ' — ' . ($site['site_name'] ?? 'HuHu Food Delivery')" active-nav="about">
    <style>
        .huhu-about-stage {
            perspective: 1300px;
        }

        .huhu-about-3d {
            transform-style: preserve-3d;
            will-change: transform;
            transition: transform 240ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 260ms ease;
        }

        .huhu-about-3d.is-resting {
            animation: huhu-about-float 6s ease-in-out infinite;
        }

        .huhu-about-depth {
            transform: translateZ(28px);
        }

        .huhu-bento-card {
            transition: transform 260ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 260ms ease, border-color 220ms ease;
        }

        .huhu-bento-card:hover {
            transform: translateY(-6px);
        }

        @keyframes huhu-about-float {
            0%, 100% {
                transform: rotateX(1deg) rotateY(-1.5deg) translateY(0px);
            }
            50% {
                transform: rotateX(-1deg) rotateY(1.5deg) translateY(-8px);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .huhu-about-3d,
            .huhu-about-3d.is-resting,
            .huhu-bento-card {
                animation: none !important;
                transform: none !important;
                transition: none !important;
            }
        }
    </style>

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
            {{-- Subtle dot-grid & geometric accents --}}
            <div
                class="pointer-events-none absolute inset-0 opacity-20"
                style="background-image: radial-gradient(#171717 1px, transparent 1px); background-size: 22px 22px;"
                aria-hidden="true"
            ></div>
            <div class="pointer-events-none absolute -top-24 -left-24 w-80 h-80 rounded-full bg-[#FFC400]/80"></div>
            <div class="pointer-events-none absolute -bottom-28 right-8 w-80 h-80 rounded-full bg-[#FFC400]/85"></div>
            <span class="pointer-events-none absolute top-14 right-14 w-4 h-4 rounded-full bg-[#FF665F] huhu-float-slow"></span>
            <span class="pointer-events-none absolute bottom-20 left-12 w-3.5 h-3.5 rounded-md rotate-12 bg-[#171717]/15 hidden sm:block"></span>

            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 pt-12 pb-16 sm:py-20">
                <div class="grid grid-cols-1 lg:grid-cols-12 items-center gap-12">
                    <div class="lg:col-span-7 text-center lg:text-left">
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/95 border border-[#171717]/10 px-4 py-1.5 text-xs font-extrabold text-[#171717] shadow-sm mb-5">
                            <span class="relative flex h-2.5 w-2.5">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#FF665F] opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#FF665F]"></span>
                            </span>
                            <span>About HuHu Food Ordering</span>
                        </span>

                        <h1 class="font-display font-bold text-4xl sm:text-5xl lg:text-[3.35rem] leading-[1.08] tracking-tight text-[#171717]">
                            {{ $pageTitle }}
                        </h1>

                        <p class="mt-4 text-base sm:text-lg text-[#171717]/80 max-w-xl mx-auto lg:mx-0 leading-relaxed font-medium">
                            {{ $pageContent }}
                        </p>

                        <div class="mt-8 flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3.5">
                            <a
                                href="{{ route('restaurants.index') }}"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm sm:text-base px-7 py-3.5 shadow-huhu-btn hover:-translate-y-0.5 transition-all"
                            >
                                <span>Explore Restaurants</span>
                                <span class="text-[#FFD900]" aria-hidden="true">&rarr;</span>
                            </a>
                            <a
                                href="{{ route('contact') }}#contact"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-white/95 hover:bg-white text-[#171717] font-bold text-sm sm:text-base px-7 py-3.5 shadow-sm hover:-translate-y-0.5 transition-all"
                            >
                                <span>Contact Our Team</span>
                            </a>
                        </div>

                        <div class="mt-7 pt-6 border-t border-[#171717]/10 flex flex-wrap items-center justify-center lg:justify-start gap-x-6 gap-y-2.5 text-xs font-bold text-[#171717]/85">
                            <span class="inline-flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                Verified Local Kitchens
                            </span>
                            <span class="inline-flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                                Live Rider Dispatch
                            </span>
                            <span class="inline-flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-[#171717]"></span>
                                24/7 Care
                            </span>
                        </div>
                    </div>

                    {{-- Interactive 3D Mascot Showcase (Seamless Circular Halo) --}}
                    <div
                        class="lg:col-span-5 flex items-center justify-center huhu-about-stage py-4"
                        x-data="{
                            tiltX: 0,
                            tiltY: 0,
                            hovering: false,
                            onMove(e) {
                                const r = $refs.mascotCard.getBoundingClientRect();
                                const x = (e.clientX - r.left) / r.width;
                                const y = (e.clientY - r.top) / r.height;
                                this.tiltY = Number(((x - 0.5) * 16).toFixed(2));
                                this.tiltX = Number(((0.5 - y) * 16).toFixed(2));
                            },
                            onLeave() {
                                this.hovering = false;
                                this.tiltX = 0;
                                this.tiltY = 0;
                            }
                        }"
                    >
                        <div
                            x-ref="mascotCard"
                            @mouseenter="hovering = true"
                            @mousemove="onMove($event)"
                            @mouseleave="onLeave()"
                            :class="{ 'is-resting': !hovering }"
                            :style="hovering ? `transform: rotateX(${tiltX}deg) rotateY(${tiltY}deg) scale3d(1.03, 1.03, 1.03)` : ''"
                            class="huhu-about-3d relative flex items-center justify-center rounded-full p-3"
                        >
                            {{-- Soft circular ambient glow behind mascot --}}
                            <div class="pointer-events-none absolute inset-0 rounded-full bg-white/40 blur-2xl scale-95" aria-hidden="true"></div>

                            <div class="relative huhu-about-depth">
                                <x-delivery-rider-mascot variant="circle-lg" />
                            </div>

                            <div class="pointer-events-none absolute top-3 -left-2 rounded-2xl bg-[#171717] text-white px-3.5 py-2 text-xs font-extrabold shadow-huhu-btn huhu-about-depth hidden sm:flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-[#FFD900]"></span>
                                <span>Built for Speed</span>
                            </div>

                            <div class="pointer-events-none absolute bottom-3 -right-2 rounded-2xl bg-white border border-[#ECE8DE] text-[#171717] px-3.5 py-2 text-xs font-extrabold shadow-huhu-soft huhu-about-depth hidden sm:flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                                <span>Neighborhood First</span>
                            </div>
                        </div>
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
             LIVE PLATFORM SNAPSHOT (MODERN BENTO STATS)
        ========================================================== --}}
        <section class="relative py-12 sm:py-16 bg-[#FFFDF8]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <div class="huhu-bento-card group rounded-[28px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-7 shadow-sm hover:shadow-huhu-soft flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-3">
                            <span class="w-11 h-11 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center group-hover:bg-[#FFD900] transition-colors">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M5 10v10h14V10M9 21v-6h6v6M4 10l1.5-5h13L20 10"/>
                                </svg>
                            </span>
                            <span class="rounded-full bg-[#FFFBE6] px-2.5 py-1 text-[11px] font-bold text-[#171717]">Live Count</span>
                        </div>
                        <div class="mt-5">
                            <div class="font-display font-bold text-3xl sm:text-4xl text-[#171717]">
                                <span x-show="loading" class="inline-block w-16 h-9 bg-[#FFFBE6] rounded-xl animate-pulse align-middle"></span>
                                <span x-show="!loading" x-cloak x-text="approvedCount !== null ? approvedCount : 'Growing'"></span>
                            </div>
                            <div class="mt-1.5 text-sm font-bold text-[#171717]">Approved Restaurants</div>
                            <p class="mt-1 text-xs text-[#777777]">Verified partner kitchens listed live on HuHu</p>
                        </div>
                    </div>

                    <div class="huhu-bento-card group rounded-[28px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-7 shadow-sm hover:shadow-huhu-soft flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-3">
                            <span class="w-11 h-11 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center group-hover:bg-[#FFD900] transition-colors">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.36-1.86M17 20H7m10 0v-2c0-.66-.13-1.3-.36-1.86M7 20H2v-2a3 3 0 015.36-1.86M7 20v-2c0-.66.13-1.3.36-1.86M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </span>
                            <span class="rounded-full bg-[#FFFDF8] border border-[#ECE8DE] px-2.5 py-1 text-[11px] font-bold text-[#777777]">Ecosystem</span>
                        </div>
                        <div class="mt-5">
                            <div class="font-display font-bold text-3xl sm:text-4xl text-[#171717]">3 Roles</div>
                            <div class="mt-1.5 text-sm font-bold text-[#171717]">One Connected Ecosystem</div>
                            <p class="mt-1 text-xs text-[#777777]">Customers, restaurant partners, and delivery riders</p>
                        </div>
                    </div>

                    <div class="huhu-bento-card group relative overflow-hidden rounded-[28px] bg-[#171717] text-white p-7 shadow-huhu-soft flex flex-col justify-between">
                        <div class="pointer-events-none absolute -right-8 -top-8 w-28 h-28 rounded-full bg-[#FFD900]/15"></div>
                        <div class="relative flex items-center justify-between gap-3">
                            <span class="w-11 h-11 rounded-2xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[11px] font-bold text-[#FFD900]">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                Always On
                            </span>
                        </div>
                        <div class="relative mt-5">
                            <div class="font-display font-bold text-3xl sm:text-4xl text-white">24/7</div>
                            <div class="mt-1.5 text-sm font-bold text-[#FFD900]">Dedicated Support</div>
                            <p class="mt-1 text-xs text-white/75">Responsive care for every meal and milestone</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- =========================================================
             OUR ECOSYSTEM (CUSTOMERS / RESTAURANTS / RIDERS)
        ========================================================== --}}
        <section class="relative py-14 sm:py-20 bg-white border-y border-[#ECE8DE] overflow-hidden">
            <div class="pointer-events-none absolute top-0 right-0 w-96 h-96 rounded-full bg-[#FFD900]/10 blur-3xl" aria-hidden="true"></div>

            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                <div class="text-center max-w-2xl mx-auto mb-12">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3.5 py-1 text-xs font-extrabold text-[#171717] mb-3">
                        <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                        Who We Serve
                    </span>
                    <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight">
                        Built for Every Part of the Delivery Journey
                    </h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    {{-- Customers --}}
                    <div class="huhu-bento-card group relative rounded-[28px] bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900] p-7 shadow-sm hover:shadow-huhu-card flex flex-col justify-between overflow-hidden">
                        <span class="pointer-events-none absolute top-5 right-6 font-display font-bold text-4xl text-[#171717]/5 group-hover:text-[#FFD900]/45 transition-colors">01</span>
                        <div>
                            <div class="w-20 h-20 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-2.5 mb-5 flex items-center justify-center group-hover:scale-105 group-hover:-rotate-3 transition-transform">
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
                        <div class="mt-6 pt-4 border-t border-[#ECE8DE]">
                            <a href="{{ route('restaurants.index') }}" class="text-sm font-extrabold text-[#171717] hover:text-[#FF665F] inline-flex items-center gap-1.5 transition-colors">
                                <span>Browse Restaurants</span>
                                <span class="transition-transform group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </div>

                    {{-- Restaurants --}}
                    <div class="huhu-bento-card group relative rounded-[28px] bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900] p-7 shadow-sm hover:shadow-huhu-card flex flex-col justify-between overflow-hidden">
                        <span class="pointer-events-none absolute top-5 right-6 font-display font-bold text-4xl text-[#171717]/5 group-hover:text-[#FFD900]/45 transition-colors">02</span>
                        <div>
                            <div class="w-20 h-20 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-2.5 mb-5 flex items-center justify-center group-hover:scale-105 group-hover:rotate-3 transition-transform">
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
                        <div class="mt-6 pt-4 border-t border-[#ECE8DE]">
                            <a
                                href="{{ route('home') }}#choose-role"
                                onclick="try { sessionStorage.setItem('huhu_selected_role', 'restaurant'); } catch (e) {}"
                                class="text-sm font-extrabold text-[#171717] hover:text-[#FF665F] inline-flex items-center gap-1.5 transition-colors"
                            >
                                <span>Partner With HuHu</span>
                                <span class="transition-transform group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </div>

                    {{-- Delivery Riders --}}
                    <div class="huhu-bento-card group relative rounded-[28px] bg-[#FFFDF8] border border-[#ECE8DE] hover:border-[#FFD900] p-7 shadow-sm hover:shadow-huhu-card flex flex-col justify-between overflow-hidden">
                        <span class="pointer-events-none absolute top-5 right-6 font-display font-bold text-4xl text-[#171717]/5 group-hover:text-[#FFD900]/45 transition-colors">03</span>
                        <div>
                            <div class="w-20 h-20 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-2.5 mb-5 flex items-center justify-center group-hover:scale-105 group-hover:-rotate-3 transition-transform">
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
                        <div class="mt-6 pt-4 border-t border-[#ECE8DE]">
                            <a
                                href="{{ route('home') }}#choose-role"
                                onclick="try { sessionStorage.setItem('huhu_selected_role', 'delivery_biker'); } catch (e) {}"
                                class="text-sm font-extrabold text-[#171717] hover:text-[#FF665F] inline-flex items-center gap-1.5 transition-colors"
                            >
                                <span>Ride With HuHu</span>
                                <span class="transition-transform group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Connected Journey Strip --}}
                <div class="mt-10 rounded-[26px] bg-[#FFFDF8] border border-[#ECE8DE] p-6 sm:p-8">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-center">
                        <div class="flex items-center gap-4">
                            <span class="w-10 h-10 rounded-xl bg-[#FFD900] text-[#171717] font-display font-bold text-base inline-flex items-center justify-center shrink-0">1</span>
                            <div>
                                <div class="font-display font-bold text-base text-[#171717]">Order in Seconds</div>
                                <div class="text-xs text-[#777777]">Browse nearby approved branches &amp; menus</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="w-10 h-10 rounded-xl bg-[#FF665F] text-white font-display font-bold text-base inline-flex items-center justify-center shrink-0">2</span>
                            <div>
                                <div class="font-display font-bold text-base text-[#171717]">Prepared Fresh</div>
                                <div class="text-xs text-[#777777]">Kitchens accept &amp; track preparation live</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="w-10 h-10 rounded-xl bg-[#171717] text-[#FFD900] font-display font-bold text-base inline-flex items-center justify-center shrink-0">3</span>
                            <div>
                                <div class="font-display font-bold text-base text-[#171717]">Delivered to Door</div>
                                <div class="text-xs text-[#777777]">Verified riders bring meals fast &amp; safely</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- =========================================================
             OUR VALUES & CTA
        ========================================================== --}}
        <section class="py-14 sm:py-20 bg-[#FFFDF8]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
                <div class="rounded-[32px] bg-[#171717] text-white p-8 sm:p-12 lg:p-14 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-8 relative overflow-hidden shadow-huhu-card">
                    <div
                        class="pointer-events-none absolute inset-0 opacity-10"
                        style="background-image: radial-gradient(#FFD900 1px, transparent 1px); background-size: 20px 20px;"
                        aria-hidden="true"
                    ></div>
                    <div class="pointer-events-none absolute -top-16 -right-16 w-64 h-64 rounded-full bg-[#FFD900]/20 blur-xl"></div>
                    <div class="pointer-events-none absolute -bottom-16 left-1/3 w-52 h-52 rounded-full bg-[#FF665F]/15 blur-xl"></div>

                    <div class="relative z-10 max-w-xl">
                        <span class="inline-flex items-center gap-2 rounded-full bg-[#FFD900] text-[#171717] font-extrabold text-xs px-3.5 py-1 mb-4">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#FF665F]"></span>
                            Join the HuHu Community
                        </span>
                        <h2 class="font-display font-bold text-3xl sm:text-4xl leading-tight">
                            Fast Delivery, Happy Moments — Every Day.
                        </h2>
                        <p class="mt-3 text-sm sm:text-base text-white/75 leading-relaxed">
                            Ready to discover your next meal or grow your business with us? Start exploring our approved partner directory or get in touch with our team.
                        </p>
                    </div>

                    <div class="relative z-10 flex flex-col sm:flex-row gap-3 w-full lg:w-auto shrink-0">
                        <a
                            href="{{ route('restaurants.index') }}"
                            class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] font-extrabold text-sm px-6 py-3.5 shadow-sm hover:-translate-y-0.5 transition-all"
                        >
                            <span>Browse Restaurants</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        <a
                            href="{{ route('contact') }}#contact"
                            class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white/10 hover:bg-white/20 border border-white/20 text-white font-bold text-sm px-6 py-3.5 hover:-translate-y-0.5 transition-all"
                        >
                            <span>Get in Touch</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-public-layout>
