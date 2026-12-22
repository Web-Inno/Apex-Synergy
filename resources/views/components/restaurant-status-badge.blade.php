@props([
    'status' => 'pending',
    'label' => null,
])

@php
    $normalized = strtolower(trim((string) $status));

    $styles = match ($normalized) {
        'approved', 'online', 'active', 'completed', 'delivered', 'paid' => [
            'pill' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            'dot' => 'bg-emerald-500',
        ],
        'scheduled' => [
            'pill' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
            'dot' => 'bg-indigo-500',
        ],
        'pending', 'busy', 'accepted', 'preparing', 'ready_for_pickup', 'picked_up', 'on_the_way' => [
            'pill' => 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]',
            'dot' => 'bg-[#FFC400]',
        ],
        'rejected', 'suspended', 'cancelled', 'failed', 'overdue' => [
            'pill' => 'bg-[#FFF2F1] text-[#D9382F] border-[#FF665F]/40',
            'dot' => 'bg-[#FF665F]',
        ],
        'offline', 'expired', 'void' => [
            'pill' => 'bg-[#F5F3EE] text-[#666666] border-[#DFDCD2]',
            'dot' => 'bg-[#888888]',
        ],
        default => [
            'pill' => 'bg-[#F5F3EE] text-[#171717] border-[#ECE8DE]',
            'dot' => 'bg-[#777777]',
        ],
    };

    $text = $label ?? ucwords(str_replace('_', ' ', $normalized ?: 'unknown'));
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold leading-5 whitespace-nowrap '.$styles['pill']]) }}>
    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $styles['dot'] }}" aria-hidden="true"></span>
    <span>{{ $text }}</span>
</span>
