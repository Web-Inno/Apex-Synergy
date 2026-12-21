@props([
    'name',
    'label',
    'id' => null,
    'requiredExpr' => 'true',
])

@php
    $inputId = $id ?? $name;
@endphp

<div
    x-data="{
        previewUrl: null,
        filename: '',
        fileSizeLabel: '',
        clientError: '',
        maxBytes: 4 * 1024 * 1024,
        allowedTypes: ['image/jpeg', 'image/png', 'image/webp'],
        chooseFile(event) {
            this.clientError = '';
            const file = event.target.files[0];

            if (!file) {
                this.filename = '';
                this.fileSizeLabel = '';
                this.previewUrl = null;
                return;
            }

            if (!this.allowedTypes.includes(file.type)) {
                event.target.value = '';
                this.filename = '';
                this.fileSizeLabel = '';
                this.previewUrl = null;
                this.clientError = 'Only JPG, PNG, or WEBP images are allowed.';
                return;
            }

            if (file.size > this.maxBytes) {
                const mb = (file.size / (1024 * 1024)).toFixed(2);
                event.target.value = '';
                this.filename = '';
                this.fileSizeLabel = '';
                this.previewUrl = null;
                this.clientError = `Image is too large (${mb} MB). Maximum allowed size is 4 MB.`;
                return;
            }

            this.filename = file.name;
            this.fileSizeLabel = `${(file.size / (1024 * 1024)).toFixed(2)} MB`;
            this.previewUrl = URL.createObjectURL(file);
        }
    }"
>
    <label
        for="{{ $inputId }}"
        class="group relative flex min-h-44 cursor-pointer flex-col items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed bg-[#FFFDF8] p-4 text-center transition-all duration-200 focus-within:border-[#171717] focus-within:ring-2 focus-within:ring-[#FFD900] hover:border-[#FFD900] hover:bg-[#FFFBE6] {{ $errors->has($name) ? 'border-[#FF665F] bg-[#FFF8F8]' : 'border-[#E6E2D8]' }}"
        :class="clientError ? 'border-[#FF665F] bg-[#FFF8F8]' : ''"
    >
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            :required="{{ $requiredExpr }}"
            class="sr-only"
            @change="chooseFile($event)"
        />

        <template x-if="previewUrl">
            <img :src="previewUrl" :alt="filename" class="absolute inset-0 h-full w-full object-cover" />
        </template>

        <div x-show="!previewUrl" class="flex flex-col items-center">
            <span class="mb-2 inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-[#FFD900]/25 text-[#171717] transition-transform duration-200 group-hover:scale-105">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-8m0 0-3 3m3-3 3 3M4 16.8V19a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2.2" />
                </svg>
            </span>
            <span class="text-sm font-bold text-[#171717]">{{ $label }} <span class="text-[#FF665F]">*</span></span>
            <span class="mt-1 text-xs text-[#777777]">Upload a clear image</span>
        </div>

        <div x-show="previewUrl" x-cloak class="absolute inset-x-0 bottom-0 bg-[#171717]/80 px-3 py-2 text-xs font-semibold text-white">
            <span class="block truncate" x-text="filename"></span>
            <span class="mt-0.5 block text-white/75" x-text="`${fileSizeLabel} — Click to replace`"></span>
        </div>
    </label>

    <p class="mt-1.5 text-center text-[11px] text-[#777777]">JPG, PNG, or WEBP — maximum 4 MB</p>

    <p x-show="clientError" x-cloak class="mt-1 text-xs font-semibold text-[#FF665F]" x-text="clientError" role="alert"></p>

    @error($name)
        <p class="mt-1 text-xs font-semibold text-[#FF665F]">{{ $message }}</p>
    @enderror
</div>
