@props([
    'id' => 'password',
    'name' => 'password',
    'label' => 'Password',
    'placeholder' => 'Password',
    'required' => true,
    'autocomplete' => 'current-password',
    'hasError' => false,
])

<div class="w-full" x-data="{ show: false }">
    <label for="{{ $id }}" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">
        {{ $label }}
    </label>
    <div class="relative group">
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-[#777777] group-focus-within:text-[#171717] transition-colors">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </span>
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            :type="show ? 'text' : 'password'"
            placeholder="{{ $placeholder }}"
            @if ($required) required @endif
            autocomplete="{{ $autocomplete }}"
            {{ $attributes->merge([
                'class' => 'block w-full pl-11 pr-12 py-3.5 rounded-2xl bg-[#FFFDF8] text-[#171717] placeholder-[#777777]/80 text-sm sm:text-[15px] border transition-all duration-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:border-[#171717] ' . ($hasError ? 'border-[#FF665F] ring-1 ring-[#FF665F]/40' : 'border-[#E6E2D8] hover:border-[#CFC9BC]'),
            ]) }}
        />
        <button
            type="button"
            @click="show = !show"
            :aria-label="show ? 'Hide password' : 'Show password'"
            :aria-pressed="show.toString()"
            class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-[#777777] hover:text-[#171717] focus:outline-none focus:text-[#171717] transition-colors"
        >
            {{-- Eye Open (when hidden -> click to show) --}}
            <svg x-show="!show" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
            </svg>
            {{-- Eye Off (when visible -> click to hide) --}}
            <svg x-show="show" x-cloak class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
            </svg>
        </button>
    </div>
</div>
