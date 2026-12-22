@php
    $supportEmail = $contact['contact_email'] ?? 'hello@example.test';
    $supportPhone = $contact['contact_phone'] ?? '+95 9 000 000 000';
    $supportAddress = $contact['contact_address'] ?? 'Yangon, Myanmar';
    $pageTitle = $data['title'] ?? "Have Questions? We're Here to Help!";
    $pageContent = $data['content'] ?? "Whether you're a hungry customer, a local restaurant owner, or a delivery partner, our friendly support team is ready to assist.";
    $dbFaqs = collect($data['faqs'] ?? [])->map(fn ($f) => ['q' => $f['question'], 'a' => $f['answer']])->all();
    $faqs = ! empty($dbFaqs) ? $dbFaqs : [
        [
            'q' => 'Can I browse restaurants on HuHu without creating an account?',
            'a' => 'Yes! Our public restaurant directory is open to everyone so you can explore approved local kitchens and view their details before signing up.',
        ],
        [
            'q' => 'How do I register my restaurant as a HuHu partner?',
            'a' => 'Click "Sign Up" in the navigation bar, select the Restaurant role, and follow the onboarding steps. Every restaurant profile is reviewed to maintain quality and trust.',
        ],
        [
            'q' => 'How can I become a HuHu delivery rider?',
            'a' => 'Start from "Sign Up" and choose the Delivery Biker role. Once verified, you can manage your availability and accept delivery requests in your area.',
        ],
        [
            'q' => 'How quickly does the HuHu support team respond?',
            'a' => 'Our support desk operates 24/7 for urgent delivery issues and typically replies to general inquiries and partnership messages within one business day.',
        ],
    ];
@endphp

<x-public-layout :title="($data['title'] ?? 'Contact Us') . ' — ' . ($contact['site_name'] ?? 'HuHu Food Delivery')" active-nav="contact">
    <style>
        .huhu-3d-stage {
            perspective: 1400px;
        }

        .huhu-3d-card {
            transform-style: preserve-3d;
            will-change: transform;
            transition: transform 220ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 260ms ease;
        }

        .huhu-3d-card.is-resting {
            animation: huhu-card-float 6s ease-in-out infinite;
        }

        .huhu-3d-depth-sm {
            transform: translateZ(18px);
        }

        .huhu-3d-depth-md {
            transform: translateZ(32px);
        }

        .huhu-3d-depth-lg {
            transform: translateZ(48px);
        }

        .huhu-channel-card {
            transition: transform 260ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 260ms ease, border-color 220ms ease;
        }

        .huhu-channel-card:hover {
            transform: translateY(-4px);
        }

        @keyframes huhu-card-float {
            0%, 100% {
                transform: rotateX(0.8deg) rotateY(-1deg) translateY(0px);
            }
            50% {
                transform: rotateX(-0.8deg) rotateY(1deg) translateY(-6px);
            }
        }

        @keyframes huhu-orb-drift {
            0%, 100% {
                transform: translate3d(0, 0, 0) scale(1);
            }
            50% {
                transform: translate3d(10px, -12px, 0) scale(1.06);
            }
        }

        .huhu-orb-drift {
            animation: huhu-orb-drift 7s ease-in-out infinite;
        }

        @media (prefers-reduced-motion: reduce) {
            .huhu-3d-card,
            .huhu-3d-card.is-resting,
            .huhu-orb-drift,
            .huhu-channel-card {
                animation: none !important;
                transform: none !important;
                transition: none !important;
            }
        }
    </style>

    {{-- =========================================================
         CONTACT HERO SECTION (#contact)
    ========================================================== --}}
    <section id="contact" class="relative overflow-hidden bg-[#FFD900] scroll-mt-24">
        {{-- Modern geometric & subtle dot backdrop --}}
        <div
            class="pointer-events-none absolute inset-0 opacity-20"
            style="background-image: radial-gradient(#171717 1px, transparent 1px); background-size: 22px 22px;"
            aria-hidden="true"
        ></div>
        <div class="pointer-events-none absolute -top-24 -right-20 w-80 h-80 rounded-full bg-[#FFC400]/80 blur-[2px]"></div>
        <div class="pointer-events-none absolute -bottom-24 left-6 w-72 h-72 rounded-full bg-[#FFC400]/75"></div>
        <span class="pointer-events-none absolute top-14 left-12 w-3.5 h-3.5 rounded-full bg-[#FF665F] huhu-float-slow"></span>
        <span class="pointer-events-none absolute bottom-20 right-16 w-4 h-4 rounded-md rotate-12 bg-[#171717]/15 hidden sm:block"></span>

        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 pt-12 pb-16 sm:pt-16 sm:pb-22">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-8">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/95 border border-[#171717]/10 px-4 py-1.5 text-xs font-extrabold text-[#171717] shadow-sm mb-4">
                        <span class="relative flex h-2.5 w-2.5">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#FF665F] opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#FF665F]"></span>
                        </span>
                        <span>Contact HuHu Support</span>
                    </span>

                    <h1 class="font-display font-bold text-4xl sm:text-5xl lg:text-[3.25rem] leading-[1.08] tracking-tight text-[#171717]">
                        {{ $pageTitle }}
                    </h1>

                    <p class="mt-4 text-base sm:text-lg text-[#171717]/80 leading-relaxed font-medium">
                        {{ $pageContent }}
                    </p>
                </div>

                {{-- Hero Quick-Stat Pills --}}
                <div class="grid grid-cols-2 sm:flex items-center gap-3 shrink-0">
                    <div class="rounded-2xl bg-[#171717] text-white px-4 py-3 shadow-huhu-btn">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#FFD900]">Availability</div>
                        <div class="font-display font-bold text-lg mt-0.5">24 / 7 Live</div>
                    </div>
                    <div class="rounded-2xl bg-white/95 border border-[#171717]/10 text-[#171717] px-4 py-3 shadow-sm">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#777777]">Channels</div>
                        <div class="font-display font-bold text-lg mt-0.5">Email &bull; Phone</div>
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
         SUPPORT CHANNELS + 3D INTERACTIVE INQUIRY COMPOSER
    ========================================================== --}}
    <section class="relative py-12 sm:py-20 overflow-hidden bg-[#FFFDF8]">
        {{-- Ambient background accents --}}
        <div class="pointer-events-none absolute top-16 -left-24 w-72 h-72 rounded-full bg-[#FFD900]/15 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute bottom-10 -right-24 w-80 h-80 rounded-full bg-[#FF665F]/10 blur-3xl" aria-hidden="true"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
                {{-- Left: Direct Support Channels (Modern Bento Stack) --}}
                <div class="lg:col-span-5 space-y-5" x-data="{ copied: '' }">
                    <div class="mb-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#171717]">
                            Direct Channels
                        </span>
                        <h2 class="mt-2 font-display font-bold text-2xl sm:text-3xl text-[#171717] tracking-tight">
                            Reach the right desk fast
                        </h2>
                    </div>

                    {{-- Customer Care Email Card --}}
                    <div class="huhu-channel-card group relative rounded-[26px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm hover:shadow-huhu-soft">
                        <div class="flex items-start justify-between gap-4">
                            <span class="w-12 h-12 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center shrink-0 group-hover:scale-105 group-hover:bg-[#FFD900] transition-all">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                            </span>
                            <span class="rounded-full bg-[#FFFDF8] border border-[#ECE8DE] px-2.5 py-1 text-[11px] font-bold text-[#777777]">
                                Email Desk
                            </span>
                        </div>

                        <h3 class="mt-4 font-display font-bold text-xl text-[#171717]">Customer Care</h3>
                        <p class="mt-1 text-sm text-[#777777] leading-relaxed">
                            Order assistance, account questions, or general feedback.
                        </p>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] group-hover:border-[#FFD900]/70 px-4 py-3 transition-colors">
                            <a href="mailto:{{ $supportEmail }}" class="text-sm font-bold text-[#171717] hover:text-[#FF665F] transition-colors break-all">
                                {{ $supportEmail }}
                            </a>
                            <button
                                type="button"
                                @click="navigator.clipboard?.writeText(@js($supportEmail)); copied = 'support'; setTimeout(() => copied = '', 2000)"
                                class="text-xs font-extrabold text-[#171717] bg-[#FFFBE6] hover:bg-[#FFD900] border border-[#FFD900]/60 px-3 py-1.5 rounded-xl transition-all active:scale-95"
                                x-text="copied === 'support' ? 'Copied!' : 'Copy'"
                            ></button>
                        </div>
                    </div>

                    {{-- Phone & Office Card --}}
                    <div class="huhu-channel-card group relative rounded-[26px] bg-white border border-[#ECE8DE] hover:border-[#FFD900] p-6 shadow-sm hover:shadow-huhu-soft">
                        <div class="flex items-start justify-between gap-4">
                            <span class="w-12 h-12 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center shrink-0 group-hover:scale-105 group-hover:bg-[#FFD900] transition-all">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                            </span>
                            <span class="rounded-full bg-[#FFFDF8] border border-[#ECE8DE] px-2.5 py-1 text-[11px] font-bold text-[#777777]">
                                Hotline &amp; HQ
                            </span>
                        </div>

                        <h3 class="mt-4 font-display font-bold text-xl text-[#171717]">Phone &amp; Office</h3>
                        <p class="mt-1 text-sm text-[#777777] leading-relaxed">
                            {{ $supportAddress }}
                        </p>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] group-hover:border-[#FFD900]/70 px-4 py-3 transition-colors">
                            <a href="tel:{{ $supportPhone }}" class="text-sm font-bold text-[#171717] hover:text-[#FF665F] transition-colors break-all">
                                {{ $supportPhone }}
                            </a>
                            <button
                                type="button"
                                @click="navigator.clipboard?.writeText(@js($supportPhone)); copied = 'phone'; setTimeout(() => copied = '', 2000)"
                                class="text-xs font-extrabold text-[#171717] bg-[#FFFBE6] hover:bg-[#FFD900] border border-[#FFD900]/60 px-3 py-1.5 rounded-xl transition-all active:scale-95"
                                x-text="copied === 'phone' ? 'Copied!' : 'Copy'"
                            ></button>
                        </div>
                    </div>

                    {{-- Dark Support Hours Bento Card --}}
                    <div class="huhu-channel-card relative overflow-hidden rounded-[26px] bg-[#171717] text-white p-6 shadow-huhu-soft">
                        <div class="pointer-events-none absolute -right-8 -bottom-8 w-32 h-32 rounded-full bg-[#FFD900]/15"></div>
                        <div class="relative flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3.5">
                                <span class="w-11 h-11 rounded-2xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </span>
                                <div>
                                    <div class="font-display font-bold text-lg">Support Hours</div>
                                    <div class="text-xs text-white/75">Daily Support &bull; 24/7 Availability</div>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-[11px] font-bold text-[#FFD900]">
                                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                Online
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Right: 3D Mouse-Reactive Client-Side Validated Email Inquiry Composer --}}
                <div
                    class="lg:col-span-7 huhu-3d-stage"
                    x-data="{
                        name: '',
                        email: '',
                        topic: 'Customer Support',
                        message: '',
                        errors: {},
                        readyMailto: '',
                        tiltX: 0,
                        tiltY: 0,
                        glareX: 50,
                        glareY: 50,
                        hovering: false,
                        focused: false,
                        handleMove(e) {
                            const rect = $refs.tiltCard.getBoundingClientRect();
                            const x = (e.clientX - rect.left) / rect.width;
                            const y = (e.clientY - rect.top) / rect.height;
                            const factor = this.focused ? 3.5 : 8;
                            this.tiltY = Number(((x - 0.5) * factor * 2).toFixed(2));
                            this.tiltX = Number(((0.5 - y) * factor * 2).toFixed(2));
                            this.glareX = Math.round(x * 100);
                            this.glareY = Math.round(y * 100);
                        },
                        handleEnter() {
                            this.hovering = true;
                        },
                        handleLeave() {
                            this.hovering = false;
                            this.tiltX = 0;
                            this.tiltY = 0;
                            this.glareX = 50;
                            this.glareY = 50;
                        },
                        submitInquiry() {
                            this.errors = {};
                            this.readyMailto = '';
                            if (!this.name.trim()) this.errors.name = 'Please enter your name.';
                            if (!this.email.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.email.trim())) {
                                this.errors.email = 'Please enter a valid email address.';
                            }
                            if (this.message.trim().length < 10) {
                                this.errors.message = 'Please enter a message of at least 10 characters.';
                            }
                            if (Object.keys(this.errors).length > 0) return;

                            const recipient = @js($supportEmail);
                            const subject = `[HuHu ${this.topic}] Message from ${this.name.trim()}`;
                            const body = `Name: ${this.name.trim()}\nEmail: ${this.email.trim()}\nTopic: ${this.topic}\n\n${this.message.trim()}`;
                            this.readyMailto = `mailto:${recipient}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
                        }
                    }"
                >
                    <div
                        x-ref="tiltCard"
                        @mouseenter="handleEnter()"
                        @mousemove="handleMove($event)"
                        @mouseleave="handleLeave()"
                        @focusin="focused = true"
                        @focusout="focused = false"
                        :class="{ 'is-resting': !hovering && !focused }"
                        :style="hovering ? `transform: rotateX(${tiltX}deg) rotateY(${tiltY}deg) scale3d(1.012, 1.012, 1.012)` : ''"
                        class="huhu-3d-card relative rounded-[32px] bg-white border-2 border-[#ECE8DE] hover:border-[#FFD900] p-7 sm:p-10 shadow-huhu-card"
                    >
                        {{-- 3D Offset Backplate Shadow / Rim --}}
                        <div
                            class="pointer-events-none absolute -inset-2 -z-10 rounded-[36px] bg-gradient-to-br from-[#FFD900]/35 via-[#FF665F]/15 to-[#171717]/10 blur-md opacity-70 transition-opacity duration-300"
                            :class="hovering ? 'opacity-100' : 'opacity-45'"
                            aria-hidden="true"
                        ></div>

                        {{-- Dynamic Mouse-Following Spotlight Glare --}}
                        <div
                            class="pointer-events-none absolute inset-0 rounded-[30px] transition-opacity duration-300"
                            :class="hovering ? 'opacity-100' : 'opacity-0'"
                            :style="`background: radial-gradient(circle 280px at ${glareX}% ${glareY}%, rgba(255, 217, 0, 0.18), transparent 72%);`"
                            aria-hidden="true"
                        ></div>

                        {{-- Floating 3D Corner Accent --}}
                        <div
                            class="pointer-events-none absolute -top-4 -right-4 hidden sm:flex items-center gap-1.5 rounded-2xl bg-[#171717] text-white px-3.5 py-2 text-xs font-extrabold shadow-huhu-btn huhu-3d-depth-lg"
                            aria-hidden="true"
                        >
                            <span class="w-2 h-2 rounded-full bg-[#FFD900]"></span>
                            <span>Interactive 3D Composer</span>
                        </div>

                        <div class="relative huhu-3d-depth-sm">
                            <div class="flex items-center gap-1.5 mb-4" aria-hidden="true">
                                <span class="h-1.5 w-12 rounded-full bg-[#FFD900]"></span>
                                <span class="h-1.5 w-4 rounded-full bg-[#FF665F]"></span>
                                <span class="h-1.5 w-2 rounded-full bg-[#171717]/20"></span>
                            </div>

                            <h2 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">Send Us a Message</h2>
                            <p class="mt-1.5 text-sm text-[#777777]">
                                Fill in the details below to prepare a structured email directly to the right HuHu support desk.
                            </p>
                        </div>

                        <form @submit.prevent="submitInquiry()" class="relative mt-6 space-y-4 huhu-3d-depth-md" novalidate>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="group">
                                    <label for="contact-name" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">
                                        Full Name
                                    </label>
                                    <input
                                        id="contact-name"
                                        type="text"
                                        x-model="name"
                                        placeholder="Your name"
                                        class="block w-full px-4 py-3.5 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717]/40 focus:bg-white focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] text-sm text-[#171717] shadow-xs transition-all"
                                    />
                                    <p x-show="errors.name" x-cloak class="mt-1 text-xs font-semibold text-[#FF665F]" x-text="errors.name"></p>
                                </div>

                                <div class="group">
                                    <label for="contact-email" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">
                                        Email Address
                                    </label>
                                    <input
                                        id="contact-email"
                                        type="email"
                                        x-model="email"
                                        placeholder="you@example.com"
                                        class="block w-full px-4 py-3.5 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717]/40 focus:bg-white focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] text-sm text-[#171717] shadow-xs transition-all"
                                    />
                                    <p x-show="errors.email" x-cloak class="mt-1 text-xs font-semibold text-[#FF665F]" x-text="errors.email"></p>
                                </div>
                            </div>

                            <div>
                                <label for="contact-topic" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">
                                    Inquiry Topic
                                </label>
                                <select
                                    id="contact-topic"
                                    x-model="topic"
                                    class="block w-full px-4 py-3.5 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717]/40 focus:bg-white focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] text-sm text-[#171717] shadow-xs transition-all"
                                >
                                    <option value="Customer Support">Customer Support</option>
                                    <option value="Restaurant Partnership">Restaurant Partnership</option>
                                    <option value="Delivery Partner Inquiry">Delivery Partner Inquiry</option>
                                </select>
                            </div>

                            <div>
                                <label for="contact-message" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">
                                    Message
                                </label>
                                <textarea
                                    id="contact-message"
                                    rows="4"
                                    x-model="message"
                                    placeholder="Tell us how we can help..."
                                    class="block w-full px-4 py-3.5 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#171717]/40 focus:bg-white focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] text-sm text-[#171717] shadow-xs transition-all"
                                ></textarea>
                                <p x-show="errors.message" x-cloak class="mt-1 text-xs font-semibold text-[#FF665F]" x-text="errors.message"></p>
                            </div>

                            <div class="pt-2 flex flex-wrap items-center justify-between gap-3">
                                <button
                                    type="submit"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm px-7 py-3.5 shadow-huhu-btn hover:-translate-y-0.5 active:translate-y-0 transition-all"
                                >
                                    <span>Prepare Support Email</span>
                                    <span class="text-[#FFD900]" aria-hidden="true">&rarr;</span>
                                </button>
                                <span class="text-xs text-[#777777] font-medium">
                                    Opens pre-filled in your mail client
                                </span>
                            </div>
                        </form>

                        {{-- Ready-to-Send Confirmation Banner --}}
                        <div
                            x-show="readyMailto"
                            x-cloak
                            role="status"
                            class="relative mt-6 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 huhu-3d-depth-lg"
                        >
                            <div>
                                <div class="font-display font-bold text-base text-[#171717]">Your inquiry is ready to send!</div>
                                <p class="mt-0.5 text-xs text-[#171717]/75">
                                    Open your email app with all fields pre-filled to send directly to HuHu support.
                                </p>
                            </div>
                            <a
                                :href="readyMailto"
                                class="shrink-0 inline-flex items-center justify-center gap-2 rounded-xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-xs px-5 py-2.5 transition-all"
                            >
                                <span>Open Email App</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
         FREQUENTLY ASKED QUESTIONS
    ========================================================== --}}
    <section class="py-12 sm:py-16 bg-white border-t border-[#ECE8DE]">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-10">
            <div class="text-center mb-10">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFFBE6] border border-[#FFD900] px-3.5 py-1 text-xs font-bold text-[#171717] mb-3">
                    Quick Answers
                </span>
                <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#171717] tracking-tight">
                    Frequently Asked Questions
                </h2>
            </div>

            <div class="space-y-3" x-data="{ openIndex: 0 }">
                @foreach ($faqs as $idx => $faq)
                    <div
                        class="rounded-2xl bg-[#FFFDF8] border transition-colors overflow-hidden"
                        :class="openIndex === {{ $idx }} ? 'border-[#FFD900] shadow-sm' : 'border-[#ECE8DE]'"
                    >
                        <button
                            type="button"
                            @click="openIndex = openIndex === {{ $idx }} ? null : {{ $idx }}"
                            :aria-expanded="(openIndex === {{ $idx }}).toString()"
                            class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 font-display font-bold text-base sm:text-lg text-[#171717] hover:bg-[#FFFBE6]/60 transition-colors"
                        >
                            <span class="flex items-center gap-3">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-[#FFFBE6] border border-[#FFD900] text-xs font-extrabold text-[#171717] shrink-0">
                                    {{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}
                                </span>
                                <span>{{ $faq['q'] }}</span>
                            </span>
                            <svg
                                class="w-5 h-5 text-[#171717] shrink-0 transition-transform duration-200"
                                :class="openIndex === {{ $idx }} ? 'rotate-180' : ''"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2.2"
                                aria-hidden="true"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div
                            x-show="openIndex === {{ $idx }}"
                            x-cloak
                            class="px-6 pb-5 text-sm text-[#777777] leading-relaxed border-t border-[#ECE8DE]/70 pt-3"
                        >
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</x-public-layout>
