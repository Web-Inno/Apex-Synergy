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
        get availableTownships() {
            return (this.regions[this.stateCode] && this.regions[this.stateCode].townships) || [];
        },
        syncTownship() {
            const list = this.availableTownships;
            if (!list.includes(this.township)) {
                this.township = list[0] || '';
            }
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
>
    <label class="block text-xs font-semibold uppercase tracking-wider text-[#171717]/75">
        NRC Number *
    </label>

    <input type="hidden" name="nrc_number" :value="formattedNrc" />

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
        <select
            x-model="stateCode"
            @change="syncTownship()"
            aria-label="NRC State or Region"
            class="px-3 py-3 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-xs sm:text-sm text-[#171717]"
        >
            @foreach ($regions as $code => $region)
                <option value="{{ $code }}">{{ $region['name'] }}</option>
            @endforeach
        </select>

        <select
            x-model="township"
            aria-label="NRC Township"
            class="px-3 py-3 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-xs sm:text-sm text-[#171717]"
        >
            <template x-for="t in availableTownships" :key="t">
                <option :value="t" x-text="t"></option>
            </template>
        </select>

        <select
            x-model="nrcType"
            aria-label="NRC Type"
            class="px-3 py-3 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-xs sm:text-sm text-[#171717]"
        >
            @foreach ($types as $t)
                <option value="{{ $t['code'] }}">{{ $t['label'] }}</option>
            @endforeach
        </select>

        <input
            type="text"
            inputmode="numeric"
            maxlength="6"
            x-model="digits"
            @input="digits = digits.replace(/\D/g, '').slice(0, 6)"
            placeholder="123456"
            required
            aria-label="NRC 6-digit number"
            class="px-3 py-3 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] text-xs sm:text-sm text-[#171717] font-semibold tracking-wider"
        />
    </div>

    <p class="text-[11px] text-[#777777]">
        Format: <span class="font-semibold text-[#171717]" x-text="formattedNrc || `${stateCode}/${township}(${nrcType})______`"></span>
    </p>

    @error('nrc_number')
        <p class="text-xs font-semibold text-[#FF665F]">{{ $message }}</p>
    @enderror
</div>
