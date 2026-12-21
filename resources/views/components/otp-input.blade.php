@props([
    'length' => 4,
])

<div
    class="flex items-center justify-center gap-3 sm:gap-4"
    role="group"
    aria-label="One-time verification code"
>
    @for ($i = 0; $i < $length; $i++)
        <input
            type="text"
            inputmode="numeric"
            pattern="[0-9]*"
            maxlength="1"
            data-otp-index="{{ $i }}"
            aria-label="Digit {{ $i + 1 }} of {{ $length }}"
            autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
            :value="otpDigits[{{ $i }}]"
            @input="handleOtpInput({{ $i }}, $event)"
            @keydown="handleOtpKeydown({{ $i }}, $event)"
            @paste="handleOtpPaste($event)"
            @focus="$event.target.select()"
            :class="otpError
                ? 'border-[#FF665F] bg-[#FFF8F8] ring-2 ring-[#FF665F]/25 text-[#171717]'
                : (otpDigits[{{ $i }}]
                    ? 'border-[#FFD900] bg-[#FFFBE6] text-[#171717] shadow-sm'
                    : 'border-[#E6E2D8] bg-[#FFFDF8] text-[#171717] hover:border-[#CFC9BC]')"
            class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl border-2 text-center font-display font-bold text-2xl sm:text-[26px] transition-all duration-150 focus:bg-white focus:border-[#171717] focus:outline-none focus:ring-4 focus:ring-[#FFD900]/45"
        />
    @endfor
</div>
