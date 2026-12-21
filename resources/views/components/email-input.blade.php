@props([
    'id' => 'email',
    'name' => 'email',
    'label' => 'Email Address',
    'placeholder' => 'Email or Username',
    'mobilePlaceholder' => null,
    'value' => '',
    'required' => true,
    'autofocus' => false,
    'autocomplete' => 'username',
    'hasError' => false,
])

<div class="w-full">
    <label for="{{ $id }}" class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75 mb-1.5">
        {{ $label }}
    </label>
    <div class="relative group">
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-[#777777] group-focus-within:text-[#171717] transition-colors">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
        </span>
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="email"
            value="{{ $value }}"
            placeholder="{{ $placeholder }}"
            @if ($mobilePlaceholder)
                x-data="{ updatePh() { $el.placeholder = window.innerWidth < 768 ? @js($mobilePlaceholder) : @js($placeholder); } }"
                x-init="updatePh()"
                @resize.window="updatePh()"
            @endif
            @if ($required) required @endif
            @if ($autofocus) autofocus @endif
            autocomplete="{{ $autocomplete }}"
            {{ $attributes->merge([
                'class' => 'block w-full pl-11 pr-4 py-3.5 rounded-2xl bg-[#FFFDF8] text-[#171717] placeholder-[#777777]/80 text-sm sm:text-[15px] border transition-all duration-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:border-[#171717] ' . ($hasError ? 'border-[#FF665F] ring-1 ring-[#FF665F]/40' : 'border-[#E6E2D8] hover:border-[#CFC9BC]'),
            ]) }}
        />
    </div>
</div>
