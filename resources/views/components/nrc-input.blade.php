@props([
    'value' => '',
    'requiredExpr' => 'true',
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

    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-[0.75fr_1.7fr_0.75fr_1.35fr]">
        <div class="relative min-w-0">
            <select
                x-model="stateCode"
                @change="syncTownship()"
                aria-label="NRC State or Region"
                class="w-full appearance-none rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3 py-3 pr-8 text-sm font-bold text-[#171717] shadow-sm transition focus:border-[#171717] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#FFD900] hover:border-[#CFC9BC]"
            >
                @foreach ($regions as $code => $region)
                    <option value="{{ $code }}">{{ $code }}</option>
                @endforeach
            </select>
            <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#777777]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
        </div>

        <div class="relative min-w-0">
            <select
                x-model="township"
                aria-label="NRC Township"
                class="w-full min-w-0 appearance-none rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3 py-3 pr-8 text-sm font-bold text-[#171717] shadow-sm transition focus:border-[#171717] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#FFD900] hover:border-[#CFC9BC]"
            >
                <template x-for="t in availableTownships" :key="t">
                    <option :value="t" x-text="t"></option>
                </template>
            </select>
            <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#777777]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
        </div>

        <div class="relative min-w-0">
            <select
                x-model="nrcType"
                aria-label="NRC Type"
                class="w-full appearance-none rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3 py-3 pr-8 text-sm font-bold text-[#171717] shadow-sm transition focus:border-[#171717] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#FFD900] hover:border-[#CFC9BC]"
            >
                @foreach ($types as $t)
                    <option value="{{ $t['code'] }}">{{ $t['code'] }}</option>
                @endforeach
            </select>
            <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#777777]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
        </div>

        <input
            type="text"
            inputmode="numeric"
            minlength="6"
            maxlength="6"
            pattern="\d{6}"
            x-model="digits"
            @input="digits = digits.replace(/\D/g, '').slice(0, 6)"
            placeholder="123456"
            :required="{{ $requiredExpr }}"
            aria-label="NRC 6-digit number"
            class="w-full rounded-xl border border-[#E6E2D8] bg-[#FFFDF8] px-3 py-3 text-sm font-bold tracking-widest text-[#171717] shadow-sm transition placeholder:font-medium placeholder:tracking-normal placeholder:text-[#777777]/70 focus:border-[#171717] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#FFD900] hover:border-[#CFC9BC]"
        />
    </div>

    <p class="text-[11px] text-[#777777]">
        Format: <span class="font-semibold text-[#171717]" x-text="formattedNrc || `${stateCode}/${township}(${nrcType})______`"></span>
    </p>

    @error('nrc_number')
        <p class="text-xs font-semibold text-[#FF665F]">{{ $message }}</p>
    @enderror
</div>
