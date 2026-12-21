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
    {{-- =========================================================
         CONTACT HERO SECTION (#contact)
    ========================================================== --}}
    <section id="contact" class="relative overflow-hidden bg-[#FFD900] scroll-mt-24">
        <div class="pointer-events-none absolute -top-20 -right-20 w-72 h-72 rounded-full bg-[#FFC400]/75"></div>
        <div class="pointer-events-none absolute -bottom-24 left-8 w-64 h-64 rounded-full bg-[#FFC400]/70"></div>
        <span class="pointer-events-none absolute top-14 left-12 w-3.5 h-3.5 rounded-full bg-[#FF665F] huhu-float-slow"></span>

        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 pt-12 pb-16 sm:pt-14 sm:pb-20">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/90 px-4 py-1.5 text-xs font-bold text-[#171717] shadow-sm mb-4">
                    <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                    <span>Contact HuHu Support</span>
                </span>

                <h1 class="font-display font-bold text-4xl sm:text-5xl leading-tight tracking-tight text-[#171717]">
                    {{ $pageTitle }}
                </h1>

                <p class="mt-3 text-base sm:text-lg text-[#171717]/80 leading-relaxed font-medium">
                    {{ $pageContent }}
                </p>
            </div>
        </div>

        <div class="w-full overflow-hidden leading-none" aria-hidden="true">
            <svg class="relative block w-full h-8 sm:h-12 text-[#FFFDF8]" viewBox="0 0 1440 60" preserveAspectRatio="none" fill="currentColor">
                <path d="M0,45 C360,0 1080,0 1440,45 L1440,60 L0,60 Z"/>
            </svg>
        </div>
    </section>

    {{-- =========================================================
         SUPPORT CHANNELS + INTERACTIVE INQUIRY COMPOSER
    ========================================================== --}}
    <section class="py-12 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                {{-- Left: Direct Support Channels --}}
                <div class="lg:col-span-5 space-y-5" x-data="{ copied: '' }">
                    <div class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm">
                        <span class="w-11 h-11 rounded-xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center mb-4">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </span>
                        <h2 class="font-display font-bold text-xl text-[#171717]">Customer Care</h2>
                        <p class="mt-1.5 text-sm text-[#777777] leading-relaxed">
                            Order assistance, account questions, or general feedback.
                        </p>
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] px-4 py-3">
                            <a href="mailto:{{ $supportEmail }}" class="text-sm font-bold text-[#171717] hover:text-[#FF665F] transition-colors break-all">
                                {{ $supportEmail }}
                            </a>
                            <button
                                type="button"
                                @click="navigator.clipboard?.writeText(@js($supportEmail)); copied = 'support'; setTimeout(() => copied = '', 2000)"
                                class="text-xs font-bold text-[#171717] bg-[#FFFBE6] hover:bg-[#FFD900] px-2.5 py-1 rounded-lg transition-colors"
                                x-text="copied === 'support' ? 'Copied!' : 'Copy'"
                            ></button>
                        </div>
                    </div>

                    <div class="rounded-[26px] bg-white border border-[#ECE8DE] p-6 shadow-sm">
                        <span class="w-11 h-11 rounded-xl bg-[#FFFBE6] border border-[#FFD900] text-[#171717] inline-flex items-center justify-center mb-4">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                        </span>
                        <h2 class="font-display font-bold text-xl text-[#171717]">Phone &amp; Office</h2>
                        <p class="mt-1.5 text-sm text-[#777777] leading-relaxed">
                            {{ $supportAddress }}
                        </p>
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] px-4 py-3">
                            <a href="tel:{{ $supportPhone }}" class="text-sm font-bold text-[#171717] hover:text-[#FF665F] transition-colors break-all">
                                {{ $supportPhone }}
                            </a>
                            <button
                                type="button"
                                @click="navigator.clipboard?.writeText(@js($supportPhone)); copied = 'phone'; setTimeout(() => copied = '', 2000)"
                                class="text-xs font-bold text-[#171717] bg-[#FFFBE6] hover:bg-[#FFD900] px-2.5 py-1 rounded-lg transition-colors"
                                x-text="copied === 'phone' ? 'Copied!' : 'Copy'"
                            ></button>
                        </div>
                    </div>

                    <div class="rounded-[26px] bg-[#171717] text-white p-6">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 rounded-xl bg-[#FFD900] text-[#171717] inline-flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </span>
                            <div>
                                <div class="font-display font-bold text-lg">Support Hours</div>
                                <div class="text-xs text-white/75">Daily Support &bull; 24/7 Availability</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right: Client-Side Validated Email Inquiry Composer --}}
                <div
                    class="lg:col-span-7 rounded-[28px] bg-white border border-[#ECE8DE] p-7 sm:p-9 shadow-huhu-soft"
                    x-data="{
                        name: '',
                        email: '',
                        topic: 'Customer Support',
                        message: '',
                        errors: {},
                        readyMailto: '',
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
                    <div class="flex items-center gap-1.5 mb-4" aria-hidden="true">
                        <span class="h-1.5 w-10 rounded-full bg-[#FFD900]"></span>
                        <span class="h-1.5 w-3.5 rounded-full bg-[#FF665F]"></span>
                        <span class="h-1.5 w-1.5 rounded-full bg-[#171717]/20"></span>
                    </div>

                    <h2 class="font-display font-bold text-2xl sm:text-3xl text-[#171717]">Send Us a Message</h2>
                    <p class="mt-1.5 text-sm text-[#777777]">
                        Fill in the details below to prepare a structured email directly to the right HuHu support desk.
                    </p>

                    <form @submit.prevent="submitInquiry()" class="mt-6 space-y-4" novalidate>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="contact-name" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">
                                    Full Name
                                </label>
                                <input
                                    id="contact-name"
                                    type="text"
                                    x-model="name"
                                    placeholder="Your name"
                                    class="block w-full px-4 py-3.5 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] focus:bg-white focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] text-sm text-[#171717] transition-all"
                                />
                                <p x-show="errors.name" x-cloak class="mt-1 text-xs font-semibold text-[#FF665F]" x-text="errors.name"></p>
                            </div>

                            <div>
                                <label for="contact-email" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">
                                    Email Address
                                </label>
                                <input
                                    id="contact-email"
                                    type="email"
                                    x-model="email"
                                    placeholder="you@example.com"
                                    class="block w-full px-4 py-3.5 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] focus:bg-white focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] text-sm text-[#171717] transition-all"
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
                                class="block w-full px-4 py-3.5 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] focus:bg-white focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] text-sm text-[#171717] transition-all"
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
                                class="block w-full px-4 py-3.5 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] focus:bg-white focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900] text-sm text-[#171717] transition-all"
                            ></textarea>
                            <p x-show="errors.message" x-cloak class="mt-1 text-xs font-semibold text-[#FF665F]" x-text="errors.message"></p>
                        </div>

                        <div class="pt-1">
                            <button
                                type="submit"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-white font-bold text-sm px-7 py-3.5 shadow-huhu-btn transition-all"
                            >
                                <span>Prepare Support Email</span>
                                <span class="text-[#FFD900]" aria-hidden="true">&rarr;</span>
                            </button>
                        </div>
                    </form>

                    {{-- Ready-to-Send Confirmation Banner --}}
                    <div
                        x-show="readyMailto"
                        x-cloak
                        role="status"
                        class="mt-6 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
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
                    <div class="rounded-2xl bg-[#FFFDF8] border border-[#ECE8DE] overflow-hidden">
                        <button
                            type="button"
                            @click="openIndex = openIndex === {{ $idx }} ? null : {{ $idx }}"
                            :aria-expanded="(openIndex === {{ $idx }}).toString()"
                            class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 font-display font-bold text-base sm:text-lg text-[#171717] hover:bg-[#FFFBE6]/60 transition-colors"
                        >
                            <span>{{ $faq['q'] }}</span>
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
