@props([
    'latModel' => 'form.latitude',
    'lngModel' => 'form.longitude',
    'latId' => 'map-lat',
    'lngId' => 'map-lng',
    'required' => false,
    'label' => 'Pin Location on Map',
])

<div
    x-data="{
        picker: window.huhuMapPicker({
            initialLat: {{ $latModel }},
            initialLng: {{ $lngModel }},
            onChange: (lat, lng) => {
                {{ $latModel }} = lat;
                {{ $lngModel }} = lng;
            },
        }),
    }"
    x-init="
        picker.initMap($refs.mapCanvas);
        $watch('{{ $latModel }}', (val) => picker.syncFromInputs(val, {{ $lngModel }}));
        $watch('{{ $lngModel }}', (val) => picker.syncFromInputs({{ $latModel }}, val));
    "
    @beforeunload.window="picker.destroy()"
    class="rounded-2xl border border-[#ECE8DE] bg-[#FFFDF8] p-4 space-y-3"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <div class="text-xs font-bold uppercase tracking-wider text-[#171717]">{{ $label }}</div>
            <p class="text-[11px] text-[#777777]">Click on the map or drag the pin to set coordinates, or detect your current GPS position.</p>
        </div>
        <button
            type="button"
            @click="picker.detectCurrentPosition()"
            :disabled="picker.detecting"
            class="inline-flex items-center gap-1.5 rounded-xl bg-[#FFD900] hover:bg-[#FFC400] disabled:opacity-60 px-3.5 py-2 text-xs font-bold text-[#171717] transition-colors"
        >
            <span x-text="picker.detecting ? 'Detecting...' : 'Detect My Location'"></span>
        </button>
    </div>

    <div
        x-ref="mapCanvas"
        wire:ignore
        class="h-64 w-full rounded-2xl border border-[#E6E2D8] overflow-hidden z-0"
        aria-label="Interactive location map"
    ></div>

    <div x-show="picker.geoError" x-cloak role="alert" class="rounded-xl bg-[#FFF2F1] border border-[#FF665F]/40 px-3 py-2 text-xs font-semibold text-[#FF665F]" x-text="picker.geoError"></div>
    <div x-show="picker.geoSuccess" x-cloak role="status" class="rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-2 text-xs font-semibold text-emerald-700" x-text="picker.geoSuccess"></div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
            <label for="{{ $latId }}" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">
                Latitude {{ $required ? '*' : '(Optional)' }}
            </label>
            <input
                id="{{ $latId }}"
                type="number"
                step="any"
                min="-90"
                max="90"
                @if ($required) required @endif
                x-model="{{ $latModel }}"
                placeholder="16.805000"
                class="w-full rounded-2xl bg-white border border-[#E6E2D8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
            />
        </div>
        <div>
            <label for="{{ $lngId }}" class="block text-xs font-bold uppercase tracking-wider text-[#777777] mb-1">
                Longitude {{ $required ? '*' : '(Optional)' }}
            </label>
            <input
                id="{{ $lngId }}"
                type="number"
                step="any"
                min="-180"
                max="180"
                @if ($required) required @endif
                x-model="{{ $lngModel }}"
                placeholder="96.150000"
                class="w-full rounded-2xl bg-white border border-[#E6E2D8] px-3.5 py-2.5 text-sm focus:border-[#171717] focus:ring-2 focus:ring-[#FFD900]"
            />
        </div>
    </div>
</div>
