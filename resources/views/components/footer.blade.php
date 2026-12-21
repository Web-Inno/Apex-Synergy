<footer class="bg-[#171717] text-white pt-12 pb-28 md:pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 pb-10 border-b border-white/10">
                {{-- Brand Column --}}
                <div class="sm:col-span-2 lg:col-span-1">
                    <div class="inline-flex items-center gap-2.5">
                        <span class="w-10 h-10 rounded-xl bg-[#FFD900] inline-flex items-center justify-center font-display font-bold text-lg text-[#171717]">H</span>
                        <span class="font-display font-bold text-2xl tracking-tight text-white">
                            Hu<span class="text-[#FFD900]">Hu</span>
                        </span>
                    </div>
                    <p class="mt-3 text-sm text-white/65 leading-relaxed max-w-xs">
                        Fast Delivery, Happy Moments! Your favorite local meals delivered right to your door.
                    </p>
                </div>

                {{-- Explore --}}
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#FFD900] mb-3.5">Explore</h3>
                    <ul class="space-y-2.5 text-sm text-white/75">
                        <li><a href="#home" class="hover:text-white transition-colors">Home</a></li>
                        <li><a href="#how-it-works" class="hover:text-white transition-colors">How HuHu Works</a></li>
                        <li><a href="#categories" class="hover:text-white transition-colors">Food Categories</a></li>
                        <li><a href="#restaurants" class="hover:text-white transition-colors">Featured Restaurants</a></li>
                    </ul>
                </div>

                {{-- Company & Partners --}}
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#FFD900] mb-3.5">Company</h3>
                    <ul class="space-y-2.5 text-sm text-white/75">
                        <li><a href="#about" class="hover:text-white transition-colors">About Us</a></li>
                        <li><a href="#partners" class="hover:text-white transition-colors">Restaurant Partners</a></li>
                        <li><a href="#partners" class="hover:text-white transition-colors">Delivery Partners</a></li>
                        <li><a href="#contact" class="hover:text-white transition-colors">Contact</a></li>
                    </ul>
                </div>

                {{-- Account --}}
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#FFD900] mb-3.5">Account</h3>
                    <ul class="space-y-2.5 text-sm text-white/75">
                        @auth
                            <li><a href="{{ url('/dashboard') }}" class="hover:text-white transition-colors">Dashboard</a></li>
                        @else
                            @if (Route::has('login'))
                                <li><a href="{{ route('login') }}" class="hover:text-white transition-colors">Login</a></li>
                            @endif
                            <li>
                                <button type="button" @click="openRoleSelection()" class="hover:text-white transition-colors">
                                    Sign Up
                                </button>
                            </li>
                            @if (Route::has('password.request'))
                                <li><a href="{{ route('password.request') }}" class="hover:text-white transition-colors">Forgot Password</a></li>
                            @endif
                        @endauth
                    </ul>
                </div>
            </div>

            {{-- Bottom Copyright Bar --}}
            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs font-bold text-[#1C1609]/85">
                <p>&copy; {{ date('Y') }} HuHu Food Ordering. All rights reserved.</p>
                <p class="inline-flex items-center gap-2 rounded-full bg-white/75 backdrop-blur-sm border border-white/90 px-3.5 py-1 text-[#171717] shadow-xs">
                    <span class="w-2 h-2 rounded-full bg-[#FF665F]"></span>
                    <span>Fast Ordering, Happy Moments!</span>
                </p>
            </div>
        </div>
    </div>
</footer>
