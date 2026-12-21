@props([
    'status' => 'pending',
    'label' => null,
])

@php
    $normalized = strtolower(trim((string) $status));

    $styles = match ($normalized) {
        'approved', 'verified', 'available', 'delivered', 'completed', 'paid', 'tracking', 'open' => [
            'pill' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            'dot' => 'bg-emerald-500',
        ],
        'pending', 'busy', 'assigned', 'accepted', 'picked_up', 'on_the_way', 'stale', 'in_progress' => [
            'pill' => 'bg-[#FFFBE6] text-[#171717] border-[#FFD900]',
            'dot' => 'bg-[#FFC400]',
        ],
        'rejected', 'failed', 'cancelled', 'expired', 'suspended', 'permission_denied', 'error', 'unavailable' => [
            'pill' => 'bg-[#FFF2F1] text-[#D9382F] border-[#FF665F]/40',
            'dot' => 'bg-[#FF665F]',
        ],
        'offline', 'idle', 'closed', 'resolved' => [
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
