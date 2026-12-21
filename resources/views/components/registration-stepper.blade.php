@props([
    'current' => 1, // 1 = Role, 2 = Phone, 3 = OTP, 4 = Account
])

@php
    $steps = [
        1 => 'Role',
        2 => 'Phone',
        3 => 'Verify',
        4 => 'Account',
    ];
@endphp

<nav aria-label="Registration progress" class="mb-5">
    <ol class="flex items-center justify-between gap-1.5 sm:gap-2">
        @foreach ($steps as $index => $label)
            @php
                $isCompleted = $index < $current;
                $isCurrent = $index === $current;
            @endphp
            <li class="flex items-center {{ $index < count($steps) ? 'flex-1' : 'shrink-0' }} min-w-0">
                <div class="flex items-center gap-1.5 shrink-0">
                    <span
                        class="w-6 h-6 rounded-full inline-flex items-center justify-center text-[11px] font-bold transition-all {{ $isCompleted ? 'bg-[#FFD900] text-[#171717]' : ($isCurrent ? 'bg-[#171717] text-[#FFD900] ring-4 ring-[#FFD900]/30' : 'bg-[#F5F2EA] text-[#777777]') }}"
                    >
                        @if ($isCompleted)
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        @else
                            {{ $index }}
                        @endif
                    </span>
                    <span class="text-[11px] sm:text-xs font-bold truncate {{ $isCurrent ? 'text-[#171717]' : ($isCompleted ? 'text-[#171717]/80' : 'text-[#777777]') }}">
                        {{ $label }}
                    </span>
                </div>

                @if ($index < count($steps))
                    <span
                        aria-hidden="true"
                        class="h-0.5 flex-1 mx-1.5 sm:mx-2 rounded-full {{ $isCompleted ? 'bg-[#FFD900]' : 'bg-[#ECE8DE]' }}"
                    ></span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
