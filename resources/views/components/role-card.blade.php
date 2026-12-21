@props([
    'value',
    'title',
    'description',
    'image',
    'alt' => '',
])

<button
    type="button"
    role="radio"
    :aria-checked="(selectedRole === @js($value)).toString()"
    @click="selectRole(@js($value))"
    :class="selectedRole === @js($value)
        ? 'bg-[#FFFBE6] border-[#FFD900] ring-4 ring-[#FFD900]/25 -translate-y-0.5 shadow-huhu-soft'
        : 'bg-white border-[#ECE8DE] hover:border-[#FFD900]/80 hover:bg-[#FFFDF8] hover:-translate-y-0.5 shadow-sm'"
    class="group relative w-full rounded-2xl border-2 p-4 md:p-5 md:pt-6 transition-all duration-200 ease-out focus:outline-none focus-visible:ring-4 focus-visible:ring-[#FFD900]/60 cursor-pointer flex flex-row md:flex-col items-center md:justify-between text-left md:text-center gap-4 md:gap-3.5"
>
    {{-- Selected Checkmark Indicator (Desktop Top-Right) --}}
    <span
        aria-hidden="true"
        :class="selectedRole === @js($value)
            ? 'bg-[#FFD900] border-[#FFD900] text-[#171717] scale-100 shadow-sm'
            : 'bg-white border-[#DDD7C8] text-transparent scale-95 group-hover:border-[#FFD900]'"
        class="hidden md:inline-flex absolute top-3.5 right-3.5 w-6 h-6 rounded-full border-2 items-center justify-center transition-all duration-200"
    >
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
        </svg>
    </span>

    {{-- Role Illustration Container --}}
    <div
        :class="selectedRole === @js($value)
            ? 'bg-white ring-2 ring-[#FFD900]/60'
            : 'bg-[#FFFDF8] ring-1 ring-[#171717]/[0.05] group-hover:bg-white'"
        class="w-20 h-20 sm:w-22 sm:h-22 md:w-32 md:h-32 xl:w-36 xl:h-36 rounded-2xl flex items-center justify-center p-2 shrink-0 transition-all duration-200 overflow-hidden"
    >
        <img
            src="{{ $image }}"
            alt="{{ $alt ?: $title }}"
            class="w-full h-full object-contain transition-transform duration-200 group-hover:scale-105"
            loading="eager"
            decoding="async"
        />
    </div>

    {{-- Role Copy --}}
    <div class="flex-1 md:flex-none min-w-0">
        <h3 class="font-display font-bold text-base sm:text-lg text-[#171717] leading-snug">
            {{ $title }}
        </h3>
        <p class="mt-1 text-xs sm:text-[13px] text-[#777777] leading-relaxed">
            {{ $description }}
        </p>
    </div>

    {{-- Selected Checkmark Indicator (Mobile Right) --}}
    <span
        aria-hidden="true"
        :class="selectedRole === @js($value)
            ? 'bg-[#FFD900] border-[#FFD900] text-[#171717] scale-100 shadow-sm'
            : 'bg-white border-[#DDD7C8] text-transparent scale-95 group-hover:border-[#FFD900]'"
        class="md:hidden inline-flex w-7 h-7 rounded-full border-2 items-center justify-center shrink-0 transition-all duration-200"
    >
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
        </svg>
    </span>
</button>
