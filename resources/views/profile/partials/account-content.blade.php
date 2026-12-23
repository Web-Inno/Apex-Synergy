<div class="space-y-6">
    {{-- Hero Summary Card --}}
    <section class="relative overflow-hidden rounded-[28px] bg-gradient-to-br from-[#1D1D1D] via-[#171717] to-[#111111] text-white p-6 sm:p-8 shadow-[0_6px_0_rgba(255,217,0,0.85),0_20px_40px_-16px_rgba(23,23,23,0.35)]">
        <div class="pointer-events-none absolute -top-20 -right-12 w-60 h-60 rounded-full bg-[#FFD900]/15 blur-2xl"></div>
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="h-14 w-14 rounded-2xl bg-[#FFD900] text-[#171717] font-display font-bold text-2xl flex items-center justify-center shrink-0">
                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                </div>
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-0.5 text-[11px] font-bold text-[#FFD900] mb-1">
                        Account &amp; Security
                    </div>
                    <h1 class="font-display font-bold text-2xl sm:text-3xl text-white">{{ $user->name }}</h1>
                    <p class="text-xs sm:text-sm text-white/75">{{ $user->email }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <span class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 border border-white/15 px-3 py-1.5 font-semibold text-white">
                    <span class="h-2 w-2 rounded-full {{ $user->phone_verified_at ? 'bg-emerald-400' : 'bg-amber-400' }}"></span>
                    {{ $user->phone_verified_at ? 'Phone Verified' : 'Phone Unverified' }}
                </span>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <div class="rounded-[28px] bg-white border border-[#ECE8DE] p-6 sm:p-7 shadow-sm">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="rounded-[28px] bg-white border border-[#ECE8DE] p-6 sm:p-7 shadow-sm">
            @include('profile.partials.verify-phone-form')
        </div>

        <div class="rounded-[28px] bg-white border border-[#ECE8DE] p-6 sm:p-7 shadow-sm">
            @include('profile.partials.update-password-form')
        </div>

        <div class="rounded-[28px] bg-[#FFF8F7] border border-[#FF665F]/35 p-6 sm:p-7 shadow-sm">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</div>
