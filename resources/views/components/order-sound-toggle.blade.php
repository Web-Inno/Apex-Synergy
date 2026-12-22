<button
    type="button"
    x-data
    @click="$store.orderAlerts.toggle()"
    :title="$store.orderAlerts.error || ($store.orderAlerts.blocked ? 'Browser blocked autoplay. Click to enable order sound alerts.' : ($store.orderAlerts.enabled ? 'Mute order sound alerts' : 'Enable order sound alerts'))"
    :aria-pressed="$store.orderAlerts.enabled.toString()"
    :class="{
        'border-[#DE3163]/40 bg-[#FFF5F7] text-[#DE3163] animate-pulse': $store.orderAlerts.enabled && $store.orderAlerts.panel === 'restaurant' && $store.orderAlerts.pendingCount > 0 && !$store.orderAlerts.blocked,
        'border-amber-300 bg-amber-50 text-amber-900': $store.orderAlerts.enabled && ($store.orderAlerts.blocked || $store.orderAlerts.error),
        'border-[#DCD6C8] bg-[#FFFDF8] text-[#171717] hover:bg-[#FFFBE6]': $store.orderAlerts.enabled && !$store.orderAlerts.blocked && !$store.orderAlerts.error && !($store.orderAlerts.panel === 'restaurant' && $store.orderAlerts.pendingCount > 0),
        'border-[#ECE8DE] bg-white text-[#777777] hover:text-[#171717]': !$store.orderAlerts.enabled,
    }"
    class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-bold transition-colors shrink-0 cursor-pointer"
>
    <svg x-show="$store.orderAlerts.enabled" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15.536 8.464a5 5 0 010 7.072M18.364 5.636a9 9 0 010 12.728M11 5L6 9H2v6h4l5 4V5z"/>
    </svg>
    <svg x-show="!$store.orderAlerts.enabled" x-cloak class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15zM17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2"/>
    </svg>
    <span x-text="$store.orderAlerts.label()"></span>
</button>
