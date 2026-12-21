@props([
    'value' => '',
])

@php
    $regions = config('myanmarnrc.regions', []);
    $types = config('myanmarnrc.types', []);
    $initialValue = (string) old('nrc_number', $value);
@endphp

<div
    x-data="{
        regions: @js($regions),
        types: @js($types),
        stateCode: '12',
        township: 'KaMaYa',
        nrcType: 'N',
        digits: '',
        openDropdown: null,
        init() {
            const raw = @js($initialValue);
            const match = raw.match(/^(\d{1,2})\/([A-Za-z]+)\(([A-Za-z]+)\)(\d{6})$/);
            if (match) {
                this.stateCode = match[1];
                this.township = match[2];
                this.nrcType = match[3];
                this.digits = match[4];
            } else {
                this.syncTownship();
            }
        },
        get regionOptions() {
            return Object.entries(this.regions).map(([code, region]) => ({
                code,
                name: region.name,
            }));
        },
        get availableTownships() {
            return (this.regions[this.stateCode] && this.regions[this.stateCode].townships) || [];
        },
        syncTownship() {
            const list = this.availableTownships;
            if (!list.includes(this.township)) {
                this.township = list[0] || '';
            }
        },
        selectRegion(code) {
            this.stateCode = code;
            this.syncTownship();
            this.openDropdown = null;
        },
        selectTownship(township) {
            this.township = township;
            this.openDropdown = null;
        },
        selectType(code) {
            this.nrcType = code;
            this.openDropdown = null;
        },
        toggleDropdown(name) {
            this.openDropdown = this.openDropdown === name ? null : name;
        },
        get formattedNrc() {
            const cleanDigits = this.digits.replace(/\D/g, '').slice(0, 6);
            if (!this.stateCode || !this.township || !this.nrcType || cleanDigits.length !== 6) {
                return '';
            }
            return `${this.stateCode}/${this.township}(${this.nrcType})${cleanDigits}`;
        }
    }"
    class="space-y-2"
    @keydown.escape.window="openDropdown = null"
>
    <label class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75">
        NRC Number *
    </label>

    <input type="hidden" name="nrc_number" :value="formattedNrc" />

    <div class="grid grid-cols-2 sm:grid-cols-[0.85fr_1.2fr_0.85fr_1.1fr] gap-2.5">
        {{-- State / Region: closed shows only the region number; open list shows full name --}}
        <div class="relative" @click.outside="openDropdown === 'region' && (openDropdown = null)">
            <button
                type="button"
                @click="toggleDropdown('region')"
                aria-haspopup="listbox"
                :aria-expanded="openDropdown === 'region'"
                aria-label="NRC State or Region"
                class="w-full px-3 py-3 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-xs sm:text-sm text-[#171717] text-left flex items-center justify-between gap-1 focus:outline-none focus:ring-2 focus:ring-[#FFD900]"
            >
                <span x-text="stateCode"></span>
                <svg class="w-3.5 h-3.5 shrink-0 text-[#777777] transition-transform duration-200" :class="openDropdown === 'region' && 'rotate-180'" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </button>

            <div
                x-show="openDropdown === 'region'"
                x-cloak
                x-transition.opacity.duration.150ms
                role="listbox"
                aria-label="NRC State or Region"
                class="absolute z-30 mt-1 w-max min-w-full max-h-60 overflow-y-auto rounded-2xl border border-[#E6E2D8] bg-white py-1 shadow-lg"
            >
                <template x-for="region in regionOptions" :key="region.code">
                    <button
                        type="button"
                        role="option"
                        :aria-selected="stateCode === region.code"
                        @click="selectRegion(region.code)"
                        class="w-full px-3.5 py-2.5 text-left text-xs sm:text-sm text-[#171717] hover:bg-[#FFFBE6] transition-colors"
                        :class="stateCode === region.code ? 'bg-[#FFFBE6] font-bold' : ''"
                        x-text="region.name"
                    ></button>
                </template>
            </div>
        </div>

        {{-- Township --}}
        <div class="relative" @click.outside="openDropdown === 'township' && (openDropdown = null)">
            <button
                type="button"
                @click="toggleDropdown('township')"
                aria-haspopup="listbox"
                :aria-expanded="openDropdown === 'township'"
                aria-label="NRC Township"
                class="w-full px-3 py-3 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-xs sm:text-sm text-[#171717] text-left flex items-center justify-between gap-1 focus:outline-none focus:ring-2 focus:ring-[#FFD900]"
            >
                <span class="truncate" x-text="township"></span>
                <svg class="w-3.5 h-3.5 shrink-0 text-[#777777] transition-transform duration-200" :class="openDropdown === 'township' && 'rotate-180'" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </button>

            <div
                x-show="openDropdown === 'township'"
                x-cloak
                x-transition.opacity.duration.150ms
                role="listbox"
                aria-label="NRC Township"
                class="absolute z-30 mt-1 w-max min-w-full max-h-60 overflow-y-auto rounded-2xl border border-[#E6E2D8] bg-white py-1 shadow-lg"
            >
                <template x-for="t in availableTownships" :key="t">
                    <button
                        type="button"
                        role="option"
                        :aria-selected="township === t"
                        @click="selectTownship(t)"
                        class="w-full px-3.5 py-2.5 text-left text-xs sm:text-sm text-[#171717] hover:bg-[#FFFBE6] transition-colors"
                        :class="township === t ? 'bg-[#FFFBE6] font-bold' : ''"
                        x-text="t"
                    ></button>
                </template>
            </div>
        </div>

        {{-- Citizen type: closed shows only (N); open list shows full label --}}
        <div class="relative" @click.outside="openDropdown === 'type' && (openDropdown = null)">
            <button
                type="button"
                @click="toggleDropdown('type')"
                aria-haspopup="listbox"
                :aria-expanded="openDropdown === 'type'"
                aria-label="NRC Type"
                class="w-full px-3 py-3 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-xs sm:text-sm text-[#171717] text-left flex items-center justify-between gap-1 focus:outline-none focus:ring-2 focus:ring-[#FFD900]"
            >
                <span x-text="`(${nrcType})`"></span>
                <svg class="w-3.5 h-3.5 shrink-0 text-[#777777] transition-transform duration-200" :class="openDropdown === 'type' && 'rotate-180'" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </button>

            <div
                x-show="openDropdown === 'type'"
                x-cloak
                x-transition.opacity.duration.150ms
                role="listbox"
                aria-label="NRC Type"
                class="absolute z-30 mt-1 w-max min-w-full max-h-60 overflow-y-auto rounded-2xl border border-[#E6E2D8] bg-white py-1 shadow-lg"
            >
                <template x-for="t in types" :key="t.code">
                    <button
                        type="button"
                        role="option"
                        :aria-selected="nrcType === t.code"
                        @click="selectType(t.code)"
                        class="w-full px-3.5 py-2.5 text-left text-xs sm:text-sm text-[#171717] hover:bg-[#FFFBE6] transition-colors"
                        :class="nrcType === t.code ? 'bg-[#FFFBE6] font-bold' : ''"
                        x-text="t.label"
                    ></button>
                </template>
            </div>
        </div>

        <input
            type="text"
            inputmode="numeric"
            maxlength="6"
            x-model="digits"
            @input="digits = digits.replace(/\D/g, '').slice(0, 6)"
            placeholder="123456"
            required
            aria-label="NRC 6-digit number"
            class="w-full px-3 py-3 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-xs sm:text-sm text-[#171717] font-semibold tracking-wider"
        />
    </div>

    <p class="text-[11px] text-[#777777]">
        Format: <span class="font-semibold text-[#171717]" x-text="formattedNrc || `${stateCode}/${township}(${nrcType})______`"></span>
    </p>

    @error('nrc_number')
        <p class="text-xs font-semibold text-[#FF665F]">{{ $message }}</p>
    @enderror
</div>
