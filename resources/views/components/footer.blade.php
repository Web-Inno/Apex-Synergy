@php
    $dashboardUrl = url('/dashboard');
    if (auth()->check() && method_exists(auth()->user(), 'dashboardRoute')) {
        $dashboardRouteName = auth()->user()->dashboardRoute();
        if (Route::has($dashboardRouteName)) {
            $dashboardUrl = route($dashboardRouteName);
        }
    }
@endphp

<footer class="relative w-full mt-12 overflow-x-clip">
    {{-- =========================================================
         TOP SUNLIT HORIZON STAGE — 3D CHARACTERS PERCHED ON FOOTER LEDGE
         1. Sitting Foodie (legs dangling over footer bar)
         2. Standing Delivery Rider next to parked (stopped) scooter
         3. Relaxed Food Seller sipping coffee on a chair outside his shop
    ========================================================== --}}
    <div class="relative bg-gradient-to-b from-[#FFFDF8] via-[#FFF7D1] to-[#FFE26A] pt-10 sm:pt-14">
        {{-- Ambient Horizon Glow & Twinkling Sparkles --}}
        <div class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute inset-x-0 bottom-0 h-48 bg-[radial-gradient(ellipse_at_center_bottom,rgba(255,253,248,0.9)_0%,rgba(255,217,0,0.35)_55%,transparent_80%)]"></div>

            <svg class="absolute top-8 left-[10%] w-6 h-6 text-white/95 huhu-float-slow" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 2L14 10L22 12L14 14L12 22L10 14L2 12L10 10L12 2Z"/>
            </svg>
            <svg class="absolute top-12 right-[12%] w-5 h-5 text-[#FF665F]/80 huhu-float-delayed" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 2L14 10L22 12L14 14L12 22L10 14L2 12L10 10L12 2Z"/>
            </svg>
            <svg class="hidden sm:block absolute top-6 left-[48%] w-4 h-4 text-[#B88600]/30 huhu-float-delayed" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 2L14 10L22 12L14 14L12 22L10 14L2 12L10 10L12 2Z"/>
            </svg>
            <span class="absolute top-20 left-[23%] w-2.5 h-2.5 rounded-full bg-white/90 huhu-float-slow"></span>
            <span class="absolute top-10 right-[27%] w-2 h-2 rounded-full bg-[#FF665F]/75 huhu-float-slow"></span>
        </div>

        {{-- Shared 3D Clay / Glossy SVG Gradients --}}
        <svg class="absolute w-0 h-0 overflow-hidden pointer-events-none" aria-hidden="true">
            <defs>
                <radialGradient id="ftSkin3d" cx="38%" cy="32%" r="68%">
                    <stop offset="0%" stop-color="#FFE3C8"/>
                    <stop offset="65%" stop-color="#F6BE94"/>
                    <stop offset="100%" stop-color="#D99366"/>
                </radialGradient>
                <radialGradient id="ftYellow3d" cx="34%" cy="26%" r="72%">
                    <stop offset="0%" stop-color="#FFF282"/>
                    <stop offset="55%" stop-color="#FFD900"/>
                    <stop offset="100%" stop-color="#D49A00"/>
                </radialGradient>
                <linearGradient id="ftYellowCyl" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#FFF078"/>
                    <stop offset="50%" stop-color="#FFD900"/>
                    <stop offset="100%" stop-color="#CC9200"/>
                </linearGradient>
                <radialGradient id="ftWhite3d" cx="35%" cy="28%" r="72%">
                    <stop offset="0%" stop-color="#FFFFFF"/>
                    <stop offset="70%" stop-color="#F5F1E8"/>
                    <stop offset="100%" stop-color="#D9D1C0"/>
                </radialGradient>
                <radialGradient id="ftDark3d" cx="35%" cy="28%" r="72%">
                    <stop offset="0%" stop-color="#4A4A4F"/>
                    <stop offset="60%" stop-color="#262629"/>
                    <stop offset="100%" stop-color="#141416"/>
                </radialGradient>
                <radialGradient id="ftHair3d" cx="35%" cy="25%" r="75%">
                    <stop offset="0%" stop-color="#8A573B"/>
                    <stop offset="60%" stop-color="#5B3622"/>
                    <stop offset="100%" stop-color="#381E11"/>
                </radialGradient>
                <radialGradient id="ftCoral3d" cx="35%" cy="28%" r="70%">
                    <stop offset="0%" stop-color="#FF908A"/>
                    <stop offset="60%" stop-color="#FF665F"/>
                    <stop offset="100%" stop-color="#CC3F38"/>
                </radialGradient>
                <linearGradient id="ftWood3d" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#E2AC76"/>
                    <stop offset="55%" stop-color="#BC7F49"/>
                    <stop offset="100%" stop-color="#8A562B"/>
                </linearGradient>
                <linearGradient id="ftGlass3d" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#FFFBE8"/>
                    <stop offset="55%" stop-color="#DFF2FF"/>
                    <stop offset="100%" stop-color="#B9DCF5"/>
                </linearGradient>
            </defs>
        </svg>

        {{-- 3-Scene Character Stage Positioned Directly on Top of the Footer Bar --}}
        <div class="relative z-30 max-w-6xl mx-auto px-3 sm:px-6 flex items-end justify-between sm:justify-center gap-2 sm:gap-6 lg:gap-12">

            {{-- =====================================================
                 1. LEFT: 3D FOODIE SITTING DOWN ON THE FOOTER LEDGE
            ====================================================== --}}
            <div class="relative flex flex-col items-center shrink-0 translate-y-[26px] sm:translate-y-[34px] lg:translate-y-[40px]">
                <span class="mb-1 inline-flex items-center gap-1 rounded-full bg-white/95 border border-[#171717]/10 px-2.5 py-0.5 text-[10px] font-extrabold text-[#171717] shadow-sm -rotate-3">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#FF665F]"></span>
                    <span>Foodie</span>
                </span>

                <svg
                    class="w-[106px] sm:w-[144px] lg:w-[164px] h-auto drop-shadow-[0_12px_18px_rgba(45,32,6,0.24)]"
                    viewBox="0 0 180 215"
                    fill="none"
                    role="img"
                    aria-label="3D foodie sitting comfortably on top of the footer bar enjoying a steaming bowl of food"
                >
                    {{-- Ledge Seat Contact Shadow (sits right on top bar at y=160) --}}
                    <ellipse cx="90" cy="162" rx="46" ry="8" fill="#3B2B08" fill-opacity="0.22"/>

                    {{-- Dangling Legs Hanging Down Over the Front Edge of the Footer Bar --}}
                    <g>
                        {{-- Left Leg & Sneaker --}}
                        <path d="M68 148 C63 166 61 180 63 194" stroke="url(#ftDark3d)" stroke-width="18" stroke-linecap="round"/>
                        <path d="M64 152 C60 167 59 178 60 189" stroke="#FFFFFF" stroke-opacity="0.16" stroke-width="4" stroke-linecap="round"/>
                        <path d="M51 193 C51 187 72 186 75 193 L77 202 C77 206 72 208 66 208 H52 C47 208 45 204 47 199 Z" fill="url(#ftYellow3d)"/>
                        <rect x="45" y="203" width="33" height="6" rx="3" fill="url(#ftWhite3d)"/>

                        {{-- Right Leg & Sneaker (playfully angled slightly) --}}
                        <path d="M110 148 C115 166 118 180 115 194" stroke="url(#ftDark3d)" stroke-width="18" stroke-linecap="round"/>
                        <path d="M107 152 C111 167 113 178 111 189" stroke="#FFFFFF" stroke-opacity="0.16" stroke-width="4" stroke-linecap="round"/>
                        <path d="M104 193 C107 186 128 187 129 193 L133 199 C135 204 133 208 128 208 H114 C108 208 103 206 103 202 Z" fill="url(#ftYellow3d)"/>
                        <rect x="102" y="203" width="33" height="6" rx="3" fill="url(#ftWhite3d)"/>
                    </g>

                    {{-- Sitting Hoodie Torso (Yellow & White) --}}
                    <rect x="52" y="96" width="76" height="66" rx="30" fill="url(#ftYellow3d)"/>
                    <path d="M68 99 H112 V156 C102 162 78 162 68 156 Z" fill="url(#ftWhite3d)"/>
                    {{-- Hoodie Collar & Coral Drawstrings --}}
                    <path d="M66 96 C72 108 108 108 114 96" stroke="url(#ftYellowCyl)" stroke-width="10" stroke-linecap="round"/>
                    <path d="M81 106 V123" stroke="url(#ftCoral3d)" stroke-width="3.5" stroke-linecap="round"/>
                    <path d="M99 106 V123" stroke="url(#ftCoral3d)" stroke-width="3.5" stroke-linecap="round"/>

                    {{-- 3D Head & Fluffy Hair --}}
                    <circle cx="90" cy="60" r="35" fill="url(#ftSkin3d)"/>
                    {{-- Ears --}}
                    <circle cx="55" cy="64" r="7.5" fill="url(#ftSkin3d)"/>
                    <circle cx="125" cy="64" r="7.5" fill="url(#ftSkin3d)"/>
                    {{-- Soft Hair Cap & Tuft --}}
                    <path d="M54 58 C51 32 70 17 94 18 C117 19 131 35 126 59 C121 44 109 36 93 38 C76 39 63 45 54 58 Z" fill="url(#ftHair3d)"/>
                    <path d="M72 22 C79 11 95 10 105 18 C96 17 85 20 72 22 Z" fill="url(#ftHair3d)"/>
                    {{-- Happy Eyes, Rosy Cheeks & Delighted Smile --}}
                    <ellipse cx="77" cy="61" rx="4.2" ry="5" fill="#231814"/>
                    <circle cx="75.5" cy="59" r="1.6" fill="#FFFFFF"/>
                    <ellipse cx="103" cy="61" rx="4.2" ry="5" fill="#231814"/>
                    <circle cx="101.5" cy="59" r="1.6" fill="#FFFFFF"/>
                    <ellipse cx="67" cy="70" rx="6" ry="3.5" fill="#FF7B73" fill-opacity="0.45"/>
                    <ellipse cx="113" cy="70" rx="6" ry="3.5" fill="#FF7B73" fill-opacity="0.45"/>
                    <path d="M80 73 C84 82 96 82 100 73 Z" fill="#5A1E1B"/>
                    <path d="M84 79 C87 76 93 76 96 79 C93 81 87 81 84 79 Z" fill="#FF7C7C"/>

                    {{-- Arms Holding Warm Steaming Food Bowl --}}
                    <path d="M56 112 C42 122 46 138 66 138" stroke="url(#ftYellowCyl)" stroke-width="15" stroke-linecap="round"/>
                    <path d="M124 112 C138 122 134 136 114 134" stroke="url(#ftYellowCyl)" stroke-width="15" stroke-linecap="round"/>
                    <circle cx="67" cy="138" r="8" fill="url(#ftSkin3d)"/>
                    <circle cx="113" cy="133" r="8" fill="url(#ftSkin3d)"/>

                    {{-- Glossy 3D Food Bowl & Chopsticks --}}
                    <path d="M64 134 H116 C115 151 104 159 90 159 C76 159 65 151 64 134 Z" fill="url(#ftWhite3d)" stroke="#E5DEC9" stroke-width="1.5"/>
                    <ellipse cx="90" cy="134" rx="26" ry="6.5" fill="#FFE066"/>
                    <circle cx="82" cy="133" r="4.5" fill="#FF665F"/>
                    <circle cx="96" cy="132" r="4.5" fill="#4CAF50"/>
                    <line x1="94" y1="132" x2="128" y2="114" stroke="#A66B37" stroke-width="2.6" stroke-linecap="round"/>
                    <line x1="96" y1="134" x2="130" y2="120" stroke="#A66B37" stroke-width="2.6" stroke-linecap="round"/>

                    {{-- Animated Rising Steam Wisps --}}
                    <path d="M81 124 C79 119 84 116 82 111" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round" class="huhu-steam"/>
                    <path d="M95 123 C93 118 98 115 96 110" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round" class="huhu-steam-delayed"/>
                </svg>
            </div>

            {{-- =====================================================
                 2. CENTER: 3D DELIVERY MAN STANDING NEXT TO PARKED SCOOTER
            ====================================================== --}}
            <div class="relative flex flex-col items-center shrink-0 translate-y-[4px] sm:translate-y-[6px]">
                <span class="mb-1 inline-flex items-center gap-1 rounded-full bg-[#171717] text-[#FFD900] border border-white/25 px-3 py-0.5 text-[10px] font-extrabold shadow-md">
                    <span>⚡</span>
                    <span>Rider Ready</span>
                </span>

                <svg
                    class="w-[162px] sm:w-[232px] lg:w-[272px] h-auto drop-shadow-[0_14px_20px_rgba(45,32,6,0.26)]"
                    viewBox="0 0 290 210"
                    fill="none"
                    role="img"
                    aria-label="3D HuHu delivery rider standing calmly next to his parked yellow delivery scooter at a complete stop"
                >
                    {{-- Ground Contact Shadows on Top Bar of Footer --}}
                    <ellipse cx="98" cy="196" rx="42" ry="7" fill="#3B2B08" fill-opacity="0.24"/>
                    <ellipse cx="204" cy="196" rx="68" ry="8" fill="#3B2B08" fill-opacity="0.26"/>

                    {{-- === PARKED SCOOTER (STOP STATE — KICKSTAND DOWN) === --}}
                    <g>
                        {{-- Kickstand planted solidly on ground --}}
                        <line x1="196" y1="172" x2="184" y2="196" stroke="#2B2B2F" stroke-width="4.5" stroke-linecap="round"/>
                        <circle cx="184" cy="196" r="3" fill="#171717"/>

                        {{-- Rear Wheel & Front Wheel (Stationary) --}}
                        <circle cx="164" cy="176" r="19" fill="url(#ftDark3d)"/>
                        <circle cx="164" cy="176" r="10" fill="url(#ftWhite3d)"/>
                        <circle cx="164" cy="176" r="4" fill="url(#ftCoral3d)"/>

                        <circle cx="246" cy="176" r="19" fill="url(#ftDark3d)"/>
                        <circle cx="246" cy="176" r="10" fill="url(#ftWhite3d)"/>
                        <circle cx="246" cy="176" r="4" fill="url(#ftCoral3d)"/>

                        {{-- Scooter Body & Front Shield --}}
                        <path d="M148 164 C148 143 176 136 202 142 L222 156 L236 124 C239 116 248 118 250 126 L256 164 C256 171 250 176 242 176 H162 C153 176 148 171 148 164 Z" fill="url(#ftYellow3d)"/>
                        {{-- White Front Apron Trim --}}
                        <path d="M236 126 C243 128 247 144 248 164 H231 L236 126 Z" fill="url(#ftWhite3d)"/>
                        {{-- Seat --}}
                        <path d="M174 138 C184 133 206 134 214 140 C216 144 212 148 205 148 H178 C172 148 170 142 174 138 Z" fill="url(#ftDark3d)"/>
                        {{-- Handlebar, Mirror & Headlight --}}
                        <rect x="234" y="106" width="16" height="14" rx="7" fill="url(#ftYellow3d)"/>
                        <circle cx="250" cy="113" r="6" fill="url(#ftWhite3d)" stroke="#D49A00" stroke-width="1.5"/>
                        <line x1="236" y1="108" x2="227" y2="96" stroke="#262629" stroke-width="3" stroke-linecap="round"/>
                        <ellipse cx="225" cy="95" rx="6" ry="4" fill="url(#ftDark3d)"/>

                        {{-- Glossy 3D HuHu Delivery Box Mounted on Rear Rack --}}
                        <rect x="134" y="96" width="52" height="44" rx="11" fill="url(#ftYellow3d)" stroke="#FFFFFF" stroke-width="2.2"/>
                        <rect x="135" y="106" width="50" height="7" fill="url(#ftCoral3d)"/>
                        <rect x="142" y="117" width="36" height="15" rx="5" fill="#FFFFFF" fill-opacity="0.92"/>
                        <text x="160" y="128.5" text-anchor="middle" fill="#171717" font-family="Fredoka, sans-serif" font-weight="700" font-size="11">HuHu</text>
                    </g>

                    {{-- === DELIVERY MAN STANDING CALMLY NEXT TO HIS PARKED BIKE === --}}
                    <g>
                        {{-- Standing Legs & Sneakers --}}
                        <rect x="78" y="138" width="16" height="48" rx="8" fill="url(#ftDark3d)"/>
                        <rect x="102" y="138" width="16" height="48" rx="8" fill="url(#ftDark3d)"/>
                        {{-- Left & Right Sneakers --}}
                        <path d="M68 184 C70 178 90 178 94 184 L95 192 C95 195 91 196 86 196 H70 C65 196 64 192 68 184 Z" fill="url(#ftYellow3d)"/>
                        <rect x="65" y="191" width="31" height="5" rx="2.5" fill="url(#ftWhite3d)"/>
                        <path d="M101 184 C105 178 125 178 127 184 C131 192 130 196 125 196 H109 C104 196 100 195 100 192 Z" fill="url(#ftYellow3d)"/>
                        <rect x="99" y="191" width="31" height="5" rx="2.5" fill="url(#ftWhite3d)"/>

                        {{-- Rider Jacket (Yellow, White & Coral Stripes) --}}
                        <rect x="70" y="84" width="56" height="60" rx="22" fill="url(#ftYellow3d)"/>
                        <path d="M84 86 H112 V142 H84 Z" fill="url(#ftWhite3d)"/>
                        <line x1="98" y1="86" x2="98" y2="142" stroke="#171717" stroke-opacity="0.2" stroke-width="2"/>
                        <path d="M74 104 H84 M112 104 H122" stroke="url(#ftCoral3d)" stroke-width="4" stroke-linecap="round"/>

                        {{-- Left Arm Waving Hello Cheerfully --}}
                        <path d="M74 96 C58 92 50 78 54 64" stroke="url(#ftYellowCyl)" stroke-width="14" stroke-linecap="round"/>
                        <circle cx="54" cy="60" r="8" fill="url(#ftSkin3d)"/>

                        {{-- Right Arm Resting Relaxed on Scooter Box --}}
                        <path d="M122 96 C132 104 136 112 142 114" stroke="url(#ftYellowCyl)" stroke-width="14" stroke-linecap="round"/>
                        <circle cx="144" cy="114" r="7.5" fill="url(#ftSkin3d)"/>

                        {{-- 3D Head Wearing Glossy Yellow Helmet (Visor Flipped Up) --}}
                        <circle cx="98" cy="54" r="28" fill="url(#ftSkin3d)"/>
                        {{-- Yellow Helmet Shell --}}
                        <path d="M68 54 C66 26 84 16 100 16 C118 16 130 30 128 54 C122 41 111 36 98 36 C84 36 74 42 68 54 Z" fill="url(#ftYellow3d)"/>
                        {{-- Glossy Visor Flipped Up --}}
                        <path d="M74 36 C82 26 114 26 122 36 C113 40 83 40 74 36 Z" fill="#FFFFFF" fill-opacity="0.65" stroke="#171717" stroke-opacity="0.22" stroke-width="1.4"/>
                        {{-- Helmet Strap --}}
                        <path d="M72 58 C76 76 120 76 124 58" stroke="#262629" stroke-width="3" stroke-linecap="round" fill="none"/>
                        {{-- Friendly Eyes & Smile --}}
                        <circle cx="88" cy="54" r="3.4" fill="#231814"/>
                        <circle cx="87" cy="52.6" r="1.2" fill="#FFFFFF"/>
                        <circle cx="108" cy="54" r="3.4" fill="#231814"/>
                        <circle cx="107" cy="52.6" r="1.2" fill="#FFFFFF"/>
                        <ellipse cx="80" cy="61" rx="4.5" ry="2.5" fill="#FF7B73" fill-opacity="0.45"/>
                        <ellipse cx="116" cy="61" rx="4.5" ry="2.5" fill="#FF7B73" fill-opacity="0.45"/>
                        <path d="M90 64 C94 70 102 70 106 64" stroke="#4D241C" stroke-width="2.6" stroke-linecap="round"/>
                    </g>
                </svg>
            </div>

            {{-- =====================================================
                 3. RIGHT: 3D FOOD SELLER SHOP + RELAXED SELLER DRINKING COFFEE ON A CHAIR
            ====================================================== --}}
            <div class="relative flex flex-col items-center shrink-0 translate-y-[4px] sm:translate-y-[6px]">
                <span class="mb-1 inline-flex items-center gap-1 rounded-full bg-white/95 border border-[#171717]/10 px-2.5 py-0.5 text-[10px] font-extrabold text-[#171717] shadow-sm rotate-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#FFD900]"></span>
                    <span>Relaxed Seller</span>
                </span>

                <svg
                    class="w-[158px] sm:w-[224px] lg:w-[262px] h-auto drop-shadow-[0_14px_20px_rgba(45,32,6,0.24)]"
                    viewBox="0 0 280 210"
                    fill="none"
                    role="img"
                    aria-label="3D food seller shop with the smiling restaurant owner sitting back on a chair peacefully drinking coffee thanks to smooth HuHu ordering"
                >
                    {{-- Ground Contact Shadows on Top Bar of Footer --}}
                    <ellipse cx="172" cy="196" rx="90" ry="8" fill="#3B2B08" fill-opacity="0.22"/>
                    <ellipse cx="78" cy="196" rx="48" ry="7" fill="#3B2B08" fill-opacity="0.24"/>

                    {{-- === COMPACT 3D FOOD SELLER SHOP (BACKGROUND RIGHT) === --}}
                    <g>
                        {{-- Shop Main Cream Body --}}
                        <rect x="112" y="54" width="152" height="140" rx="18" fill="url(#ftWhite3d)" stroke="#E3D9C3" stroke-width="2"/>
                        {{-- Shop Door --}}
                        <rect x="208" y="114" width="42" height="80" rx="10" fill="url(#ftCoral3d)"/>
                        <rect x="215" y="122" width="28" height="32" rx="6" fill="url(#ftGlass3d)"/>
                        <circle cx="243" cy="158" r="2.8" fill="#FFD900"/>
                        {{-- Glowing Order Counter Window --}}
                        <rect x="124" y="106" width="72" height="54" rx="11" fill="url(#ftGlass3d)" stroke="#E3D9C3" stroke-width="2.2"/>
                        <path d="M132 146 L154 114 M144 148 L162 122" stroke="#FFFFFF" stroke-opacity="0.6" stroke-width="4" stroke-linecap="round"/>
                        {{-- Counter Sill --}}
                        <rect x="118" y="156" width="84" height="9" rx="4.5" fill="url(#ftWood3d)"/>
                        {{-- Tiny "OPEN" Sign in Window --}}
                        <rect x="142" y="120" width="36" height="15" rx="5" fill="#171717"/>
                        <text x="160" y="130.5" text-anchor="middle" fill="#FFD900" font-family="Plus Jakarta Sans, sans-serif" font-weight="800" font-size="8.5">OPEN</text>

                        {{-- 3D Striped Yellow & White Shop Awning --}}
                        <path d="M104 68 L116 42 H260 L272 68 Z" fill="url(#ftYellow3d)"/>
                        <path d="M132 42 L126 68 H152 L156 42 Z" fill="url(#ftWhite3d)"/>
                        <path d="M180 42 L178 68 H204 L204 42 Z" fill="url(#ftWhite3d)"/>
                        <path d="M228 42 L230 68 H254 L248 42 Z" fill="url(#ftWhite3d)"/>
                        {{-- Scalloped Awning Fringe --}}
                        <circle cx="115" cy="70" r="11" fill="url(#ftYellow3d)"/>
                        <circle cx="137" cy="70" r="11" fill="url(#ftWhite3d)"/>
                        <circle cx="159" cy="70" r="11" fill="url(#ftYellow3d)"/>
                        <circle cx="181" cy="70" r="11" fill="url(#ftWhite3d)"/>
                        <circle cx="203" cy="70" r="11" fill="url(#ftYellow3d)"/>
                        <circle cx="225" cy="70" r="11" fill="url(#ftWhite3d)"/>
                        <circle cx="247" cy="70" r="11" fill="url(#ftYellow3d)"/>
                        <circle cx="263" cy="70" r="9" fill="url(#ftCoral3d)"/>
                    </g>

                    {{-- === SMALL CAFE TABLE WITH AUTO-FLOW ORDER TABLET (GREEN CHECKS!) === --}}
                    <g>
                        <rect x="122" y="158" width="44" height="7" rx="3.5" fill="url(#ftWood3d)"/>
                        <rect x="141" y="164" width="6" height="30" rx="3" fill="url(#ftWood3d)"/>
                        <ellipse cx="144" cy="194" rx="14" ry="3.5" fill="url(#ftWood3d)"/>
                        {{-- White Order Tablet Showing Smooth Workflow Checkmark --}}
                        <rect x="131" y="138" width="26" height="20" rx="4.5" fill="#171717" stroke="#FFFFFF" stroke-width="1.5"/>
                        <rect x="134" y="141" width="20" height="14" rx="2.5" fill="#FFFDF8"/>
                        <circle cx="144" cy="148" r="5" fill="#22C55E"/>
                        <path d="M141.5 148 L143.3 149.8 L146.8 146.2" stroke="#FFFFFF" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </g>

                    {{-- === RELAXED FOOD SELLER SITTING ON A COZY CHAIR SIPPING COFFEE === --}}
                    <g>
                        {{-- Cozy Wooden Cafe Chair --}}
                        <rect x="36" y="114" width="9" height="80" rx="4.5" fill="url(#ftWood3d)"/>
                        <rect x="86" y="152" width="8" height="42" rx="4" fill="url(#ftWood3d)"/>
                        <rect x="34" y="150" width="62" height="10" rx="5" fill="url(#ftWood3d)"/>
                        <rect x="32" y="116" width="12" height="36" rx="6" fill="url(#ftWood3d)"/>

                        {{-- Relaxed Sitting Legs (comfortably crossed/extended!) --}}
                        <path d="M74 150 H102 C108 150 112 154 112 160 V184" stroke="url(#ftDark3d)" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M62 150 H88 C94 150 98 156 96 164 L92 184" stroke="url(#ftDark3d)" stroke-width="14" stroke-linecap="round" stroke-linejoin="round"/>
                        {{-- Clean Kitchen Shoes --}}
                        <path d="M84 185 C86 180 102 180 105 186 L106 193 H84 Z" fill="url(#ftWhite3d)" stroke="#D9D1C0" stroke-width="1.2"/>
                        <path d="M104 185 C106 180 123 180 126 186 L127 193 H104 Z" fill="url(#ftYellow3d)"/>
                        <rect x="103" y="190" width="25" height="4.5" rx="2.2" fill="url(#ftWhite3d)"/>

                        {{-- Chef Shirt & Sunny Yellow Apron (Leaning Back Relaxed) --}}
                        <path d="M48 106 C48 94 58 88 70 88 C82 88 90 96 90 108 L86 150 H50 Z" fill="url(#ftWhite3d)"/>
                        <path d="M55 108 H84 L86 150 H52 Z" fill="url(#ftYellow3d)"/>
                        {{-- Tiny Coral Neckerchief --}}
                        <path d="M60 92 L70 101 L80 92 Z" fill="url(#ftCoral3d)"/>

                        {{-- Relaxed Head & Crisp White Chef Hat --}}
                        <circle cx="68" cy="68" r="22" fill="url(#ftSkin3d)"/>
                        {{-- Puffy 3D Chef Toque Hat --}}
                        <path d="M50 52 C44 42 52 30 62 33 C66 25 80 26 82 35 C92 34 94 46 86 52 Z" fill="url(#ftWhite3d)" stroke="#E3D9C3" stroke-width="1.4"/>
                        <rect x="50" y="49" width="36" height="8" rx="4" fill="url(#ftWhite3d)" stroke="#E3D9C3" stroke-width="1.2"/>
                        {{-- Peaceful Happy Closed-Eye Smile ("Ahhh, smooth workflow!") --}}
                        <path d="M59 68 C61 65 65 65 67 68" stroke="#3B2118" stroke-width="2.4" stroke-linecap="round"/>
                        <path d="M74 68 C76 65 80 65 82 68" stroke="#3B2118" stroke-width="2.4" stroke-linecap="round"/>
                        <ellipse cx="56" cy="73" rx="4" ry="2.2" fill="#FF7B73" fill-opacity="0.45"/>
                        <ellipse cx="83" cy="73" rx="4" ry="2.2" fill="#FF7B73" fill-opacity="0.45"/>
                        <path d="M64 76 C68 80 74 80 78 76" stroke="#4D241C" stroke-width="2.4" stroke-linecap="round"/>

                        {{-- Arm Holding Warm Coffee Mug Up to Sip --}}
                        <path d="M84 108 C96 108 101 98 96 86" stroke="url(#ftWhite3d)" stroke-width="12" stroke-linecap="round"/>
                        <circle cx="95" cy="84" r="6.5" fill="url(#ftSkin3d)"/>
                        {{-- Glossy Yellow & White Coffee Cup --}}
                        <rect x="88" y="72" width="16" height="16" rx="4" fill="url(#ftWhite3d)" stroke="#D9D1C0" stroke-width="1.3"/>
                        <rect x="89" y="79" width="14" height="5" fill="url(#ftYellow3d)"/>
                        <path d="M104 76 C109 76 109 84 104 84" stroke="#E3D9C3" stroke-width="2.4" stroke-linecap="round" fill="none"/>
                        {{-- Animated Steaming Coffee Aroma --}}
                        <path d="M93 68 C91 63 96 60 94 55" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" class="huhu-steam"/>
                        <path d="M100 67 C98 62 103 59 101 54" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" class="huhu-steam-delayed"/>
                    </g>
                </svg>
            </div>
        </div>
    </div>

    {{-- =========================================================
         LOWER WHITE-TO-YELLOW GRADIENT FOOTER DECK WITH SUBTLE DARKNESS
    ========================================================== --}}
    <div class="relative z-20 bg-gradient-to-b from-[#FFFDF4] via-[#F7D75C] to-[#8F6B18] text-[#1C1609] border-t-[3px] border-white shadow-[inset_0_12px_28px_-14px_rgba(38,26,4,0.28)] overflow-hidden">
        {{-- Subtle Warm Dark Vignette Depth Overlay (gives white+yellow a touch of richness/darkness) --}}
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-white/35 via-[#2B1F06]/[0.06] to-[#171105]/45"></div>
        <div class="pointer-events-none absolute -bottom-24 -right-20 w-80 h-80 rounded-full bg-[#1C1506]/20 blur-3xl"></div>

        {{-- Main Footer Columns --}}
        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 pt-14 sm:pt-16 pb-28 md:pb-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 pb-10 border-b border-[#1C1609]/15">
                {{-- Left Brand, Status Pill & Social Strip --}}
                <div class="lg:col-span-4 space-y-5">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-3 group">
                        <x-huhu-logo size="sm" :show-tag="false" surface="white" />
                    </a>

                    <p class="text-sm text-[#1C1609]/80 leading-relaxed max-w-xs font-medium">
                        Fast Ordering, Happy Moments! Connecting foodies, local food sellers, and friendly riders in one seamless platform.
                    </p>

                    {{-- Frosted Glass Status Pill --}}
                    <div class="inline-flex items-center gap-3 rounded-2xl bg-white/75 backdrop-blur-md border border-white/90 px-4 py-2.5 text-xs font-extrabold text-[#171717] shadow-sm">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#FF665F] opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-[#FF665F]"></span>
                        </span>
                        <span>English • 24/7 Express Ordering</span>
                    </div>

                    {{-- Social Media Row --}}
                    <div>
                        <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#1C1609]/65 mb-2.5">Social</div>
                        <div class="flex items-center gap-2.5">
                            <a href="{{ route('contact') }}#contact" aria-label="HuHu on X" class="w-9 h-9 rounded-xl bg-white/75 backdrop-blur-sm border border-white/90 inline-flex items-center justify-center text-[#171717] hover:bg-[#171717] hover:text-[#FFD900] hover:border-[#171717] shadow-xs transition-all">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                                </svg>
                            </a>
                            <a href="{{ route('contact') }}#contact" aria-label="HuHu on Instagram" class="w-9 h-9 rounded-xl bg-white/75 backdrop-blur-sm border border-white/90 inline-flex items-center justify-center text-[#171717] hover:bg-[#171717] hover:text-[#FFD900] hover:border-[#171717] shadow-xs transition-all">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <rect x="2" y="2" width="20" height="20" rx="5"/>
                                    <circle cx="12" cy="12" r="4"/>
                                    <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                                </svg>
                            </a>
                            <a href="{{ route('contact') }}#contact" aria-label="HuHu on Facebook" class="w-9 h-9 rounded-xl bg-white/75 backdrop-blur-sm border border-white/90 inline-flex items-center justify-center text-[#171717] hover:bg-[#171717] hover:text-[#FFD900] hover:border-[#171717] shadow-xs transition-all">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M13.5 21v-8.2h2.8l.4-3.2h-3.2V7.5c0-.9.3-1.6 1.6-1.6h1.7V3.1c-.3 0-1.3-.1-2.5-.1-2.5 0-4.1 1.5-4.1 4.2v2.4H7.5v3.2h2.7V21h3.3z"/>
                                </svg>
                            </a>
                            <a href="{{ route('contact') }}#contact" aria-label="HuHu on YouTube" class="w-9 h-9 rounded-xl bg-white/75 backdrop-blur-sm border border-white/90 inline-flex items-center justify-center text-[#171717] hover:bg-[#171717] hover:text-[#FFD900] hover:border-[#171717] shadow-xs transition-all">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M21.8 8.001a2.75 2.75 0 00-1.93-1.94C18.16 5.6 12 5.6 12 5.6s-6.16 0-7.87.46A2.75 2.75 0 002.2 8c-.46 1.72-.46 5.3-.46 5.3s0 3.58.46 5.3a2.75 2.75 0 001.93 1.94c1.71.46 7.87.46 7.87.46s6.16 0 7.87-.46a2.75 2.75 0 001.93-1.94c.46-1.72.46-5.3.46-5.3s0-3.58-.46-5.3zM10 16.5v-6.4l5.4 3.2-5.4 3.2z"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Right Structured Link Columns inside Soft Frosted Warm-Glass Cards --}}
                <div class="lg:col-span-8 grid grid-cols-2 sm:grid-cols-3 gap-5 sm:gap-6 lg:pl-6">
                    {{-- Explore --}}
                    <div class="rounded-2xl bg-white/60 backdrop-blur-md border border-white/80 p-5 shadow-xs">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#171717] mb-3.5 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#FFD900] ring-1 ring-[#171717]/20"></span>
                            <span>Explore</span>
                        </h3>
                        <ul class="space-y-2.5 text-sm font-semibold text-[#1C1609]/80">
                            <li><a href="{{ route('home') }}" class="hover:text-[#171717] hover:underline decoration-[#FF665F] decoration-2 underline-offset-4 transition-colors">Home</a></li>
                            <li><a href="{{ route('about') }}#how-it-works" class="hover:text-[#171717] hover:underline decoration-[#FF665F] decoration-2 underline-offset-4 transition-colors">How HuHu Works</a></li>
                            <li><a href="{{ route('home') }}#categories" class="hover:text-[#171717] hover:underline decoration-[#FF665F] decoration-2 underline-offset-4 transition-colors">Food Categories</a></li>
                            <li><a href="{{ route('restaurants.index') }}" class="hover:text-[#171717] hover:underline decoration-[#FF665F] decoration-2 underline-offset-4 transition-colors">Featured Restaurants</a></li>
                        </ul>
                    </div>

                    {{-- Company & Partners --}}
                    <div class="rounded-2xl bg-white/60 backdrop-blur-md border border-white/80 p-5 shadow-xs">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#171717] mb-3.5 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                            <span>Company</span>
                        </h3>
                        <ul class="space-y-2.5 text-sm font-semibold text-[#1C1609]/80">
                            <li><a href="{{ route('about') }}" class="hover:text-[#171717] hover:underline decoration-[#FF665F] decoration-2 underline-offset-4 transition-colors">About Us</a></li>
                            <li><a href="{{ route('home') }}#partners" class="hover:text-[#171717] hover:underline decoration-[#FF665F] decoration-2 underline-offset-4 transition-colors">Restaurant Partners</a></li>
                            <li><a href="{{ route('home') }}#partners" class="hover:text-[#171717] hover:underline decoration-[#FF665F] decoration-2 underline-offset-4 transition-colors">Delivery Partners</a></li>
                            <li><a href="{{ route('contact') }}#contact" class="hover:text-[#171717] hover:underline decoration-[#FF665F] decoration-2 underline-offset-4 transition-colors">Contact</a></li>
                            <li><a href="{{ route('pages.index') }}" class="hover:text-[#171717] hover:underline decoration-[#FF665F] decoration-2 underline-offset-4 transition-colors">All Information &amp; Policies</a></li>
                        </ul>
                    </div>

                    {{-- Account --}}
                    <div class="col-span-2 sm:col-span-1 rounded-2xl bg-white/60 backdrop-blur-md border border-white/80 p-5 shadow-xs">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#171717] mb-3.5 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#171717]"></span>
                            <span>Account</span>
                        </h3>
                        <ul class="space-y-2.5 text-sm font-semibold text-[#1C1609]/80">
                            @auth
                                <li><a href="{{ $dashboardUrl }}" class="hover:text-[#171717] hover:underline decoration-[#FF665F] decoration-2 underline-offset-4 transition-colors">Dashboard</a></li>
                            @else
                                @if (Route::has('login'))
                                    <li><a href="{{ route('login') }}" class="hover:text-[#171717] hover:underline decoration-[#FF665F] decoration-2 underline-offset-4 transition-colors">Login</a></li>
                                @endif
                                <li>
                                    <button type="button" @click="openRoleSelection()" class="hover:text-[#171717] hover:underline decoration-[#FF665F] decoration-2 underline-offset-4 transition-colors">
                                        Sign Up
                                    </button>
                                </li>
                                @if (Route::has('password.request'))
                                    <li><a href="{{ route('password.request') }}" class="hover:text-[#171717] hover:underline decoration-[#FF665F] decoration-2 underline-offset-4 transition-colors">Forgot Password</a></li>
                                @endif
                            @endauth
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Bottom Copyright Bar --}}
            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs font-bold text-[#1C1609]/85">
                <div class="flex flex-wrap items-center gap-3">
                    <p>&copy; {{ date('Y') }} HuHu Food Ordering. All rights reserved.</p>
                    <a href="{{ route('cookie-policy') }}" class="underline decoration-[#FF665F] underline-offset-2 hover:text-[#171717]">Cookie Policy</a>
                    <button type="button" x-data @click="$store.cookieConsent.openSettings()" class="underline decoration-[#171717]/40 underline-offset-2 hover:text-[#171717] cursor-pointer">
                        Cookie Settings
                    </button>
                </div>
                <p class="inline-flex items-center gap-2 rounded-full bg-white/75 backdrop-blur-sm border border-white/90 px-3.5 py-1 text-[#171717] shadow-xs">
                    <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                    <span>Fast Ordering, Happy Moments!</span>
                </p>
            </div>
        </div>
    </div>
</footer>
